<?php
/**
 * Archived comments: the documentary record of the site's comment history
 * (2011–2019, imported from Disqus/WordPress). Read-only by design; no form.
 */
if (post_password_required()) return;
$n = get_comments_number();
?>
<section class="comments-archived" id="comments">
	<h2><?php echo esc_html(number_format_i18n($n)); ?> archived <?php echo $n == 1 ? 'comment' : 'comments'; ?></h2>
	<p class="comments-note">Commenting on this site is closed; this discussion is preserved as part of the archive.</p>
	<ol class="comment-list">
		<?php wp_list_comments(['style' => 'ol', 'short_ping' => true, 'avatar_size' => 0]); ?>
	</ol>
</section>
