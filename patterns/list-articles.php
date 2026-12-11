<?php
/**
 * Title: IFO list: articles
 * Slug: ifo/list-articles
 * Categories: query
 * Inserter: no
 * Description: Articles by Al Faruqi, then articles about him.
 *
 * @package IFO
 */

?>
<!-- wp:heading {"level":2,"className":"ifo-list__section"} -->
<h2 class="wp-block-heading ifo-list__section"><?php echo esc_html__( 'Articles by Isma’il Al Faruqi', 'ifo' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:query {"query":{"perPage":100,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"ifoList":"articles-by"},"className":"ifo-list ifo-list--articles ifo-articles-by","layout":{"type":"default"}} -->
<div class="wp-block-query ifo-list ifo-list--articles ifo-articles-by">
	<!-- wp:post-template {"className":"ifo-list__items","layout":{"type":"default"}} -->
		<!-- wp:group {"className":"ifo-list__item ifo-list__item--article","layout":{"type":"default"}} -->
		<div class="wp-block-group ifo-list__item ifo-list__item--article">
			<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"3/4","width":"96px","height":"128px","className":"ifo-list__thumb"} /-->
			<!-- wp:group {"className":"ifo-list__body","layout":{"type":"default"}} -->
			<div class="wp-block-group ifo-list__body">
				<!-- wp:post-title {"isLink":true,"level":3,"className":"ifo-list__title"} /-->
				<!-- wp:group {"className":"ifo-list__meta","layout":{"type":"flex","flexWrap":"wrap"}} -->
				<div class="wp-block-group ifo-list__meta">
					<!-- wp:ifo/post-author /-->
					<!-- wp:ifo/post-source /-->
				</div>
				<!-- /wp:group -->
				<!-- wp:post-excerpt {"moreText":"<?php echo esc_attr__( 'Continue reading', 'ifo' ); ?>","excerptLength":30,"className":"ifo-list__excerpt"} /-->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	<!-- /wp:post-template -->
</div>
<!-- /wp:query -->

<!-- wp:heading {"level":2,"className":"ifo-list__section"} -->
<h2 class="wp-block-heading ifo-list__section"><?php echo esc_html__( 'Articles about Al Faruqi', 'ifo' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:query {"query":{"perPage":100,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"ifoList":"articles-about"},"className":"ifo-list ifo-list--articles ifo-articles-about","layout":{"type":"default"}} -->
<div class="wp-block-query ifo-list ifo-list--articles ifo-articles-about">
	<!-- wp:post-template {"className":"ifo-list__items","layout":{"type":"default"}} -->
		<!-- wp:group {"className":"ifo-list__item ifo-list__item--article","layout":{"type":"default"}} -->
		<div class="wp-block-group ifo-list__item ifo-list__item--article">
			<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"3/4","width":"96px","height":"128px","className":"ifo-list__thumb"} /-->
			<!-- wp:group {"className":"ifo-list__body","layout":{"type":"default"}} -->
			<div class="wp-block-group ifo-list__body">
				<!-- wp:post-title {"isLink":true,"level":3,"className":"ifo-list__title"} /-->
				<!-- wp:group {"className":"ifo-list__meta","layout":{"type":"flex","flexWrap":"wrap"}} -->
				<div class="wp-block-group ifo-list__meta">
					<!-- wp:ifo/post-author /-->
					<!-- wp:ifo/post-source /-->
				</div>
				<!-- /wp:group -->
				<!-- wp:post-excerpt {"moreText":"<?php echo esc_attr__( 'Continue reading', 'ifo' ); ?>","excerptLength":30,"className":"ifo-list__excerpt"} /-->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
