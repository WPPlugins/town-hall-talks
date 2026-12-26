<?php
/**
 * Plugin Name: Town Hall Talks
 * Plugin URI: https://townhalltalks.app/for-business
 * Description: Adds the Town Hall Talks comment widget to public pages.
 * Version: 1.5.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Town Hall Talks
 * Author URI: https://townhalltalks.app
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: town-hall-talks
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TOWNHALLTALKS_PLUGIN_VERSION', '1.5.0');
define('TOWNHALLTALKS_OPTION_COLOR_MODE', 'townhalltalks_color_mode');   // auto | default | custom
define('TOWNHALLTALKS_OPTION_ACCENT', 'townhalltalks_accent_color');      // #rrggbb, used when mode is custom
define('TOWNHALLTALKS_OPTION_SITE_KEY', 'townhalltalks_site_key');        // site key from the townhalltalks.app dashboard
define('TOWNHALLTALKS_OPTION_CONNECTED', 'townhalltalks_connected_at'); // time the owner finished connecting on townhalltalks.app
define('TOWNHALLTALKS_OPTION_ENABLED', 'townhalltalks_enabled');       // '1' once the owner has turned comments on
define('TOWNHALLTALKS_CONNECT_URL', 'https://townhalltalks.app/connect');

/**
 * Up to 1.3.1 the options were called tht_*. Copy them to the new names once, then remove the old ones.
 */
function townhalltalks_migrate_options() {
    if (get_option('townhalltalks_options_migrated')) {
        return;
    }
    $map = array(
        'tht_color_mode'   => TOWNHALLTALKS_OPTION_COLOR_MODE,
        'tht_accent_color' => TOWNHALLTALKS_OPTION_ACCENT,
        'tht_site_key'     => TOWNHALLTALKS_OPTION_SITE_KEY,
        'tht_connected_at' => TOWNHALLTALKS_OPTION_CONNECTED,
    );
    foreach ($map as $old => $new) {
        $value = get_option($old, null);
        if ($value !== null && get_option($new, null) === null) {
            add_option($new, $value);
        }
        delete_option($old);
    }
    add_option('townhalltalks_options_migrated', 1);
}

/**
 * From 1.5.0 the widget only loads once the owner turns comments on. Sites that were already
 * connected before then chose to use the service, so they keep their comments.
 */
function townhalltalks_upgrade_enabled_option() {
    if (get_option(TOWNHALLTALKS_OPTION_ENABLED, null) !== null) {
        return;
    }
    $has_key = townhalltalks_extract_site_key(get_option(TOWNHALLTALKS_OPTION_SITE_KEY, '')) !== '';
    add_option(TOWNHALLTALKS_OPTION_ENABLED, $has_key ? '1' : '');
}
add_action('plugins_loaded', 'townhalltalks_upgrade_enabled_option', 11);

function townhalltalks_is_enabled() {
    return get_option(TOWNHALLTALKS_OPTION_ENABLED, '') === '1';
}
add_action('plugins_loaded', 'townhalltalks_migrate_options');

/** The Connect flow redirects to townhalltalks.app, so allow it for wp_safe_redirect(). */
function townhalltalks_allowed_redirect_hosts($hosts) {
    $hosts[] = 'townhalltalks.app';
    return $hosts;
}
add_filter('allowed_redirect_hosts', 'townhalltalks_allowed_redirect_hosts');

function townhalltalks_get_color_mode() {
    $mode = get_option(TOWNHALLTALKS_OPTION_COLOR_MODE, 'default');
    return in_array($mode, array('auto', 'default', 'custom'), true) ? $mode : 'default';
}

/**
 * Value for the data-accent attribute on the script tag.
 */
function townhalltalks_get_accent_attribute() {
    $mode = townhalltalks_get_color_mode();
    if ($mode === 'default') {
        return 'default';
    }
    if ($mode === 'custom') {
        $color = sanitize_hex_color(get_option(TOWNHALLTALKS_OPTION_ACCENT, ''));
        if ($color) {
            return $color;
        }
    }
    return 'auto';
}

function townhalltalks_enqueue_town_hall_talks_plugin() {
    // Nothing is loaded from townhalltalks.app until the owner turns comments on.
    if (is_admin() || !townhalltalks_is_enabled()) {
        return;
    }

    wp_enqueue_script(
        'town-hall-talks-plugin',
        'https://townhalltalks.app/plugin.js',
        array(),
        TOWNHALLTALKS_PLUGIN_VERSION,
        true
    );
}
add_action('wp_enqueue_scripts', 'townhalltalks_enqueue_town_hall_talks_plugin');

/**
 * Add the colour setting to the plugin's script tag. plugin.js passes it on to the widget.
 */
function townhalltalks_add_script_attributes($tag, $handle) {
    if ($handle !== 'town-hall-talks-plugin') {
        return $tag;
    }
    $attr = ' data-accent="' . esc_attr(townhalltalks_get_accent_attribute()) . '"';
    $site_key = townhalltalks_sanitize_site_key(get_option(TOWNHALLTALKS_OPTION_SITE_KEY, ''));
    if ($site_key !== '') {
        $host = wp_parse_url(home_url(), PHP_URL_HOST);
        $host = preg_replace('/^www\./i', '', (string) $host);
        $attr .= ' data-tht-plugin="1" data-tht-claim-token="' . esc_attr($site_key) . '"';
        if ($host) {
            $attr .= ' data-tht-domain="' . esc_attr(strtolower($host)) . '"';
        }
    }
    return preg_replace('/<script\b/', '<script' . $attr, $tag, 1);
}
add_filter('script_loader_tag', 'townhalltalks_add_script_attributes', 10, 2);

/* ---------- Settings page: Settings > Town Hall Talks ---------- */

function townhalltalks_sanitize_enabled($value) {
    return $value === '1' ? '1' : '';
}

function townhalltalks_sanitize_color_mode($value) {
    return in_array($value, array('auto', 'default', 'custom'), true) ? $value : 'default';
}

function townhalltalks_sanitize_accent($value) {
    $color = sanitize_hex_color($value);
    return $color ? $color : '';
}

/**
 * Pull the site key out of whatever was pasted: the bare key, the key with quotes or
 * spaces around it, or the whole install line from townhalltalks.app.
 */
function townhalltalks_extract_site_key($value) {
    $value = strtolower(trim((string) $value));
    if (preg_match('/data-tht-claim-token=["\']?([a-f0-9-]{8,64})/', $value, $m)) {
        return $m[1];
    }
    if (preg_match('/[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}/', $value, $m)) {
        return $m[0];
    }
    $value = trim($value, " \t\n\r\0\x0B\"'`");
    return preg_match('/^[a-f0-9-]{8,64}$/', $value) ? $value : '';
}

/** Used when reading the stored option. */
function townhalltalks_sanitize_site_key($value) {
    return townhalltalks_extract_site_key($value);
}

/** Used when the settings form is saved: never wipe a working key with an unreadable paste. */
function townhalltalks_sanitize_site_key_input($value) {
    $raw = trim((string) $value);
    if ($raw === '') {
        return '';
    }
    $key = townhalltalks_extract_site_key($raw);
    if ($key === '') {
        add_settings_error(
            TOWNHALLTALKS_OPTION_SITE_KEY,
            'townhalltalks_site_key_invalid',
            __('That doesn\'t look like a Town Hall Talks site key. Copy the key from townhalltalks.app/claim (it looks like 1a2b3c4d-1a2b-1a2b-1a2b-1a2b3c4d5e6f) and paste it again.', 'town-hall-talks'),
            'error'
        );
        return townhalltalks_extract_site_key(get_option(TOWNHALLTALKS_OPTION_SITE_KEY, ''));
    }
    return $key;
}

function townhalltalks_register_settings() {
    register_setting('townhalltalks_settings', TOWNHALLTALKS_OPTION_ENABLED, array(
        'type' => 'string',
        'sanitize_callback' => 'townhalltalks_sanitize_enabled',
        'default' => '',
    ));
    register_setting('townhalltalks_settings', TOWNHALLTALKS_OPTION_SITE_KEY, array(
        'type' => 'string',
        'sanitize_callback' => 'townhalltalks_sanitize_site_key_input',
        'default' => '',
    ));
    register_setting('townhalltalks_settings', TOWNHALLTALKS_OPTION_COLOR_MODE, array(
        'type' => 'string',
        'sanitize_callback' => 'townhalltalks_sanitize_color_mode',
        'default' => 'default',
    ));
    register_setting('townhalltalks_settings', TOWNHALLTALKS_OPTION_ACCENT, array(
        'type' => 'string',
        'sanitize_callback' => 'townhalltalks_sanitize_accent',
        'default' => '',
    ));
}
add_action('admin_init', 'townhalltalks_register_settings');

function townhalltalks_add_settings_page() {
    add_options_page(
        __('Town Hall Talks', 'town-hall-talks'),
        __('Town Hall Talks', 'town-hall-talks'),
        'manage_options',
        'town-hall-talks',
        'townhalltalks_render_settings_page'
    );
}
add_action('admin_menu', 'townhalltalks_add_settings_page');

function townhalltalks_settings_link($links) {
    $url = admin_url('options-general.php?page=town-hall-talks');
    array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'town-hall-talks') . '</a>');
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'townhalltalks_settings_link');

function townhalltalks_admin_assets($hook) {
    if ($hook !== 'settings_page_town-hall-talks') {
        return;
    }
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    wp_add_inline_script('wp-color-picker', "jQuery(function($){ $('.tht-color-field').wpColorPicker({ change: function(){ $('#townhalltalks_color_mode_custom').prop('checked', true); } }); });");
}
add_action('admin_enqueue_scripts', 'townhalltalks_admin_assets');

function townhalltalks_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $mode = townhalltalks_get_color_mode();
    $accent = get_option(TOWNHALLTALKS_OPTION_ACCENT, '');
    $site_key = get_option(TOWNHALLTALKS_OPTION_SITE_KEY, '');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Town Hall Talks', 'town-hall-talks'); ?></h1>
        <?php townhalltalks_render_connect_box($site_key); ?>
        <p class="description" style="max-width:720px"><?php
            printf(
                /* translators: 1: link to the Town Hall Talks privacy policy, 2: link to the terms of use */
                esc_html__('The comment widget is loaded from townhalltalks.app, and comments are stored there. Read the %1$s and %2$s.', 'town-hall-talks'),
                '<a href="https://townhalltalks.app/privacy" target="_blank" rel="noopener noreferrer">' . esc_html__('privacy policy', 'town-hall-talks') . '</a>',
                '<a href="https://townhalltalks.app/terms" target="_blank" rel="noopener noreferrer">' . esc_html__('terms of use', 'town-hall-talks') . '</a>'
            );
        ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('townhalltalks_settings'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Comments', 'town-hall-talks'); ?></th>
                    <td>
                        <input type="hidden" name="<?php echo esc_attr(TOWNHALLTALKS_OPTION_ENABLED); ?>" value="">
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr(TOWNHALLTALKS_OPTION_ENABLED); ?>" value="1" <?php checked(townhalltalks_is_enabled()); ?>>
                            <?php esc_html_e('Show the Town Hall Talks comment section on my public pages', 'town-hall-talks'); ?>
                        </label>
                        <p class="description"><?php esc_html_e('Off until you turn it on. When it is on, each visitor\'s browser loads the widget from townhalltalks.app and sends the page address, plus any comment or vote they post.', 'town-hall-talks'); ?></p>
                    </td>
                </tr>
                    <th scope="row"><label for="townhalltalks_site_key"><?php esc_html_e('Site key (optional)', 'town-hall-talks'); ?></label></th>
                    <td>
                        <input type="text" id="townhalltalks_site_key" class="regular-text code" name="<?php echo esc_attr(TOWNHALLTALKS_OPTION_SITE_KEY); ?>" value="<?php echo esc_attr($site_key); ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
                        <p class="description"><?php
                            printf(
                                /* translators: %s: link to townhalltalks.app sign-up */
                                esc_html__('The Connect button fills this in for you. Only paste a key here if you got one from %s yourself. Saving a key turns comments on.', 'town-hall-talks'),
                                '<a href="https://townhalltalks.app/signup" target="_blank" rel="noopener noreferrer">townhalltalks.app</a>'
                            );
                        ?></p>
                        <?php if (townhalltalks_extract_site_key($site_key) !== '' && !get_option(TOWNHALLTALKS_OPTION_CONNECTED)) : ?>
                        <p class="description" style="color:#00a32a;font-weight:600"><?php
                            printf(
                                /* translators: %s: link to townhalltalks.app/claim */
                                esc_html__('Key saved. Last step: go back to %s and click "Check my site".', 'town-hall-talks'),
                                '<a href="https://townhalltalks.app/claim" target="_blank" rel="noopener noreferrer">townhalltalks.app/claim</a>'
                            );
                        ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Widget colour', 'town-hall-talks'); ?></th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="radio" name="<?php echo esc_attr(TOWNHALLTALKS_OPTION_COLOR_MODE); ?>" value="default" <?php checked($mode, 'default'); ?>>
                                <?php esc_html_e('Town Hall Talks navy (default)', 'town-hall-talks'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="<?php echo esc_attr(TOWNHALLTALKS_OPTION_COLOR_MODE); ?>" value="auto" <?php checked($mode, 'auto'); ?>>
                                <?php esc_html_e('Match my site (a deeper shade of your theme colour)', 'town-hall-talks'); ?>
                            </label><br>
                            <label>
                                <input type="radio" id="townhalltalks_color_mode_custom" name="<?php echo esc_attr(TOWNHALLTALKS_OPTION_COLOR_MODE); ?>" value="custom" <?php checked($mode, 'custom'); ?>>
                                <?php esc_html_e('Choose a colour', 'town-hall-talks'); ?>
                            </label>
                            <div style="margin-top:8px">
                                <input type="text" class="tht-color-field" name="<?php echo esc_attr(TOWNHALLTALKS_OPTION_ACCENT); ?>" value="<?php echo esc_attr($accent); ?>" data-default-color="#0e2b55">
                            </div>
                            <p class="description"><?php esc_html_e('Used for the comment bubble, the panel header and buttons. Text colour is adjusted automatically so it stays readable.', 'town-hall-talks'); ?></p>
                        </fieldset>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Who can comment', 'town-hall-talks'); ?></th>
                    <td>
                        <p class="description" style="margin-top:0">
                            <?php esc_html_e('Anyone can comment without an account, unless you turn on "Disable anonymous comments". Then readers sign in with Google first and their comments show a Verified mark.', 'town-hall-talks'); ?>
                        </p>
                        <p><a class="button" href="https://townhalltalks.app/claim" target="_blank" rel="noopener"><?php esc_html_e('Change this in your dashboard', 'town-hall-talks'); ?></a></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/* ---------- One-click connect ---------- */

function townhalltalks_site_host() {
    $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    return preg_replace('/^www\./', '', $host);
}

function townhalltalks_settings_url($args = array()) {
    return add_query_arg($args, admin_url('options-general.php?page=town-hall-talks'));
}

function townhalltalks_state_transient() {
    return 'townhalltalks_connect_state_' . get_current_user_id();
}

/**
 * "Connect" button: send the owner to townhalltalks.app with a one-time code. They sign in or
 * sign up there, and come back here with their site key. The code stops anyone else from
 * sending a key of their own into this site.
 */
function townhalltalks_handle_connect_start() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You need to be an administrator to connect this site.', 'town-hall-talks'));
    }
    check_admin_referer('townhalltalks_connect');
    $state = wp_generate_password(32, false, false);
    set_transient(townhalltalks_state_transient(), $state, HOUR_IN_SECONDS);
    // The owner clicked Connect, next to text that says this turns comments on.
    update_option(TOWNHALLTALKS_OPTION_ENABLED, '1');
    // townhalltalks.app sends the owner back to this exact address, nonce included.
    $back = townhalltalks_settings_url(array('_wpnonce' => wp_create_nonce('townhalltalks_connect_return')));
    $url = add_query_arg(array(
        'site'  => rawurlencode(townhalltalks_site_host()),
        'back'  => rawurlencode($back),
        'state' => rawurlencode($state),
    ), TOWNHALLTALKS_CONNECT_URL);
    wp_safe_redirect($url);
    exit;
}
add_action('admin_post_townhalltalks_connect', 'townhalltalks_handle_connect_start');

/** Coming back from townhalltalks.app with the site key, or after the site was checked. */
function townhalltalks_handle_connect_return() {
    if (!is_admin() || !isset($_GET['tht_connect_key']) && !isset($_GET['tht_connected'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only checks whether to continue; the nonce is verified below.
        return;
    }
    if (!current_user_can('manage_options')) {
        return;
    }
    $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'townhalltalks_connect_return')) {
        wp_safe_redirect(townhalltalks_settings_url(array('tht_connect_error' => '1')));
        exit;
    }
    if (isset($_GET['tht_connect_key'])) {
        // Second check: the one-time code from this connect attempt must come back unchanged.
        $state = isset($_GET['tht_state']) ? sanitize_text_field(wp_unslash($_GET['tht_state'])) : '';
        $expected = get_transient(townhalltalks_state_transient());
        $key = townhalltalks_extract_site_key(sanitize_text_field(wp_unslash($_GET['tht_connect_key'])));
        if (!$expected || !hash_equals((string) $expected, $state) || $key === '') {
            wp_safe_redirect(townhalltalks_settings_url(array('tht_connect_error' => '1')));
            exit;
        }
        delete_transient(townhalltalks_state_transient());
        update_option(TOWNHALLTALKS_OPTION_SITE_KEY, $key);
        delete_option(TOWNHALLTALKS_OPTION_CONNECTED);
        townhalltalks_purge_page_caches();
        // Back to townhalltalks.app, which now checks the homepage and switches on the owner tools.
        wp_safe_redirect(add_query_arg(array('step' => 'verify', 'site' => rawurlencode(townhalltalks_site_host())), TOWNHALLTALKS_CONNECT_URL));
        exit;
    }
    if (townhalltalks_extract_site_key(get_option(TOWNHALLTALKS_OPTION_SITE_KEY, '')) !== '') {
        update_option(TOWNHALLTALKS_OPTION_CONNECTED, time());
    }
    wp_safe_redirect(townhalltalks_settings_url());
    exit;
}
add_action('admin_init', 'townhalltalks_handle_connect_return');

/** A different key means a different account: show the connect steps again. */
function townhalltalks_site_key_changed($old, $new) {
    if (townhalltalks_extract_site_key($old) !== townhalltalks_extract_site_key($new)) {
        delete_option(TOWNHALLTALKS_OPTION_CONNECTED);
        // Pasting a key from townhalltalks.app is the owner choosing to use the service.
        if (townhalltalks_extract_site_key($new) !== '') {
            update_option(TOWNHALLTALKS_OPTION_ENABLED, '1');
        }
    }
}
add_action('add_option_' . TOWNHALLTALKS_OPTION_SITE_KEY, 'townhalltalks_site_key_added', 10, 2);
function townhalltalks_site_key_added($option, $value) {
    townhalltalks_site_key_changed('', $value);
}
add_action('update_option_' . TOWNHALLTALKS_OPTION_SITE_KEY, 'townhalltalks_site_key_changed', 10, 2);

function townhalltalks_connect_button($label, $primary = true) {
    $url = wp_nonce_url(admin_url('admin-post.php?action=townhalltalks_connect'), 'townhalltalks_connect');
    return '<a href="' . esc_url($url) . '" class="button ' . ($primary ? 'button-primary button-hero' : 'button-secondary') . '">' . esc_html($label) . '</a>';
}

function townhalltalks_render_connect_box($site_key) {
    $has_key = townhalltalks_extract_site_key($site_key) !== '';
    $connected = $has_key && get_option(TOWNHALLTALKS_OPTION_CONNECTED);
    $box = 'background:#fff;border:1px solid #c3c4c7;border-left:4px solid %s;padding:16px 20px;margin:16px 0;max-width:720px';
    if (isset($_GET['tht_connect_error'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a message.
        echo '<div class="notice notice-error"><p>' . esc_html__('That connect link didn\'t work (it may be old). Click Connect again.', 'town-hall-talks') . '</p></div>';
    }
    if ($connected) {
        echo '<div style="' . esc_attr(sprintf($box, '#00a32a')) . '">';
        echo '<h2 style="margin-top:0">' . esc_html__('Connected to Town Hall Talks', 'town-hall-talks') . ' &#10003;</h2>';
        echo '<p>' . esc_html__('Reply to your readers, hide comments and see your stats in your dashboard.', 'town-hall-talks') . '</p>';
        echo '<p><a class="button button-primary" href="https://townhalltalks.app/dashboard" target="_blank" rel="noopener noreferrer">' . esc_html__('Open my dashboard', 'town-hall-talks') . '</a></p>';
        echo '</div>';
        return;
    }
    echo '<div style="' . esc_attr(sprintf($box, '#0e2b55')) . '">';
    if ($has_key) {
        echo '<h2 style="margin-top:0">' . esc_html__('Almost done', 'town-hall-talks') . '</h2>';
        echo '<p>' . esc_html__('Your site key is saved, but we haven\'t checked your site yet. Click the button to finish.', 'town-hall-talks') . '</p>';
        echo '<p>' . townhalltalks_connect_button(__('Finish connecting', 'town-hall-talks')) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in townhalltalks_connect_button.
    } else {
        echo '<h2 style="margin-top:0">' . esc_html__('Turn on comments (one click)', 'town-hall-talks') . '</h2>';
        echo '<p>' . esc_html__('Connect to put the comment section on your pages, reply as the owner with the Official badge, hide comments and see your stats.', 'town-hall-talks') . '</p>';
        echo '<p>' . townhalltalks_connect_button(__('Connect to Town Hall Talks', 'town-hall-talks')) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in townhalltalks_connect_button.
        echo '<p class="description">' . esc_html__('You\'ll log in or create a free account on townhalltalks.app, then come straight back here. Connecting turns the comment section on, which loads the widget from townhalltalks.app on your public pages.', 'town-hall-talks') . '</p>';
    }
    echo '</div>';
}

/* ---------- Nudge after activation: connect the site ---------- */

/** Shown on the Plugins screen until the site is connected or the admin dismisses it. */
function townhalltalks_admin_notice_connect() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'plugins') {
        return;
    }
    if (townhalltalks_extract_site_key(get_option(TOWNHALLTALKS_OPTION_SITE_KEY, '')) !== '') {
        return;
    }
    if (get_user_meta(get_current_user_id(), 'townhalltalks_notice_dismissed', true)) {
        return;
    }
    $url = admin_url('options-general.php?page=town-hall-talks');
    $dismiss = wp_nonce_url(admin_url('admin-post.php?action=townhalltalks_dismiss_notice'), 'townhalltalks_dismiss_notice');
    echo '<div class="notice notice-info"><p><strong>' . esc_html__('Town Hall Talks is installed.', 'town-hall-talks') . '</strong> ';
    echo esc_html__('Comments stay off until you turn them on.', 'town-hall-talks') . ' ';
    echo '<a href="' . esc_url($url) . '">' . esc_html__('Turn on comments', 'town-hall-talks') . '</a> | ';
    echo '<a href="' . esc_url($dismiss) . '">' . esc_html__('Dismiss', 'town-hall-talks') . '</a></p></div>';
}
add_action('admin_notices', 'townhalltalks_admin_notice_connect');

function townhalltalks_dismiss_notice() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do that.', 'town-hall-talks'));
    }
    check_admin_referer('townhalltalks_dismiss_notice');
    update_user_meta(get_current_user_id(), 'townhalltalks_notice_dismissed', 1);
    wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url('plugins.php'));
    exit;
}
add_action('admin_post_townhalltalks_dismiss_notice', 'townhalltalks_dismiss_notice');

/* ---------- Clear page caches when the settings change ---------- */

/**
 * "Check my site" reads the homepage. If a caching plugin still serves the old page,
 * the key isn't there yet and the check fails, so clear the common caches on save.
 */
function townhalltalks_purge_page_caches() {
    if (function_exists('wp_cache_clear_cache')) { wp_cache_clear_cache(); }          // WP Super Cache
    if (function_exists('rocket_clean_domain')) { rocket_clean_domain(); }            // WP Rocket
    if (function_exists('w3tc_flush_all')) { w3tc_flush_all(); }                      // W3 Total Cache
    if (function_exists('wpfc_clear_all_cache')) { wpfc_clear_all_cache(true); }      // WP Fastest Cache
    if (function_exists('sg_cachepress_purge_cache')) { sg_cachepress_purge_cache(); } // SiteGround
    if (class_exists('autoptimizeCache') && method_exists('autoptimizeCache', 'clearall')) { autoptimizeCache::clearall(); }
    // These are the cache plugins' own hooks, so they can't carry our prefix.
    // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    do_action('litespeed_purge_all');                                                  // LiteSpeed Cache
    do_action('breeze_clear_all_cache');                                               // Breeze
    do_action('wphb_clear_page_cache');                                                // Hummingbird
    do_action('cache_enabler_clear_complete_cache');                                   // Cache Enabler
    // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
}
foreach (array(TOWNHALLTALKS_OPTION_ENABLED, TOWNHALLTALKS_OPTION_SITE_KEY, TOWNHALLTALKS_OPTION_COLOR_MODE, TOWNHALLTALKS_OPTION_ACCENT) as $townhalltalks_option) {
    add_action('update_option_' . $townhalltalks_option, 'townhalltalks_purge_page_caches', 10, 0);
    add_action('add_option_' . $townhalltalks_option, 'townhalltalks_purge_page_caches', 10, 0);
}
unset($townhalltalks_option);

function townhalltalks_uninstall() {
    delete_option(TOWNHALLTALKS_OPTION_COLOR_MODE);
    delete_option(TOWNHALLTALKS_OPTION_ACCENT);
    delete_option(TOWNHALLTALKS_OPTION_SITE_KEY);
    delete_option(TOWNHALLTALKS_OPTION_CONNECTED);
    delete_option('townhalltalks_options_migrated');
    delete_option(TOWNHALLTALKS_OPTION_ENABLED);
    delete_metadata('user', 0, 'townhalltalks_notice_dismissed', '', true);
}
register_uninstall_hook(__FILE__, 'townhalltalks_uninstall');
