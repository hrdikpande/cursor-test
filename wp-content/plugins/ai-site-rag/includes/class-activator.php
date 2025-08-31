<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_Activator {
	public static function activate(): void {
		self::create_tables();
		self::maybe_add_default_options();
	}

	private static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$documents_table = $wpdb->prefix . 'aisrag_documents';
		$chunks_table = $wpdb->prefix . 'aisrag_chunks';

		$documents_sql = "CREATE TABLE {$documents_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT UNSIGNED NULL,
			url TEXT NOT NULL,
			title TEXT NULL,
			content_hash CHAR(40) NOT NULL,
			content_text LONGTEXT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY content_hash (content_hash)
		) {$charset_collate};";

		$chunks_sql = "CREATE TABLE {$chunks_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			document_id BIGINT UNSIGNED NOT NULL,
			chunk_index INT UNSIGNED NOT NULL,
			text LONGTEXT NOT NULL,
			embedding LONGTEXT NULL,
			tokens INT UNSIGNED NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY document_id (document_id),
			KEY chunk_index (chunk_index)
		) {$charset_collate};";

		dbDelta( $documents_sql );
		dbDelta( $chunks_sql );
	}

	private static function maybe_add_default_options(): void {
		$defaults = [
			'provider' => 'openai',
			'openai_api_key' => '',
			'embedding_model' => 'text-embedding-3-small',
			'llm_model' => 'gpt-4o-mini',
			'chunk_size' => 800,
			'chunk_overlap' => 120,
			'max_context_chunks' => 12,
			'temperature' => 0.2,
			'site_url' => get_site_url(),
			'rate_limit_per_minute' => 10,
			'rate_limit_per_hour' => 200,
			'max_question_chars' => 600,
		];
		foreach ( $defaults as $key => $value ) {
			if ( get_option( 'aisiterag_' . $key, null ) === null ) {
				add_option( 'aisiterag_' . $key, $value );
			}
		}
	}
}

