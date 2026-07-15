<?php /** Archived tweet card: documentary record from the pre-2023 Twitter cache. */
$tweet_id = get_post_meta(get_the_ID(), 'tweet_id', true);
$username = get_post_meta(get_the_ID(), 'tweet_username', true) ?: 'lorenaabarba';
?>
<article id="post-<?php the_ID(); ?>" class="card card--tweet">
	<div class="tweet-head">
		<?php echo barba_icon('tweet'); ?>
		<span class="badge-archived">Archived tweet</span>
	</div>
	<p class="tweet-text"><?php echo wp_kses_post(get_the_content()); ?></p>
	<footer>
		<?php if ($tweet_id): ?>
			<a href="<?php echo esc_url("https://twitter.com/{$username}/status/{$tweet_id}"); ?>" target="_blank" rel="noopener">@<?php echo esc_html($username); ?></a>
		<?php else: ?>
			<span>@<?php echo esc_html($username); ?></span>
		<?php endif; ?>
		<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
	</footer>
</article>
