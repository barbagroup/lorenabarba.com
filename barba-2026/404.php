<?php get_header(); ?>

<main class="content-narrow">
	<h1>Page not found</h1>
	<p>The page you were looking for isn't here. It may have moved when the site was rebuilt; the search below looks across everything, including publications.</p>
	<form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
		<label class="screen-reader-text" for="s404">Search</label>
		<input type="search" id="s404" name="s" placeholder="Search the site">
		<button class="chip" type="submit">Search</button>
	</form>
</main>

<?php get_footer(); ?>
