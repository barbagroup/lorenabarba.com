<?php
/**
 * Home feed: masonry grid of posts, Figshare cards, archived tweets,
 * and (page 1 only) the static section cards at randomized positions.
 * The mu-plugin widens the home query to post_type [post, tweet].
 */
get_header(); ?>

<div class="feed-wrap">
	<div id="grid" class="grid">
	<?php
	$paged = max(1, (int) get_query_var('paged'));

	// Static section cards: randomized slots on page 1, matching the old site's quirk.
	$static_cards = [];
	if ((is_front_page() || is_home()) && $paged === 1) {
		$sections = [
			['Research',     home_url('/research/'),      'research'],
			['Publications', home_url('/publications/'),  'publications'],
			['Code',         home_url('/code/'),          'code'],
			['Events',       home_url('/events/'),        'events'],
			['Blog',         home_url('/category/blog/'), 'blog'],
			['People',       home_url('/people/'),        'people'],
		];
		$per_page = (int) get_option('posts_per_page');
		foreach ($sections as $s) {
			$static_cards[] = ['pos' => rand(1, max(2, $per_page)), 'card' => $s];
		}
	}

	$i = 1;
	if (have_posts()): while (have_posts()): the_post();

		// Interleave static cards.
		foreach ($static_cards as $k => $sc) {
			if ($sc['pos'] === $i) {
				get_template_part('template-parts/card', 'static', ['section' => $sc['card']]);
				unset($static_cards[$k]);
			}
		}

		if (get_post_type() === 'tweet') {
			get_template_part('template-parts/card', 'tweet');
		} elseif (in_category('figshare') && function_exists('barba_figshare_article') && get_field('doi', get_the_ID())) {
			get_template_part('template-parts/card', 'figshare');
		} else {
			get_template_part('template-parts/card');
		}

		$i++;
	endwhile; endif;

	// Any static cards whose slot exceeded the post count.
	foreach ($static_cards as $sc) {
		get_template_part('template-parts/card', 'static', ['section' => $sc['card']]);
	}
	?>
	</div>

	<?php global $wp_query;
	if ($wp_query->max_num_pages > 1): ?>
		<div class="load-more-wrap">
			<button class="load-more" data-next="<?php echo esc_url(get_next_posts_page_link()); ?>" data-max="<?php echo (int) $wp_query->max_num_pages; ?>" data-page="<?php echo $paged; ?>">
				Load more
			</button>
		</div>
		<noscript>
			<div class="nav-paged">
				<div><?php next_posts_link('Older entries &raquo;'); ?></div>
				<div><?php previous_posts_link('&laquo; Newer entries'); ?></div>
			</div>
		</noscript>
	<?php endif; ?>
</div>

<?php get_footer(); ?>
