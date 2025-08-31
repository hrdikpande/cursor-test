# Hostinger Deployment (and Multi-Site Attachment)

Follow these steps to deploy the plugin to Hostinger and attach it to multiple WordPress sites.

## Prerequisites
- Hostinger account with WordPress installed (hPanel or cPanel)
- OpenAI or OpenRouter API key
- SFTP/SSH access (recommended) or WordPress Admin access

## Option A: Install via WordPress Admin (easiest)
1. Zip the plugin folder:
   - On your computer, create a ZIP of the `site-rag-assistant` folder.
2. Log in to each site's WordPress Admin.
3. Go to Plugins → Add New → Upload Plugin.
4. Upload the ZIP, click Install Now, then Activate.
5. Go to Settings → Site RAG Assistant and configure:
   - Provider, API Key, Embedding Model, Chat Model.
6. Click Index Now.
7. Add `[site_rag_chat]` to any page or post.

## Option B: Deploy via SFTP (Hostinger File Manager)
1. Open Hostinger hPanel → Files → File Manager.
2. Navigate to `public_html/wp-content/plugins/`.
3. Upload the `site-rag-assistant` folder (or ZIP and extract).
4. Activate the plugin in WordPress Admin → Plugins.
5. Configure settings and index content as above.

## Option C: SSH/CLI (if enabled)
1. SSH into the server.
2. Navigate to your WordPress install, e.g. `cd public_html`.
3. Deploy plugin (rsync/scp from local or `git clone` from your repo) to `wp-content/plugins/site-rag-assistant`.
4. Activate with WP-CLI:
   - `wp plugin activate site-rag-assistant`
5. Configure settings via Admin UI (or update the `sra_settings` option directly with WP-CLI).
6. Build index:
   - `wp sra index` or `wp sra index --post=123`

## Multisite/Multiple Sites
- Repeat installation for each site. The plugin indexes content per site and answers using only that site's data.
- Each site needs its own API key configured (can be the same key) and a separate index run.

## Cron on Hostinger
- WordPress uses its internal cron by default. To ensure reliable indexing:
  - In hPanel → Advanced → Cron Jobs, add a job (every 12 hours) that hits your site:
    - `wget -q -O - https://your-site.com/wp-cron.php?doing_wp_cron=1 >/dev/null 2>&1`

## Security Notes
- The REST endpoint is public but cannot leak unrelated data; responses are grounded in your indexed content.
- Restrict admin access; protect your API key.

## Troubleshooting
- If answers are empty: ensure API key is set, index has been built, and there is published content.
- If embeddings fail: check server outbound HTTPS connectivity and provider status.
- If REST calls fail: verify pretty permalinks and that `wp-json` routes are accessible.