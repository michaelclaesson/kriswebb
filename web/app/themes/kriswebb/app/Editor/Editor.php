<?php
/**
 * Front-end editor: loaded only for logged-in users who may edit the page they are viewing.
 * Anonymous visitors get no trace of it, so the cached public HTML is the same for everyone.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Modules\Modules;

defined( 'ABSPATH' ) || exit;

final class Editor {

	private const SCRIPT = 'kriswebb-editor';

	public static function boot(): void {
		Dock::boot();
		add_action( 'rest_api_init', array( RestController::class, 'register' ) );
		add_action( 'rest_api_init', array( NewsController::class, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 30 );
	}

	/**
	 * The page being viewed, if it is built from modules and the user may edit it.
	 */
	private static function editablePageId(): int {
		if ( ! is_front_page() || ! is_page() ) {
			return 0;
		}
		$id = (int) get_queried_object_id();
		return $id && current_user_can( 'edit_post', $id ) ? $id : 0;
	}

	public static function enqueue(): void {
		$page_id = self::editablePageId();
		$script  = \Kriswebb\Theme\Assets::url( 'src/js/editor/index.js' );
		if ( ! $page_id || ! $script ) {
			return;
		}

		// Controls, media library and the small text editor that ship with WordPress.
		wp_enqueue_media();
		wp_enqueue_editor();
		foreach ( array( 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-a11y' ) as $handle ) {
			wp_enqueue_script( $handle );
		}
		wp_enqueue_style( 'wp-components' );
		wp_enqueue_style( 'dashicons' );
		// A module that is added or turned on while editing needs its CSS right away.
		foreach ( Modules::all() as $module ) {
			if ( $module->styleHandle() ) {
				wp_enqueue_style( $module->styleHandle() );
			}
		}

		wp_enqueue_script_module( self::SCRIPT, $script, array(), null );
		add_filter(
			'script_module_data_' . self::SCRIPT,
			static fn () => array(
				'path'           => '/' . RestController::ROUTE_NAMESPACE . '/pages/' . $page_id . '/modules',
				'blockEditorUrl' => (string) get_edit_post_link( $page_id, 'raw' ),
				'strings'        => self::strings(),
				'news'           => array(
					'path'       => '/' . RestController::ROUTE_NAMESPACE . '/news',
					'canPublish' => current_user_can( 'publish_posts' ),
					'categories' => array_map(
						static fn ( \WP_Term $term ) => array(
							'id'   => $term->term_id,
							'name' => $term->name,
						),
						get_categories( array( 'hide_empty' => false ) )
					),
				),
			)
		);
	}

	/**
	 * Interface texts. They are passed from PHP so that all translations stay in the .po file.
	 *
	 * @return array<string,string>
	 */
	private static function strings(): array {
		return array(
			'editPage'        => __( 'Edit page', 'kriswebb' ),
			'done'            => __( 'Done', 'kriswebb' ),
			'close'           => __( 'Close', 'kriswebb' ),
			'editingNote'     => __( 'Every change is published as soon as it is saved.', 'kriswebb' ),
			'addModule'       => __( 'Add module', 'kriswebb' ),
			'addModuleHere'   => __( 'Add module here', 'kriswebb' ),
			/* translators: %s: module name in lower case, for example "card" */
			'addTo'           => __( 'Add %s here', 'kriswebb' ),
			'iconDefault'     => __( 'Default', 'kriswebb' ),
			'alreadyAdded'    => __( 'Already on the page', 'kriswebb' ),
			'empty'           => __( 'The page has no modules yet.', 'kriswebb' ),
			'edit'            => __( 'Edit', 'kriswebb' ),
			'moveUp'          => __( 'Move up', 'kriswebb' ),
			'moveDown'        => __( 'Move down', 'kriswebb' ),
			'hide'            => __( 'Hide', 'kriswebb' ),
			'show'            => __( 'Show', 'kriswebb' ),
			'duplicate'       => __( 'Duplicate', 'kriswebb' ),
			'remove'          => __( 'Remove', 'kriswebb' ),
			'hidden'          => __( 'Hidden on the page', 'kriswebb' ),
			'alwaysShown'     => __( 'Always shown', 'kriswebb' ),
			'otherContent'    => __( 'Text and other content', 'kriswebb' ),
			'openBlockEditor' => __( 'Edit in the block editor', 'kriswebb' ),
			'saveChanges'     => __( 'Save changes', 'kriswebb' ),
			'cancel'          => __( 'Cancel', 'kriswebb' ),
			'saving'          => __( 'Saving…', 'kriswebb' ),
			'saved'           => __( 'Changes saved', 'kriswebb' ),
			'loading'         => __( 'Loading…', 'kriswebb' ),
			/* translators: %s: module name */
			'editTitle'       => __( 'Edit %s', 'kriswebb' ),
			'removeTitle'     => __( 'Remove module?', 'kriswebb' ),
			/* translators: %s: module name */
			'removeText'      => __( '%s is removed from the page. An earlier version of the page can be restored from its revisions.', 'kriswebb' ),
			'removeConfirm'   => __( 'Remove module', 'kriswebb' ),
			'discardText'     => __( 'You have changes that are not saved.', 'kriswebb' ),
			'discard'         => __( 'Discard changes', 'kriswebb' ),
			'keepEditing'     => __( 'Keep editing', 'kriswebb' ),
			'conflict'        => __( 'Someone else changed the page, so your last change was not saved. Load the page again to continue.', 'kriswebb' ),
			'reload'          => __( 'Load again', 'kriswebb' ),
			'error'           => __( 'The change was not saved. Try again.', 'kriswebb' ),
			'loadError'       => __( 'The modules could not be loaded. Try again.', 'kriswebb' ),
			'linkUrl'         => __( 'Link address', 'kriswebb' ),
			'linkText'        => __( 'Link text', 'kriswebb' ),
			'linkHelp'        => __( 'Both are needed for the link to be shown.', 'kriswebb' ),
			'chooseImage'     => __( 'Choose image', 'kriswebb' ),
			'replaceImage'    => __( 'Replace image', 'kriswebb' ),
			'removeImage'     => __( 'Remove image', 'kriswebb' ),
			'noImage'         => __( 'No image chosen.', 'kriswebb' ),
			'altText'         => __( 'Image description', 'kriswebb' ),
			'altHelp'         => __( 'Read aloud to people who cannot see the image.', 'kriswebb' ),
			'decorative'      => __( 'The image is only decoration', 'kriswebb' ),
			'decorativeHelp'  => __( 'Nothing is read aloud. Choose this when the image adds no information.', 'kriswebb' ),
			'createNews'      => __( 'Create news', 'kriswebb' ),
			'newsHeading'     => __( 'Heading', 'kriswebb' ),
			'newsSummary'     => __( 'Summary', 'kriswebb' ),
			'newsSummaryHelp' => __( 'Shown in the news list. Keep it to a sentence or two.', 'kriswebb' ),
			'newsBody'        => __( 'Full text', 'kriswebb' ),
			'newsCategories'  => __( 'Categories', 'kriswebb' ),
			'newsStatus'      => __( 'When saved', 'kriswebb' ),
			'newsPublish'     => __( 'Publish now', 'kriswebb' ),
			'newsDraft'       => __( 'Save as draft', 'kriswebb' ),
			'newsNeedsHeading' => __( 'Write a heading first.', 'kriswebb' ),
			'newsPublished'   => __( 'The news item was published.', 'kriswebb' ),
			'newsDrafted'     => __( 'The news item was saved as a draft.', 'kriswebb' ),
			'newsEdit'        => __( 'Edit it in the admin', 'kriswebb' ),
			'addRow'          => __( 'Add row', 'kriswebb' ),
			'removeRow'       => __( 'Remove row', 'kriswebb' ),
			/* translators: %s: row number */
			'row'             => __( 'Row %s', 'kriswebb' ),
		);
	}
}
