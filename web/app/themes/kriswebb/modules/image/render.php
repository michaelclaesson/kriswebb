<?php
/**
 * Image: a picture with an optional caption.
 *
 * Nothing is shown until an image is chosen. Alt text or "only decoration" is handled by the
 * image field (WCAG 1.1.1).
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var string              $width  Width of the module: normal, full or narrow.
 */

defined('ABSPATH') || exit;

$full = 'full' === $width;
$image = $render(
    'image',
    [
        'class' => 'module-image__img',
        'sizes' => $full ? '100vw' : '(min-width: 56em) 40rem, 100vw',
    ],
);
if ('' === $image) {
    return;
}
$caption = $render('caption');

// $image and $caption are escaped by the field types.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<figure class="module-image__inner">
	<?php echo $image; ?>
	<?php if ('' !== $caption) : ?>
		<figcaption class="module-image__caption"><?php echo $caption; ?></figcaption>
	<?php endif; ?>
</figure>
