<?php
/**
 * Fallback template: archives, search and anything without a more specific template.
 *
 * @package Kriswebb
 */

defined('ABSPATH') || exit;

get_header();
?>
<div class="container<?php echo is_category() ? ' container--news-archive' : ''; ?>">
	<h1 class="page-title"><?php echo esc_html(is_category() ? single_cat_title('', false) : wp_strip_all_tags(get_the_archive_title())); ?></h1>
	<?php Kriswebb\Theme\Posts::categoryNav(); ?>
	<?php get_template_part('template-parts/loop'); ?>
</div>
<?php
get_footer();
