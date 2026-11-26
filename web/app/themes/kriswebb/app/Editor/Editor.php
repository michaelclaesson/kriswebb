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
        Permissions::boot();
        add_action('rest_api_init', [RestController::class, 'register']);
        add_action('rest_api_init', [CreateController::class, 'register']);
        add_action('rest_api_init', [SettingsController::class, 'register']);
        add_action('rest_api_init', [CategoriesController::class, 'register']);
        add_action('rest_api_init', [NoticeController::class, 'register']);
        add_action('rest_api_init', [SiteController::class, 'register']);
        add_action('rest_api_init', [SearchController::class, 'register']);
        add_action('rest_api_init', [VersionsController::class, 'register']);
        add_action('rest_api_init', [Lock::class, 'register']);
        VersionsController::boot();
        add_action('wp_enqueue_scripts', [self::class, 'enqueue'], 30);
        // Pages and news items are edited on the page itself. The block editor, and the classic
        // editor that would replace it, would show or lose the module blocks, so neither is offered.
        add_action('init', [self::class, 'removeContentEditor']);
    }

    /**
     * Takes the content editor away from pages and posts. Without it the admin screen of a page
     * keeps its title, settings and revisions, and saving it leaves the content as it is.
     */
    public static function removeContentEditor(): void
    {
        remove_post_type_support('page', 'editor');
        remove_post_type_support('post', 'editor');
    }

    /**
     * The page or news item being viewed, if it is built from modules and the user may edit it.
     */
    public static function editablePost(): ?\WP_Post
    {
        if (! is_singular(['page', 'post'])) {
            return null;
        }
        $post = get_queried_object();
        return $post instanceof \WP_Post && current_user_can('edit_post', $post->ID) ? $post : null;
    }

    /**
     * Puts a pencil after a part of the page that is not a module (the heading, the summary of a
     * news item). While editing, the pencil opens the settings of the page or news item. For
     * everyone who cannot edit the page the HTML comes back unchanged, so the public page is the same.
     *
     * @param string $html  The part, as HTML that is already escaped. Empty to print only the pencil.
     * @param string $label Accessible name of the pencil, for example "Edit heading".
     */
    public static function withPencil(string $html, string $label): string
    {
        if (! Dock::isVisible() || null === self::editablePost() || VersionsController::previewing()) {
            return $html;
        }
        return '<div class="kw-pencil-row">' . $html
            . '<button type="button" class="kw-pencil" data-kw-action="settings" aria-label="' . esc_attr($label) . '" title="' . esc_attr($label) . '">'
            . '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>'
            . '</button></div>';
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
                'path' => $post && ! VersionsController::previewing() ? '/' . RestController::ROUTE_NAMESPACE . '/pages/' . $post->ID . '/modules' : '',
                'strings' => self::strings(),
                'post' => $post ? self::postData($post) : null,
                // Who else is editing the page right now, and where to ask again.
                'lock' => $post && ! VersionsController::previewing()
                    ? ['path' => '/' . RestController::ROUTE_NAMESPACE . '/posts/' . $post->ID . '/lock'] + Lock::status($post->ID)
                    : null,
                'notice' => self::noticeData(),
                'site' => SiteController::allowed() ? SiteController::data() : null,
                'categories' => [
                    'path' => '/' . RestController::ROUTE_NAMESPACE . '/categories',
                    'canManage' => current_user_can('manage_categories'),
                ],
                'create' => [
                    'page' => [
                        'path' => '/' . RestController::ROUTE_NAMESPACE . '/pages',
                        'allowed' => Permissions::canCreate('page'),
                        'canPublish' => current_user_can('publish_pages'),
                    ],
                    'news' => [
                        'path' => '/' . RestController::ROUTE_NAMESPACE . '/news',
                        'allowed' => Permissions::canCreate('post'),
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
     * What the global notice dialog needs: where to save, and the fields and values of the banner
     * module. Null when the user may not change the notice.
     *
     * @return array<string,mixed>|null
     */
    private static function noticeData(): ?array
    {
        $module = \Kriswebb\Theme\GlobalNotice::module();
        if (! $module || ! NoticeController::allowed()) {
            return null;
        }
        $stored = \Kriswebb\Theme\GlobalNotice::stored();
        return [
            'path' => '/' . RestController::ROUTE_NAMESPACE . '/notice',
            'enabled' => $stored['enabled'],
            'fields' => $module->catalogEntry()['fields'],
            'values' => $module->editorValues($stored['values']),
        ];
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
            'categories' => 'post' === $post->post_type ? array_map('intval', wp_get_post_categories($post->ID)) : [],
            'pinned' => 'post' === $post->post_type && is_sticky($post->ID),
            'canPin' => 'post' === $post->post_type && current_user_can('publish_post', $post->ID),
            'canPublish' => ! $essential && current_user_can('publish_post', $post->ID),
            'canUnpublish' => ! $essential && current_user_can('edit_post', $post->ID),
            'canDelete' => ! $essential && current_user_can('delete_post', $post->ID),
            // What an administrator has locked for editors on this page; only administrators see or change it.
            'canLock' => Permissions::isAdmin(),
            'locks' => Permissions::isAdmin() ? Permissions::pageLocks($post->ID) : null,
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
            // A news item is a post; the site calls it news.
            'editPage' => 'post' === (self::editablePost()->post_type ?? '') ? __('Edit news post', 'kriswebb') : __('Edit page', 'kriswebb'),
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
            'move' => __('Move', 'kriswebb'),
            'moveUp' => __('Move up', 'kriswebb'),
            'moveDown' => __('Move down', 'kriswebb'),
            'moveLeft' => __('Move to the previous column', 'kriswebb'),
            'moveRight' => __('Move to the next column', 'kriswebb'),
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
            /* translators: %s: name of the person editing the page */
            'lockedBy' => __('%s is editing this page right now.', 'kriswebb'),
            /* translators: %s: name of the person editing the page */
            'lockLost' => __('%s is editing this page now, so you can no longer change it. What you have saved is kept.', 'kriswebb'),
            'lockChanged' => __('The page has been changed. Load it again to see the changes.', 'kriswebb'),
            'lockedSelf' => __('You are editing this page in another tab or window.', 'kriswebb'),
            'lockLostSelf' => __('You are editing this page in another tab or window now, so it can no longer be changed here. What you have saved is kept.', 'kriswebb'),
            'lockTakeOverSelfText' => __('The other tab or window can no longer change the page. What is saved there is kept, but a change that is open and not saved is lost.', 'kriswebb'),
            'lockTakeOver' => __('Take over', 'kriswebb'),
            'lockTakeOverTitle' => __('Take over the editing?', 'kriswebb'),
            /* translators: %s: name of the person editing the page */
            'lockTakeOverText' => __('%s can no longer change the page. What they have saved is kept, but a change they have open and not saved is lost.', 'kriswebb'),
            'lockTakeOverConfirm' => __('Take over the editing', 'kriswebb'),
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
            'editNewsPost' => __('Edit news item', 'kriswebb'),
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
            'content' => __('Content', 'kriswebb'),
            'settingsTitle' => __('Settings', 'kriswebb'),
            'linkPlaceholder' => __('Paste an address or search for a page', 'kriswebb'),
            'linkChange' => __('Change', 'kriswebb'),
            /* translators: %d: number of search results */
            'linkResults' => __('%d found', 'kriswebb'),
            'linkNoResults' => __('Nothing found.', 'kriswebb'),
            'linkTypePage' => __('Page', 'kriswebb'),
            'linkTypeNews' => __('News item', 'kriswebb'),
            'linkGone' => __('The page this link pointed to is removed or not published, so no link is shown.', 'kriswebb'),
            'versionPreview' => __('Preview', 'kriswebb'),
            /* translators: %s: date and time of the version */
            'versionPreviewTitle' => __('Earlier version from %s', 'kriswebb'),
            'versionPreviewNote' => __('Only you see this. Nothing is changed until you restore it.', 'kriswebb'),
            'versionsTitle' => __('Earlier versions', 'kriswebb'),
            'versionsHelp' => __('Choose an earlier version to restore. The eye shows a preview over the page, where the version can also be restored. Restoring saves a new version and can be undone.', 'kriswebb'),
            'versionsNone' => __('There are no earlier versions yet.', 'kriswebb'),
            'versionCurrent' => __('Current version', 'kriswebb'),
            /* translators: %s: name of the person who saved the version */
            'versionBy' => __('Saved by %s', 'kriswebb'),
            'versionRestore' => __('Restore this version', 'kriswebb'),
            'cancelEditTitle' => __('Undo your changes?', 'kriswebb'),
            'cancelEditText' => __('Everything you have changed since you started editing is undone, and the page goes back to how it was.', 'kriswebb'),
            'cancelEditConfirm' => __('Undo changes', 'kriswebb'),
            'siteTitle' => __('Header and footer', 'kriswebb'),
            'siteNameNeeded' => __('A site name is needed.', 'kriswebb'),
            'siteHeader' => __('Header', 'kriswebb'),
            'siteFooter' => __('Footer', 'kriswebb'),
            'siteName' => __('Site name', 'kriswebb'),
            'siteNameHelp' => __('Shown as the logo if no logo is chosen, and used as the logo\'s alt text.', 'kriswebb'),
            'siteShowMenu' => __('Show the main menu', 'kriswebb'),
            'siteShowMenuHelp' => __('Untick to hide the main menu for a while. The menu itself is kept.', 'kriswebb'),
            'siteBurger' => __('Hamburger menu on wide screens too', 'kriswebb'),
            'siteBurgerHelp' => __('The main menu opens from a menu button at the far right, also on desktop.', 'kriswebb'),
            'siteLogo' => __('Logo', 'kriswebb'),
            'siteLogoDark' => __('Dark mode logo', 'kriswebb'),
            'siteLogoDarkHelp' => __('Optional. Shown instead of the logo in dark mode, for example a light version of the logo.', 'kriswebb'),
            'siteCol1' => __('Footer column 1', 'kriswebb'),
            'siteCol2' => __('Footer column 2', 'kriswebb'),
            'siteFooterHelp' => __('Clear a column to hide it.', 'kriswebb'),
            'siteCopy' => __('Copyright text', 'kriswebb'),
            'siteCopyHelp' => __('Use {year} for the current year and {site_name} for the site name. Clear it to hide the line.', 'kriswebb'),
            'siteMenus' => __('Edit the menus in the admin', 'kriswebb'),
            'siteMenusHelp' => __('The main menu and the footer links are menus.', 'kriswebb'),
            'noticeTitle' => __('Global notice', 'kriswebb'),
            'noticeShow' => __('Show the notice on every page', 'kriswebb'),
            'noticeHelp' => __('Shown under the main menu on all pages of the site, for example about a disruption. A banner on a single page is added to that page instead.', 'kriswebb'),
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
            'lockedForEditors' => __('Locked by an administrator', 'kriswebb'),
            'lockedForEditorsAdmin' => __('Locked for editors', 'kriswebb'),
            'lockModule' => __('Lock for editors', 'kriswebb'),
            'lockNone' => __('Not locked', 'kriswebb'),
            'lockStructure' => __('Protected: cannot be moved, copied, hidden or removed', 'kriswebb'),
            'lockFull' => __('Locked: nothing can be changed', 'kriswebb'),
            'fixedForEditors' => __('Protected by an administrator', 'kriswebb'),
            'fixedForEditorsAdmin' => __('Protected for editors', 'kriswebb'),
            'editorLocks' => __('Locks for editors', 'kriswebb'),
            'publishing' => __('Publishing', 'kriswebb'),
            'pinned' => __('Pin this news item', 'kriswebb'),
            'pinnedHelp' => __('A pinned item is always first in the news lists and stands out.', 'kriswebb'),
            'editorLocksHelp' => __('A module can also be locked on its own. Administrators are never held back.', 'kriswebb'),
            'lockEdit' => __('Changing the content of modules', 'kriswebb'),
            'lockAdd' => __('Adding modules', 'kriswebb'),
            'lockRemove' => __('Removing modules', 'kriswebb'),
            'lockMove' => __('Moving modules', 'kriswebb'),
        ];
    }
}
