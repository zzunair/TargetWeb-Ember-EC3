<?php
/**
 * Service page.
 *
 * @package Forge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) {
	the_post();
	forge_page_hero( get_the_title(), forge_opt( 'service_intro' ) );
	?>
	<main id="frg-main" class="frg-main">
		<div class="frg-wrap frg-inner">
			<?php
			// Catalog products tagged Service or Services.
			$service_items = function_exists( 'forge_service_catalog_items' ) ? forge_service_catalog_items() : array();
			$crm_on        = $service_items && function_exists( 'forge_service_crm_active' ) && forge_service_crm_active();
			if ( $service_items ) :
				?>
				<div class="frg-svc-grid">
					<?php foreach ( $service_items as $item ) : ?>
						<article class="frg-card frg-svc-card">
							<div class="frg-card__body">
								<h2 class="frg-card__title"><?php echo esc_html( $item['title'] ); ?></h2>
								<?php if ( '' !== $item['short'] ) : ?>
									<p class="frg-svc-card__text"><?php echo esc_html( $item['short'] ); ?></p>
								<?php endif; ?>
								<?php if ( '' !== $item['price'] ) : ?>
									<div class="frg-card__price"><?php echo esc_html( $item['price'] ); ?></div>
								<?php endif; ?>
								<div class="frg-card__foot">
									<?php if ( $crm_on ) : ?>
										<div id="frg-svc-full-<?php echo absint( $item['id'] ); ?>" hidden><?php echo $item['full']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post() when built. ?></div>
										<button type="button" class="frg-btn frg-btn--ghost" data-tw-crm-open data-product-id="<?php echo absint( $item['id'] ); ?>" data-product="<?php echo esc_attr( $item['title'] ); ?>" data-crm-title="<?php echo esc_attr( $item['title'] ); ?>" data-crm-price="<?php echo esc_attr( $item['price'] ); ?>" data-crm-full="frg-svc-full-<?php echo absint( $item['id'] ); ?>"><?php esc_html_e( 'Contact us', 'forge' ); ?></button>
									<?php else : ?>
										<a class="frg-btn frg-btn--ghost" href="<?php echo esc_url( add_query_arg( 'product', rawurlencode( $item['title'] ), forge_page_url( 'contact' ) ) ); ?>"><?php esc_html_e( 'Contact us', 'forge' ); ?></a>
									<?php endif; ?>
								</div>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="frg-split">
				<?php forge_dealer_card(); ?>
				<div><?php forge_form( 'service' ); ?></div>
			</div>
			<div class="entry-content" style="margin-top:56px"><?php the_content(); ?></div>
		</div>
	</main>
	<?php
}
get_footer();
