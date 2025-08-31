<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_Retriever {
	private AISiteRAG_EmbeddingClient $embedder;

	public function __construct() {
		$this->embedder = new AISiteRAG_EmbeddingClient();
	}

	public function retrieve( string $question, int $max = null ): array {
		$max = $max ?? (int) get_option( 'aisiterag_max_context_chunks', 12 );
		$question = trim( wp_strip_all_tags( $question ) );
		$emb = $this->embedder->embed_texts( [ $question ] );
		if ( is_wp_error( $emb ) ) {
			return [ 'error' => $emb ];
		}
		if ( empty( $emb ) || empty( $emb[0] ) ) {
			return [ 'chunks' => [], 'sources' => [] ];
		}
		$query_vec = $emb[0];
		$rows = $this->load_all_chunks_with_docs();
		$scores = [];
		foreach ( $rows as $row ) {
			$vec = json_decode( (string) $row['embedding'], true );
			if ( ! is_array( $vec ) || empty( $vec ) ) {
				continue;
			}
			$score = $this->cosine_similarity( $query_vec, $vec );
			$scores[] = [
				'score' => $score,
				'row' => $row,
			];
		}
		usort( $scores, static function ( $a, $b ) {
			if ( $a['score'] === $b['score'] ) { return 0; }
			return ( $a['score'] > $b['score'] ) ? -1 : 1;
		} );
		$top = array_slice( $scores, 0, $max );
		$chunks = [];
		$sources = [];
		foreach ( $top as $item ) {
			$row = $item['row'];
			$chunks[] = trim( (string) $row['text'] );
			$sources[] = [ 'url' => (string) $row['url'], 'title' => (string) $row['title'] ];
		}
		return [ 'chunks' => $chunks, 'sources' => $sources ];
	}

	private function load_all_chunks_with_docs(): array {
		global $wpdb;
		$chunks_table = $wpdb->prefix . 'aisrag_chunks';
		$docs_table = $wpdb->prefix . 'aisrag_documents';
		$sql = "SELECT c.text, c.embedding, d.url, d.title FROM {$chunks_table} c INNER JOIN {$docs_table} d ON c.document_id = d.id";
		$results = $wpdb->get_results( $sql, ARRAY_A );
		return is_array( $results ) ? $results : [];
	}

	private function cosine_similarity( array $a, array $b ): float {
		$len = min( count( $a ), count( $b ) );
		if ( $len === 0 ) { return 0.0; }
		$dot = 0.0; $na = 0.0; $nb = 0.0;
		for ( $i = 0; $i < $len; $i++ ) {
			$ai = (float) $a[$i];
			$bi = (float) $b[$i];
			$dot += $ai * $bi;
			$na += $ai * $ai;
			$nb += $bi * $bi;
		}
		$den = sqrt( $na ) * sqrt( $nb );
		return $den > 0 ? $dot / $den : 0.0;
	}
}

