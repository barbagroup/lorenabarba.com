<?php
/**
 * Plugin Name: Barba Core
 * Description: Content model and integrations for lorenabarba.com — publication, event, and tweet post types; [pub] shortcode; Figshare v2 API with transient caching. Lives in mu-plugins so the content model survives theme changes.
 * Version: 1.0.0
 * Author: Lorena A. Barba Group
 */

defined('ABSPATH') || exit;

// ====================================================================
// Custom post types
// ====================================================================

add_action('init', function () {

	// Publications (ported from the old theme; same slug, same capabilities).
	register_post_type('publication', [
		'labels' => [
			'name'          => 'Publications',
			'singular_name' => 'Publication',
			'add_new_item'  => 'Add New Publication',
			'search_items'  => 'Search publications',
		],
		'description'         => 'Publications database',
		'supports'            => ['title'],
		'public'              => true,
		'has_archive'         => 'publications',
		'rewrite'             => ['slug' => 'publication', 'with_front' => false],
		'menu_position'       => 5,
		'menu_icon'           => 'dashicons-media-document',
		'exclude_from_search' => false,
		'capability_type'     => 'page',
		'map_meta_cap'        => true,
	]);

	// Events (new: replaces the hand-maintained year-bracket pages).
	register_post_type('event', [
		'labels' => [
			'name'          => 'Events',
			'singular_name' => 'Event',
			'add_new_item'  => 'Add New Event',
		],
		'supports'            => ['title', 'editor'],
		'public'              => true,
		'publicly_queryable'  => true, // required for the archive page to resolve
		'has_archive'         => 'events',
		'rewrite'             => ['slug' => 'event', 'with_front' => false],
		'menu_position'       => 6,
		'menu_icon'           => 'dashicons-calendar-alt',
		'exclude_from_search' => true,
	]);

	// Archived tweets (documentary record of the pre-2023 Twitter cache).
	register_post_type('tweet', [
		'labels' => [
			'name'          => 'Archived Tweets',
			'singular_name' => 'Archived Tweet',
		],
		'supports'            => ['editor'],
		'public'              => false,
		'show_ui'             => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'exclude_from_search' => true,
	]);
}, 0);

// Event meta (plain post meta; editable via the Custom Fields box or ACF later).
add_action('init', function () {
	foreach (['event_date', 'date_display', 'badge'] as $key) {
		register_post_meta('event', $key, ['type' => 'string', 'single' => true, 'show_in_rest' => true]);
	}
});

// ====================================================================
// Home feed: interleave archived tweets with posts
// ====================================================================

add_action('pre_get_posts', function (WP_Query $q) {
	if (!is_admin() && $q->is_main_query() && ($q->is_home() || $q->is_front_page())) {
		$q->set('post_type', ['post', 'tweet']);
	}
});

// Tweets are excluded from feeds even though they share the home query.
add_action('pre_get_posts', function (WP_Query $q) {
	if ($q->is_feed()) {
		$q->set('post_type', 'post');
	}
});

// ====================================================================
// Figshare API v2 (with stale-tolerant transient cache)
// ====================================================================

const BARBA_FIG_TTL = 12 * HOUR_IN_SECONDS;   // freshness window
const BARBA_FIG_KEEP = 30 * DAY_IN_SECONDS;   // how long stale data is retained

/**
 * Resolve a stored DOI (e.g. "10.6084/m9.figshare.92887") or bare article ID
 * to a normalized article array: description, files, links, views, downloads,
 * url_public_html. Returns null only if nothing cached AND the API fails.
 */
function barba_figshare_article(string $doi_or_id): ?array {
	$doi_or_id = trim($doi_or_id);
	if (!preg_match('/(?:figshare\.)?(\d+)(?:\.v\d+)?$/', $doi_or_id, $m)) {
		return null;
	}
	$id  = $m[1];
	$key = 'barba_fig_' . $id;

	$cached = get_transient($key);
	if (is_array($cached) && (time() - ($cached['fetched'] ?? 0)) < BARBA_FIG_TTL) {
		return $cached['data'];
	}

	$data = barba_figshare_fetch($id);
	if ($data !== null) {
		set_transient($key, ['data' => $data, 'fetched' => time()], BARBA_FIG_KEEP);
		return $data;
	}

	// API failed: serve stale data rather than an empty card.
	return is_array($cached) ? $cached['data'] : null;
}

function barba_figshare_fetch(string $id): ?array {
	$article = barba_figshare_record($id);
	if (!$article) return null;

	// V3 nests ITBM metadata (title, description, authors, keywords, licence,
	// related materials) under a "fields" container; V2 keeps them flat at the
	// top level. Read from "fields" when present, else from the record itself.
	// Entity attributes (id, doi, url, files) and the Stats API are unchanged
	// between V2 and V3, per figshare's V3 migration docs (Dec 2026).
	$fields = (isset($article['fields']) && is_array($article['fields'])) ? $article['fields'] : $article;
	$pick = fn(string $k, $default = null) => $fields[$k] ?? $article[$k] ?? $default;

	$views = barba_figshare_get("https://stats.figshare.com/total/views/article/{$id}");
	$dls   = barba_figshare_get("https://stats.figshare.com/total/downloads/article/{$id}");

	// Links: V2 exposes a flat "references" array of URL strings; V3 may instead
	// carry structured "related_materials". Normalize both to an array of URLs.
	$links = $pick('references');
	if (!$links) {
		$links = [];
		foreach ((array) $pick('related_materials', []) as $r) {
			if (is_array($r))       { $u = $r['identifier'] ?? $r['link'] ?? ''; if ($u) $links[] = $u; }
			elseif (is_string($r))  { $links[] = $r; }
		}
	}

	return [
		'id'              => $id,
		'title'           => $pick('title', ''),
		'description'     => $pick('description', ''),
		'doi'             => $pick('doi', ''),
		'url_public_html' => $article['url_public_html'] ?? $pick('url_public_html') ?? "https://figshare.com/articles/{$id}",
		'files'           => array_map(fn($f) => [
			'name' => $f['name'] ?? '',
			'url'  => $f['download_url'] ?? '',
			'size' => $f['size'] ?? 0,
		], $article['files'] ?? $pick('files', [])),
		'links'           => array_values((array) $links),
		'views'           => (int) ($views['totals'] ?? 0),
		'downloads'       => (int) ($dls['totals'] ?? 0),
	];
}

/**
 * Fetch an item/article record, surviving the V2->V3 transition (figshare.com
 * migrates Nov 30 - Dec 14, 2026; after Dec 14 integrations must use V3).
 * Tries V3 /items first and accepts it only if it carries a title; otherwise
 * falls back to V2 /articles. Item IDs are identical across both versions, so
 * no deadline-day switch is needed — this self-heals when figshare flips.
 */
function barba_figshare_record(string $id): ?array {
	$v3 = barba_figshare_get("https://api.figshare.com/v3/items/{$id}");
	if (is_array($v3)) {
		$f = (isset($v3['fields']) && is_array($v3['fields'])) ? $v3['fields'] : $v3;
		if (!empty($f['title'])) return $v3;
	}
	return barba_figshare_get("https://api.figshare.com/v2/articles/{$id}");
}

function barba_figshare_get(string $url): ?array {
	$res = wp_remote_get($url, ['timeout' => 8, 'user-agent' => 'lorenabarba.com (barba-core)']);
	if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) return null;
	$json = json_decode(wp_remote_retrieve_body($res), true);
	return is_array($json) ? $json : null;
}

/** Single-post view: description, files, links (ported from figshare.php, v2). */
function barba_figshare_single(int $post_id): void {
	$doi = function_exists('get_field') ? (string) get_field('doi', $post_id) : '';
	if (!$doi) return;
	$fig = barba_figshare_article($doi);
	if (!$fig) return;

	echo '<div class="figs">';
	echo '<figure><a target="_blank" rel="noopener" href="' . esc_url($fig['url_public_html']) . '">'
		. esc_html(number_format_i18n($fig['views'])) . '<figcaption>Views</figcaption></a></figure>';
	echo '<figure><a target="_blank" rel="noopener" href="' . esc_url($fig['url_public_html']) . '">'
		. esc_html(number_format_i18n($fig['downloads'])) . '<figcaption>Downloads</figcaption></a></figure>';
	echo '</div>';

	// Explicit, discoverable link to the canonical Figshare record: previews the
	// files in-browser (no download) and is the citable DOI home of the artifact.
	echo '<p class="figshare-actions">';
	echo '<a class="figshare-view" target="_blank" rel="noopener" href="' . esc_url($fig['url_public_html']) . '">View on Figshare&#8239;&#8599;</a>';
	if (!empty($fig['doi'])) {
		echo ' <span class="figshare-doi"><a target="_blank" rel="noopener" href="' . esc_url('https://doi.org/' . $fig['doi']) . '">doi.org/' . esc_html($fig['doi']) . '</a></span>';
	}
	echo '</p>';

	if ($fig['description']) {
		echo '<h3>Description</h3><div>' . wp_kses_post($fig['description']) . '</div>';
	}
	if ($fig['files']) {
		echo '<h3>Files</h3><ul>';
		foreach ($fig['files'] as $f) {
			echo '<li><a href="' . esc_url($f['url']) . '">' . esc_html($f['name']) . '</a></li>';
		}
		echo '</ul>';
	}
	if ($fig['links']) {
		echo '<h3>Links</h3><ul>';
		foreach ($fig['links'] as $link) {
			echo '<li><a href="' . esc_url($link) . '">' . esc_html($link) . '</a></li>';
		}
		echo '</ul>';
	}
}

// ====================================================================
// Publication citation + [pub] shortcode (ported from pub.php, escaped)
// ====================================================================

function barba_pub_citation(int $id): string {
	$f = fn(string $k) => function_exists('get_field') ? get_field($k, $id) : get_post_meta($id, $k, true);
	$out = '';

	if ($f('invited_to_conference')) $out .= '<span class="invited">Invited: </span>';

	$out .= '<span class="title">&ldquo;' . esc_html(get_the_title($id)) . '&rdquo;</span>, ';

	$authors = (array) $f('authors');
	$names = array_filter(array_map(fn($a) => $a['author'] ?? '', $authors));
	$out .= esc_html(implode(', ', $names)) . ($names ? '.' : '');

	if ($f('conference_title')) {
		$conf = '<span class="venue">' . esc_html($f('conference_title')) . '</span>';
		$out .= ' ' . ($f('conference_link')
			? '<a href="' . esc_url($f('conference_link')) . '" target="_blank" rel="noopener">' . $conf . '</a>'
			: $conf);
	}
	if ($f('conference_organization')) $out .= ' organized by ' . esc_html($f('conference_organization'));
	if ($f('submitted'))               $out .= ' <em>Submitted</em>.';
	if ($f('journal_title'))           $out .= ' <span class="venue">' . esc_html($f('journal_title')) . '</span>,';
	if ($f('journal_volume'))          $out .= ' <strong>' . esc_html($f('journal_volume')) . '</strong>';
	if ($f('journal_number'))          $out .= '(' . esc_html($f('journal_number')) . ')';
	if ($f('journal_pages'))           $out .= ':' . esc_html($f('journal_pages'));

	if ($f('date_month') && $f('date_year')) {
		$out .= ' (' . esc_html($f('date_month') . ' ' . $f('date_year')) . ')';
	} elseif ($f('date_year')) {
		$out .= ' (' . esc_html($f('date_year')) . ')';
	}
	if ($f('organization'))       $out .= ', ' . esc_html($f('organization'));
	if ($f('conference_address')) $out .= ', ' . esc_html($f('conference_address'));
	$out .= '.';

	$links = [];
	if ($f('doi')) {
		$links[] = '<a href="' . esc_url('https://doi.org/' . $f('doi')) . '" target="_blank" rel="noopener">' . esc_html($f('doi')) . '</a>';
	}
	if ($f('arxiv_id')) {
		$links[] = '<a href="' . esc_url('https://arxiv.org/abs/' . $f('arxiv_id')) . '" target="_blank" rel="noopener">arXiv:' . esc_html($f('arxiv_id')) . '</a>';
	}
	if ($f('attached_media')) {
		$media = $f('attached_media');
		$url = is_array($media) ? ($media['url'] ?? '') : (string) $media;
		if ($url) $links[] = '<a href="' . esc_url($url) . '">PDF</a>';
	}
	foreach ((array) $f('external_links') as $ext) {
		if (!empty($ext['link'])) {
			$label = $ext['label'] ?? $ext['link'];
			$links[] = '<a href="' . esc_url($ext['link']) . '" target="_blank" rel="noopener">' . esc_html($label) . '</a>';
		}
	}
	if ($links) $out .= ' <span class="links">' . implode(' // ', $links) . '</span>';

	if ($f('note')) $out .= '<div class="pub-note">' . wp_kses_post($f('note')) . '</div>';

	return $out;
}

add_shortcode('pub', function ($atts) {
	if (empty($atts['id'])) return '';
	$ids = array_map('intval', explode(',', $atts['id']));
	$out = '<ul class="pub-list">';
	foreach ($ids as $id) {
		if (get_post_type($id) === 'publication') {
			$out .= '<li class="pub">' . barba_pub_citation($id) . '</li>';
		}
	}
	return $out . '</ul>';
});

// ====================================================================
// Redirects: old year-bracket URLs → year anchors on the new archives
// ====================================================================

// Single-event URLs have no template of their own; send them to the timeline year.
add_action('template_redirect', function () {
	if (is_singular('event')) {
		$date = get_post_meta(get_the_ID(), 'event_date', true);
		$anchor = $date ? '#y' . substr($date, 0, 4) : '';
		wp_redirect(home_url('/events/' . $anchor), 301);
		exit;
	}
});

add_action('template_redirect', function () {
	if (!is_404()) return;
	$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');

	$map = [
		// publications brackets (old slugs were inconsistent; map them explicitly)
		'publications/2003-2007' => '/publications/#y2003',
		'publications/2009-2010' => '/publications/#y2008',
		'publications/2012-2'    => '/publications/#y2011',
		'publications/2013-2'    => '/publications/#y2013',
		'publications/2015-2'    => '/publications/#y2015',
		'publications/2017-2'    => '/publications/#y2017',
		'publications/2019-2'    => '/publications/#y2019',
		'publications/2021-2022' => '/publications/#y2021',
		'publications/2023-2024' => '/publications/#y2023',
		// events brackets
		'events/2008-2010' => '/events/#y2008',
		'events/2011-2012' => '/events/#y2011',
		'events/2013-2'    => '/events/#y2013',
		'events/2015-2016' => '/events/#y2015',
		'events/2017-2018' => '/events/#y2017',
		'events/2019-2020' => '/events/#y2019',
	];

	if (isset($map[$path])) {
		wp_redirect(home_url($map[$path]), 301);
		exit;
	}
});
