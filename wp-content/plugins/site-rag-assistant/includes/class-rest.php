<?php
if (!defined('ABSPATH')) { exit; }

class SRA_REST {
    public static function register_routes() {
        register_rest_route('sra/v1', '/ask', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_ask'],
            'permission_callback' => '__return_true',
            'args' => [
                'query' => [ 'required' => true, 'type' => 'string' ],
            ],
        ]);

        // Preflight handler to satisfy browser CORS checks
        register_rest_route('sra/v1', '/ask', [
            'methods' => 'OPTIONS',
            'callback' => function() {
                return new WP_REST_Response(null, 204);
            },
            'permission_callback' => '__return_true',
        ]);

        // Ensure CORS headers are sent for our namespace
        add_filter('rest_pre_serve_request', [__CLASS__, 'cors_headers'], 0, 4);
        add_action('rest_send_cors_headers', [__CLASS__, 'send_cors_headers'], 0, 1);
    }

    public static function handle_ask(WP_REST_Request $request) {
        $query = sanitize_text_field($request->get_param('query'));
        if (!$query) {
            return new WP_Error('sra_bad_request', __('Query is required', 'site-rag-assistant'), ['status' => 400]);
        }
        $provider = sra_get_option('provider', 'openai');
        $api_key = sra_get_option('api_key', '');
        $chat_model = sra_get_option('chat_model', 'gpt-4o-mini');
        if (empty($api_key)) {
            return new WP_Error('sra_missing_api_key', __('API key not configured', 'site-rag-assistant'), ['status' => 400]);
        }

        // Retrieve candidates via fulltext, then rerank via vector similarity
        $candidates = SRA_DB::candidate_chunks_by_fulltext($query, 200);
        $query_embed = SRA_Embeddings::embed_texts([$query]);
        $query_vec = is_array($query_embed) && isset($query_embed[0]) ? $query_embed[0] : [];
        $scored = [];
        foreach ($candidates as $row) {
            $vec = sra_parse_embedding($row->embedding);
            $score = !empty($query_vec) && !empty($vec) ? sra_cosine_similarity($query_vec, $vec) : 0.0;
            $scored[] = [
                'row' => $row,
                'score' => $score,
            ];
        }
        usort($scored, function($a, $b){ return $a['score'] < $b['score'] ? 1 : -1; });
        $topk = array_slice($scored, 0, 8);
        $context_blocks = [];
        foreach ($topk as $item) {
            $row = $item['row'];
            $context_blocks[] = ($row->title ? $row->title . "\n" : '') . $row->content . "\nSource: " . $row->url;
        }
        $context_text = implode("\n\n---\n\n", $context_blocks);

        $system_prompt = "You are a helpful assistant for this website. Answer strictly and only using the provided CONTEXT. If the answer is not in the CONTEXT, reply with: 'I couldn't find that on this site.' Do not invent information. Keep answers concise and cite sources inline with (Source).";
        $user_prompt = "Question: " . $query . "\n\nCONTEXT:\n" . $context_text;

        $resp = self::chat($provider, $api_key, $chat_model, $system_prompt, $user_prompt);
        if (is_wp_error($resp)) {
            return $resp;
        }
        return [
            'answer' => $resp['answer'],
            'sources' => array_values(array_unique(array_map(function($item){ return $item['row']->url; }, $topk))),
            'used' => count($topk),
        ];
    }

    private static function chat($provider, $api_key, $model, $system, $user) {
        if ($provider === 'openrouter') {
            $url = 'https://openrouter.ai/api/v1/chat/completions';
        } else {
            $url = 'https://api.openai.com/v1/chat/completions';
        }
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
        ];
        $body = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature' => 0.2,
        ];
        $response = wp_remote_post($url, [
            'headers' => $headers,
            'body' => wp_json_encode($body),
            'timeout' => 60,
        ]);
        if (is_wp_error($response)) {
            return $response;
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $answer = '';
        if (isset($data['choices'][0]['message']['content'])) {
            $answer = trim($data['choices'][0]['message']['content']);
        }
        return ['answer' => $answer];
    }

    public static function cors_headers($served, $result, $request, $server) {
        if (!($request instanceof WP_REST_Request)) {
            return $served;
        }
        $route = $request->get_route();
        // Only apply to this plugin's namespace
        if (strpos($route, '/sra/v1') === false) {
            return $served;
        }
        $origin = function_exists('get_http_origin') ? get_http_origin() : (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '');
        if ($origin) {
            header('Access-Control-Allow-Origin: ' . esc_url_raw($origin));
            header('Vary: Origin');
        } else {
            header('Access-Control-Allow-Origin: *');
        }
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-WP-Nonce');
        header('Access-Control-Max-Age: 600');
        if ($request->get_method() === 'OPTIONS') {
            status_header(204);
            return true;
        }
        return $served;
    }

    public static function send_cors_headers($request) {
        if (!($request instanceof WP_REST_Request)) {
            return;
        }
        $route = $request->get_route();
        if (strpos($route, '/sra/v1') === false) {
            return;
        }
        $origin = function_exists('get_http_origin') ? get_http_origin() : (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '');
        if ($origin) {
            header('Access-Control-Allow-Origin: ' . esc_url_raw($origin));
            header('Vary: Origin');
        } else {
            header('Access-Control-Allow-Origin: *');
        }
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-WP-Nonce');
        header('Access-Control-Max-Age: 600');
    }
}

