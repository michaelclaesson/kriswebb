<?php

/**
 * Earlier versions of a page or news item, and the editing session that "Cancel" ends.
 *
 *   GET  /kriswebb/v1/posts/<id>/revisions                 earlier versions, newest first
 *   POST /kriswebb/v1/posts/<id>/revisions/<rev>/restore   makes a version the current one
 *   POST /kriswebb/v1/posts/<id>/session   { action }      start: take the editing lock and remember
 *                                                          how the page looks now ({ takeover: true }
 *                                                          takes the lock from someone else);
 *                                                          cancel: put it back; end: forget it.
 *                                                          Cancel and end release the lock (see Lock).
 *
 * Restoring is itself saved as a new version, so it can be undone.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class VersionsController
{
    /** How long a session snapshot is kept. */
    private const SNAPSHOT_TTL = DAY_IN_SECONDS;

    public static function register(): void
    {
        $permission = static fn(WP_REST_Request $request) => SettingsController::editable((int) $request['id']) && current_user_can('edit_post', (int) $request['id']);

        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/posts/(?P<id>\d+)/revisions',
            [
                'methods' => WP_REST_Server::READABLE,
                'permission_callback' => $permission,
                'callback' => [self::class, 'list'],
            ],
        );
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/posts/(?P<id>\d+)/revisions/(?P<revision>\d+)/restore',
            [
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => $permission,
                'callback' => [self::class, 'restore'],
            ],
        );
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/posts/(?P<id>\d+)/session',
            [
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => $permission,
                'callback' => [self::class, 'session'],
                'args' => [
                    'action' => [
                        'type' => 'string',
                        'enum' => ['start', 'cancel', 'end'],
                        'required' => true,
                    ],
                    'takeover' => [
                        'type' => 'boolean',
                        'default' => false,
                    ],
                ],
            ],
        );
    }

    /**
     * Earlier versions, newest first. The one that equals the page as it is now is marked "current".
     */
    public static function list(WP_REST_Request $request): WP_REST_Response
    {
        $post = get_post((int) $request['id']);
        $items = [];
        $current_found = false;
        foreach (wp_get_post_revisions($post->ID, ['order' => 'DESC', 'orderby' => 'date ID']) as $revision) {
            if (wp_is_post_autosave($revision)) {
                continue;
            }
            $is_current = ! $current_found && self::same($revision, $post);
            $current_found = $current_found || $is_current;
            $author = get_userdata((int) $revision->post_author);
            $stamp = (int) get_post_time('U', true, $revision);
            $items[] = [
                'id' => $revision->ID,
                'day' => wp_date('Y-m-d', $stamp),
                'dayLabel' => self::dayLabel($stamp),
                'time' => wp_date(get_option('time_format'), $stamp),
                'preview' => self::previewUrl($post, $revision),
                // The same page without the editing tools, for the frame that shows it above the page.
                'previewFrame' => add_query_arg(self::FRAME_ARG, '1', self::previewUrl($post, $revision)),
                'author' => $author ? $author->display_name : '',
                'title' => get_the_title($revision),
                'current' => $is_current,
            ];
        }
        return new WP_REST_Response($items);
    }

    public static function restore(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $post = get_post((int) $request['id']);
        $revision = get_post((int) $request['revision']);
        if (! $revision || 'revision' !== $revision->post_type || (int) $revision->post_parent !== $post->ID || wp_is_post_autosave($revision)) {
            return new WP_Error('kriswebb_not_found', __('That version was not found.', 'kriswebb'), ['status' => 404]);
        }
        $locked = Lock::refusal($post->ID, Lock::token($request));
        if ($locked) {
            return $locked;
        }
        if (! wp_restore_post_revision($revision->ID)) {
            return new WP_Error('kriswebb_failed', __('The version could not be restored.', 'kriswebb'), ['status' => 500]);
        }
        \Kriswebb\Theme\Cache::purge();
        return new WP_REST_Response(['url' => (string) get_permalink($post->ID)]);
    }

    public static function session(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $post = get_post((int) $request['id']);
        $key = self::snapshotKey($post->ID);
        $token = Lock::token($request);

        if ('start' === $request['action']) {
            // The lock first: without it nothing is remembered and the editor does not open.
            $previous = Lock::lastHolderId($post->ID);
            $locked = Lock::acquire($post->ID, $token, (bool) $request['takeover']);
            if ($locked) {
                return $locked;
            }
            // Whoever held the lock before has lost it, and the page may now change under them:
            // what they remembered must not be put back over it.
            if ($previous && get_current_user_id() !== $previous) {
                delete_transient(self::snapshotKey($post->ID, $previous));
            }
            set_transient(
                $key,
                [
                    'title' => $post->post_title,
                    'content' => $post->post_content,
                    'excerpt' => $post->post_excerpt,
                ],
                self::SNAPSHOT_TTL,
            );
            return new WP_REST_Response(['ok' => true]);
        }

        // The snapshot is only safe to put back while the lock is held. When the page is being
        // edited somewhere else the snapshot may be theirs (the same person in another tab), so
        // it is left alone.
        $locked = Lock::refusal($post->ID, $token);
        if ($locked) {
            return 'cancel' === $request['action'] ? $locked : new WP_REST_Response(['ok' => true]);
        }
        $snapshot = get_transient($key);
        delete_transient($key);
        if ('cancel' !== $request['action']) {
            Lock::release($post->ID, $token);
            return new WP_REST_Response(['ok' => true]);
        }
        if (! is_array($snapshot)) {
            return new WP_Error('kriswebb_no_session', __('There is nothing to undo.', 'kriswebb'), ['status' => 404]);
        }
        $result = wp_update_post(
            wp_slash(
                [
                    'ID' => $post->ID,
                    'post_title' => $snapshot['title'],
                    'post_content' => $snapshot['content'],
                    'post_excerpt' => $snapshot['excerpt'],
                ],
            ),
            true,
        );
        if ($result instanceof WP_Error) {
            return $result;
        }
        Lock::release($post->ID, $token);
        \Kriswebb\Theme\Cache::purge();
        return new WP_REST_Response(['ok' => true]);
    }

    /**
     * "Today", "Yesterday" or the date, for the heading of a day in the list.
     */
    private static function dayLabel(int $stamp): string
    {
        $day = wp_date('Y-m-d', $stamp);
        if (wp_date('Y-m-d') === $day) {
            return __('Today', 'kriswebb');
        }
        if (wp_date('Y-m-d', time() - DAY_IN_SECONDS) === $day) {
            return __('Yesterday', 'kriswebb');
        }
        return wp_date(get_option('date_format'), $stamp);
    }

    public static function previewUrl(WP_Post $post, WP_Post $revision): string
    {
        return add_query_arg(self::PREVIEW_ARG, $revision->ID, (string) get_permalink($post));
    }

    // ---------- Preview of an earlier version ----------

    /** Query argument that shows a page as it was in a version. */
    public const PREVIEW_ARG = 'kw_revision';

    /** Added when the preview is shown in a frame on the page: no dock, strips or pencils, only the page. */
    public const FRAME_ARG = 'kw_frame';

    private static ?WP_Post $previewing = null;

    /**
     * Shows the page as it was in a version, for people who may edit it. Nothing is saved.
     * Visitors and people who may not edit the page get the page as it is.
     */
    public static function boot(): void
    {
        add_filter('the_posts', [self::class, 'preview'], 10, 2);
        add_filter('wp_robots', [self::class, 'noindex']);
        add_action('template_redirect', [self::class, 'noCache'], 0);
        add_action('wp_body_open', [self::class, 'renderPreviewBar'], 20);
    }

    /**
     * Whether this request is the preview shown in a frame. Only changes what is left out of the page.
     */
    public static function framed(): bool
    {
        return isset($_GET[self::FRAME_ARG]) && is_user_logged_in(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only.
    }

    /**
     * The version being previewed, if the request asks for one and is allowed to see it.
     */
    public static function previewing(): ?WP_Post
    {
        return self::$previewing;
    }

    /**
     * @param WP_Post[] $posts Posts of the query.
     * @return WP_Post[]
     */
    public static function preview(array $posts, \WP_Query $query): array
    {
        if (! $posts || ! $query->is_main_query() || ! $query->is_singular() || ! isset($_GET[self::PREVIEW_ARG]) || ! is_user_logged_in()) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only.
            return $posts;
        }
        $revision = get_post(absint($_GET[self::PREVIEW_ARG])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $post = $posts[0];
        if (
            ! $revision || 'revision' !== $revision->post_type || (int) $revision->post_parent !== $post->ID
            || wp_is_post_autosave($revision) || ! SettingsController::editable($post->ID) || ! current_user_can('edit_post', $post->ID)
        ) {
            return $posts;
        }
        $post->post_content = $revision->post_content;
        $post->post_title = $revision->post_title;
        $post->post_excerpt = $revision->post_excerpt;
        self::$previewing = $revision;
        return $posts;
    }

    /**
     * @param array<string,mixed> $robots Robots directives.
     * @return array<string,mixed>
     */
    public static function noindex(array $robots): array
    {
        return self::$previewing ? array_merge($robots, ['noindex' => true, 'nofollow' => true]) : $robots;
    }

    public static function noCache(): void
    {
        if (isset($_GET[self::PREVIEW_ARG]) && is_user_logged_in()) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            nocache_headers();
        }
    }

    /**
     * A strip at the top of the page that says it is an earlier version, with the way back.
     */
    public static function renderPreviewBar(): void
    {
        $revision = self::$previewing;
        if (! $revision || self::framed()) {
            return;
        }
        $stamp = (int) get_post_time('U', true, $revision);
        $when = wp_date(get_option('date_format') . ' ' . get_option('time_format'), $stamp);
        $current = (string) get_permalink((int) $revision->post_parent);
        ?>
		<div class="kw-draftbar kw-draftbar--preview">
			<p class="kw-draftbar__text">
				<?php
                /* translators: %s: date and time of the version */
                echo esc_html(sprintf(__('Earlier version from %s. Only you see this. To restore it, close this tab and choose "Restore this version" under Tools, Earlier versions.', 'kriswebb'), $when));
        ?>
			</p>
			<a class="kw-draftbar__button" href="<?php echo esc_url($current); ?>"><?php esc_html_e('Show the current version', 'kriswebb'); ?></a>
		</div>
		<?php
    }

    private static function snapshotKey(int $post_id, ?int $user_id = null): string
    {
        return 'kriswebb_edit_' . $post_id . '_' . ($user_id ?? get_current_user_id());
    }

    private static function same(WP_Post $revision, WP_Post $post): bool
    {
        return $revision->post_content === $post->post_content && $revision->post_title === $post->post_title && $revision->post_excerpt === $post->post_excerpt;
    }
}
