<?php
/**
 * Title: IFO list: reviews
 * Slug: ifo/list-reviews
 * Categories: query
 * Inserter: no
 * Description: Reviews: the title names the work reviewed; the reviewer follows.
 *
 * @package IFO
 */

?>
<!-- wp:query {"query":{"perPage":10,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":true,"taxQuery":null,"parents":[]},"className":"ifo-list ifo-list--reviews","layout":{"type":"default"}} -->
<div class="wp-block-query ifo-list ifo-list--reviews">
	<!-- wp:post-template {"className":"ifo-list__items","layout":{"type":"default"}} -->
		<!-- wp:group {"className":"ifo-list__item","layout":{"type":"default"}} -->
		<div class="wp-block-group ifo-list__item">
		<!-- wp:post-title {"isLink":true,"level":2,"className":"ifo-list__title"} /-->
		<!-- wp:group {"className":"ifo-list__meta","layout":{"type":"flex","flexWrap":"wrap"}} -->
		<div class="wp-block-group ifo-list__meta">
			<!-- wp:ifo/post-author /-->
			<!-- wp:post-date {"className":"ifo-list__date"} /-->
		</div>
		<!-- /wp:group -->
		<!-- wp:post-excerpt {"moreText":"<?php echo esc_attr__( 'Continue reading', 'ifo' ); ?>","excerptLength":36,"className":"ifo-list__excerpt"} /-->
		</div>
		<!-- /wp:group -->
	<!-- /wp:post-template -->

	<!-- wp:query-no-results -->
		<!-- wp:paragraph {"className":"ifo-list__empty"} -->
		<p class="ifo-list__empty"><?php esc_html_e( 'Nothing here yet.', 'ifo' ); ?></p>
		<!-- /wp:paragraph -->
	<!-- /wp:query-no-results -->

	<!-- wp:query-pagination {"paginationArrow":"arrow","className":"ifo-list__pager","layout":{"type":"flex","justifyContent":"space-between"}} -->
		<!-- wp:query-pagination-previous /-->
		<!-- wp:query-pagination-numbers /-->
		<!-- wp:query-pagination-next /-->
	<!-- /wp:query-pagination -->
</div>
<!-- /wp:query -->
