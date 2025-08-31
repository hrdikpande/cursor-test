<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_Uninstaller {
	public static function uninstall(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			return;
		}
		self::drop_tables();
		self::delete_options();
	}

	private static function drop_tables(): void {
		global $wpdb;
		$documents_table = $wpdb->prefix . 'aisrag_documents';
		$chunks_table = $wpdb->prefix . 'aisrag_chunks';
		$wpdb->query( "DROP TABLE IF EXISTS {$chunks_table}" );
		$wpdb->query( "DROP TABLE IF EXISTS {$documents_table}" );
	}

	private static function delete_options(): void {
		$options = [
			'provider',
			'openai_api_key',
			'embedding_model',
			'llm_model',
			'chunk_size',
			'chunk_overlap',
			'max_context_chunks',
			'temperature',
			'site_url',
		];
		foreach ( $options as $key ) {
			delete_option( 'aisiterag_' . $key );
		}
	}
}

