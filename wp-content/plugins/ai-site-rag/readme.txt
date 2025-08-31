=== AI Site RAG ===
Contributors: your-company
Tags: ai, openai, embeddings, chatbot, rag
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI Site RAG scrapes your site content and answers questions strictly from that content using retrieval-augmented generation (RAG).

== Description ==

This plugin indexes your WordPress site's public posts/pages into a lightweight vector store (stored in MySQL). It exposes a REST API endpoint to ask questions answered strictly from the site's content.

== Installation ==

1. Upload the `ai-site-rag` folder to `/wp-content/plugins/` or zip and install via Plugins > Add New > Upload.
2. Activate the plugin.
3. Go to Settings > AI Site RAG and enter your OpenAI API key.
4. Click "Reindex Site Now" to build the index.

== Usage ==

Call REST endpoint:

POST /wp-json/ai-site-rag/v1/ask
Body: { "q": "Your question here" }

== Deployment (Hostinger) ==

- Upload plugin via WordPress admin or SFTP to `/wp-content/plugins/`.
- Ensure PHP 8.0+ and WordPress 6.0+.
- Set OpenAI API key in Settings > AI Site RAG.
- For multiple sites, reuse the same plugin; each site indexes its own content and uses its own key.

== Security ==

- Nonce checks for admin actions, capability checks for settings.
- Sanitization for options and inputs.
- Only public content is indexed.

== Changelog ==

= 1.0.0 =
* Initial release.

