<?php
/**
 * Metabox class.
 *
 * Editor metabox for per-post GEO settings: AI summary, keywords,
 * citation name, content type, access control, and GEO score display.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Metabox {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Register the metabox.
	 */
	public function register() {
		$settings = WPGEO_Settings::get_settings();
		if ( ! $settings['enable_content_analysis'] ) {
			return;
		}

		$post_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $post_types['attachment'] );

		foreach ( $post_types as $pt ) {
			add_meta_box(
				'wpgeo-metabox',
				__( 'Arvo GEO', 'arvo-geo' ),
				array( $this, 'render' ),
				$pt,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render the metabox.
	 *
	 * @param WP_Post $post Post object.
	 */
	public function render( $post ) {
		wp_nonce_field( 'wpgeo_save_metabox', 'wpgeo_metabox_nonce' );

		$score_data   = WPGEO_Content_Analysis::calculate_score( $post->ID );
		$score        = $score_data['total'];
		$color        = WPGEO_Content_Analysis::score_color( $score );
		$content_type = get_post_meta( $post->ID, '_wpgeo_content_type', true );
		$ai_summary   = get_post_meta( $post->ID, '_wpgeo_ai_summary', true );
		$keywords     = get_post_meta( $post->ID, '_wpgeo_keywords', true );
		$citation     = get_post_meta( $post->ID, '_wpgeo_citation_name', true );
		$exclude_llms = get_post_meta( $post->ID, '_wpgeo_exclude_llms', true );
		$faq          = get_post_meta( $post->ID, '_wpgeo_ai_faq', true );
		if ( ! is_array( $faq ) ) {
			$faq = array();
		}

		$types = array(
			''           => __( 'Auto-detect', 'arvo-geo' ),
			'article'    => __( 'Article', 'arvo-geo' ),
			'faq'        => __( 'FAQ', 'arvo-geo' ),
			'how-to'     => __( 'How-To', 'arvo-geo' ),
			'guide'      => __( 'Guide', 'arvo-geo' ),
			'tutorial'   => __( 'Tutorial', 'arvo-geo' ),
			'review'     => __( 'Review', 'arvo-geo' ),
			'comparison' => __( 'Comparison', 'arvo-geo' ),
			'case-study' => __( 'Case Study', 'arvo-geo' ),
			'opinion'    => __( 'Opinion', 'arvo-geo' ),
			'news'       => __( 'News', 'arvo-geo' ),
		);

		// Score circle SVG.
		$radius     = 30;
		$circumf    = 2 * M_PI * $radius;
		$dash       = ( $score / 100 ) * $circumf;
		$gap        = $circumf - $dash;
		?>
		<div id="wpgeo-metabox-content">
			<div style="text-align:center;margin-bottom:12px;">
				<?php // translators: %d is the numeric GEO score (0-100). ?>
				<svg width="80" height="80" viewBox="0 0 80 80" aria-label="<?php printf( esc_attr__( 'GEO Score: %d', 'arvo-geo' ), absint( $score ) ); ?>">
					<circle cx="40" cy="40" r="<?php echo esc_attr( $radius ); ?>" fill="none" stroke="#e0e0e0" stroke-width="6"/>
					<circle cx="40" cy="40" r="<?php echo esc_attr( $radius ); ?>" fill="none" stroke="<?php echo esc_attr( $color ); ?>" stroke-width="6"
						stroke-dasharray="<?php echo esc_attr( $dash . ' ' . $gap ); ?>"
						stroke-linecap="round" transform="rotate(-90 40 40)"/>
					<text x="40" y="45" text-anchor="middle" font-size="18" font-weight="700" fill="<?php echo esc_attr( $color ); ?>"><?php echo esc_html( $score ); ?></text>
				</svg>
				<div style="font-size:11px;color:#666;"><?php esc_html_e( 'GEO Score', 'arvo-geo' ); ?></div>
			</div>

			<?php // Criteria list. ?>
			<ul style="font-size:12px;margin:0 0 12px;">
				<?php
				$labels = array(
					'content_length' => __( 'Content length', 'arvo-geo' ),
					'headings'       => __( 'Heading structure', 'arvo-geo' ),
					'qa_format'      => __( 'Q&A format', 'arvo-geo' ),
					'lists'          => __( 'Structured lists', 'arvo-geo' ),
					'statistics'     => __( 'Data & statistics', 'arvo-geo' ),
					'sources'        => __( 'Sources & citations', 'arvo-geo' ),
					'ai_summary'     => __( 'AI summary', 'arvo-geo' ),
					'keywords'       => __( 'GEO keywords', 'arvo-geo' ),
					'citation'       => __( 'Citation name', 'arvo-geo' ),
					'quotable'       => __( 'Quotable content', 'arvo-geo' ),
					'freshness'      => __( 'Recent modification', 'arvo-geo' ),
				);
				foreach ( $score_data['criteria'] as $key => $c ) :
					$icon = 'good' === $c['status'] ? '&#10004;' : ( 'ok' === $c['status'] ? '&#9679;' : '&#10006;' );
					$ic   = 'good' === $c['status'] ? '#00a32a' : ( 'ok' === $c['status'] ? '#dba617' : '#d63638' );
				?>
				<li style="margin:2px 0;">
					<span style="color:<?php echo esc_attr( $ic ); ?>"><?php echo wp_kses( $icon, array() ); ?></span>
					<?php echo esc_html( isset( $labels[ $key ] ) ? $labels[ $key ] : $key ); ?>
					<span style="float:right;color:#999;"><?php echo esc_html( $c['score'] . '/' . $c['max'] ); ?></span>
				</li>
				<?php endforeach; ?>
			</ul>

			<div style="display:flex;gap:6px;flex-wrap:wrap;">
				<button type="button" id="wpgeo-analyze-btn" class="button button-small" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
					<?php esc_html_e( 'Re-analyze', 'arvo-geo' ); ?>
				</button>
				<button type="button" class="button button-small button-primary wpgeo-ai-generate-btn" data-post-id="<?php echo esc_attr( $post->ID ); ?>" data-type="all">
					<?php esc_html_e( 'Generate with AI', 'arvo-geo' ); ?>
				</button>
			</div>

			<hr style="margin:12px 0;">

			<p>
				<label for="wpgeo-content-type"><strong><?php esc_html_e( 'Content Type', 'arvo-geo' ); ?></strong></label><br>
				<select id="wpgeo-content-type" name="wpgeo_content_type" style="width:100%;">
					<?php foreach ( $types as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $content_type, $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p>
				<label for="wpgeo-ai-summary"><strong><?php esc_html_e( 'AI Summary', 'arvo-geo' ); ?></strong></label><br>
				<textarea id="wpgeo-ai-summary" name="wpgeo_ai_summary" rows="3" maxlength="200" style="width:100%;"><?php echo esc_textarea( $ai_summary ); ?></textarea>
				<span style="font-size:11px;color:#999;"><?php esc_html_e( 'Max 200 characters', 'arvo-geo' ); ?></span>
			</p>

			<p>
				<label for="wpgeo-keywords"><strong><?php esc_html_e( 'GEO Keywords', 'arvo-geo' ); ?></strong></label><br>
				<input type="text" id="wpgeo-keywords" name="wpgeo_keywords" value="<?php echo esc_attr( $keywords ); ?>" style="width:100%;">
			</p>

			<p>
				<label for="wpgeo-citation"><strong><?php esc_html_e( 'Citation Name', 'arvo-geo' ); ?></strong></label><br>
				<input type="text" id="wpgeo-citation" name="wpgeo_citation_name" value="<?php echo esc_attr( $citation ); ?>" style="width:100%;">
				<span style="font-size:11px;color:#999;"><?php esc_html_e( 'How AI should cite this content', 'arvo-geo' ); ?></span>
			</p>

			<div id="wpgeo-faq-section">
				<label><strong><?php esc_html_e( 'FAQ', 'arvo-geo' ); ?></strong></label>
				<div id="wpgeo-faq-list">
					<?php foreach ( $faq as $i => $item ) : ?>
					<div class="wpgeo-faq-item" style="background:#f9f9f9;border:1px solid #e5e7eb;border-radius:6px;padding:8px;margin:6px 0;">
						<input type="text" name="wpgeo_faq[<?php echo esc_attr( $i ); ?>][question]" value="<?php echo esc_attr( $item['question'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Question', 'arvo-geo' ); ?>" style="width:100%;margin-bottom:4px;font-weight:600;">
						<textarea name="wpgeo_faq[<?php echo esc_attr( $i ); ?>][answer]" rows="2" placeholder="<?php esc_attr_e( 'Answer', 'arvo-geo' ); ?>" style="width:100%;"><?php echo esc_textarea( $item['answer'] ?? '' ); ?></textarea>
						<button type="button" class="wpgeo-faq-remove" style="color:#d63638;border:none;background:none;cursor:pointer;font-size:11px;padding:2px 0;"><?php esc_html_e( 'Remove', 'arvo-geo' ); ?></button>
					</div>
					<?php endforeach; ?>
				</div>
				<button type="button" id="wpgeo-faq-add" class="button button-small" style="margin-top:4px;">
					+ <?php esc_html_e( 'Add FAQ', 'arvo-geo' ); ?>
				</button>
			</div>

			<p>
				<label>
					<input type="checkbox" name="wpgeo_exclude_llms" value="1" <?php checked( $exclude_llms, '1' ); ?>>
					<?php esc_html_e( 'Exclude from llms.txt', 'arvo-geo' ); ?>
				</label>
			</p>

			<hr style="margin:12px 0;">

			<?php $ai_access = get_post_meta( $post->ID, '_wpgeo_ai_access', true ); ?>
			<p>
				<label for="wpgeo-ai-access"><strong><?php esc_html_e( 'AI Access', 'arvo-geo' ); ?></strong></label><br>
				<select id="wpgeo-ai-access" name="wpgeo_ai_access" style="width:100%;">
					<option value="default" <?php selected( $ai_access, 'default' ); ?>><?php esc_html_e( 'Default (use site rules)', 'arvo-geo' ); ?></option>
					<option value="allow" <?php selected( $ai_access, 'allow' ); ?>><?php esc_html_e( 'Allow All', 'arvo-geo' ); ?></option>
					<option value="block_training" <?php selected( $ai_access, 'block_training' ); ?>><?php esc_html_e( 'Block Training Only', 'arvo-geo' ); ?></option>
					<option value="block_search" <?php selected( $ai_access, 'block_search' ); ?>><?php esc_html_e( 'Block Search Only', 'arvo-geo' ); ?></option>
					<option value="block" <?php selected( $ai_access, 'block' ); ?>><?php esc_html_e( 'Block All', 'arvo-geo' ); ?></option>
				</select>
				<span class="description" style="display:block;margin-top:4px;font-size:11px;">
					<?php esc_html_e( 'Training = model training crawlers. Search = AI search engine crawlers.', 'arvo-geo' ); ?>
				</span>
			</p>
		</div>
		<?php
	}

	/**
	 * Save metabox data on post save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['wpgeo_metabox_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpgeo_metabox_nonce'] ) ), 'wpgeo_save_metabox' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'wpgeo_content_type'  => '_wpgeo_content_type',
			'wpgeo_ai_summary'    => '_wpgeo_ai_summary',
			'wpgeo_keywords'      => '_wpgeo_keywords',
			'wpgeo_citation_name' => '_wpgeo_citation_name',
		);

		foreach ( $fields as $input => $meta_key ) {
			if ( isset( $_POST[ $input ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $input ] ) );
				if ( '_wpgeo_ai_summary' === $meta_key ) {
					$value = sanitize_textarea_field( wp_unslash( $_POST[ $input ] ) );
					$value = mb_substr( $value, 0, 200 );
				}
				update_post_meta( $post_id, $meta_key, $value );
			}
		}

		// FAQ.
		if ( isset( $_POST['wpgeo_faq'] ) && is_array( $_POST['wpgeo_faq'] ) ) {
			$clean_faq = array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per-field below.
			foreach ( wp_unslash( $_POST['wpgeo_faq'] ) as $item ) {
				$q = sanitize_text_field( $item['question'] ?? '' );
				$a = sanitize_textarea_field( $item['answer'] ?? '' );
				if ( '' !== $q && '' !== $a ) {
					$clean_faq[] = array( 'question' => $q, 'answer' => $a );
				}
			}
			update_post_meta( $post_id, '_wpgeo_ai_faq', $clean_faq );
		} else {
			update_post_meta( $post_id, '_wpgeo_ai_faq', array() );
		}

		// Checkboxes.
		$exclude = isset( $_POST['wpgeo_exclude_llms'] ) ? '1' : '0';
		update_post_meta( $post_id, '_wpgeo_exclude_llms', $exclude );

		// Access control fields.
		if ( isset( $_POST['wpgeo_ai_access'] ) ) {
			update_post_meta( $post_id, '_wpgeo_ai_access', sanitize_text_field( wp_unslash( $_POST['wpgeo_ai_access'] ) ) );
		}
		if ( isset( $_POST['wpgeo_block_scope'] ) && is_array( $_POST['wpgeo_block_scope'] ) ) {
			update_post_meta( $post_id, '_wpgeo_block_scope', array_map( 'sanitize_text_field', wp_unslash( $_POST['wpgeo_block_scope'] ) ) );
		} else {
			update_post_meta( $post_id, '_wpgeo_block_scope', array() );
		}
		if ( isset( $_POST['wpgeo_block_reason'] ) ) {
			update_post_meta( $post_id, '_wpgeo_block_reason', sanitize_text_field( wp_unslash( $_POST['wpgeo_block_reason'] ) ) );
		}

		// Persist calculated GEO score for dashboard queries.
		$score_data = WPGEO_Content_Analysis::calculate_score( $post_id );
		update_post_meta( $post_id, '_wpgeo_geo_score', $score_data['total'] );
	}
}

new WPGEO_Metabox();
