<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="<?php echo esc_url(get_template_directory_uri()); ?>/favicon.ico">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>

<header class="site-header">
	<a class="site-mark" href="<?php echo esc_url(home_url('/')); ?>">
		<span class="mark-first">Lorena A.</span> <span class="mark-rest">Barba group</span>
	</a>
	<nav class="site-nav" aria-label="Primary">
		<ul>
			<?php foreach (barba_nav_items() as $path => $label):
				$current = trailingslashit($_SERVER['REQUEST_URI'] ?? '') === $path ? ' class="current"' : ''; ?>
				<li<?php echo $current; ?>><a href="<?php echo esc_url(home_url($path)); ?>"><?php echo esc_html($label); ?></a></li>
			<?php endforeach; ?>
			<li>
				<details class="header-search">
					<summary aria-label="Search the site" title="Search"><?php echo barba_icon('search'); ?></summary>
					<form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
						<label class="screen-reader-text" for="header-s">Search</label>
						<input type="search" id="header-s" name="s" placeholder="Search posts, publications, events&hellip;" value="<?php echo esc_attr(get_search_query()); ?>">
						<button type="submit" class="chip">Search</button>
					</form>
				</details>
			</li>
		</ul>
	</nav>
</header>
<script>
(function () {
	var d = document.querySelector('.header-search');
	if (!d) return;
	d.addEventListener('toggle', function () {
		if (d.open) d.querySelector('input').focus();
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') d.open = false; });
	document.addEventListener('click', function (e) { if (d.open && !d.contains(e.target)) d.open = false; });
})();
</script>
