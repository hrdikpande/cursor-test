<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_Deactivator {
	public static function deactivate(): void {
		$timestamp = wp_next_scheduled( 'aisiterag_cron_index' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'aisiterag_cron_index' );
		}
	}
}

