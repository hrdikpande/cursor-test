<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_EmbeddingClient {
	private string $provider;
	private string $api_key;
	private string $embedding_model;

	public function __construct() {
		$this->provider = (string) get_option( 'aisiterag_provider', 'openai' );
		$this->api_key = (string) get_option( 'aisiterag_openai_api_key', '' );
		$this->embedding_model = (string) get_option( 'aisiterag_embedding_model', 'text-embedding-3-small' );
	}

	public function embed_texts( array $texts ) {
		$texts = array_values( array_filter( array_map( 'wp_strip_all_tags', $texts ) ) );
		if ( empty( $texts ) ) {
			return [];
		}
		if ( $this->provider === 'openai' ) {
			return $this->embed_with_openai( $texts );
		}
		return new WP_Error( 'aisiterag_provider_unsupported', __( 'Embedding provider not supported.', 'ai-site-rag' ) );
	}

	private function embed_with_openai( array $texts ) {
		if ( empty( $this->api_key ) ) {
			return new WP_Error( 'aisiterag_no_api_key', __( 'OpenAI API key not configured.', 'ai-site-rag' ) );
		}
		$endpoint = 'https://api.openai.com/v1/embeddings';
		$headers = [
			'Authorization' => 'Bearer ' . $this->api_key,
			'Content-Type' => 'application/json',
		];
		$body = [
			'model' => $this->embedding_model,
			'input' => array_values( $texts ),
		];
		$response = wp_remote_post( $endpoint, [
			'headers' => $headers,
			'body' => wp_json_encode( $body ),
			'timeout' => 45,
			'data_format' => 'body',
		] );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );
		if ( $code < 200 || $code >= 300 || ! isset( $data['data'] ) ) {
			return new WP_Error( 'aisiterag_openai_error', __( 'OpenAI embeddings request failed.', 'ai-site-rag' ), [ 'status' => $code, 'body' => $raw ] );
		}
		$embeddings = [];
		foreach ( $data['data'] as $row ) {
			$embeddings[] = $row['embedding'];
		}
		return $embeddings;
	}
}

