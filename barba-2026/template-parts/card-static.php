<?php /** Static section card: [label, url, icon]. */
[$label, $url, $icon] = $args['section']; ?>
<article class="card card--static">
	<h2><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></h2>
	<a href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($label); ?>"><?php echo barba_icon($icon); ?></a>
</article>
