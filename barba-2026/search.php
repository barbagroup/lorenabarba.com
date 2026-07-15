<?php get_header(); ?>

<div class="feed-wrap">
	<h1>Search: &ldquo;<?php echo esc_html(get_search_query()); ?>&rdquo;</h1>
	<div id="grid" class="grid">
	<?php if (have_posts()): while (have_posts()): the_post();
		if (get_post_type() === 'publication' && function_exists('barba_pub_citation')) {
			$year = function_exists('get_field') ? get_field('date_year', get_the_ID()) : '';
			$url  = home_url('/publications/' . ($year ? '#y' . $year : ''));
			echo '<article class="card">';
			echo '<h2><a href="' . esc_url($url) . '">' . esc_html(get_the_title()) . '</a></h2>';
			echo '<ul class="pub-list"><li class="pub">' . barba_pub_citation(get_the_ID()) . '</li></ul>';
			echo '<footer><a class="cat" href="' . esc_url(home_url('/publications/')) . '">Publication</a>';
			echo ($year ? '<time>' . esc_html($year) . '</time>' : '') . '</footer>';
			echo '</article>';
		} else {
			get_template_part('template-parts/card');
		}
	endwhile; else: ?>
		<p>Nothing found. Try a different term.</p>
	<?php endif; ?>
	</div>
	<div class="nav-paged">
		<div><?php next_posts_link('More results &raquo;'); ?></div>
		<div><?php previous_posts_link('&laquo; Previous'); ?></div>
	</div>
</div>

<?php get_footer(); ?>
