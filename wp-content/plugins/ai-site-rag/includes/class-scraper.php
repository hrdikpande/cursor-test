<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_Scraper {
	private AISiteRAG_EmbeddingClient $embedder;

	public function __construct() {
		$this->embedder = new AISiteRAG_EmbeddingClient();
	}

	public function index_site_content( bool $force_reindex = false ): void {
		$posts = $this->get_indexable_posts();
		foreach ( $posts as $post ) {
			$this->index_post( $post, $force_reindex );
		}
	}

	private function get_indexable_posts(): array {
		$args = [
			'post_type' => [ 'post', 'page' ],
			'post_status' => 'publish',
			'posts_per_page' => -1,
			'orderby' => 'ID',
			'order' => 'ASC',
			'no_found_rows' => true,
			'ignore_sticky_posts' => true,
		];
		$posts = get_posts( $args );
		return is_array( $posts ) ? $posts : [];
	}

	private function index_post( WP_Post $post, bool $force_reindex ): void {
		global $wpdb;
		$documents_table = $wpdb->prefix . 'aisrag_documents';
		$chunks_table = $wpdb->prefix . 'aisrag_chunks';

		$url = get_permalink( $post );
		$title = get_the_title( $post );
		$content = $this->extract_clean_content( $post );
		$hash = sha1( $content );

		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$documents_table} WHERE post_id = %d", $post->ID ), ARRAY_A );
		if ( $existing && ! $force_reindex && $existing['content_hash'] === $hash ) {
			return;
		}

		if ( $existing ) {
			$wpdb->update( $documents_table, [
				'url' => $url,
				'title' => $title,
				'content_hash' => $hash,
				'content_text' => $content,
			], [ 'id' => $existing['id'] ] );
			$document_id = (int) $existing['id'];
			$wpdb->delete( $chunks_table, [ 'document_id' => $document_id ] );
		} else {
			$wpdb->insert( $documents_table, [
				'post_id' => $post->ID,
				'url' => $url,
				'title' => $title,
				'content_hash' => $hash,
				'content_text' => $content,
			] );
			$document_id = (int) $wpdb->insert_id;
		}

		$chunks = $this->chunk_text( $content );
		$embeddings = $this->embedder->embed_texts( wp_list_pluck( $chunks, 'text' ) );
		if ( is_wp_error( $embeddings ) ) {
			return;
		}
		foreach ( $chunks as $i => $chunk ) {
			$embedding = isset( $embeddings[$i] ) ? wp_json_encode( $embeddings[$i] ) : null;
			$wpdb->insert( $chunks_table, [
				'document_id' => $document_id,
				'chunk_index' => $i,
				'text' => $chunk['text'],
				'embedding' => $embedding,
				'tokens' => $chunk['tokens'],
			] );
		}
	}

	private function extract_clean_content( WP_Post $post ): string {
		$content = get_post_field( 'post_content', $post );
		$content = apply_filters( 'the_content', $content );
		$content = wp_strip_all_tags( $content );
		$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5 );
		$content = preg_replace( '/\s+/u', ' ', $content );
		$content = trim( (string) $content );
		return $content;
	}

	private function chunk_text( string $text ): array {
		$size = (int) get_option( 'aisiterag_chunk_size', 800 );
		$overlap = (int) get_option( 'aisiterag_chunk_overlap', 120 );
		$tokens_estimator = static function( string $t ): int {
			$chars = strlen( $t );
			return (int) max( 1, round( $chars / 4 ) );
		};
		$chunks = [];
		$length = strlen( $text );
		$start = 0;
		while ( $start < $length ) {
			$chunk = substr( $text, $start, $size );
			$chunk = trim( (string) $chunk );
			if ( $chunk === '' ) { break; }
			$chunks[] = [ 'text' => $chunk, 'tokens' => $tokens_estimator( $chunk ) ];
			$start += max( 1, $size - $overlap );
		}
		return $chunks;
	}
}

