<?php
/**
 * Events: one continuous timeline grouped by year with sticky year rail.
 * Replaces the six hand-maintained year-bracket pages of the old site.
 * Events are an `event` CPT (mu-plugin): title = description line,
 * meta event_date (Y-m-d, sorting), date_display ("Jan. 22–23"),
 * badge ('' | milestone | canceled | postponed).
 */
get_header();

$events = get_posts([
	'post_type'      => 'event',
	'posts_per_page' => -1,
	'meta_key'       => 'event_date',
	'orderby'        => 'meta_value',
	'order'          => 'DESC',
]);

$by_year = [];
foreach ($events as $e) {
	$date = get_post_meta($e->ID, 'event_date', true);
	$year = $date ? (int) substr($date, 0, 4) : 0;
	$by_year[$year][] = $e;
}
krsort($by_year);
?>

<div class="archive-page">
	<main>
		<h1>Events</h1>
		<p class="lede">Conferences, invited talks, student milestones, and visitors &mdash; the group's activity, year by year.</p>

		<?php foreach ($by_year as $year => $entries): ?>
			<section class="year-section" id="y<?php echo esc_attr($year ?: 'undated'); ?>">
				<h2><?php echo $year ?: 'Undated'; ?></h2>
				<ul class="timeline">
					<?php foreach ($entries as $e):
						$badge  = get_post_meta($e->ID, 'badge', true);
						$dd     = get_post_meta($e->ID, 'date_display', true);
						$muted  = in_array($badge, ['canceled', 'postponed'], true); ?>
						<li<?php echo $muted ? ' class="is-muted"' : ''; ?>>
							<span class="date">
								<?php echo esc_html($dd); ?>
								<?php if ($badge === 'milestone'): ?><span class="badge badge--milestone">Milestone</span><?php endif; ?>
								<?php if ($badge === 'canceled'): ?><span class="badge badge--canceled">Canceled</span><?php endif; ?>
								<?php if ($badge === 'postponed'): ?><span class="badge badge--canceled">Postponed</span><?php endif; ?>
							</span>
							<span class="what"><?php echo wp_kses_post($e->post_content ?: $e->post_title); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	</main>

	<aside class="year-rail" aria-label="Jump to year">
		<h3>Years</h3>
		<ol>
			<?php foreach (array_keys($by_year) as $year): ?>
				<li><a href="#y<?php echo esc_attr($year ?: 'undated'); ?>"><?php echo $year ?: '—'; ?></a></li>
			<?php endforeach; ?>
		</ol>
	</aside>
</div>

<?php get_footer(); ?>
