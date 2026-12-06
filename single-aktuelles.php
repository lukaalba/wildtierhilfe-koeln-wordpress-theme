<?php
/**
 * Page of a news entry (admin → Aktuelles): like a guide post (single.php), at
 * the top the featured image with the title, below it badge and date
 * ("Veranstaltung · 4. September 2026") and the text in reading width.
 * Without a featured image the title is above the text.
 */
?>
<?php get_header(); ?>

<main id="main">
	<?php while (have_posts()) : the_post(); ?>
		<?php if (has_post_thumbnail()) : ?>
			<?php get_template_part('template-parts/seitenbild'); ?>
		<?php endif; ?>

		<article class="<?php echo esc_attr(wildtierhilfe_entry_classes()); ?> entry--aktuelles">
			<div class="container entry__inner">
				<div class="aktuelles-meta">
					<?php echo wildtierhilfe_aktuelles_badge(get_post()); ?>
					<time class="aktuelles-meta__datum"><?php echo esc_html(wildtierhilfe_aktuelles_datum(get_post())); ?></time>
				</div>
				<?php if (!has_post_thumbnail()) : ?>
					<h1 class="entry__title"><?php the_title(); ?></h1>
				<?php endif; ?>
				<div class="entry__content"><?php the_content(); ?></div>
			</div>
		</article>
	<?php endwhile; ?>
</main>

<?php get_footer(); ?>
