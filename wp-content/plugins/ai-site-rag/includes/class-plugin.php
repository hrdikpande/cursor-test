<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once AISITERAG_PLUGIN_DIR . 'includes/class-admin.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-scraper.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-embedding.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-llm.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-retriever.php';
require_once AISITERAG_PLUGIN_DIR . 'includes/class-rest.php';

final class AISiteRAG_Plugin {
	private static $instance;

	private function __construct() {}

	public static function instance(): self {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init(): void {
		$this->register_cron();
		$this->register_actions();
		$this->load_components();
		$this->register_shortcode();
	}

	private function register_cron(): void {
		if ( ! wp_next_scheduled( 'aisiterag_cron_index' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'aisiterag_cron_index' );
		}
	}

	private function register_shortcode(): void {
		add_shortcode( 'ai_site_rag', [ $this, 'render_shortcode' ] );
	}

	public function render_shortcode( $atts = [] ): string {
		$nonce = wp_create_nonce( 'wp_rest' );
		$endpoint = esc_url_raw( rest_url( 'ai-site-rag/v1/ask' ) );
		ob_start();
		?>
		<div class="aisrag-widget">
			<input type="text" class="aisrag-q" placeholder="Ask a question about this site..." />
			<button class="button aisrag-ask">Ask</button>
			<div class="aisrag-answer" style="margin-top:8px;"></div>
		</div>
		<script>
		(function(){
			const root = document.currentScript.previousElementSibling;
			const q = root.querySelector('.aisrag-q');
			const btn = root.querySelector('.aisrag-ask');
			const out = root.querySelector('.aisrag-answer');
			btn.addEventListener('click', async () => {
				const val = q.value.trim();
				if (!val) return;
				out.textContent = 'Thinking...';
				try {
					const res = await fetch('<?php echo esc_js( $endpoint ); ?>', {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ q: val })
					});
					const data = await res.json();
					if (!res.ok) throw new Error(data && data.error || 'Error');
					out.innerHTML = '';
					const ans = document.createElement('div');
					ans.textContent = data.answer;
					out.appendChild(ans);
					if (Array.isArray(data.sources) && data.sources.length) {
						const ul = document.createElement('ul');
						ul.style.marginTop = '6px';
						for (const s of data.sources) {
							const li = document.createElement('li');
							const a = document.createElement('a');
							a.href = s.url;
							a.textContent = s.title || s.url;
							a.target = '_blank';
							li.appendChild(a);
							ul.appendChild(li);
						}
						out.appendChild(ul);
					}
				} catch (e) {
					out.textContent = 'Error: ' + (e && e.message ? e.message : 'unknown');
				}
			});
		})();
		</script>
		<?php
		return (string) ob_get_clean();
	}

	private function register_actions(): void {
		add_action( 'aisiterag_cron_index', [ $this, 'handle_cron_index' ] );
		add_action( 'admin_post_aisiterag_reindex', [ $this, 'handle_admin_reindex' ] );
		add_action( 'admin_post_aisiterag_clear_index', [ $this, 'handle_admin_clear_index' ] );
	}

	private function load_components(): void {
		// Admin UI
		new AISiteRAG_Admin();
		// REST
		new AISiteRAG_REST();
	}

	public function handle_cron_index(): void {
		$scraper = new AISiteRAG_Scraper();
		$scraper->index_site_content();
	}

	public function handle_admin_reindex(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'ai-site-rag' ) );
		}
		check_admin_referer( 'aisiterag_reindex' );
		$scraper = new AISiteRAG_Scraper();
		$scraper->index_site_content( true );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'options-general.php?page=ai-site-rag' ) );
		exit;
	}

	public function handle_admin_clear_index(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'ai-site-rag' ) );
		}
		check_admin_referer( 'aisiterag_clear_index' );
		$this->clear_all_indexes();
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'options-general.php?page=ai-site-rag' ) );
		exit;
	}

	private function clear_all_indexes(): void {
		global $wpdb;
		$documents_table = $wpdb->prefix . 'aisrag_documents';
		$chunks_table = $wpdb->prefix . 'aisrag_chunks';
		$wpdb->query( "DELETE FROM {$chunks_table}" );
		$wpdb->query( "DELETE FROM {$documents_table}" );
	}
}

