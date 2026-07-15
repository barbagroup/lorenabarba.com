<?php get_header(); ?>

<main class="content-narrow">
<?php while (have_posts()): the_post(); ?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<h1 class="entry-title"><?php the_title(); ?></h1>
		<div class="entry-content"><?php the_content(); ?></div>
		<?php barba_license_notice(); ?>
	</article>
<?php endwhile; ?>
</main>

<?php get_footer(); ?>
