<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AISiteRAG_Admin {
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	public function register_menu(): void {
		add_options_page(
			__( 'AI Site RAG', 'ai-site-rag' ),
			__( 'AI Site RAG', 'ai-site-rag' ),
			'manage_options',
			'ai-site-rag',
			[ $this, 'render_page' ]
		);
	}

	public function register_settings(): void {
		$fields = [
			'provider' => [ 'sanitize' => 'sanitize_text_field' ],
			'openai_api_key' => [ 'sanitize' => [ $this, 'sanitize_api_key' ] ],
			'embedding_model' => [ 'sanitize' => 'sanitize_text_field' ],
			'llm_model' => [ 'sanitize' => 'sanitize_text_field' ],
			'chunk_size' => [ 'sanitize' => 'absint' ],
			'chunk_overlap' => [ 'sanitize' => 'absint' ],
			'max_context_chunks' => [ 'sanitize' => 'absint' ],
			'temperature' => [ 'sanitize' => [ $this, 'sanitize_float' ] ],
			'rate_limit_per_minute' => [ 'sanitize' => 'absint' ],
			'rate_limit_per_hour' => [ 'sanitize' => 'absint' ],
			'max_question_chars' => [ 'sanitize' => 'absint' ],
		];
		foreach ( $fields as $key => $conf ) {
			register_setting( 'aisiterag_settings', 'aisiterag_' . $key, [
				'type' => 'string',
				'sanitize_callback' => is_array( $conf['sanitize'] ) ? $conf['sanitize'] : $conf['sanitize'],
				'show_in_rest' => false,
			] );
		}
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$provider = get_option( 'aisiterag_provider', 'openai' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'AI Site RAG Settings', 'ai-site-rag' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'aisiterag_settings' ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="aisiterag_provider"><?php esc_html_e( 'Provider', 'ai-site-rag' ); ?></label></th>
							<td>
								<select id="aisiterag_provider" name="aisiterag_provider">
									<option value="openai" <?php selected( $provider, 'openai' ); ?>>OpenAI</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_openai_api_key"><?php esc_html_e( 'OpenAI API Key', 'ai-site-rag' ); ?></label></th>
							<td><input type="password" id="aisiterag_openai_api_key" name="aisiterag_openai_api_key" value="<?php echo esc_attr( (string) get_option( 'aisiterag_openai_api_key', '' ) ); ?>" class="regular-text" autocomplete="off" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_embedding_model"><?php esc_html_e( 'Embedding Model', 'ai-site-rag' ); ?></label></th>
							<td><input type="text" id="aisiterag_embedding_model" name="aisiterag_embedding_model" value="<?php echo esc_attr( (string) get_option( 'aisiterag_embedding_model', 'text-embedding-3-small' ) ); ?>" class="regular-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_llm_model"><?php esc_html_e( 'LLM Model', 'ai-site-rag' ); ?></label></th>
							<td><input type="text" id="aisiterag_llm_model" name="aisiterag_llm_model" value="<?php echo esc_attr( (string) get_option( 'aisiterag_llm_model', 'gpt-4o-mini' ) ); ?>" class="regular-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_chunk_size"><?php esc_html_e( 'Chunk Size (chars)', 'ai-site-rag' ); ?></label></th>
							<td><input type="number" id="aisiterag_chunk_size" name="aisiterag_chunk_size" value="<?php echo esc_attr( (string) get_option( 'aisiterag_chunk_size', 800 ) ); ?>" class="small-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_chunk_overlap"><?php esc_html_e( 'Chunk Overlap (chars)', 'ai-site-rag' ); ?></label></th>
							<td><input type="number" id="aisiterag_chunk_overlap" name="aisiterag_chunk_overlap" value="<?php echo esc_attr( (string) get_option( 'aisiterag_chunk_overlap', 120 ) ); ?>" class="small-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_max_context_chunks"><?php esc_html_e( 'Max Context Chunks', 'ai-site-rag' ); ?></label></th>
							<td><input type="number" id="aisiterag_max_context_chunks" name="aisiterag_max_context_chunks" value="<?php echo esc_attr( (string) get_option( 'aisiterag_max_context_chunks', 12 ) ); ?>" class="small-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_temperature"><?php esc_html_e( 'Temperature', 'ai-site-rag' ); ?></label></th>
							<td><input type="number" step="0.1" id="aisiterag_temperature" name="aisiterag_temperature" value="<?php echo esc_attr( (string) get_option( 'aisiterag_temperature', 0.2 ) ); ?>" class="small-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_rate_limit_per_minute"><?php esc_html_e( 'Rate Limit per Minute', 'ai-site-rag' ); ?></label></th>
							<td><input type="number" id="aisiterag_rate_limit_per_minute" name="aisiterag_rate_limit_per_minute" value="<?php echo esc_attr( (string) get_option( 'aisiterag_rate_limit_per_minute', 10 ) ); ?>" class="small-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_rate_limit_per_hour"><?php esc_html_e( 'Rate Limit per Hour', 'ai-site-rag' ); ?></label></th>
							<td><input type="number" id="aisiterag_rate_limit_per_hour" name="aisiterag_rate_limit_per_hour" value="<?php echo esc_attr( (string) get_option( 'aisiterag_rate_limit_per_hour', 200 ) ); ?>" class="small-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aisiterag_max_question_chars"><?php esc_html_e( 'Max Question Length (chars)', 'ai-site-rag' ); ?></label></th>
							<td><input type="number" id="aisiterag_max_question_chars" name="aisiterag_max_question_chars" value="<?php echo esc_attr( (string) get_option( 'aisiterag_max_question_chars', 600 ) ); ?>" class="small-text" /></td>
						</tr>
					</tbody>
				</table>
				<?php submit_button(); ?>
			</form>
			<hr />
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'aisiterag_reindex' ); ?>
				<input type="hidden" name="action" value="aisiterag_reindex" />
				<?php submit_button( __( 'Reindex Site Now', 'ai-site-rag' ), 'primary' ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px;">
				<?php wp_nonce_field( 'aisiterag_clear_index' ); ?>
				<input type="hidden" name="action" value="aisiterag_clear_index" />
				<?php submit_button( __( 'Clear Index', 'ai-site-rag' ), 'delete' ); ?>
			</form>
		</div>
		<?php
	}

	public function sanitize_api_key( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_replace( '/[^A-Za-z0-9_\-\.]/', '', $value );
	}

	public function sanitize_float( $value ) {
		return (float) $value;
	}
}

