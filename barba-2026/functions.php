<?php
/**
 * Barba 2026 theme setup.
 * Content-model code (publication/tweet/event CPTs, Figshare API, [pub] shortcode)
 * lives in the mu-plugin (barba-core.php), NOT here, so it survives theme changes.
 */

// ---------- Setup ----------
add_action('after_setup_theme', function () {
	add_theme_support('automatic-feed-links');
	add_theme_support('post-thumbnails');
	add_theme_support('title-tag');
	add_theme_support('html5', ['search-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
});

// ---------- Search Console verification ----------
add_action('wp_head', function () {
	echo '<meta name="google-site-verification" content="oyh4hmroomHpRJl2AOCykH7gbowKxVMSfw70CiU4Lhk">' . "\n";
});

// ---------- Assets ----------
add_action('wp_enqueue_scripts', function () {
	$ver = wp_get_theme()->get('Version');
	wp_enqueue_style('barba', get_stylesheet_uri(), [], $ver);

	if (is_home() || is_front_page() || is_archive() || is_search()) {
		wp_enqueue_script('barba-grid', get_template_directory_uri() . '/js/grid.js', [], $ver, true);
	}
	if (is_post_type_archive('publication') || is_post_type_archive('event')) {
		wp_enqueue_script('barba-archive', get_template_directory_uri() . '/js/archive.js', [], $ver, true);
	}
});

// ---------- KaTeX: math rendering for legacy $$...$$ posts ----------
// Loads only on singular views whose content contains math. Prefers a
// self-hosted copy at theme/katex/ if present; falls back to jsDelivr CDN.
add_action('wp_enqueue_scripts', function () {
	if (!is_singular()) return;
	$post = get_post();
	if (!$post) return;
	if (strpos($post->post_content, '$$') === false && strpos($post->post_content, '\\(') === false && strpos($post->post_content, '\\[') === false) return;

	$base = file_exists(get_template_directory() . '/katex/katex.min.js')
		? get_template_directory_uri() . '/katex'
		: 'https://cdn.jsdelivr.net/npm/katex@0.16.21/dist';

	wp_enqueue_style('katex', $base . '/katex.min.css', [], null);
	wp_enqueue_script('katex', $base . '/katex.min.js', [], null, true);
	wp_enqueue_script('katex-auto', $base . '/contrib/auto-render.min.js', ['katex'], null, true);
	wp_add_inline_script('katex-auto',
		'document.addEventListener("DOMContentLoaded",function(){var el=document.querySelector(".entry-content");if(el&&window.renderMathInElement){renderMathInElement(el,{delimiters:[' .
		'{left:"$$$",right:"$$$",display:true},' .
		'{left:"\\\\[",right:"\\\\]",display:true},' .
		'{left:"$$",right:"$$",display:false},' .
		'{left:"\\\\(",right:"\\\\)",display:false}' .
		'],throwOnError:false});}});');
});

// ---------- Excerpts ----------
add_filter('excerpt_more', function () {
	return '&hellip; <a href="' . esc_url(get_permalink()) . '">Continue &raquo;</a>';
});
add_filter('excerpt_length', fn() => 45);

// Word-limited excerpt for API-sourced text (Figshare descriptions).
function barba_excerpt_words(string $text, int $limit, int $post_id): string {
	$text  = wp_strip_all_tags($text);
	$words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
	if (count($words) > $limit) {
		$text = implode(' ', array_slice($words, 0, $limit)) . '&hellip; ';
	}
	return esc_html($text) . ' <a href="' . esc_url(get_permalink($post_id)) . '">Continue &raquo;</a>';
}

// ---------- Feed thumbnails (ported from old theme) ----------
function barba_rss_thumbnail($content) {
	global $post;
	if ($post && has_post_thumbnail($post->ID)) {
		$content = get_the_post_thumbnail($post->ID, 'medium') . $content;
	}
	return $content;
}
add_filter('the_excerpt_rss', 'barba_rss_thumbnail');
add_filter('the_content_feed', 'barba_rss_thumbnail');

// ---------- Inline SVG icons ----------
/**
 * Placeholder geometry, consistent 24px grid; swap paths for final art without
 * touching templates. Usage: barba_icon('research', 'extra-class').
 */
function barba_icon(string $name, string $class = ''): string {
	$icons = [
		'research'     => '<circle cx="12" cy="12" r="2.2"/><ellipse cx="12" cy="12" rx="10" ry="4.2" fill="none" stroke="currentColor" stroke-width="1.6"/><ellipse cx="12" cy="12" rx="10" ry="4.2" fill="none" stroke="currentColor" stroke-width="1.6" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="10" ry="4.2" fill="none" stroke="currentColor" stroke-width="1.6" transform="rotate(120 12 12)"/>',
		'blog'         => '<path d="M3 17.2V21h3.8L18 9.8 14.2 6 3 17.2zM20.7 7.1c.4-.4.4-1 0-1.4l-2.4-2.4c-.4-.4-1-.4-1.4 0l-1.8 1.8 3.8 3.8 1.8-1.8z"/>',
		'publications' => '<path d="M6 2h9l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm8 1.5V8h4.5L14 3.5zM7 12h10v1.6H7V12zm0 4h10v1.6H7V16zm0-8h5v1.6H7V8z"/>',
		'code'         => '<path d="M9.5 3A2.5 2.5 0 0 1 12 5.5V7h5a1 1 0 0 1 1 1v4h-1.5a2.5 2.5 0 0 0 0 5H18v3a1 1 0 0 1-1 1h-4v-1.5a2.5 2.5 0 0 0-5 0V21H4a1 1 0 0 1-1-1v-4h1.5a2.5 2.5 0 0 0 0-5H3V8a1 1 0 0 1 1-1h5V5.5A2.5 2.5 0 0 1 9.5 3z" transform="scale(1.05) translate(-0.5,-0.5)"/>',
		'events'       => '<path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm-2 8h14v10H5V10zm2 2v2h2v-2H7zm4 0v2h2v-2h-2zm4 0v2h2v-2h-2zM7 16v2h2v-2H7zm4 0v2h2v-2h-2z"/>',
		'people'       => '<path d="M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zm7 .5a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM2 20c0-3.3 3.1-5.5 7-5.5s7 2.2 7 5.5v1H2v-1zm15.5 1v-1c0-1.6-.6-3-1.6-4.1.7-.2 1.4-.4 2.1-.4 2.8 0 5 1.7 5 4v1.5h-5.5z"/>',
		'grid'         => '<path d="M3 3h5v5H3V3zm6.5 0h5v5h-5V3zM16 3h5v5h-5V3zM3 9.5h5v5H3v-5zm6.5 0h5v5h-5v-5zm6.5 0h5v5h-5v-5zM3 16h5v5H3v-5zm6.5 0h5v5h-5v-5zm6.5 0h5v5h-5v-5z"/>',
		'rss'          => '<path d="M4 4a16 16 0 0 1 16 16h-3A13 13 0 0 0 4 7V4zm0 6a10 10 0 0 1 10 10h-3a7 7 0 0 0-7-7v-3zm2.5 6.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z"/>',
		'github'       => '<path d="M12 2a10 10 0 0 0-3.2 19.5c.5.1.7-.2.7-.5v-1.8c-2.8.6-3.4-1.2-3.4-1.2-.5-1.2-1.1-1.5-1.1-1.5-.9-.6.1-.6.1-.6 1 .1 1.5 1 1.5 1 .9 1.5 2.4 1.1 3 .8.1-.7.4-1.1.6-1.4-2.2-.3-4.6-1.1-4.6-5 0-1.1.4-2 1-2.7-.1-.2-.4-1.3.1-2.6 0 0 .8-.3 2.7 1a9.4 9.4 0 0 1 5 0c1.9-1.3 2.7-1 2.7-1 .5 1.3.2 2.4.1 2.6.6.7 1 1.6 1 2.7 0 3.9-2.4 4.7-4.6 5 .4.3.7.9.7 1.9V21c0 .3.2.6.7.5A10 10 0 0 0 12 2z"/>',
		'search'       => '<path d="M10 2a8 8 0 1 0 4.9 14.3l5.4 5.4 1.4-1.4-5.4-5.4A8 8 0 0 0 10 2zm0 2.5a5.5 5.5 0 1 1 0 11 5.5 5.5 0 0 1 0-11z"/>',
		'discuss'      => '<path d="M4 3h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H8l-5 4V4a1 1 0 0 1 1-1z"/>',
		'tweet'        => '<path d="M22 5.9c-.7.3-1.5.6-2.3.7.8-.5 1.5-1.3 1.8-2.3-.8.5-1.7.8-2.6 1a4.1 4.1 0 0 0-7 3.7A11.6 11.6 0 0 1 3.4 4.7a4.1 4.1 0 0 0 1.3 5.5c-.7 0-1.3-.2-1.9-.5v.1c0 2 1.4 3.6 3.3 4a4.2 4.2 0 0 1-1.9.1 4.1 4.1 0 0 0 3.8 2.9A8.2 8.2 0 0 1 2 18.5a11.6 11.6 0 0 0 6.3 1.8c7.5 0 11.7-6.3 11.7-11.7v-.5c.8-.6 1.5-1.3 2-2.2z"/>',
	];
	if (!isset($icons[$name])) return '';
	$class = $class ? ' ' . esc_attr($class) : '';
	return '<svg class="icon' . $class . '" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">' . $icons[$name] . '</svg>';
}

// ---------- Nav helper ----------
function barba_nav_items(): array {
	return [
		'/research/'          => 'Research',
		'/publications/'      => 'Publications',
		'/code/'              => 'Code',
		'/events/'            => 'Events',
		'/category/blog/'     => 'Blog',
		'/people/'            => 'People',
	];
}

// ---------- License notice (CC BY 4.0, ported from the old site) ----------
function barba_license_notice(): void {
	echo '<aside class="license-note"><span class="cc-badge" aria-hidden="true">CC BY 4.0</span>'
		. 'Except where otherwise noted, content on this site is licensed under a '
		. '<a href="https://creativecommons.org/licenses/by/4.0/" rel="license">Creative Commons Attribution 4.0 International License</a>.'
		. '</aside>';
}

// ---------- Comments: archived, read-only ----------
// Comments stay visible; forms are removed site-wide (see comments.php).
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
