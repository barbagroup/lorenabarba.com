<?php get_header(); ?>

<main class="content-narrow">
<?php while (have_posts()): the_post(); ?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<h1 class="entry-title"><?php the_title(); ?></h1>
		<div class="entry-meta">
			<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
			<?php if (in_category('blog')): ?>
				&middot; <a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>"><?php the_author(); ?></a>
			<?php endif; ?>
			<?php $cat = get_the_category();
			if (!empty($cat)): ?>
				&middot; <a href="<?php echo esc_url(get_category_link($cat[0]->term_id)); ?>"><?php echo esc_html($cat[0]->name); ?></a>
			<?php endif; ?>
		</div>

		<?php if (has_post_thumbnail()): ?>
			<figure class="entry-thumb"><?php the_post_thumbnail('large'); ?></figure>
		<?php endif; ?>

		<div class="entry-content">
			<?php the_content(); ?>
			<?php
			// Figshare single view: description, files, links from the v2 API.
			if (in_category('figshare') && function_exists('barba_figshare_single')) {
				barba_figshare_single(get_the_ID());
			}
			?>
		</div>
		<?php barba_license_notice(); ?>
	</article>

	<?php if (get_comments_number() > 0) comments_template(); ?>
<?php endwhile; ?>
</main>

<?php get_footer(); ?>
