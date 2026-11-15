#!/bin/sh
# Idempotent install/configure step. Runs on every `up`; safe to repeat.
set -eu

as_www() { su-exec www-data "$@"; }

if [ "${WP_ENV:-production}" = "development" ]; then
	as_www composer install --no-interaction
fi

if ! as_www wp core is-installed 2>/dev/null; then
	as_www wp core install \
		--url="$WP_HOME" \
		--title="${WP_TITLE:-Kriswebb}" \
		--admin_user="$WP_ADMIN_USER" \
		--admin_password="$WP_ADMIN_PASSWORD" \
		--admin_email="$WP_ADMIN_EMAIL" \
		--skip-email

	# Remove WordPress sample content on a fresh install only.
	as_www wp post delete $(as_www wp post list --post_type=post,page --format=ids) --force
fi

# Swedish: baked into the production image; downloaded here only when missing (development).
if [ ! -f web/app/languages/admin-sv_SE.mo ]; then
	as_www wp language core install sv_SE || echo "Could not install sv_SE, continuing."
fi
as_www wp site switch-language sv_SE
as_www wp option update timezone_string Europe/Stockholm
# News items live under /nyhet/ and their categories under /nyhet/kategori/.
as_www wp rewrite structure '/nyhet/%postname%/' --category-base=nyhet/kategori
as_www wp theme activate kriswebb
as_www wp plugin activate nginx-helper
# The plugin grants these only when it is first activated; make sure administrators have them.
as_www wp cap add administrator "Nginx Helper | Config" "Nginx Helper | Purge cache"

# Front page and news page (page titles are site content, override with env vars).
# The front page starts with the hero module and its default texts.
# Created only while no front page is set, so editors' changes are never overwritten.
if [ "$(as_www wp option get page_on_front)" = "0" ]; then
	front_id="$(as_www wp post create --post_type=page --post_status=publish --post_title="${WP_FRONT_PAGE_TITLE:-Start}" --post_content='<!-- wp:kriswebb/hero /-->' --porcelain)"
	posts_id="$(as_www wp post create --post_type=page --post_status=publish --post_title="${WP_POSTS_PAGE_TITLE:-Nyheter}" --porcelain)"
	as_www wp option update show_on_front page
	as_www wp option update page_on_front "$front_id"
	as_www wp option update page_for_posts "$posts_id"
fi

# Default footer link list: accessibility statement and privacy policy with placeholder
# pages to be replaced by the site owner. Seeded once; never recreated or overwritten.
if ! as_www wp option get kriswebb_footer_seeded >/dev/null 2>&1; then
	a11y_id="$(as_www wp post create --post_type=page --post_status=publish --post_title="${WP_ACCESSIBILITY_TITLE:-Tillgänglighetsredogörelse}" --post_content="${WP_ACCESSIBILITY_TEXT:-Ersätt den här texten med webbplatsens tillgänglighetsredogörelse.}" --porcelain)"
	privacy_id="$(as_www wp post create --post_type=page --post_status=publish --post_title="${WP_PRIVACY_TITLE:-Integritetspolicy}" --post_content="${WP_PRIVACY_TEXT:-Ersätt den här texten med webbplatsens integritetspolicy.}" --porcelain)"
	as_www wp option update wp_page_for_privacy_policy "$privacy_id"
	as_www wp menu create "Footer links"
	as_www wp menu item add-post "Footer links" "$a11y_id"
	as_www wp menu item add-post "Footer links" "$privacy_id"
	as_www wp menu location assign "Footer links" footermenu
	as_www wp option update kriswebb_footer_seeded 1
fi

# Enable page cache purging by unlinking cache files (shared volume with nginx).
as_www wp eval '
$o = get_site_option( "rt_wp_nginx_helper_options", array() );
update_site_option( "rt_wp_nginx_helper_options", array_merge( $o, array(
	"enable_purge" => 1,
	"cache_method" => "enable_fastcgi",
	"purge_method" => "unlink_files",
) ) );
'
echo "Setup done."
