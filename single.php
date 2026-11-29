<?php
/**
 * Single guide post (admin → Posts): at the top the featured image across the
 * full width with the title in the middle (like the animals), below it the
 * text in reading width. Without a featured image the title is above the text.
 */
?>
<?php get_header(); ?>

<main id="main">
	<?php while (have_posts()) : the_post(); ?>
		<?php if (has_post_thumbnail()) : ?>
			<?php get_template_part('template-parts/seitenbild'); ?>
		<?php endif; ?>

		<article class="<?php echo esc_attr(wildtierhilfe_entry_classes()); ?>">
			<div class="container entry__inner">
				<?php if (!has_post_thumbnail()) : ?>
					<h1 class="entry__title"><?php the_title(); ?></h1>
				<?php endif; ?>
				<div class="entry__content"><?php the_content(); ?></div>
			</div>
		</article>
	<?php endwhile; ?>
</main>

<?php get_footer(); ?>
