<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_REST {
	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes(): void {
		register_rest_route( 'ai-site-rag/v1', '/ask', [
			'methods' => 'POST',
			'callback' => [ $this, 'handle_ask' ],
			'permission_callback' => '__return_true',
			'args' => [
				'q' => [ 'type' => 'string', 'required' => true ],
				'max_context' => [ 'type' => 'integer', 'required' => false ],
			],
		] );
	}

	public function handle_ask( WP_REST_Request $request ) {
		$q = (string) $request->get_param( 'q' );
		$max_context = (int) ( $request->get_param( 'max_context' ) ?: get_option( 'aisiterag_max_context_chunks', 12 ) );
		$q = trim( wp_strip_all_tags( $q ) );
		if ( $q === '' ) {
			return new WP_REST_Response( [ 'error' => 'empty_question' ], 400 );
		}
		$max_chars = (int) get_option( 'aisiterag_max_question_chars', 600 );
		if ( strlen( $q ) > $max_chars ) {
			$q = substr( $q, 0, $max_chars );
		}

		// Simple IP-based rate limiting
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$minute_key = 'aisiterag_rl_min_' . md5( $ip );
		$hour_key = 'aisiterag_rl_hr_' . md5( $ip );
		$per_min = (int) get_option( 'aisiterag_rate_limit_per_minute', 10 );
		$per_hr = (int) get_option( 'aisiterag_rate_limit_per_hour', 200 );
		$now = time();
		$min_bucket = get_transient( $minute_key );
		$hr_bucket = get_transient( $hour_key );
		$min_bucket = is_array( $min_bucket ) ? $min_bucket : [ 'count' => 0, 'reset' => $now + 60 ];
		$hr_bucket  = is_array( $hr_bucket ) ? $hr_bucket : [ 'count' => 0, 'reset' => $now + 3600 ];
		if ( $min_bucket['count'] >= $per_min || $hr_bucket['count'] >= $per_hr ) {
			return new WP_REST_Response( [ 'error' => 'rate_limited' ], 429 );
		}
		$min_bucket['count']++;
		$hr_bucket['count']++;
		set_transient( $minute_key, $min_bucket, $min_bucket['reset'] - $now );
		set_transient( $hour_key, $hr_bucket, $hr_bucket['reset'] - $now );

		$retriever = new AISiteRAG_Retriever();
		$result = $retriever->retrieve( $q, $max_context );
		if ( isset( $result['error'] ) && is_wp_error( $result['error'] ) ) {
			return new WP_REST_Response( [ 'error' => $result['error']->get_error_code(), 'message' => $result['error']->get_error_message() ], 500 );
		}
		$chunks = $result['chunks'] ?? [];
		$sources = $result['sources'] ?? [];
		$context = implode( "\n\n---\n\n", $chunks );

		$llm = new AISiteRAG_LLMClient();
		$answer = $llm->generate_answer( $q, $context );
		if ( is_wp_error( $answer ) ) {
			return new WP_REST_Response( [ 'error' => $answer->get_error_code(), 'message' => $answer->get_error_message() ], 500 );
		}

		return new WP_REST_Response( [
			'answer' => $answer,
			'sources' => $sources,
		], 200 );
	}
}

