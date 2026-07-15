<?php /** Figshare artifact card: live v2 data via mu-plugin, transient-cached. */
$fig = barba_figshare_article(get_field('doi', get_the_ID()));
?>
<article id="post-<?php the_ID(); ?>" class="card card--figshare">
	<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

	<?php if ($fig): ?>
		<div class="postAbstract"><?php echo barba_excerpt_words($fig['description'], 45, get_the_ID()); ?></div>
		<div class="figs">
			<figure>
				<a target="_blank" rel="noopener" href="<?php echo esc_url($fig['url_public_html']); ?>"><?php echo esc_html(number_format_i18n($fig['views'])); ?></a>
				<figcaption>Views</figcaption>
			</figure>
			<figure>
				<a target="_blank" rel="noopener" href="<?php echo esc_url($fig['url_public_html']); ?>"><?php echo esc_html(number_format_i18n($fig['downloads'])); ?></a>
				<figcaption>Downloads</figcaption>
			</figure>
		</div>
	<?php else: ?>
		<?php the_excerpt(); ?>
	<?php endif; ?>

	<div class="altmetric-embed" data-badge-popover="right" data-badge-type="donut" data-doi="<?php echo esc_attr(get_field('doi', get_the_ID())); ?>" data-condensed="true"></div>

	<footer>
		<a class="cat" href="<?php echo esc_url(home_url('/category/figshare/')); ?>">Figshare</a>
		<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
	</footer>
</article>
