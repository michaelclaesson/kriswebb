<?php

/**
 * Front-end editor: loaded only for logged-in users who may edit the page they are viewing.
 * Anonymous visitors get no trace of it, so the cached public HTML is the same for everyone.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Modules\Modules;

defined('ABSPATH') || exit;

final class Editor
{
    private const SCRIPT = 'kriswebb-editor';

    public static function boot(): void
    {
        Dock::boot();
        add_action('rest_api_init', [RestController::class, 'register']);
        add_action('rest_api_init', [CreateController::class, 'register']);
        add_action('rest_api_init', [SettingsController::class, 'register']);
        add_action('rest_api_init', [CategoriesController::class, 'register']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue'], 30);
    }

    /**
     * The page or news item being viewed, if it is built from modules and the user may edit it.
     */
    private static function editablePost(): ?\WP_Post
    {
        if (! is_singular(['page', 'post'])) {
            return null;
        }
        $post = get_queried_object();
        return $post instanceof \WP_Post && current_user_can('edit_post', $post->ID) ? $post : null;
    }

    public static function enqueue(): void
    {
        $script = \Kriswebb\Theme\Assets::url('src/js/editor/index.js');
        if (! Dock::isVisible() || ! $script) {
            return;
        }
        $post = self::editablePost();

        // Controls, media library and the small text editor that ship with WordPress.
        wp_enqueue_media();
        wp_enqueue_editor();
        foreach (['wp-element', 'wp-components', 'wp-api-fetch', 'wp-a11y'] as $handle) {
            wp_enqueue_script($handle);
        }
        wp_enqueue_style('wp-components');
        wp_enqueue_style('dashicons');
        // A module that is added or turned on while editing needs its CSS right away.
        foreach (Modules::all() as $module) {
            if ($module->styleHandle()) {
                wp_enqueue_style($module->styleHandle());
            }
        }

        wp_enqueue_script_module(self::SCRIPT, $script, [], null);
        add_filter(
            'script_module_data_' . self::SCRIPT,
            static fn() => [
                'path' => $post ? '/' . RestController::ROUTE_NAMESPACE . '/pages/' . $post->ID . '/modules' : '',
                'blockEditorUrl' => $post ? (string) get_edit_post_link($post->ID, 'raw') : '',
                'strings' => self::strings(),
                'post' => $post ? self::postData($post) : null,
                'categories' => [
                    'path' => '/' . RestController::ROUTE_NAMESPACE . '/categories',
                    'canManage' => current_user_can('manage_categories'),
                ],
                'create' => [
                    'page' => [
                        'path' => '/' . RestController::ROUTE_NAMESPACE . '/pages',
                        'canPublish' => current_user_can('publish_pages'),
                    ],
                    'news' => [
                        'path' => '/' . RestController::ROUTE_NAMESPACE . '/news',
                        'canPublish' => current_user_can('publish_posts'),
                        'categories' => array_map(
                            static fn(\WP_Term $term) => [
                                'id' => $term->term_id,
                                'name' => $term->name,
                            ],
                            get_categories(['hide_empty' => false]),
                        ),
                    ],
                ],
            ],
        );
    }

    /**
     * What the settings dialog needs to know about the post being viewed.
     *
     * @return array<string,mixed>
     */
    private static function postData(\WP_Post $post): array
    {
        $essential = SettingsController::isEssential($post->ID);
        return [
            'path' => '/' . RestController::ROUTE_NAMESPACE . '/posts/' . $post->ID,
            'type' => $post->post_type,
            'status' => $post->post_status,
            'title' => $post->post_title,
            'excerpt' => $post->post_excerpt,
            'canPublish' => ! $essential && current_user_can('publish_post', $post->ID),
            'canUnpublish' => ! $essential && current_user_can('edit_post', $post->ID),
            'canDelete' => ! $essential && current_user_can('delete_post', $post->ID),
        ];
    }

    /**
     * Interface texts. They are passed from PHP so that all translations stay in the .po file.
     *
     * @return array<string,string>
     */
    private static function strings(): array
    {
        return [
            'editPage' => is_singular('post') ? __('Edit news post', 'kriswebb') : __('Edit page', 'kriswebb'),
            'done' => __('Done', 'kriswebb'),
            'close' => __('Close', 'kriswebb'),
            'editingMode' => __('Editing mode', 'kriswebb'),
            'editingNote' => __('Every change is published as soon as it is saved.', 'kriswebb'),
            'addModule' => __('Add module', 'kriswebb'),
            'searchModules' => __('Search modules', 'kriswebb'),
            /* translators: %d: number of modules. */
            'modulesFound' => __('%d modules found', 'kriswebb'),
            'noModulesFound' => __('No modules match your search.', 'kriswebb'),
            'addModuleHere' => __('Add module here', 'kriswebb'),
            /* translators: %s: module name in lower case, for example "card" */
            'addTo' => __('Add %s here', 'kriswebb'),
            'iconDefault' => __('Default', 'kriswebb'),
            'alreadyAdded' => __('Already on the page', 'kriswebb'),
            'empty' => __('The page has no modules yet.', 'kriswebb'),
            'edit' => __('Edit', 'kriswebb'),
            'moveUp' => __('Move up', 'kriswebb'),
            'moveDown' => __('Move down', 'kriswebb'),
            'layout' => __('Layout', 'kriswebb'),
            'width' => __('Width', 'kriswebb'),
            'widthFull' => __('Full width', 'kriswebb'),
            'widthNormal' => __('Normal', 'kriswebb'),
            'widthNarrow' => __('Narrow', 'kriswebb'),
            'spaceTop' => __('Space above', 'kriswebb'),
            'spaceBottom' => __('Space below', 'kriswebb'),
            'hide' => __('Hide', 'kriswebb'),
            'show' => __('Show', 'kriswebb'),
            'duplicate' => __('Duplicate', 'kriswebb'),
            'remove' => __('Remove', 'kriswebb'),
            'hidden' => __('Hidden on the page', 'kriswebb'),
            'alwaysShown' => __('Always shown', 'kriswebb'),
            'otherContent' => __('Text and other content', 'kriswebb'),
            'openBlockEditor' => __('Edit in the block editor', 'kriswebb'),
            'saveChanges' => __('Save changes', 'kriswebb'),
            'cancel' => __('Cancel', 'kriswebb'),
            'saving' => __('Saving…', 'kriswebb'),
            'saved' => __('Changes saved', 'kriswebb'),
            'loading' => __('Loading…', 'kriswebb'),
            /* translators: %s: module name */
            'editTitle' => __('Edit %s', 'kriswebb'),
            'removeTitle' => __('Remove module?', 'kriswebb'),
            /* translators: %s: module name */
            'removeText' => __('%s is removed from the page. An earlier version of the page can be restored from its revisions.', 'kriswebb'),
            'removeConfirm' => __('Remove module', 'kriswebb'),
            'discardText' => __('You have changes that are not saved.', 'kriswebb'),
            'discard' => __('Discard changes', 'kriswebb'),
            'keepEditing' => __('Keep editing', 'kriswebb'),
            'conflict' => __('Someone else changed the page, so your last change was not saved. Load the page again to continue.', 'kriswebb'),
            'reload' => __('Load again', 'kriswebb'),
            'error' => __('The change was not saved. Try again.', 'kriswebb'),
            'loadError' => __('The modules could not be loaded. Try again.', 'kriswebb'),
            'linkUrl' => __('Link address', 'kriswebb'),
            'linkText' => __('Link text', 'kriswebb'),
            'linkHelp' => __('Both are needed for the link to be shown.', 'kriswebb'),
            'chooseImage' => __('Choose image', 'kriswebb'),
            'replaceImage' => __('Replace image', 'kriswebb'),
            'removeImage' => __('Remove image', 'kriswebb'),
            'noImage' => __('No image chosen.', 'kriswebb'),
            'altText' => __('Image description', 'kriswebb'),
            'altHelp' => __('Read aloud to people who cannot see the image.', 'kriswebb'),
            'decorative' => __('The image is only decoration', 'kriswebb'),
            'decorativeHelp' => __('Nothing is read aloud. Choose this when the image adds no information.', 'kriswebb'),
            'createNews' => __('Create news', 'kriswebb'),
            'createPage' => __('Create page', 'kriswebb'),
            'heading' => __('Heading', 'kriswebb'),
            'summary' => __('Summary', 'kriswebb'),
            'summaryHelp' => __('Shown in the news list. Keep it to a sentence or two.', 'kriswebb'),
            'fullText' => __('Full text', 'kriswebb'),
            'pageText' => __('Text', 'kriswebb'),
            'categories' => __('Categories', 'kriswebb'),
            'editCategories' => __('Edit categories', 'kriswebb'),
            'categoryName' => __('Category name', 'kriswebb'),
            'newCategory' => __('New category', 'kriswebb'),
            'addCategory' => __('Add category', 'kriswebb'),
            'defaultCategory' => __('Default category', 'kriswebb'),
            /* translators: %d: number of news items */
            'categoryCount' => __('%d news', 'kriswebb'),
            'categoryRemoveText' => __('The category is removed. News in it moves to the default category.', 'kriswebb'),
            'noCategories' => __('There are no categories yet.', 'kriswebb'),
            'whenSaved' => __('When saved', 'kriswebb'),
            'publishNow' => __('Publish now', 'kriswebb'),
            'saveDraft' => __('Save as draft', 'kriswebb'),
            'needsHeading' => __('Write a heading first.', 'kriswebb'),
            'settings' => __('Settings', 'kriswebb'),
            'settingsTitle' => __('Settings', 'kriswebb'),
            'status' => __('Status', 'kriswebb'),
            'statusPublished' => __('Published', 'kriswebb'),
            'statusDraft' => __('Draft (not visible to visitors)', 'kriswebb'),
            'deleteTitle' => __('Move to the trash?', 'kriswebb'),
            /* translators: %s: heading of the page or news item */
            'deleteText' => __('"%s" is no longer shown on the site. It can be restored from the trash in the admin.', 'kriswebb'),
            'deleteConfirm' => __('Move to the trash', 'kriswebb'),
            'deletePost' => __('Move to the trash…', 'kriswebb'),
            'blockFormats' => __('Paragraph=p;Heading 2=h2;Heading 3=h3;Heading 4=h4', 'kriswebb'),
            'addRow' => __('Add row', 'kriswebb'),
            'removeRow' => __('Remove row', 'kriswebb'),
            /* translators: %s: row number */
            'row' => __('Row %s', 'kriswebb'),
        ];
    }
}
