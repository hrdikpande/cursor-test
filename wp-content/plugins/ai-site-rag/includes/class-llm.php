<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_LLMClient {
	private string $provider;
	private string $api_key;
	private string $llm_model;
	private float $temperature;

	public function __construct() {
		$this->provider = (string) get_option( 'aisiterag_provider', 'openai' );
		$this->api_key = (string) get_option( 'aisiterag_openai_api_key', '' );
		$this->llm_model = (string) get_option( 'aisiterag_llm_model', 'gpt-4o-mini' );
		$this->temperature = (float) get_option( 'aisiterag_temperature', 0.2 );
	}

	public function generate_answer( string $question, string $context ) {
		$question = trim( wp_strip_all_tags( $question ) );
		$context = trim( $context );
		if ( $this->provider === 'openai' ) {
			return $this->generate_with_openai( $question, $context );
		}
		return new WP_Error( 'aisiterag_provider_unsupported', __( 'LLM provider not supported.', 'ai-site-rag' ) );
	}

	private function generate_with_openai( string $question, string $context ) {
		if ( empty( $this->api_key ) ) {
			return new WP_Error( 'aisiterag_no_api_key', __( 'OpenAI API key not configured.', 'ai-site-rag' ) );
		}
		$endpoint = 'https://api.openai.com/v1/chat/completions';
		$headers = [
			'Authorization' => 'Bearer ' . $this->api_key,
			'Content-Type' => 'application/json',
		];
		$system = "You are a strict site-specific assistant. Only answer using the provided CONTEXT. If the answer is not present in the context, respond with: 'I don't know based on this site.' Keep answers concise and cite sources by title when relevant.";
		$user = "CONTEXT:\n" . $context . "\n\nQUESTION: " . $question . "\n\nAnswer:";
		$body = [
			'model' => $this->llm_model,
			'temperature' => $this->temperature,
			'messages' => [
				[ 'role' => 'system', 'content' => $system ],
				[ 'role' => 'user', 'content' => $user ],
			],
		];
		$response = wp_remote_post( $endpoint, [
			'headers' => $headers,
			'body' => wp_json_encode( $body ),
			'timeout' => 60,
			'data_format' => 'body',
		] );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );
		if ( $code < 200 || $code >= 300 || empty( $data['choices'][0]['message']['content'] ) ) {
			return new WP_Error( 'aisiterag_openai_error', __( 'OpenAI chat request failed.', 'ai-site-rag' ), [ 'status' => $code, 'body' => $raw ] );
		}
		return trim( (string) $data['choices'][0]['message']['content'] );
	}
}

