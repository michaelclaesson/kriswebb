<?php

/**
 * Customizer control: a font picker.
 *
 * Two plain selects, the font and its weight, that the script in assets/js/customizer-fonts.js
 * drives: choosing a font first downloads it (see Fonts), and only then are the settings changed
 * and the preview reloaded. The weight select lists the weights the chosen font has. That is why
 * the selects are not linked to their settings the usual way.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class FontControl extends \WP_Customize_Control
{
    public $type = 'kriswebb_font';

    /**
     * Whether display fonts (for headings only) are offered.
     */
    public bool $headings = false;

    public function render_content(): void
    {
        $labels = [
            'sans' => __('Sans-serif', 'kriswebb'),
            'serif' => __('Serif', 'kriswebb'),
            'display' => __('Display (headings)', 'kriswebb'),
        ];
        $current = (string) $this->value();
        $weight_setting = $this->settings['weight'];
        $weights = '' === $current ? Fonts::SYSTEM_WEIGHTS : Fonts::weightsFor($current);
        $current_weight = Fonts::snap((int) $weight_setting->value(), $weights);
        $id = 'kriswebb-font-' . $this->id;
        ?>
        <label for="<?php echo esc_attr($id); ?>" class="customize-control-title"><?php echo esc_html($this->label); ?></label>
        <?php if ('' !== $this->description) : ?>
            <span id="<?php echo esc_attr($id); ?>-help" class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
        <?php endif; ?>
        <select id="<?php echo esc_attr($id); ?>" data-kriswebb-font="<?php echo esc_attr($this->id); ?>" aria-describedby="<?php echo esc_attr($id); ?>-help <?php echo esc_attr($id); ?>-status">
            <option value="" <?php selected($current, ''); ?>><?php esc_html_e('System font (default)', 'kriswebb'); ?></option>
            <?php foreach (FontCatalog::grouped($this->headings) as $category => $families) : ?>
                <optgroup label="<?php echo esc_attr($labels[$category]); ?>">
                    <?php foreach ($families as $family) : ?>
                        <option value="<?php echo esc_attr($family); ?>" <?php selected($current, $family); ?>><?php echo esc_html($family); ?></option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <span id="<?php echo esc_attr($id); ?>-status" class="description" role="status" aria-live="polite"></span>
        <label for="<?php echo esc_attr($id); ?>-weight" class="customize-control-title"><?php esc_html_e('Weight', 'kriswebb'); ?></label>
        <select id="<?php echo esc_attr($id); ?>-weight" data-kriswebb-weight="<?php echo esc_attr($weight_setting->id); ?>">
            <?php foreach ($weights as $weight) : ?>
                <option value="<?php echo esc_attr((string) $weight); ?>" <?php selected($current_weight, $weight); ?>><?php echo esc_html(Fonts::weightLabel($weight)); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }
}
