<?php
/**
 * Redirects belong to Rank Math. The theme makes none itself; instead, once
 * Rank Math and its Redirections module are active, it adds the site's
 * standing redirects there (once per list version) and turns on Rank Math's
 * Auto Post Redirect and Strip Category Base. They can then be edited in Rank Math → Redirections.
 * The same list is in errors/rank-math-redirects.md.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Bump when the list changes, so the new entries are added. */
const IFO_RM_REDIRECTS_VERSION = '1';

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
	);
	return $list;
}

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
