<?php
/**
 * Redirects belong to Rank Math. The theme makes none itself, and switches
 * off WordPress's old-slug redirect (a 301 outside Rank Math); only core's
 * canonical redirects remain when Rank Math is off. Instead, once
 * Rank Math and its Redirections module are active, it adds the site's
 * standing redirects there (once per list version) and turns on Rank Math's
 * Auto Post Redirect and Strip Category Base. They can then be edited in Rank Math → Redirections.
 * The same list is in errors/rank-math-redirects.md.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Bump when the list changes, so the new entries are added. */
const IFO_RM_REDIRECTS_VERSION = '3';

/**
 * The redirects: regex source (matched by Rank Math against the path without
 * the leading slash) => destination.
 *
 * @return array<string,string>
 */
function ifo_rm_redirect_list() {
	$list = array(
		'^journal(/.*)?$'                     => '/in-the-press$1',
		'^news(/.*)?$'                        => '/in-the-press$1',
		'^category/(?:journal|news)(/.*)?$'   => '/in-the-press$1',
		'^(?:%20|\s)biography\.html$'         => '/biography/',
		'^wp-content/themes/ifo/images/(?:logo2?|avatar|[a-z_]+_titi?le)\.jpg$' => '/errors/logo.webp',
		// The Arabic chapters' addresses carry their focus keywords (2026-12).
		'^books/particularism-in-hebrew-scripture/section-1/?$' => '/books/particularism-in-hebrew-scripture/%D8%A7%D9%84%D8%B5%D9%87%D9%8A%D9%88%D9%86%D9%8A%D8%A9/',
		'^books/particularism-in-hebrew-scripture/section-2/?$' => '/books/particularism-in-hebrew-scripture/%D8%A3%D9%88%D8%A7%D8%A6%D9%84-%D8%A7%D9%84%D8%B9%D8%B5%D8%B1-%D8%A7%D9%84%D8%A8%D8%B7%D8%B1%D9%8A%D9%83%D9%89/',
		'^books/particularism-in-hebrew-scripture/section-3/?$' => '/books/particularism-in-hebrew-scripture/%D8%A7%D9%84%D8%B9%D8%B5%D8%B1-%D8%A7%D9%84%D8%A8%D8%B7%D8%B1%D9%8A%D9%83%D9%89/',
		'^books/particularism-in-hebrew-scripture/section-4/?$' => '/books/particularism-in-hebrew-scripture/%D8%A7%D9%84%D8%AD%D9%86%D9%8A%D9%81%D9%8A%D8%A9/',
		'^books/particularism-in-hebrew-scripture/section-5/?$' => '/books/particularism-in-hebrew-scripture/%D8%A7%D9%84%D8%AE%D8%B1%D9%88%D8%AC/',
		'^books/particularism-in-hebrew-scripture/section-6/?$' => '/books/particularism-in-hebrew-scripture/%D8%AF%D8%A7%D9%88%D9%88%D8%AF/',
		'^books/particularism-in-hebrew-scripture/section-7/?$' => '/books/particularism-in-hebrew-scripture/%D8%A7%D9%84%D8%AF%D9%8A%D9%86-%D8%A7%D9%84%D9%8A%D9%87%D9%88%D8%AF%D9%89-%D9%82%D8%A8%D9%84-%D8%A7%D9%84%D9%85%D9%86%D9%81%D9%89/',
		'^books/particularism-in-hebrew-scripture/section-8/?$' => '/books/particularism-in-hebrew-scripture/%D8%A7%D9%84%D9%85%D9%86%D9%81%D9%89/',
		'^books/particularism-in-hebrew-scripture/section-9/?$' => '/books/particularism-in-hebrew-scripture/%D8%A7%D9%84%D8%AF%D9%8A%D9%86-%D8%A7%D9%84%D9%8A%D9%87%D9%88%D8%AF%D9%89-%D8%A8%D8%B9%D8%AF-%D8%A7%D9%84%D8%B9%D9%88%D8%AF%D8%A9/',
		'^books/contemporary-sects-in-judaism/chapter-1/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D8%AF%D9%8A%D9%86-%D8%A7%D9%84%D9%8A%D9%87%D9%88%D8%AF%D9%89/',
		'^books/contemporary-sects-in-judaism/chapter-2/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D9%82%D8%B1%D9%88%D9%86-%D8%A7%D9%84%D9%88%D8%B3%D8%B7%D9%89/',
		'^books/contemporary-sects-in-judaism/chapter-3/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D8%AA%D9%86%D9%88%D9%8A%D8%B1/',
		'^books/contemporary-sects-in-judaism/chapter-4/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D8%A7%D8%B5%D9%84%D8%A7%D8%AD%D9%8A%D8%A9/',
		'^books/contemporary-sects-in-judaism/chapter-5/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D8%A3%D8%B1%D8%AB%D9%88%D8%B0%D9%83%D8%B3%D9%8A%D8%A9/',
		'^books/contemporary-sects-in-judaism/chapter-6/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D9%85%D8%AD%D8%A7%D9%81%D8%B8%D8%A9/',
		'^books/contemporary-sects-in-judaism/chapter-7/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D8%B5%D9%87%D9%8A%D9%88%D9%86%D9%8A%D8%A9/',
		'^books/contemporary-sects-in-judaism/chapter-8/?$' => '/books/contemporary-sects-in-judaism/%D8%A7%D9%84%D9%8A%D9%87%D9%88%D8%AF%D9%8A%D8%A9/',
		// Former slugs (were _wp_old_slug, redirected by WordPress outside Rank Math).
		'^(?:.*/)?essence-islamic-civilization/?$' => '/articles/essence-of-islamic-civilization/',
		'^(?:.*/)?islam-and-the-problem-of-israel-the-three-cornered-nature-of-the-problem/?$' => '/books/islam-and-the-problem-of-israel/the-three-cornered-nature-of-the-problem/',
		'^(?:.*/)?islam-and-the-problem-of-israel-apercu-of-jewish-history-in-the-christian-west-prior-to-the-emancipation/?$' => '/books/islam-and-the-problem-of-israel/apercu-of-jewish-history-in-the-christian-west-prior-to-the-emancipation/',
		'^(?:.*/)?islam-and-the-problem-of-israel-the-emancipation-and-its-aftermath/?$' => '/books/islam-and-the-problem-of-israel/the-emancipation-and-its-aftermath/',
		'^(?:.*/)?islam-and-the-problem-of-israel-the-romantic-relapse-of-europe/?$' => '/books/islam-and-the-problem-of-israel/the-romantic-relapse-of-europe/',
		'^(?:.*/)?islam-and-the-problem-of-israel-zionism-the-european-jews-counsel-of-despair/?$' => '/books/islam-and-the-problem-of-israel/zionism-the-european-jews-counsel-of-despair/',
		'^(?:.*/)?islam-problem-israel-jewish-universalism-ethnocentrism/?$' => '/books/islam-and-the-problem-of-israel/jewish-universalism-and-ethnocentrism/',
		'^(?:.*/)?islam-problem-israel-zionism-religion/?$' => '/books/islam-and-the-problem-of-israel/zionism-as-religion/',
	);
	return $list;
}

// WordPress's own old-slug 301s: not a canonical redirect, so they go. Rank Math's Auto Post Redirect takes their place.
remove_action( 'template_redirect', 'wp_old_slug_redirect' );

add_action(
	'admin_init',
	static function () {
		if ( IFO_RM_REDIRECTS_VERSION === get_option( 'ifo_rm_redirects' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! class_exists( '\RankMath\Redirections\Redirection' ) || ! class_exists( '\RankMath\Helper' ) || ! \RankMath\Helper::is_module_active( 'redirections' ) ) {
			return;
		}
		try {
			$existing = array();
			if ( class_exists( '\RankMath\Redirections\DB' ) && method_exists( '\RankMath\Redirections\DB', 'get_redirections' ) ) {
				$rows = \RankMath\Redirections\DB::get_redirections( array( 'limit' => 1000, 'status' => 'all' ) );
				foreach ( (array) ( $rows['redirections'] ?? array() ) as $row ) {
					foreach ( (array) maybe_unserialize( $row['sources'] ?? array() ) as $src ) {
						$existing[ (string) ( $src['pattern'] ?? '' ) ] = true;
					}
				}
			}
			foreach ( ifo_rm_redirect_list() as $pattern => $to ) {
				if ( isset( $existing[ $pattern ] ) ) {
					continue;
				}
				$r = \RankMath\Redirections\Redirection::from(
					array(
						'url_to'      => $to,
						'header_code' => 301,
						'status'      => 'active',
					)
				);
				$r->add_source( $pattern, 'regex' );
				$r->save();
			}
			// Auto Post Redirect: a changed slug redirects to the new address.
			$general = get_option( 'rank-math-options-general', array() );
			if ( is_array( $general ) ) {
				$general['redirections_post_redirect'] = 'on';
				// Categories at /articles/, /in-the-press/ …: Rank Math strips the base.
				$general['strip_category_base'] = 'on';
				update_option( 'rank-math-options-general', $general );
			}
			update_option( 'ifo_rm_redirects', IFO_RM_REDIRECTS_VERSION, false );
		} catch ( \Throwable $e ) {
			// Rank Math's API changed: leave it to be set up by hand (see errors/rank-math-redirects.md).
			return;
		}
	}
);
