<?php
/**
 * AiProfile Inside: the answers page in the plugin's own layout (since 1.3.6).
 *
 * Loaded through template_include (includes/layout.php) only for the
 * connected answers page, on a classic theme whose own page template leaves
 * out the page content. The theme's header and footer, and between them the
 * page title and the content, so the answers are in the page's HTML.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'body_class', 'aiprofile_inside_layout_body_class' );
get_header();
?>
<div class="aiprofile-inside-page">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'aiprofile-inside-page-article' ); ?>>
			<?php
			/**
			 * Filters whether the plugin's layout prints the page title, for a
			 * theme whose header already prints it. A theme can also bring its
			 * own aiprofile-inside/answers-page.php.
			 *
			 * @param bool $show Print the title.
			 */
			if ( apply_filters( 'aiprofile_inside_layout_title', true ) ) :
				?>
				<h1 class="entry-title aiprofile-inside-page-title"><?php the_title(); ?></h1>
			<?php endif; ?>
			<div class="entry-content aiprofile-inside-page-content">
				<?php the_content(); ?>
			</div>
		</article>
		<?php
	endwhile;
	?>
</div>
<?php
get_footer();
