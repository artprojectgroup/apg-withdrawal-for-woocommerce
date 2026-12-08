<?php
/**
 * One-time cleanup of the order notes written before 0.10.0.
 *
 * Hasta la 0.10.0 las notas «Withdrawal details: …» y «Termination details: …»
 * se guardaban con el texto del cliente tal cual. WooCommerce pinta las notas
 * con `wp_kses_post()`, que deja pasar marcado: con esas notas ya guardadas el
 * XSS seguía funcionando aunque el plugin escape las nuevas.
 *
 * La rutina recorre las notas de pedido (también con HPOS, que las sigue
 * guardando en la tabla de comentarios) por lotes, en orden de ID, y guarda
 * por dónde va para poder reanudarse. Sólo toca notas que empiezan por esos
 * prefijos en alguno de los idiomas en que pudieron escribirse, y sólo
 * reescribe la parte del cliente con `esc_html()`, que no vuelve a codificar
 * las entidades: una nota ya escapada se queda igual y no se cuenta.
 *
 * @package apg-withdrawal-for-woocommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notas procesadas por cada lote.
 */
const APG_WITHDRAWAL_LIMPIEZA_LOTE = 200;

/**
 * Returns the note formats to clean, in every available language.
 *
 * Cada formato es un par prefijo/sufijo sacado del texto traducible con su
 * `%s`. Se miran las traducciones del propio plugin y las descargadas de
 * WordPress.org, en `.mo` y en `.l10n.php`.
 *
 * @return array[] List of array( 'prefijo' => string, 'sufijo' => string ).
 */
function apg_withdrawal_limpieza_formatos() {
	$textos   = array( 'Withdrawal details: %s', 'Termination details: %s' );
	$formatos = array();
	$ficheros = array_merge(
		(array) glob( apg_withdrawal_PLUGIN_DIR . 'languages/apg-withdrawal-for-woocommerce-*.{mo,l10n.php}', GLOB_BRACE ),
		(array) glob( WP_LANG_DIR . '/plugins/apg-withdrawal-for-woocommerce-*.{mo,l10n.php}', GLOB_BRACE )
	);

	$traducciones = array( $textos );
	foreach ( array_filter( $ficheros ) as $fichero ) {
		$lista = array();
		if ( class_exists( 'WP_Translation_File' ) ) {
			$traductor = WP_Translation_File::create( $fichero );
			if ( $traductor ) {
				foreach ( $textos as $texto ) {
					$lista[] = (string) $traductor->translate( $texto );
				}
			}
		} elseif ( '.mo' === substr( $fichero, -3 ) ) {
			$mo = new MO();
			if ( $mo->import_from_file( $fichero ) ) {
				foreach ( $textos as $texto ) {
					$lista[] = (string) $mo->translate( $texto );
				}
			}
		}
		$traducciones[] = $lista;
	}

	foreach ( $traducciones as $lista ) {
		foreach ( $lista as $traducido ) {
			foreach ( array( '%s', '%1$s' ) as $marcador ) {
				$posicion = strpos( $traducido, $marcador );
				if ( false === $posicion || 0 === $posicion ) {
					continue;
				}
				$formato = array(
					'prefijo' => substr( $traducido, 0, $posicion ),
					'sufijo'  => (string) substr( $traducido, $posicion + strlen( $marcador ) ),
				);
				$formatos[ $formato['prefijo'] . "\0" . $formato['sufijo'] ] = $formato;
				break;
			}
		}
	}

	return array_values( $formatos );
}

/**
 * Returns the cleaned content of a note, or the same content if it does not apply.
 *
 * @param string $contenido Note content.
 * @param array  $formatos  Formats from apg_withdrawal_limpieza_formatos().
 * @return string
 */
function apg_withdrawal_limpieza_nota( $contenido, $formatos ) {
	foreach ( $formatos as $formato ) {
		$prefijo = $formato['prefijo'];
		$sufijo  = $formato['sufijo'];
		if ( 0 !== strpos( $contenido, $prefijo ) ) {
			continue;
		}
		if ( '' !== $sufijo && substr( $contenido, -strlen( $sufijo ) ) !== $sufijo ) {
			continue;
		}
		$cliente = substr( $contenido, strlen( $prefijo ), strlen( $contenido ) - strlen( $prefijo ) - strlen( $sufijo ) );

		return $prefijo . esc_html( $cliente ) . $sufijo;
	}

	return $contenido;
}

/**
 * Processes one batch of order notes and schedules the next one.
 *
 * @return void
 */
function apg_withdrawal_limpieza_lote() {
	global $wpdb;

	if ( '1' === get_option( 'apg_withdrawal_notas_limpias' ) ) {
		return;
	}

	$formatos = apg_withdrawal_limpieza_formatos();
	$cursor   = absint( get_option( 'apg_withdrawal_notas_cursor', 0 ) );

	/*
	 * Una consulta por formato, cada una con su LIMIT, y se quedan los
	 * APG_WITHDRAWAL_LIMPIEZA_LOTE ID más bajos de la unión: están todos entre
	 * los primeros de cada consulta, así que el cursor no se salta ninguno.
	 */
	$notas = array();
	foreach ( $formatos as $formato ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Rutina de una sola vez por lotes: no hay nada que cachear.
		$filas = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT comment_ID, comment_post_ID, comment_content FROM {$wpdb->comments} WHERE comment_ID > %d AND comment_type = 'order_note' AND comment_content LIKE %s ORDER BY comment_ID ASC LIMIT %d",
				$cursor,
				$wpdb->esc_like( $formato['prefijo'] ) . '%',
				APG_WITHDRAWAL_LIMPIEZA_LOTE
			)
		);
		foreach ( (array) $filas as $fila ) {
			$notas[ (int) $fila->comment_ID ] = $fila;
		}
	}
	ksort( $notas );
	$quedan = count( $notas ) > APG_WITHDRAWAL_LIMPIEZA_LOTE;
	$notas  = array_slice( $notas, 0, APG_WITHDRAWAL_LIMPIEZA_LOTE );

	$cambiadas = absint( get_option( 'apg_withdrawal_notas_cambiadas', 0 ) );
	$registro  = function_exists( 'wc_get_logger' ) ? wc_get_logger() : null;
	foreach ( $notas as $nota ) {
		$limpia = apg_withdrawal_limpieza_nota( $nota->comment_content, $formatos );
		if ( $limpia !== $nota->comment_content ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Escritura puntual de una nota; se limpia su caché justo después.
			$wpdb->update( $wpdb->comments, array( 'comment_content' => $limpia ), array( 'comment_ID' => (int) $nota->comment_ID ) );
			clean_comment_cache( (int) $nota->comment_ID );
			++$cambiadas;
			if ( $registro ) {
				$registro->info( sprintf( '[WC Order #%d] Nota %d saneada.', (int) $nota->comment_post_ID, (int) $nota->comment_ID ), array( 'source' => 'apg-withdrawal-for-woocommerce' ) );
			}
		}
		$cursor = (int) $nota->comment_ID;
	}

	update_option( 'apg_withdrawal_notas_cursor', $cursor, false );
	update_option( 'apg_withdrawal_notas_cambiadas', $cambiadas, false );

	if ( ! $quedan ) {
		update_option( 'apg_withdrawal_notas_limpias', '1' );
		delete_option( 'apg_withdrawal_notas_cursor' );
		delete_option( 'apg_withdrawal_notas_cambiadas' );
		if ( $registro ) {
			$registro->info( sprintf( 'Limpieza de notas de pedido anteriores a la 0.10.0 terminada: %d notas saneadas.', $cambiadas ), array( 'source' => 'apg-withdrawal-for-woocommerce' ) );
		}

		return;
	}

	wp_schedule_single_event( time() + 30, 'apg_withdrawal_limpia_notas' );
}
add_action( 'apg_withdrawal_limpia_notas', 'apg_withdrawal_limpieza_lote' );

/**
 * Schedules the cleanup until it has finished.
 *
 * @return void
 */
function apg_withdrawal_limpieza_programa() {
	if ( '1' === get_option( 'apg_withdrawal_notas_limpias' ) || wp_next_scheduled( 'apg_withdrawal_limpia_notas' ) ) {
		return;
	}
	wp_schedule_single_event( time(), 'apg_withdrawal_limpia_notas' );
}
add_action( 'init', 'apg_withdrawal_limpieza_programa' );
