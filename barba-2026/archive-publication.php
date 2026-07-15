<?php
/**
 * Publications: one page for the entire database, grouped by year,
 * with type chips + keyword filter + sticky year rail (archive.js).
 * Replaces the nine year-bracket sub-pages of the old site.
 */
get_header();

// All publications, sorted by year desc then month.
$pubs = get_posts([
	'post_type'      => 'publication',
	'posts_per_page' => -1,
	'meta_key'       => 'date_year',
	'orderby'        => 'meta_value_num',
	'order'          => 'DESC',
]);

// Group by year and collect the types actually present (the old page.php
// broke because it assumed types that did not exist; we derive them instead).
$by_year = [];
$types   = [];
foreach ($pubs as $p) {
	$year = (int) get_field('date_year', $p->ID) ?: 0;
	$type = get_field('category', $p->ID) ?: 'Other';
	$by_year[$year][] = $p;
	$types[$type] = true;
}
krsort($by_year);
$types = array_keys($types);
sort($types);

$slug = fn(string $t): string => sanitize_title($t);
?>

<div class="archive-page">
	<main>
		<h1>Publications</h1>
		<p class="lede">The complete publications database of the Barba group: journal articles, conference papers, presentations, and open research artifacts.</p>

		<div class="filters" role="toolbar" aria-label="Filter publications">
			<button class="chip active" data-type="all">All</button>
			<?php foreach ($types as $t): ?>
				<button class="chip" data-type="<?php echo esc_attr($slug($t)); ?>"><?php echo esc_html($t); ?></button>
			<?php endforeach; ?>
			<span class="searchbox">
				<label class="screen-reader-text" for="archive-q">Filter by keyword</label>
				<input type="search" id="archive-q" placeholder="Filter by keyword or author&hellip;">
			</span>
		</div>
		<p class="filter-count" id="filter-count"></p>

		<?php foreach ($by_year as $year => $entries): ?>
			<section class="year-section" id="y<?php echo esc_attr($year ?: 'undated'); ?>">
				<h2><?php echo $year ?: 'Undated'; ?></h2>
				<ul class="pub-list">
					<?php foreach ($entries as $p):
						$type = get_field('category', $p->ID) ?: 'Other'; ?>
						<li class="pub" data-filterable data-type="<?php echo esc_attr($slug($type)); ?>">
							<?php echo barba_pub_citation($p->ID); ?>
							<span class="type-badge"><?php echo esc_html($type); ?></span>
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
