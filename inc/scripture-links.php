<?php
/**
 * Bible references link to The Bible Exposed (thebible.exposed).
 *
 * At display time, a chapter-and-verse reference in the text, English
 * (Genesis 6:2-4, 1 Corinthians 13:4) or Arabic (سفر التكوين ، ٣٢ : ٢٨),
 * becomes a link to the verse: <base><book>/<chapter>/#v<verse>. A run of
 * further references to the same book (Matthew 5:3; 6:1) is linked too.
 * The stored text is never changed. Text already inside a link, a heading,
 * code or a script is left alone.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Book slug => chapters, as The Bible Exposed numbers them. */
function ifo_bx_books() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array(
		'genesis' => 50, 'exodus' => 40, 'leviticus' => 27, 'numbers' => 36, 'deuteronomy' => 34, 'joshua' => 24, 'judges' => 21, 'ruth' => 4,
		'1-samuel' => 31, '2-samuel' => 24, '1-kings' => 22, '2-kings' => 25, '1-chronicles' => 29, '2-chronicles' => 36, 'ezra' => 10, 'nehemiah' => 13,
		'esther' => 10, 'job' => 42, 'psalms' => 150, 'proverbs' => 31, 'ecclesiastes' => 12, 'song-of-solomon' => 8, 'isaiah' => 66, 'jeremiah' => 52,
		'lamentations' => 5, 'ezekiel' => 48, 'daniel' => 12, 'hosea' => 14, 'joel' => 3, 'amos' => 9, 'obadiah' => 1, 'jonah' => 4, 'micah' => 7,
		'nahum' => 3, 'habakkuk' => 3, 'zephaniah' => 3, 'haggai' => 2, 'zechariah' => 14, 'malachi' => 4, 'matthew' => 28, 'mark' => 16, 'luke' => 24,
		'john' => 21, 'acts' => 28, 'romans' => 16, '1-corinthians' => 16, '2-corinthians' => 13, 'galatians' => 6, 'ephesians' => 6, 'philippians' => 4,
		'colossians' => 4, '1-thessalonians' => 5, '2-thessalonians' => 3, '1-timothy' => 6, '2-timothy' => 4, 'titus' => 3, 'philemon' => 1,
		'hebrews' => 13, 'james' => 5, '1-peter' => 5, '2-peter' => 3, '1-john' => 5, '2-john' => 1, '3-john' => 1, 'jude' => 1, 'revelation' => 22,
	);
	return $map;
}

/** English names and abbreviations => slug (numbered books without their number). */
function ifo_bx_english() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array(
		'Genesis' => 'genesis', 'Gen.' => 'genesis', 'Exodus' => 'exodus', 'Exod.' => 'exodus', 'Ex.' => 'exodus', 'Leviticus' => 'leviticus', 'Lev.' => 'leviticus',
		'Numbers' => 'numbers', 'Num.' => 'numbers', 'Deuteronomy' => 'deuteronomy', 'Deut.' => 'deuteronomy', 'Joshua' => 'joshua', 'Josh.' => 'joshua',
		'Judges' => 'judges', 'Judg.' => 'judges', 'Ruth' => 'ruth', 'Samuel' => 'samuel', 'Sam.' => 'samuel', 'Kings' => 'kings', 'Kgs.' => 'kings',
		'Chronicles' => 'chronicles', 'Chron.' => 'chronicles', 'Ezra' => 'ezra', 'Nehemiah' => 'nehemiah', 'Neh.' => 'nehemiah', 'Esther' => 'esther',
		'Job' => 'job', 'Psalms' => 'psalms', 'Psalm' => 'psalms', 'Ps.' => 'psalms', 'Proverbs' => 'proverbs', 'Prov.' => 'proverbs',
		'Ecclesiastes' => 'ecclesiastes', 'Eccl.' => 'ecclesiastes', 'Song of Solomon' => 'song-of-solomon', 'Song of Songs' => 'song-of-solomon',
		'Isaiah' => 'isaiah', 'Isa.' => 'isaiah', 'Jeremiah' => 'jeremiah', 'Jer.' => 'jeremiah', 'Lamentations' => 'lamentations', 'Lam.' => 'lamentations',
		'Ezekiel' => 'ezekiel', 'Ezek.' => 'ezekiel', 'Daniel' => 'daniel', 'Dan.' => 'daniel', 'Hosea' => 'hosea', 'Hos.' => 'hosea', 'Joel' => 'joel',
		'Amos' => 'amos', 'Obadiah' => 'obadiah', 'Jonah' => 'jonah', 'Micah' => 'micah', 'Mic.' => 'micah', 'Nahum' => 'nahum', 'Habakkuk' => 'habakkuk',
		'Zephaniah' => 'zephaniah', 'Haggai' => 'haggai', 'Zechariah' => 'zechariah', 'Zech.' => 'zechariah', 'Malachi' => 'malachi', 'Mal.' => 'malachi',
		'Matthew' => 'matthew', 'Matt.' => 'matthew', 'Mark' => 'mark', 'Luke' => 'luke', 'John' => 'john', 'Acts' => 'acts', 'Romans' => 'romans',
		'Rom.' => 'romans', 'Corinthians' => 'corinthians', 'Cor.' => 'corinthians', 'Galatians' => 'galatians', 'Gal.' => 'galatians',
		'Ephesians' => 'ephesians', 'Eph.' => 'ephesians', 'Philippians' => 'philippians', 'Phil.' => 'philippians', 'Colossians' => 'colossians',
		'Col.' => 'colossians', 'Thessalonians' => 'thessalonians', 'Thess.' => 'thessalonians', 'Timothy' => 'timothy', 'Tim.' => 'timothy',
		'Titus' => 'titus', 'Philemon' => 'philemon', 'Hebrews' => 'hebrews', 'Heb.' => 'hebrews', 'James' => 'james', 'Peter' => 'peter',
		'Pet.' => 'peter', 'Jude' => 'jude', 'Revelation' => 'revelation', 'Revelations' => 'revelation', 'Rev.' => 'revelation',
	);
	return $map;
}

/** Arabic names => slug (with the number where the name carries it). */
function ifo_bx_arabic() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array(
		'التكوين' => 'genesis', 'الخروج' => 'exodus', 'اللاويين' => 'leviticus', 'العدد' => 'numbers', 'التثنية' => 'deuteronomy', 'يشوع' => 'joshua',
		'القضاة' => 'judges', 'قضاة' => 'judges', 'راعوث' => 'ruth', 'صموئيل الأول' => '1-samuel', 'صموئيل الاول' => '1-samuel', 'صموئيل الثانى' => '2-samuel',
		'صموئيل الثاني' => '2-samuel', 'الملوك الأول' => '1-kings', 'الملوك الاول' => '1-kings', 'الملوك الثانى' => '2-kings', 'الملوك الثاني' => '2-kings',
		'أخبار الأيام الأول' => '1-chronicles', 'أخبار الأيام الثانى' => '2-chronicles', 'أخبار الأيام الثاني' => '2-chronicles', 'عزرا' => 'ezra',
		'نحميا' => 'nehemiah', 'أستير' => 'esther', 'استير' => 'esther', 'أيوب' => 'job', 'ايوب' => 'job', 'المزامير' => 'psalms', 'مزامير' => 'psalms',
		'الأمثال' => 'proverbs', 'الامثال' => 'proverbs', 'الجامعة' => 'ecclesiastes', 'نشيد الأنشاد' => 'song-of-solomon', 'اشعياء' => 'isaiah',
		'أشعياء' => 'isaiah', 'إشعياء' => 'isaiah', 'اشعيا' => 'isaiah', 'أشعيا' => 'isaiah', 'إشعيا' => 'isaiah', 'ارميا' => 'jeremiah', 'أرميا' => 'jeremiah',
		'إرميا' => 'jeremiah', 'المراثى' => 'lamentations', 'مراثى' => 'lamentations', 'حزقيال' => 'ezekiel', 'دانيال' => 'daniel', 'هوشع' => 'hosea',
		'يوئيل' => 'joel', 'عاموس' => 'amos', 'عوبديا' => 'obadiah', 'يونان' => 'jonah', 'ميخا' => 'micah', 'ناحوم' => 'nahum', 'حبقوق' => 'habakkuk',
		'صفنيا' => 'zephaniah', 'حجى' => 'haggai', 'حجي' => 'haggai', 'زكريا' => 'zechariah', 'ملاخى' => 'malachi', 'ملاخي' => 'malachi', 'متى' => 'matthew',
		'مرقس' => 'mark', 'لوقا' => 'luke', 'يوحنا' => 'john', 'أعمال الرسل' => 'acts', 'اعمال الرسل' => 'acts', 'رومية' => 'romans',
		'كورنثوس الأولى' => '1-corinthians', 'كورنثوس الاولى' => '1-corinthians', 'كورنثوس الثانية' => '2-corinthians', 'غلاطية' => 'galatians',
		'أفسس' => 'ephesians', 'افسس' => 'ephesians', 'فيلبي' => 'philippians', 'فيلبى' => 'philippians', 'كولوسي' => 'colossians', 'كولوسى' => 'colossians',
		'تسالونيكي الأولى' => '1-thessalonians', 'تسالونيكى الأولى' => '1-thessalonians', 'تسالونيكي الثانية' => '2-thessalonians',
		'تسالونيكى الثانية' => '2-thessalonians', 'تيموثاوس الأولى' => '1-timothy', 'تيموثاوس الثانية' => '2-timothy', 'تيطس' => 'titus',
		'فليمون' => 'philemon', 'العبرانيين' => 'hebrews', 'عبرانيين' => 'hebrews', 'يعقوب' => 'james', 'بطرس الأولى' => '1-peter',
		'بطرس الثانية' => '2-peter', 'يوحنا الأولى' => '1-john', 'يوحنا الثانية' => '2-john', 'يوحنا الثالثة' => '3-john', 'يهوذا' => 'jude',
		'الرؤيا' => 'revelation', 'رؤيا يوحنا' => 'revelation',
	);
	return $map;
}

/** The address of a verse, or '' when the book or chapter is out of range. */
function ifo_bx_url( $slug, $chapter, $verse ) {
	$books = ifo_bx_books();
	if ( ! isset( $books[ $slug ] ) || $chapter < 1 || $chapter > $books[ $slug ] || $verse < 1 ) {
		return '';
	}
	return trailingslashit( (string) ifo_opt( 'bx_base', 'https://thebible.exposed/bible/' ) ) . $slug . '/' . $chapter . '/#v' . $verse;
}

/** Arabic-Indic and Persian digits to ASCII. */
function ifo_bx_digits( $s ) {
	return (int) strtr( $s, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ) );
}

/** One link. */
function ifo_bx_link( $url, $text, $lang = '' ) {
	$attrs = 'ar' === $lang ? ' lang="ar" dir="rtl"' : '';
	return '<a class="ifo-bible-ref" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' . $attrs . '>' . $text
		. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'ifo' ) . '</span></a>';
}

/** Link the references in one run of text (no tags). */
function ifo_bx_text( $text ) {
	static $en = null, $ar = null;
	if ( null === $en ) {
		$names = array_keys( ifo_bx_english() );
		usort( $names, static fn( $a, $b ) => strlen( $b ) - strlen( $a ) );
		$alt = implode( '|', array_map( static fn( $n ) => preg_quote( $n, '/' ), $names ) );
		$ref = '\d{1,3}\s?:\s?\d{1,3}(?:\s?[-–]\s?\d{1,3})?';
		// After a comma or "and" a bare number is a further verse of the same chapter ("John 8:44, 47"), unless a book name follows it ("…, 2 Peter").
		$verse = '\d{1,3}(?:\s?[-–]\s?\d{1,3})?(?![\d:])(?!\s+\p{Lu})';
		$en  = '/\b(?:(?P<n>[123]|I{1,3}|First|Second|Third)\s+)?(?P<b>' . $alt . ')\s(?P<r>' . $ref . ')(?P<more>(?:(?:[;,]\s?|,?\s+(?:and|(?:and|&)amp;|&#038;|&)\s+)' . $ref . '|(?:,\s?|,?\s+(?:and|(?:and|&)amp;|&#038;|&)\s+)' . $verse . ')*)(?![\d:])/u';
		$an  = array_keys( ifo_bx_arabic() );
		usort( $an, static fn( $a, $b ) => strlen( $b ) - strlen( $a ) );
		$aalt = implode( '|', array_map( static fn( $n ) => preg_quote( $n, '/' ), $an ) );
		$ad   = '[٠-٩۰-۹0-9]{1,3}';
		$aref = $ad . '\s*:\s*' . $ad . '(?:\s*(?:ــ|[-–])\s*' . $ad . ')?';
		$averse = $ad . '(?:\s*(?:ــ|[-–])\s*' . $ad . ')?(?![٠-٩۰-۹0-9]|\s*:)';
		$ar   = '/(?<![\p{L}])(?P<pre>(?:و?سفر\s+)?)(?P<b>' . $aalt . ')(?P<sep>\s*،?\s*)(?P<r>' . $aref . ')(?P<more>(?:\s*(?:،|و)\s*(?:' . $aref . '|' . $averse . '))*)(?![٠-٩۰-۹0-9:])/u';
	}

	$text = preg_replace_callback(
		$en,
		static function ( $m ) {
			$names = ifo_bx_english();
			$base  = $names[ $m['b'] ];
			$num   = array( '1' => 1, '2' => 2, '3' => 3, 'I' => 1, 'II' => 2, 'III' => 3, 'First' => 1, 'Second' => 2, 'Third' => 3 )[ $m['n'] ] ?? 0;
			$slug  = $num ? $num . '-' . $base : $base;
			$books = ifo_bx_books();
			if ( ! isset( $books[ $slug ] ) ) {
				// "John" with a number is an epistle; "Samuel" without one is not a book.
				return $m[0];
			}
			$chapter = 0;
			$link    = static function ( $ref, $shown ) use ( $slug, &$chapter ) {
				if ( preg_match( '/^(\d+)\s?:\s?(\d+)/', $ref, $cv ) ) {
					$chapter = (int) $cv[1];
					$verse   = (int) $cv[2];
				} elseif ( $chapter && preg_match( '/^(\d+)/', $ref, $cv ) ) {
					$verse = (int) $cv[1];
				} else {
					return $shown;
				}
				$url = ifo_bx_url( $slug, $chapter, $verse );
				return $url ? ifo_bx_link( $url, $shown ) : $shown;
			};
			$lead = substr( $m[0], 0, strlen( $m[0] ) - strlen( $m['r'] ) - strlen( $m['more'] ) );
			$out  = $link( $m['r'], $lead . $m['r'] );
			if ( '' !== $m['more'] ) {
				$out .= preg_replace_callback( '/\d{1,3}(?:\s?:\s?\d{1,3})?(?:\s?[-–]\s?\d{1,3})?/u', static fn( $x ) => $link( $x[0], $x[0] ), $m['more'] );
			}
			return $out;
		},
		$text
	);

	return preg_replace_callback(
		$ar,
		static function ( $m ) {
			$slug = ifo_bx_arabic()[ $m['b'] ];
			$chapter = 0;
			$link    = static function ( $ref, $shown ) use ( $slug, &$chapter ) {
				if ( preg_match( '/^([٠-٩۰-۹0-9]+)\s*:\s*([٠-٩۰-۹0-9]+)/u', $ref, $cv ) ) {
					$chapter = ifo_bx_digits( $cv[1] );
					$verse   = ifo_bx_digits( $cv[2] );
				} elseif ( $chapter && preg_match( '/^([٠-٩۰-۹0-9]+)/u', $ref, $cv ) ) {
					$verse = ifo_bx_digits( $cv[1] );
				} else {
					return $shown;
				}
				$url = ifo_bx_url( $slug, $chapter, $verse );
				return $url ? ifo_bx_link( $url, $shown, 'ar' ) : $shown;
			};
			$out = $link( $m['r'], $m['pre'] . $m['b'] . $m['sep'] . $m['r'] );
			if ( '' !== $m['more'] ) {
				$out .= preg_replace_callback( '/[٠-٩۰-۹0-9]{1,3}(?:\s*:\s*[٠-٩۰-۹0-9]{1,3})?(?:\s*(?:ــ|[-–])\s*[٠-٩۰-۹0-9]{1,3})?/u', static fn( $x ) => $link( $x[0], $x[0] ), $m['more'] );
			}
			return $out;
		},
		$text
	);
}

/** Link the references in a block of HTML, outside links, headings, code and scripts. */
function ifo_bx_html( $html ) {
	if ( '' === $html || ! preg_match( '/\d\s?:\s?\d|[٠-٩۰-۹]\s*:\s*[٠-٩۰-۹]/u', $html ) ) {
		return $html;
	}
	$parts = preg_split( '/(<(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! $parts ) {
		return $html;
	}
	$skip = 0;
	foreach ( $parts as $i => $part ) {
		if ( '' === $part ) {
			continue;
		}
		if ( '<' === $part[0] ) {
			if ( preg_match( '~^<(/?)(a|h[1-6]|code|pre|script|style|textarea|button|select|option|title)\b~i', $part, $t ) ) {
				$skip += '/' === $t[1] ? -1 : 1;
				$skip  = max( 0, $skip );
			}
			continue;
		}
		if ( 0 === $skip ) {
			$parts[ $i ] = ifo_bx_text( $part );
		}
	}
	return implode( '', $parts );
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! ifo_opt( 'bx_enabled', 1 ) || is_admin() || ! is_singular() || is_feed() ) {
			return $content;
		}
		return ifo_bx_html( $content );
	},
	99
);
