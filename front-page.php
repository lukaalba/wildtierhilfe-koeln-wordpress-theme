<?php
/**
 * Front page: carousel, then the content of the page "Startseite"
 * (admin → Pages, if it has any), then all front page sections
 * (admin → Startseite), sorted by "Order".
 * Which page is the front page: Settings → Reading.
 */
?>
<?php get_header(); ?>

<main id="main">
	<?php get_template_part('template-parts/hero'); ?>

	<?php while (have_posts()) : the_post(); ?>
		<?php if (is_page() && trim(get_the_content()) !== '') : ?>
			<article class="<?php echo esc_attr(wildtierhilfe_entry_classes()); ?>">
				<div class="container entry__inner">
					<div class="entry__content"><?php the_content(); ?></div>
				</div>
			</article>
		<?php endif; ?>
	<?php endwhile; ?>

	<?php $abschnitte = wildtierhilfe_abschnitte(); ?>
	<?php while ($abschnitte->have_posts()) : $abschnitte->the_post(); ?>
		<?php
		// Hide the guide and news sections as long as they would be empty
		if (wildtierhilfe_abschnitt_ausgeblendet(get_post())) {
			continue;
		}
		?>
		<article id="<?php echo esc_attr(get_post_field('post_name')); ?>" class="<?php echo esc_attr(wildtierhilfe_entry_classes()); ?>">
			<div class="container entry__inner">
				<h2 class="entry__title"><?php the_title(); ?></h2>
				<div class="entry__content"><?php the_content(); ?></div>
			</div>
		</article>
	<?php endwhile; ?>
	<?php wp_reset_postdata(); ?>
</main>

<?php get_footer(); ?>
