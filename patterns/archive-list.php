<?php
/**
 * Title: IFO archive list
 * Slug: ifo/archive-list
 * Categories: query
 * Inserter: no
 * Description: Excerpt list used by the archive, search and blog templates.
 *
 * @package IFO
 */

?>
<!-- wp:query {"query":{"perPage":10,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":true,"taxQuery":null,"parents":[]},"className":"ifo-list","layout":{"type":"default"}} -->
<div class="wp-block-query ifo-list">
	<!-- wp:post-template {"className":"ifo-list__items","layout":{"type":"default"}} -->
		<!-- wp:group {"className":"ifo-list__item","layout":{"type":"default"}} -->
		<div class="wp-block-group ifo-list__item">
			<!-- wp:post-terms {"term":"category","className":"ifo-list__cats"} /-->
			<!-- wp:post-title {"isLink":true,"level":2,"className":"ifo-list__title"} /-->
			<!-- wp:post-excerpt {"moreText":"<?php echo esc_attr__( 'Continue reading', 'ifo' ); ?>","excerptLength":42,"className":"ifo-list__excerpt"} /-->
			<!-- wp:post-date {"className":"ifo-list__date"} /-->
		</div>
		<!-- /wp:group -->
	<!-- /wp:post-template -->

	<!-- wp:query-no-results -->
		<!-- wp:paragraph {"className":"ifo-list__empty"} -->
		<p class="ifo-list__empty"><?php esc_html_e( 'Nothing was found. Try another search, or browse the menu above.', 'ifo' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:search {"label":"<?php echo esc_attr__( 'Search', 'ifo' ); ?>","showLabel":false,"buttonText":"<?php echo esc_attr__( 'Search', 'ifo' ); ?>"} /-->
	<!-- /wp:query-no-results -->

	<!-- wp:query-pagination {"paginationArrow":"arrow","className":"ifo-list__pager","layout":{"type":"flex","justifyContent":"space-between"}} -->
		<!-- wp:query-pagination-previous /-->
		<!-- wp:query-pagination-numbers /-->
		<!-- wp:query-pagination-next /-->
	<!-- /wp:query-pagination -->
</div>
<!-- /wp:query -->
