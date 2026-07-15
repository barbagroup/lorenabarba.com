<footer class="site-footer">
	<ul class="footer-left">
		<li>&copy;<?php echo esc_html(date('Y')); ?> <a href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a></li>
		<li>/ <a href="mailto:labarba@gwu.edu" title="Send a message">Contact</a></li>
	</ul>
	<div class="footer-search">
		<form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
			<label class="screen-reader-text" for="footer-s">Search</label>
			<input type="search" id="footer-s" name="s" placeholder="Search" value="<?php echo esc_attr(get_search_query()); ?>">
		</form>
	</div>
	<ul class="footer-social">
		<li><a href="<?php echo esc_url(home_url('/')); ?>" title="Homepage grid"><?php echo barba_icon('grid'); ?><span class="screen-reader-text">Home</span></a></li>
		<li><a href="<?php echo esc_url(get_bloginfo('rss2_url')); ?>" title="RSS feed"><?php echo barba_icon('rss'); ?><span class="screen-reader-text">RSS</span></a></li>
		<li><a href="https://github.com/barbagroup" title="GitHub" rel="me"><?php echo barba_icon('github'); ?><span class="screen-reader-text">GitHub</span></a></li>
	</ul>
</footer>

<?php wp_footer(); ?>
</body>
</html>
