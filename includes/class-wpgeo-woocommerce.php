<?php
/**
 * WooCommerce Integration class.
 *
 * Product-specific schema, AI shopping signal meta tags,
 * product crawler interest tracking. Only loads when WooCommerce is active.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_WooCommerce {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Only load when WooCommerce is active.
		add_action( 'plugins_loaded', array( $this, 'maybe_init' ) );
	}

	/**
	 * Initialize if WooCommerce is active.
	 */
	public function maybe_init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_action( 'wp_head', array( $this, 'output_product_schema' ), 99 );
		add_action( 'wp_head', array( $this, 'output_shopping_meta_tags' ), 99 );
		add_action( 'save_post_product', array( $this, 'generate_product_summary' ), 20, 2 );
		add_filter( 'wpgeo_llms_txt_sections', array( $this, 'add_products_section' ) );
	}

	/**
	 * Output Product schema JSON-LD for WooCommerce products.
	 * Only if no other plugin generates Product schema.
	 */
	public function output_product_schema() {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();
		if ( ! $settings['enable_schema'] ) {
			return;
		}

		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			return;
		}

		// Skip if any SEO plugin is active (they generate their own Product schema).
		$seo = WPGEO_Settings::detect_seo_plugin();
		if ( false !== $seo ) {
			return;
		}

		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'name'        => $product->get_name(),
			'description' => wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ),
			'url'         => get_permalink( $product->get_id() ),
		);

		// Image.
		$image = wp_get_attachment_url( $product->get_image_id() );
		if ( $image ) {
			$schema['image'] = $image;
		}

		// SKU.
		if ( $product->get_sku() ) {
			$schema['sku'] = $product->get_sku();
		}

		// Brand.
		$brand_terms = get_the_terms( $product->get_id(), 'product_brand' );
		if ( ! $brand_terms || is_wp_error( $brand_terms ) ) {
			$brand_terms = get_the_terms( $product->get_id(), 'pa_brand' );
		}
		if ( $brand_terms && ! is_wp_error( $brand_terms ) ) {
			$schema['brand'] = array(
				'@type' => 'Brand',
				'name'  => $brand_terms[0]->name,
			);
		}

		// Offers.
		$schema['offers'] = array(
			'@type'         => 'Offer',
			'price'         => $product->get_price(),
			'priceCurrency' => get_woocommerce_currency(),
			'availability'  => $product->is_in_stock()
				? 'https://schema.org/InStock'
				: 'https://schema.org/OutOfStock',
			'url'           => get_permalink( $product->get_id() ),
		);

		// Ratings.
		if ( $product->get_review_count() > 0 ) {
			$schema['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $product->get_average_rating(),
				'reviewCount' => $product->get_review_count(),
			);
		}

		echo "\n<!-- Arvo GEO - Product Schema -->\n";
		echo '<script type="application/ld+json">';
		echo wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		echo "</script>\n";
	}

	/**
	 * Output AI shopping signal meta tags for products.
	 */
	public function output_shopping_meta_tags() {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();
		if ( ! $settings['enable_meta_tags'] ) {
			return;
		}

		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			return;
		}

		echo '<meta name="ai-product-price" content="' . esc_attr( $product->get_price() . ' ' . get_woocommerce_currency() ) . '">' . "\n";

		$stock = $product->is_in_stock() ? 'in_stock' : 'out_of_stock';
		echo '<meta name="ai-product-availability" content="' . esc_attr( $stock ) . '">' . "\n";

		$cats = get_the_terms( $product->get_id(), 'product_cat' );
		if ( $cats && ! is_wp_error( $cats ) ) {
			$cat_names = array();
			foreach ( $cats as $cat ) {
				$cat_names[] = $cat->name;
			}
			echo '<meta name="ai-product-category" content="' . esc_attr( implode( ' > ', $cat_names ) ) . '">' . "\n";
		}
	}

	/**
	 * Auto-generate AI summary for products on save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function generate_product_summary( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();
		if ( empty( $settings['ai_auto_generate'] ) ) {
			return;
		}

		// Don't overwrite manual summary.
		$existing = get_post_meta( $post_id, '_wpgeo_ai_summary', true );
		if ( ! empty( $existing ) ) {
			return;
		}

		// Use AI generator if available.
		if ( WPGEO_AI_Generator::is_available() ) {
			$generator = new WPGEO_AI_Generator();
			if ( ! empty( $settings['ai_generate_summary'] ) ) {
				$generator->generate_summary( $post_id );
			}
			if ( ! empty( $settings['ai_generate_faq'] ) && empty( get_post_meta( $post_id, '_wpgeo_ai_faq', true ) ) ) {
				$generator->generate_faq( $post_id );
			}
			if ( ! empty( $settings['ai_generate_keywords'] ) && empty( get_post_meta( $post_id, '_wpgeo_keywords', true ) ) ) {
				$generator->generate_keywords( $post_id );
			}
			return;
		}

		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}

		$desc = $product->get_short_description() ?: $product->get_description();
		$text = wp_strip_all_tags( $desc );

		$sentences = preg_split( '/(?<=[.!?])\s+/', $text, 3 );
		$summary   = '';
		if ( isset( $sentences[0] ) ) {
			$summary = $sentences[0];
		}
		if ( isset( $sentences[1] ) ) {
			$summary .= ' ' . $sentences[1];
		}
		$summary = mb_substr( trim( $summary ), 0, 200 );

		if ( ! empty( $summary ) ) {
			update_post_meta( $post_id, '_wpgeo_ai_summary', $summary );
		}
	}

	/**
	 * Add Products section to llms.txt content.
	 *
	 * @param array $sections Sections array.
	 * @return array
	 */
	public function add_products_section( $sections ) {
		$products = wc_get_products( array(
			'limit'   => 20,
			'orderby' => 'popularity',
			'order'   => 'DESC',
			'status'  => 'publish',
		) );

		if ( ! $products ) {
			return $sections;
		}

		$lines   = array();
		$lines[] = '## ' . __( 'Products', 'arvo-geo' );
		$lines[] = '';

		foreach ( $products as $product ) {
			$desc   = $product->get_short_description();
			$desc   = $desc ? ': ' . wp_trim_words( wp_strip_all_tags( $desc ), 10, '...' ) : '';
			$price  = $product->get_price() ? ' (' . wc_price( $product->get_price() ) . ')' : '';
			$lines[] = '- [' . $product->get_name() . '](' . get_permalink( $product->get_id() ) . ')' . $desc . wp_strip_all_tags( $price );
		}

		$sections[] = implode( "\n", $lines );
		return $sections;
	}
}

new WPGEO_WooCommerce();
