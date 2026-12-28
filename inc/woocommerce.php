<?php
/**
 * WooCommerce integration.
 *
 * @package Forge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
add_filter( 'loop_shop_columns', function () { return 4; } );
add_filter( 'loop_shop_per_page', function () { return 12; } );
add_filter( 'woocommerce_output_related_products_args', function ( $a ) { $a['posts_per_page'] = 4; $a['columns'] = 4; return $a; } );
add_filter( 'woocommerce_upsell_display_args', function ( $a ) { $a['posts_per_page'] = 4; $a['columns'] = 4; return $a; } );

add_filter(
	'woocommerce_loop_add_to_cart_args',
	function ( $a ) {
		$a['class'] = ( isset( $a['class'] ) ? $a['class'] : '' ) . ' frg-btn';
		return $a;
	}
);

// Layout wrappers are in woocommerce.php.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/* ---------- Call for Price ---------- */
add_filter(
	'woocommerce_get_price_html',
	function ( $html, $product ) {
		return forge_is_hidden_price( $product ) ? forge_price_html( $product ) : $html;
	},
	20,
	2
);
add_filter(
	'woocommerce_is_purchasable',
	function ( $ok, $product ) {
		return forge_is_hidden_price( $product ) ? false : $ok;
	},
	20,
	2
);

/* ---------- Single product ---------- */
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		$b = $product ? forge_brand( $product->get_id() ) : null;
		if ( $b ) {
			echo '<span class="frg-brand-line">' . esc_html( $b['name'] ) . '</span>';
		}
	},
	4
);
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( ! $product ) {
			return;
		}
		echo '<p>' . wp_kses_post( forge_stock_html( $product ) ) . '</p>';
		if ( forge_is_hidden_price( $product ) ) {
			$tel = forge_phone_href();
			echo '<p><a class="frg-btn frg-btn--block" href="' . esc_url( $tel ? $tel : '#' ) . '">' . esc_html( forge_opt( 'cfp_label' ) ) . '</a></p>';
		}
	},
	11
);
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( ! $product ) {
			return;
		}
		$id = $product->get_id();
		echo '<div class="frg-single-tools" data-frg-product="' . esc_attr( $id ) . '">';
		echo '<button type="button" class="frg-btn frg-btn--ghost" data-frg-wish="' . esc_attr( $id ) . '" aria-pressed="false">' . forge_icon( 'heart', 18 ) . esc_html__( 'Save', 'forge' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<button type="button" class="frg-btn frg-btn--ghost" data-frg-compare="' . esc_attr( $id ) . '" aria-pressed="false">' . forge_icon( 'compare', 18 ) . esc_html__( 'Compare', 'forge' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		forge_request_info( $product );
		echo '</div>';
		if ( forge_opt( 'stock_widget' ) ) {
			echo '<div id="product-stock-div" class="frg-stockwidget"></div>';
			wp_print_inline_script_tag( 'window.targetWebShopifyProductId = ' . (int) $id . ';' );
		}
	},
	35
);

/**
 * TargetWeb CRM lead form is enabled and its button should show.
 */
function forge_crm_enabled() {
	if ( ! class_exists( 'TW_CRM_Settings' ) ) {
		return false;
	}
	$settings = TW_CRM_Settings::get_settings();
	return ! empty( $settings['enabled'] ) && ! empty( $settings['cta_show'] );
}

/**
 * CTA label from Products → TargetWeb CRM. The plugin is not edited.
 */
function forge_crm_cta_text() {
	if ( ! class_exists( 'TW_CRM_Settings' ) ) {
		return __( 'Request information', 'forge' );
	}
	$settings = TW_CRM_Settings::get_settings();
	$text     = isset( $settings['cta_text'] ) ? sanitize_text_field( $settings['cta_text'] ) : '';
	return $text ? $text : __( 'Request information', 'forge' );
}

/**
 * Request Information button. The plugin script binds #tw-request-info-btn
 * and fills #leads-form-div inside #tw-crm-popup when modal source is theme.
 *
 * @param WC_Product $product Product.
 */
function forge_request_info( $product ) {
	if ( forge_crm_enabled() ) {
		echo '<button type="button" id="tw-request-info-btn" class="frg-btn frg-btn--ghost" data-product="' . esc_attr( $product->get_name() ) . '" data-product-id="' . (int) $product->get_id() . '">' . esc_html( forge_crm_cta_text() ) . '</button>';
		return;
	}
	echo '<a class="frg-btn frg-btn--ghost" href="' . esc_url( add_query_arg( 'product', rawurlencode( $product->get_name() ), forge_page_url( 'contact' ) ) ) . '">' . esc_html__( 'Request information', 'forge' ) . '</a>';
}

/* ---------- Service products: catalog products tagged Service or Services ---------- */

/**
 * The Service page uses the slug "service". "services" loads the same template.
 *
 * @param string[] $templates Template hierarchy for the page.
 * @return string[]
 */
function forge_service_page_template( $templates ) {
	if ( is_page( 'services' ) && ! in_array( 'page-service.php', $templates, true ) ) {
		array_splice( $templates, max( 0, count( $templates ) - 1 ), 0, 'page-service.php' );
	}
	return $templates;
}
add_filter( 'page_template_hierarchy', 'forge_service_page_template' );

/**
 * Published products tagged Service or Services (tag name or slug, either spelling).
 *
 * @return WC_Product[]
 */
function forge_service_catalog_products() {
	if ( ! function_exists( 'wc_get_product' ) || ! taxonomy_exists( 'product_tag' ) ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_tag',
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}
	$term_ids = array();
	foreach ( $terms as $term ) {
		$name = strtolower( trim( $term->name ) );
		$slug = strtolower( trim( $term->slug ) );
		if ( in_array( $name, array( 'service', 'services' ), true ) || in_array( $slug, array( 'service', 'services' ), true ) ) {
			$term_ids[] = (int) $term->term_id;
		}
	}
	if ( ! $term_ids ) {
		return array();
	}
	$query    = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_tag',
					'field'    => 'term_id',
					'terms'    => $term_ids,
				),
			),
			'no_found_rows'  => true,
		)
	);
	$products = array();
	foreach ( $query->posts as $post ) {
		$product = wc_get_product( $post );
		if ( $product ) {
			$products[] = $product;
		}
	}
	return $products;
}

/**
 * Service products as plain arrays for the Service page.
 * "short" is the card text (about 140 characters); "full" is the modal text.
 *
 * @return array[]
 */
function forge_service_catalog_items() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$items = array();
	foreach ( forge_service_catalog_products() as $product ) {
		$full = $product->get_description();
		if ( '' === trim( wp_strip_all_tags( $full ) ) ) {
			$full = $product->get_short_description();
		}
		$short = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $product->get_short_description() ) ) );
		if ( '' === $short ) {
			$short = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $full ) ) );
		}
		if ( strlen( $short ) > 140 ) {
			$short = rtrim( wp_html_excerpt( $short, 137 ) ) . '...';
		}
		$price = '';
		if ( '' !== $product->get_price() ) {
			$price = trim( html_entity_decode( wp_strip_all_tags( $product->get_price_html() ), ENT_QUOTES, 'UTF-8' ) );
		}
		$items[] = array(
			'id'    => $product->get_id(),
			'title' => $product->get_name(),
			'short' => $short,
			'full'  => wp_kses_post( wpautop( $full ) ),
			'price' => $price,
		);
	}
	$cache = $items;
	return $items;
}

/**
 * True on the Service page when the catalog has service products and the CRM form is on.
 */
function forge_service_crm_active() {
	static $active = null;
	if ( null === $active ) {
		$active = is_page( array( 'service', 'services' ) ) && forge_crm_enabled() && forge_service_catalog_items();
		$active = (bool) $active;
	}
	return $active;
}

/**
 * Theme modal the CRM plugin fills. Output on a product page, and on the
 * Service page when service products use it.
 */
function forge_crm_modal() {
	$service = forge_service_crm_active();
	if ( ! $service && ( ! function_exists( 'is_product' ) || ! is_product() || ! forge_crm_enabled() ) ) {
		return;
	}
	global $product;
	if ( ! $service && ! $product ) {
		return;
	}
	?>
	<div id="tw-crm-popup" class="tw-crm-popup frg-crm" role="dialog" aria-modal="true" aria-labelledby="frg-crm-title" aria-hidden="true">
		<div class="tw-crm-popup__overlay" data-tw-crm-close></div>
		<div class="tw-crm-popup__panel" role="document">
			<div class="frg-crm__head">
				<h2 id="frg-crm-title"><?php echo esc_html( forge_crm_cta_text() ); ?></h2>
				<button type="button" class="frg-iconlink" data-tw-crm-close aria-label="<?php esc_attr_e( 'Close', 'forge' ); ?>"><?php echo forge_icon( 'close', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
			<?php if ( $service ) : ?>
				<p class="frg-crm__about"><span data-crm-title></span><span data-crm-price></span></p>
				<div class="frg-crm__details" data-crm-details hidden></div>
			<?php else : ?>
				<p class="frg-crm__about"><?php echo esc_html( $product->get_name() ); ?><?php echo $product->get_sku() ? ' · ' . esc_html( $product->get_sku() ) : ''; ?></p>
			<?php endif; ?>
			<div id="leads-form-div"></div>
		</div>
	</div>
	<?php
}

add_action(
	'woocommerce_after_single_product_summary',
	function () {
		echo '<section class="frg-recent" data-frg-recent hidden><h2>' . esc_html__( 'Recently viewed', 'forge' ) . '</h2><div class="frg-grid"></div></section>';
	},
	25
);
add_action(
	'woocommerce_after_cart',
	function () {
		echo '<section class="frg-recent" data-frg-recent hidden><h2>' . esc_html__( 'Recently viewed', 'forge' ) . '</h2><div class="frg-grid"></div></section>';
	}
);

/* ---------- Fragments (cart drawer) ---------- */
add_filter(
	'woocommerce_add_to_cart_fragments',
	function ( $f ) {
		ob_start();
		forge_ship_progress();
		$f['div.frg-ship'] = ob_get_clean();
		$n                 = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
		$f['span.frg-count--cart'] = '<span class="frg-count frg-count--cart" data-zero="' . ( $n ? '0' : '1' ) . '">' . esc_html( $n ) . '</span>';
		return $f;
	}
);

/**
 * Product categories excluded from the "Product Lines" filter list.
 * Extend via the 'forge_excluded_product_lines' filter in a child theme.
 *
 * @return string[]
 */
function forge_excluded_product_lines() {
	$excluded = array(
		'featured',
		'equipment',
		'parts',
		'service',
		'services',
		'uncategorized',
	);
	return array_values( array_unique( array_map( 'strtolower', (array) apply_filters( 'forge_excluded_product_lines', $excluded ) ) ) );
}

/**
 * Lowest and highest product price in the current shop/category view.
 *
 * @return array{min:int,max:int}|null
 */
function forge_price_bounds() {
	global $wpdb;
	$args = array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'fields'                 => 'ids',
		'posts_per_page'         => -1,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);
	$qo = get_queried_object();
	if ( $qo instanceof WP_Term && taxonomy_exists( $qo->taxonomy ) && is_object_in_taxonomy( 'product', $qo->taxonomy ) ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => $qo->taxonomy,
				'field'    => 'term_id',
				'terms'    => array( $qo->term_id ),
			),
		);
	}
	$ids = array_map( 'intval', ( new WP_Query( $args ) )->posts );
	if ( ! $ids ) {
		return null;
	}
	$min = null;
	$max = null;
	foreach ( array_chunk( $ids, 2000 ) as $chunk ) {
		$in  = implode( ',', $chunk );
		$row = $wpdb->get_row(
			"SELECT MIN(CAST(meta_value AS DECIMAL(18,2))) AS min_p,
			        MAX(CAST(meta_value AS DECIMAL(18,2))) AS max_p
			 FROM {$wpdb->postmeta}
			 WHERE meta_key = '_price' AND meta_value <> '' AND post_id IN ($in)"
		);
		if ( ! $row || null === $row->min_p || null === $row->max_p ) {
			continue;
		}
		$cmin = (float) $row->min_p;
		$cmax = (float) $row->max_p;
		if ( null === $min || $cmin < $min ) {
			$min = $cmin;
		}
		if ( null === $max || $cmax > $max ) {
			$max = $cmax;
		}
	}
	if ( null === $min || null === $max || $max <= $min ) {
		return null;
	}
	return array(
		'min' => max( 0, (int) floor( $min ) ),
		'max' => max( 0, (int) ceil( $max ) ),
	);
}

/* ---------- Equipment finder ---------- */
function forge_finder() {
	if ( ! forge_opt( 'finder_on' ) ) {
		return;
	}
	$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	if ( ! is_wp_error( $cats ) && $cats ) {
		$excluded_lines = forge_excluded_product_lines();
		$cats           = array_values(
			array_filter(
				$cats,
				static function ( $t ) use ( $excluded_lines ) {
					return ! in_array( strtolower( $t->slug ), $excluded_lines, true )
						&& ! in_array( strtolower( $t->name ), $excluded_lines, true );
				}
			)
		);
	}
	$bt       = forge_brand_tax();
	$brands   = $bt ? get_terms( array( 'taxonomy' => $bt, 'hide_empty' => true ) ) : array();
	$cur_c    = isset( $_GET['frg_cat'] ) ? sanitize_title( wp_unslash( $_GET['frg_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$cur_b    = isset( $_GET['frg_brand'] ) ? sanitize_title( wp_unslash( $_GET['frg_brand'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$cur_s    = ! empty( $_GET['frg_stock'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$bounds   = forge_price_bounds();
	$currency = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '$';
	?>
	<form class="frg-finder" method="get" action="<?php echo esc_url( forge_shop_url() ); ?>" aria-label="<?php esc_attr_e( 'Equipment finder', 'forge' ); ?>">
		<div>
			<label for="frg-f-cat"><?php esc_html_e( 'Product Lines', 'forge' ); ?></label>
			<select id="frg-f-cat" name="frg_cat">
				<option value=""><?php esc_html_e( 'All product lines', 'forge' ); ?></option>
				<?php if ( ! is_wp_error( $cats ) ) : foreach ( $cats as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $cur_c, $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; endif; ?>
			</select>
		</div>
		<div>
			<label for="frg-f-brand"><?php esc_html_e( 'Brand', 'forge' ); ?></label>
			<select id="frg-f-brand" name="frg_brand">
				<option value=""><?php esc_html_e( 'All brands', 'forge' ); ?></option>
				<?php if ( $brands && ! is_wp_error( $brands ) ) : foreach ( $brands as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $cur_b, $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; endif; ?>
			</select>
		</div>
		<?php if ( $bounds ) :
			$rmin  = $bounds['min'];
			$rmax  = $bounds['max'];
			$cmin  = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? max( $rmin, min( $rmax, (int) $_GET['min_price'] ) ) : $rmin; // phpcs:ignore WordPress.Security.NonceVerification
			$cmax  = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? max( $cmin, min( $rmax, (int) $_GET['max_price'] ) ) : $rmax; // phpcs:ignore WordPress.Security.NonceVerification
			$span  = max( 1, $rmax - $rmin );
			$l_pct = ( ( $cmin - $rmin ) / $span ) * 100;
			$r_pct = 100 - ( ( $cmax - $rmin ) / $span ) * 100;
			?>
		<div class="frg-finder__price" data-frg-price-range data-currency="<?php echo esc_attr( $currency ); ?>">
			<label><?php esc_html_e( 'Price range', 'forge' ); ?>: <strong data-frg-min-out><?php echo esc_html( $currency . number_format_i18n( $cmin ) ); ?></strong> – <strong data-frg-max-out><?php echo esc_html( $currency . number_format_i18n( $cmax ) ); ?></strong></label>
			<div class="frg-price-slider" style="position:relative;height:26px;display:flex;align-items:center;min-width:180px;">
				<div style="position:absolute;left:0;right:0;height:4px;background:#e5e7eb;border-radius:999px;pointer-events:none;">
					<div data-frg-fill style="position:absolute;top:0;bottom:0;left:<?php echo esc_attr( $l_pct ); ?>%;right:<?php echo esc_attr( $r_pct ); ?>%;background:var(--frg-accent,#c9302c);border-radius:999px;"></div>
				</div>
				<input type="range" name="min_price" min="<?php echo (int) $rmin; ?>" max="<?php echo (int) $rmax; ?>" step="1" value="<?php echo (int) $cmin; ?>" data-frg-min aria-label="<?php esc_attr_e( 'Minimum price', 'forge' ); ?>" style="position:absolute;left:0;top:0;width:100%;height:26px;margin:0;background:none;pointer-events:none;-webkit-appearance:none;appearance:none;">
				<input type="range" name="max_price" min="<?php echo (int) $rmin; ?>" max="<?php echo (int) $rmax; ?>" step="1" value="<?php echo (int) $cmax; ?>" data-frg-max aria-label="<?php esc_attr_e( 'Maximum price', 'forge' ); ?>" style="position:absolute;left:0;top:0;width:100%;height:26px;margin:0;background:none;pointer-events:none;-webkit-appearance:none;appearance:none;">
			</div>
			<style>.frg-price-slider input[type="range"]::-webkit-slider-thumb{-webkit-appearance:none;appearance:none;pointer-events:auto;width:16px;height:16px;border-radius:50%;background:#fff;border:2px solid var(--frg-accent,#c9302c);cursor:pointer}.frg-price-slider input[type="range"]::-moz-range-thumb{pointer-events:auto;width:16px;height:16px;border-radius:50%;background:#fff;border:2px solid var(--frg-accent,#c9302c);cursor:pointer}</style>
			<script>(function(){var w=document.querySelector('[data-frg-price-range]');if(!w)return;var lo=w.querySelector('[data-frg-min]'),hi=w.querySelector('[data-frg-max]'),f=w.querySelector('[data-frg-fill]'),mo=w.querySelector('[data-frg-min-out]'),xo=w.querySelector('[data-frg-max-out]'),c=w.getAttribute('data-currency')||'$',bmin=Number(lo.min),bmax=Number(hi.max),sp=Math.max(1,bmax-bmin);function sync(ch){var a=Number(lo.value),b=Number(hi.value);if(a>b){if(ch===lo){a=b;lo.value=a;}else{b=a;hi.value=b;}}f.style.left=((a-bmin)/sp*100)+'%';f.style.right=(100-(b-bmin)/sp*100)+'%';mo.textContent=c+a.toLocaleString();xo.textContent=c+b.toLocaleString();}lo.addEventListener('input',function(){sync(lo);});hi.addEventListener('input',function(){sync(hi);});sync(null);})();</script>
		</div>
		<?php endif; ?>
		<label class="frg-finder__check"><input type="checkbox" name="frg_stock" value="1" <?php checked( $cur_s ); ?>><?php esc_html_e( 'In stock', 'forge' ); ?></label>
		<button type="submit" class="frg-btn"><?php esc_html_e( 'Find equipment', 'forge' ); ?></button>
		<a class="frg-finder__reset" href="<?php echo esc_url( forge_shop_url() ); ?>"><?php esc_html_e( 'Reset', 'forge' ); ?></a>
	</form>
	<?php
}
add_action(
	'woocommerce_before_shop_loop',
	function () {
		if ( is_shop() || is_product_taxonomy() ) {
			forge_finder();
		}
	},
	5
);

/**
 * Grid / list switch for the shop and category archives.
 */
function forge_view_switch() {
	?>
	<div class="frg-view" role="group" aria-label="<?php esc_attr_e( 'Product layout', 'forge' ); ?>">
		<button type="button" data-frg-view="grid" aria-pressed="true"><?php echo forge_icon( 'grid', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Grid', 'forge' ); ?></span></button>
		<button type="button" data-frg-view="list" aria-pressed="false"><?php echo forge_icon( 'list', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'List', 'forge' ); ?></span></button>
	</div>
	<?php
}

/**
 * Result count, sort, and the layout switch on one bar.
 */
function forge_shop_toolbar() {
	echo '<div class="frg-shopbar">';
	woocommerce_result_count();
	echo '<div class="frg-shopbar__tools">';
	woocommerce_catalog_ordering();
	forge_view_switch();
	echo '</div></div>';
}
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
add_action( 'woocommerce_before_shop_loop', 'forge_shop_toolbar', 20 );

add_filter(
	'woocommerce_product_loop_start',
	function ( $html ) {
		if ( ! ( is_shop() || is_product_taxonomy() ) || false !== strpos( $html, 'data-frg-products' ) ) {
			return $html;
		}
		return preg_replace( '/<ul\b/', '<ul data-frg-products data-frg-view="grid"', $html, 1 );
	}
);

add_action(
	'woocommerce_after_shop_loop',
	function () {
		if ( is_shop() || is_product_taxonomy() ) {
			echo '<script>try{var v=localStorage.getItem("frgProductView");if(v==="list"||v==="grid"){var el=document.querySelector("[data-frg-products]");if(el)el.setAttribute("data-frg-view",v);}}catch(e){}</script>';
		}
	},
	1
);

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! forge_has_wc() ) {
			return;
		}
		// Product search: name, SKU, brand, category, attributes.
		if ( $q->is_search() && 'product' === $q->get( 'post_type' ) ) {
			$s                       = $q->get( 's' );
			$GLOBALS['forge_search'] = $s;
			$ids                     = forge_search_ids( $s, 60 );
			$q->set( 'post__in', $ids ? $ids : array( 0 ) );
			$q->set( 's', '' );
			add_filter(
				'document_title_parts',
				function ( $parts ) {
					if ( ! empty( $GLOBALS['forge_search'] ) ) {
						$parts['title'] = sprintf(
							/* translators: %s: search query */
							__( 'Search results for “%s”', 'forge' ),
							$GLOBALS['forge_search']
						);
					}
					return $parts;
				}
			);
			if ( empty( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$q->set( 'orderby', 'post__in' );
			}
			return;
		}
		if ( ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( array( 'product_cat', 'product_tag' ) ) ) ) {
			return;
		}
		$tax   = (array) $q->get( 'tax_query' );
		$meta  = (array) $q->get( 'meta_query' );
		$cat   = isset( $_GET['frg_cat'] ) ? sanitize_title( wp_unslash( $_GET['frg_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$brand = isset( $_GET['frg_brand'] ) ? sanitize_title( wp_unslash( $_GET['frg_brand'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $q->is_tax( 'product_cat', array( 'service', 'services' ) ) && ! in_array( $cat, array( 'service', 'services' ), true ) ) {
			$tax[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => array( 'service', 'services' ),
				'operator' => 'NOT IN',
			);
		}
		if ( $cat ) {
			$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( $cat ) );
			$q->set( 'product_cat', '' );
			if ( 'product_cat' === $q->get( 'taxonomy' ) ) {
				$q->set( 'taxonomy', '' );
				$q->set( 'term', '' );
			}
		}
		if ( $brand && forge_brand_tax() ) {
			$tax[] = array( 'taxonomy' => forge_brand_tax(), 'field' => 'slug', 'terms' => array( $brand ) );
		}
		if ( ! empty( $_GET['frg_stock'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$meta[] = array( 'key' => '_stock_status', 'value' => 'instock' );
		}
		$min_p = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? max( 0, (float) $_GET['min_price'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification
		$max_p = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? max( 0, (float) $_GET['max_price'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification
		if ( null !== $min_p && null !== $max_p ) {
			$meta[] = array( 'key' => '_price', 'value' => array( $min_p, $max_p ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
		} elseif ( null !== $min_p ) {
			$meta[] = array( 'key' => '_price', 'value' => $min_p, 'compare' => '>=', 'type' => 'NUMERIC' );
		} elseif ( null !== $max_p ) {
			$meta[] = array( 'key' => '_price', 'value' => $max_p, 'compare' => '<=', 'type' => 'NUMERIC' );
		}
		if ( ! empty( $_GET['frg_deals'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$q->set( 'post__in', array_merge( array( 0 ), wc_get_product_ids_on_sale() ) );
		}
		if ( $tax ) {
			$q->set( 'tax_query', $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	},
	20
);
