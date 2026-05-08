<?php
/**
 * AI Content Generator class.
 *
 * Uses OpenRouter API to generate AI-optimized content:
 * summaries, FAQ, keywords for post meta and schema.
 * Includes rate limiting with exponential backoff.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_AI_Generator {

	/**
	 * OpenRouter API endpoint.
	 */
	const API_URL = 'https://openrouter.ai/api/v1/chat/completions';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_wpgeo_ai_generate', array( $this, 'ajax_generate' ) );
		add_action( 'wp_ajax_wpgeo_ai_bulk_generate_next', array( $this, 'ajax_bulk_generate_next' ) );
		add_action( 'wp_ajax_wpgeo_ai_bulk_stats', array( $this, 'ajax_bulk_stats' ) );
		add_action( 'save_post', array( $this, 'on_post_save' ), 99, 2 );
	}

	/**
	 * Check if AI generation is available (API key configured).
	 *
	 * @return bool
	 */
	public static function is_available() {
		return ! empty( self::get_api_key() );
	}

	/**
	 * Get the site language name from WordPress locale.
	 *
	 * @return string Language name (e.g. "Italian", "German", "English").
	 */
	private static function get_site_language() {
		$locale = get_locale();
		$map    = array(
			'it' => 'Italian', 'de' => 'German', 'fr' => 'French', 'es' => 'Spanish',
			'pt' => 'Portuguese', 'nl' => 'Dutch', 'pl' => 'Polish', 'sv' => 'Swedish',
			'da' => 'Danish', 'nb' => 'Norwegian', 'fi' => 'Finnish', 'ro' => 'Romanian',
			'cs' => 'Czech', 'hu' => 'Hungarian', 'el' => 'Greek', 'tr' => 'Turkish',
			'ru' => 'Russian', 'ja' => 'Japanese', 'zh' => 'Chinese', 'ko' => 'Korean',
			'ar' => 'Arabic', 'he' => 'Hebrew', 'hi' => 'Hindi', 'th' => 'Thai',
		);
		$lang_code = substr( $locale, 0, 2 );
		if ( isset( $map[ $lang_code ] ) ) {
			return $map[ $lang_code ];
		}
		// Fallback: use WordPress's own locale name so the AI model can interpret it.
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		$translations = wp_get_available_translations();
		if ( isset( $translations[ $locale ]['english_name'] ) ) {
			return $translations[ $locale ]['english_name'];
		}
		return 'en_US' === $locale ? 'English' : $locale;
	}

	/**
	 * Get decrypted API key.
	 *
	 * @return string
	 */
	public static function get_api_key() {
		$encrypted = get_option( 'wpgeo_openrouter_key_enc', '' );
		if ( empty( $encrypted ) ) {
			// Fallback: check plain text in settings (migration).
			$settings = WPGEO_Settings::get_settings();
			return $settings['openrouter_api_key'] ?? '';
		}
		return self::decrypt_key( $encrypted );
	}

	/**
	 * Save API key encrypted.
	 *
	 * @param string $key Plain text API key.
	 */
	public static function save_api_key( $key ) {
		if ( empty( $key ) ) {
			delete_option( 'wpgeo_openrouter_key_enc' );
			return;
		}
		$encrypted = self::encrypt_key( $key );
		update_option( 'wpgeo_openrouter_key_enc', $encrypted );
	}

	/**
	 * Encrypt a string using WordPress auth keys.
	 *
	 * @param string $data Plain text.
	 * @return string Encrypted (base64).
	 */
	private static function encrypt_key( $data ) {
		$key    = hash( 'sha256', LOGGED_IN_KEY . LOGGED_IN_SALT, true );
		$iv     = openssl_random_pseudo_bytes( 16 );
		$cipher = openssl_encrypt( $data, 'aes-256-cbc', $key, 0, $iv );
		// Prepend IV to ciphertext so it can be extracted on decrypt.
		return base64_encode( $iv . base64_decode( $cipher ) );
	}

	/**
	 * Decrypt a string using WordPress auth keys.
	 * Supports both new format (random IV prepended) and legacy (static IV).
	 *
	 * @param string $data Encrypted (base64).
	 * @return string Plain text.
	 */
	private static function decrypt_key( $data ) {
		$key    = hash( 'sha256', LOGGED_IN_KEY . LOGGED_IN_SALT, true );
		$raw    = base64_decode( $data );
		if ( false === $raw || strlen( $raw ) < 17 ) {
			return '';
		}

		// New format: first 16 bytes are the random IV.
		$iv     = substr( $raw, 0, 16 );
		$cipher = base64_encode( substr( $raw, 16 ) );
		$plain  = openssl_decrypt( $cipher, 'aes-256-cbc', $key, 0, $iv );

		// Fallback: try legacy static IV for existing keys.
		if ( false === $plain ) {
			$legacy_iv = substr( hash( 'sha256', AUTH_KEY, true ), 0, 16 );
			$plain     = openssl_decrypt( $raw, 'aes-256-cbc', $key, 0, $legacy_iv );
			// Re-encrypt with random IV if legacy decrypt worked.
			if ( false !== $plain && '' !== $plain ) {
				update_option( 'wpgeo_openrouter_key_enc', self::encrypt_key( $plain ) );
			}
		}

		return false === $plain ? '' : $plain;
	}

	/**
	 * Get the configured model.
	 *
	 * @return string
	 */
	private function get_model() {
		$settings = WPGEO_Settings::get_settings();
		return ! empty( $settings['ai_generation_model'] )
			? $settings['ai_generation_model']
			: 'openai/gpt-oss-20b:free';
	}

	/**
	 * Auto-generate on post save (if enabled).
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function on_post_save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();
		if ( empty( $settings['ai_auto_generate'] ) || ! self::is_available() ) {
			return;
		}

		// Only generate if fields are empty.
		if ( ! empty( $settings['ai_generate_summary'] ) && empty( get_post_meta( $post_id, '_wpgeo_ai_summary', true ) ) ) {
			$this->generate_summary( $post_id );
		}
		if ( ! empty( $settings['ai_generate_faq'] ) && empty( get_post_meta( $post_id, '_wpgeo_ai_faq', true ) ) ) {
			$this->generate_faq( $post_id );
		}
		if ( ! empty( $settings['ai_generate_keywords'] ) && empty( get_post_meta( $post_id, '_wpgeo_keywords', true ) ) ) {
			$this->generate_keywords( $post_id );
		}
	}

	/**
	 * Generate AI summary for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string|WP_Error Summary text or error.
	 */
	public function generate_summary( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'no_post', 'Post not found' );
		}

		$content = wp_strip_all_tags( $post->post_content );
		$content = mb_substr( $content, 0, 2000 );

		$lang   = self::get_site_language();
		$prompt = "Analyze this blog post and write a concise 1-2 sentence summary (max 200 characters) optimized for AI search engines. Focus on the main topic and key takeaway. Do not include the title. Only return the summary text, nothing else. IMPORTANT: Write your response in " . $lang . ".\n\nTitle: " . $post->post_title . "\nContent: " . $content;

		$result = $this->call_openrouter_with_retry( $prompt, 100 );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$summary = trim( $result );
		$summary = mb_substr( $summary, 0, 300 );
		// Remove quotes if the model wraps in them.
		$summary = trim( $summary, '"\'`' );

		update_post_meta( $post_id, '_wpgeo_ai_summary', sanitize_text_field( $summary ) );
		$this->log_generation( $post_id, 'summary', true );

		return $summary;
	}

	/**
	 * Generate FAQ from post content.
	 *
	 * @param int $post_id Post ID.
	 * @return array|WP_Error FAQ array or error.
	 */
	public function generate_faq( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'no_post', 'Post not found' );
		}

		$content = wp_strip_all_tags( $post->post_content );
		$content = mb_substr( $content, 0, 3000 );

		$lang   = self::get_site_language();
		$prompt = "You are an SEO expert optimizing content for AI search engines (ChatGPT, Perplexity, Gemini). Generate 3-5 FAQ that a real user would ask an AI assistant about this topic. The questions should be natural, conversational queries that AI search users would type — NOT generic questions extracted from the text. Each answer must be 3-4 sentences, informative, factual, and directly quotable by an AI engine. IMPORTANT: Write ALL questions and answers in " . $lang . ". Return ONLY a valid JSON array: [{\"question\": \"...\", \"answer\": \"...\"}]\nNo markdown, no explanation, just the JSON.\n\nTitle: " . $post->post_title . "\nContent: " . $content;

		$result = $this->call_openrouter_with_retry( $prompt, 1000 );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// Parse JSON from response.
		$result = trim( $result );
		// Remove markdown code block if present.
		$result = preg_replace( '/^```(?:json)?\s*/i', '', $result );
		$result = preg_replace( '/\s*```$/', '', $result );

		$faq = json_decode( $result, true );
		if ( ! is_array( $faq ) || empty( $faq ) ) {
			$this->log_generation( $post_id, 'faq', false, 'Invalid JSON response' );
			return new WP_Error( 'parse_error', 'Could not parse FAQ response' );
		}

		// Sanitize.
		$clean_faq = array();
		foreach ( $faq as $item ) {
			if ( ! empty( $item['question'] ) && ! empty( $item['answer'] ) ) {
				$clean_faq[] = array(
					'question' => sanitize_text_field( $item['question'] ),
					'answer'   => sanitize_textarea_field( $item['answer'] ),
				);
			}
		}

		if ( empty( $clean_faq ) ) {
			return new WP_Error( 'empty_faq', 'No valid FAQ items generated' );
		}

		update_post_meta( $post_id, '_wpgeo_ai_faq', $clean_faq );
		$this->log_generation( $post_id, 'faq', true );

		return $clean_faq;
	}

	/**
	 * Generate keywords from post content.
	 *
	 * @param int $post_id Post ID.
	 * @return string|WP_Error Comma-separated keywords or error.
	 */
	public function generate_keywords( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'no_post', 'Post not found' );
		}

		$content = wp_strip_all_tags( $post->post_content );
		$content = mb_substr( $content, 0, 2000 );

		$lang   = self::get_site_language();
		$prompt = "Extract 5-8 topic keywords from this content. Return ONLY a comma-separated list. Focus on specific topics, not generic words. No explanation, just the keywords. IMPORTANT: Write keywords in " . $lang . ".\n\nTitle: " . $post->post_title . "\nContent: " . $content;

		$result = $this->call_openrouter_with_retry( $prompt, 100 );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$keywords = trim( $result );
		$keywords = trim( $keywords, '"\'`' );

		update_post_meta( $post_id, '_wpgeo_keywords', sanitize_text_field( $keywords ) );
		$this->log_generation( $post_id, 'keywords', true );

		return $keywords;
	}

	/**
	 * Generate citation name from post content.
	 *
	 * @param int $post_id Post ID.
	 * @return string|WP_Error Citation name or error.
	 */
	public function generate_citation( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'no_post', 'Post not found' );
		}

		$site_name = get_bloginfo( 'name' );
		$lang      = self::get_site_language();
		$prompt    = "Generate a short citation name (max 60 chars) for referencing this content in AI responses. Format: \"Author/Site — Topic\". Use the site name \"" . $site_name . "\". IMPORTANT: Write in " . $lang . ".\n\nTitle: " . $post->post_title . "\nReturn ONLY the citation name, nothing else.";

		$result = $this->call_openrouter_with_retry( $prompt, 80 );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$citation = trim( $result );
		$citation = trim( $citation, '"\'`' );
		$citation = mb_substr( $citation, 0, 60 );

		update_post_meta( $post_id, '_wpgeo_citation_name', sanitize_text_field( $citation ) );
		$this->log_generation( $post_id, 'citation', true );

		return $citation;
	}

	/**
	 * AJAX: Generate content for a single post (from metabox).
	 */
	public function ajax_generate() {
		check_ajax_referer( 'wpgeo_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}
		if ( ! self::is_available() ) {
			wp_send_json_error( 'OpenRouter API key not configured.' );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$type    = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'all';

		if ( ! $post_id ) {
			wp_send_json_error( 'Invalid post ID.' );
		}

		$results = array();

		if ( 'summary' === $type || 'all' === $type ) {
			$r = $this->generate_summary( $post_id );
			$results['summary'] = is_wp_error( $r ) ? array( 'error' => $r->get_error_message() ) : array( 'value' => $r );
		}
		if ( 'faq' === $type || 'all' === $type ) {
			$r = $this->generate_faq( $post_id );
			$results['faq'] = is_wp_error( $r ) ? array( 'error' => $r->get_error_message() ) : array( 'value' => $r );
		}
		if ( 'keywords' === $type || 'all' === $type ) {
			$r = $this->generate_keywords( $post_id );
			$results['keywords'] = is_wp_error( $r ) ? array( 'error' => $r->get_error_message() ) : array( 'value' => $r );
		}
		if ( 'citation' === $type || 'all' === $type ) {
			$r = $this->generate_citation( $post_id );
			$results['citation'] = is_wp_error( $r ) ? array( 'error' => $r->get_error_message() ) : array( 'value' => $r );
		}

		wp_send_json_success( $results );
	}

	/**
	 * AJAX: Process next post in bulk generation queue.
	 * Called repeatedly from JS with post_id parameter.
	 */
	public function ajax_bulk_generate_next() {
		check_ajax_referer( 'wpgeo_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}
		if ( ! self::is_available() ) {
			wp_send_json_error( 'OpenRouter API key not configured.' );
		}

		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$types    = isset( $_POST['types'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['types'] ) ) : array( 'summary', 'faq', 'keywords' );

		if ( ! $post_id ) {
			wp_send_json_error( 'Invalid post ID.' );
		}

		$results = array();

		if ( in_array( 'summary', $types, true ) ) {
			$r = $this->generate_summary( $post_id );
			$results['summary'] = is_wp_error( $r ) ? $r->get_error_message() : 'OK';
		}
		if ( in_array( 'faq', $types, true ) ) {
			$r = $this->generate_faq( $post_id );
			$results['faq'] = is_wp_error( $r ) ? $r->get_error_message() : 'OK';
		}
		if ( in_array( 'keywords', $types, true ) ) {
			$r = $this->generate_keywords( $post_id );
			$results['keywords'] = is_wp_error( $r ) ? $r->get_error_message() : 'OK';
		}

		wp_send_json_success( array(
			'post_id' => $post_id,
			'title'   => get_the_title( $post_id ),
			'results' => $results,
		) );
	}

	/**
	 * AJAX: Get bulk generation stats.
	 */
	public function ajax_bulk_stats() {
		check_ajax_referer( 'wpgeo_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$post_type   = isset( $_POST['post_type'] ) ? sanitize_text_field( wp_unslash( $_POST['post_type'] ) ) : 'post';
		$only_empty  = ! empty( $_POST['only_empty'] );

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM %i WHERE post_type = %s AND post_status = %s',
			$wpdb->posts,
			$post_type,
			'publish'
		) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$with_summary = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(DISTINCT p.ID) FROM %i p
			INNER JOIN %i pm ON p.ID = pm.post_id AND pm.meta_key = %s
			WHERE p.post_type = %s AND p.post_status = %s AND pm.meta_value != %s',
			$wpdb->posts,
			$wpdb->postmeta,
			'_wpgeo_ai_summary',
			$post_type,
			'publish',
			''
		) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$with_faq = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(DISTINCT p.ID) FROM %i p
			INNER JOIN %i pm ON p.ID = pm.post_id AND pm.meta_key = %s
			WHERE p.post_type = %s AND p.post_status = %s AND pm.meta_value != %s',
			$wpdb->posts,
			$wpdb->postmeta,
			'_wpgeo_ai_faq',
			$post_type,
			'publish',
			''
		) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$with_keywords = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(DISTINCT p.ID) FROM %i p
			INNER JOIN %i pm ON p.ID = pm.post_id AND pm.meta_key = %s
			WHERE p.post_type = %s AND p.post_status = %s AND pm.meta_value != %s',
			$wpdb->posts,
			$wpdb->postmeta,
			'_wpgeo_keywords',
			$post_type,
			'publish',
			''
		) );

		// Get IDs of posts needing generation.
		if ( $only_empty ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$post_ids = $wpdb->get_col( $wpdb->prepare(
				'SELECT p.ID FROM %i p WHERE p.post_type = %s AND p.post_status = %s
				AND p.ID NOT IN (
					SELECT DISTINCT post_id FROM %i
					WHERE meta_key = %s AND meta_value != %s
				)
				ORDER BY p.ID ASC LIMIT 500',
				$wpdb->posts,
				$post_type,
				'publish',
				$wpdb->postmeta,
				'_wpgeo_ai_summary',
				''
			) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$post_ids = $wpdb->get_col( $wpdb->prepare(
				'SELECT p.ID FROM %i p WHERE p.post_type = %s AND p.post_status = %s
				ORDER BY p.ID ASC LIMIT 500',
				$wpdb->posts,
				$post_type,
				'publish'
			) );
		}

		wp_send_json_success( array(
			'total'         => $total,
			'with_summary'  => $with_summary,
			'with_faq'      => $with_faq,
			'with_keywords' => $with_keywords,
			'without'       => $total - $with_summary,
			'post_ids'      => array_map( 'intval', $post_ids ),
		) );
	}

	/**
	 * Call OpenRouter API with retry and exponential backoff.
	 *
	 * @param string $prompt     The prompt.
	 * @param int    $max_tokens Max tokens for response.
	 * @return string|WP_Error Response text or error.
	 */
	private function call_openrouter_with_retry( $prompt, $max_tokens = 500 ) {
		$settings    = WPGEO_Settings::get_settings();
		$max_retries = isset( $settings['ai_max_retries'] ) ? (int) $settings['ai_max_retries'] : 3;
		$delay       = isset( $settings['ai_api_delay'] ) ? (int) $settings['ai_api_delay'] : 2;

		for ( $attempt = 0; $attempt < $max_retries; $attempt++ ) {
			if ( $attempt > 0 ) {
				sleep( $delay );
			}

			$result = $this->call_openrouter( $prompt, $max_tokens );

			if ( is_wp_error( $result ) ) {
				$code = $result->get_error_data();
				if ( 429 === $code || ( is_int( $code ) && $code >= 500 ) ) {
					$delay = min( 60, $delay * 2 ); // Exponential backoff.
					continue;
				}
				return $result; // Non-retryable error.
			}

			return $result;
		}

		return new WP_Error( 'max_retries', 'Max retries exceeded. Rate limit or server error.' );
	}

	/**
	 * Call OpenRouter API.
	 *
	 * @param string $prompt     The prompt.
	 * @param int    $max_tokens Max tokens.
	 * @return string|WP_Error Response text or error.
	 */
	private function call_openrouter( $prompt, $max_tokens = 500 ) {
		$api_key = self::get_api_key();

		if ( empty( $api_key ) ) {
			return new WP_Error( 'no_key', 'OpenRouter API key not configured.' );
		}

		$lang     = self::get_site_language();
		$sys_msg  = 'You are an AI SEO assistant for a WordPress website. You MUST write ALL your responses in ' . $lang . '. Never respond in English unless the site language is English.';

		$response = wp_remote_post( self::API_URL, array(
			'timeout' => 30,
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json',
				'HTTP-Referer'  => home_url(),
				'X-Title'       => 'Arvo GEO WordPress Plugin',
			),
			'body' => wp_json_encode( array(
				'model'      => $this->get_model(),
				'messages'   => array(
					array( 'role' => 'system', 'content' => $sys_msg ),
					array( 'role' => 'user', 'content' => $prompt ),
				),
				'max_tokens'  => $max_tokens,
				'temperature' => 0.3,
			) ),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 429 === $code ) {
			return new WP_Error( 'rate_limit', 'Rate limit hit. Retrying...', 429 );
		}
		if ( $code >= 500 ) {
			return new WP_Error( 'server_error', 'OpenRouter server error.', $code );
		}
		if ( $code >= 400 ) {
			$msg = $body['error']['message'] ?? 'API error';
			return new WP_Error( 'api_error', $msg, $code );
		}

		if ( empty( $body['choices'][0]['message']['content'] ) ) {
			return new WP_Error( 'empty_response', 'Empty response from API.' );
		}

		// Track daily usage.
		$today = gmdate( 'Y-m-d' );
		$usage = get_transient( 'wpgeo_ai_usage_' . $today ) ?: 0;
		set_transient( 'wpgeo_ai_usage_' . $today, $usage + 1, DAY_IN_SECONDS );

		return $body['choices'][0]['message']['content'];
	}

	/**
	 * Log a generation event.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $type    Generation type (summary, faq, keywords).
	 * @param bool   $success Whether it succeeded.
	 * @param string $error   Error message if failed.
	 */
	private function log_generation( $post_id, $type, $success, $error = '' ) {
		$log = get_option( 'wpgeo_ai_generation_log', array() );
		array_unshift( $log, array(
			'post_id'   => $post_id,
			'title'     => get_the_title( $post_id ),
			'type'      => $type,
			'success'   => $success,
			'error'     => $error,
			'timestamp' => current_time( 'mysql' ),
		) );
		// Keep last 50 entries.
		$log = array_slice( $log, 0, 50 );
		update_option( 'wpgeo_ai_generation_log', $log );
	}

	/**
	 * Get available models for the settings dropdown.
	 *
	 * @return array
	 */
	public static function get_available_models() {
		return array(
			'openai/gpt-oss-20b:free'                    => 'GPT-OSS 20B — OpenAI (Free, recommended)',
			'google/gemma-4-26b-a4b-it:free'             => 'Gemma 4 26B — Google (Free)',
			'nvidia/nemotron-nano-9b-v2:free'             => 'Nemotron Nano 9B — NVIDIA (Free)',
			'meta-llama/llama-3.3-70b-instruct:free'     => 'Llama 3.3 70B — Meta (Free)',
			'openai/gpt-oss-120b:free'                    => 'GPT-OSS 120B — OpenAI (Free, slower)',
			'qwen/qwen3-next-80b-a3b-instruct:free'      => 'Qwen3 Next 80B — Qwen (Free)',
		);
	}
}

new WPGEO_AI_Generator();
