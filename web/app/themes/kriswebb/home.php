<?php
/**
 * News page (the page set as "Posts page").
 *
 * @package Kriswebb
 */

defined('ABSPATH') || exit;

get_header();
?>
<div class="container container--news-archive">
	<h1 class="page-title"><?php echo esc_html(single_post_title('', false) ?: __('News', 'kriswebb')); ?></h1>
	<?php Kriswebb\Theme\Posts::categoryNav(); ?>
	<?php get_template_part('template-parts/loop'); ?>
</div>
<?php
get_footer();
