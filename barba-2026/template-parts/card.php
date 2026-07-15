<?php /** Standard post card. */
$cat = get_the_category();
$primary = $cat[0] ?? null; ?>
<article id="post-<?php the_ID(); ?>" class="card card--post">
	<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

	<?php if (in_category('blog')): ?>
		<div class="meta author"><a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>"><?php the_author(); ?></a></div>
	<?php endif; ?>

	<?php if (has_post_thumbnail()): ?>
		<a class="thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium'); ?></a>
		<?php
		$thumb_caption = get_post(get_post_thumbnail_id())->post_excerpt ?? '';
		if ($primary && $primary->slug === 'gallery' && $thumb_caption) {
			echo '<p class="wp-caption-text">' . esc_html($thumb_caption) . '</p>';
		}
		?>
	<?php endif; ?>

	<?php if (!$primary || $primary->slug !== 'gallery') the_excerpt(); ?>

	<footer>
		<?php if ($primary): ?>
			<a class="cat" href="<?php echo esc_url(get_category_link($primary->term_id)); ?>"><?php echo esc_html($primary->name); ?></a>
		<?php endif; ?>
		<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
	</footer>
</article>
