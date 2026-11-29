<?php
/**
 * Large title image at the top of a single page (animal, guide post): the
 * featured image across the full width with the title in the middle.
 * Only use inside the loop and only with a featured image – without an image
 * the title is shown above the text instead (see single.php).
 * CSS: .seitenbild in style.css; the header lies transparently on top (nav.js).
 */
?>
<div class="seitenbild">
	<?php
	the_post_thumbnail('full', [
		'class'         => 'seitenbild__image',
		'alt'           => '',
		'sizes'         => '100vw',
		'loading'       => 'eager',
		'fetchpriority' => 'high',
	]);
	?>
	<div class="container seitenbild__content">
		<h1 class="seitenbild__title"><?php the_title(); ?></h1>
	</div>
</div>
