<?php
/**
 * Plugin Name:       Webhook Form
 * Description:       A simple contact/lead form shortcode that sends submissions to any webhook URL (Make, n8n, Zapier, GoHighLevel, your own API). Nonce, honeypot and rate limiting included.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Rahmat Ullah
 * Author URI:        https://rahmatanik.com
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-webhook-form
 */

defined('ABSPATH') || exit;

define('WPWF_OPTION', 'wpwf_webhook_url');

require_once __DIR__ . '/includes/class-form-logic.php';

/** Usage: [webhook_form] - the webhook URL is set under Settings > Webhook Form (or define WPWF_WEBHOOK_URL in wp-config.php). */
add_shortcode('webhook_form', static function () {
    $msg = '';
    if ('POST' === ($_SERVER['REQUEST_METHOD'] ?? '') && isset($_POST['wpwf_nonce'])) {
        $msg = wpwf_handle();
    }
    ob_start();
    if ($msg) { echo '<p class="wpwf-message" role="status">' . esc_html($msg) . '</p>'; }
    ?>
    <form method="post" class="wpwf-form">
        <p><label>Name<br><input type="text" name="wpwf_name" required maxlength="100"></label></p>
        <p><label>Email<br><input type="email" name="wpwf_email" required maxlength="200"></label></p>
        <p><label>Message<br><textarea name="wpwf_message" rows="5" maxlength="2000"></textarea></label></p>
        <p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="wpwf_website" tabindex="-1" autocomplete="off"></label></p>
        <?php wp_nonce_field('wpwf_submit', 'wpwf_nonce'); ?>
        <p><button type="submit">Send</button></p>
    </form>
    <?php
    return (string) ob_get_clean();
});

function wpwf_url(): string {
    if (defined('WPWF_WEBHOOK_URL')) { return (string) WPWF_WEBHOOK_URL; }
    return (string) get_option(WPWF_OPTION, '');
}

function wpwf_handle(): string {
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wpwf_nonce'] ?? '')), 'wpwf_submit')) {
        return 'Session expired. Please reload the page and try again.';
    }
    $raw = [
        'name'    => sanitize_text_field(wp_unslash($_POST['wpwf_name'] ?? '')),
        'email'   => sanitize_email(wp_unslash($_POST['wpwf_email'] ?? '')),
        'message' => sanitize_textarea_field(wp_unslash($_POST['wpwf_message'] ?? '')),
        'website' => sanitize_text_field(wp_unslash($_POST['wpwf_website'] ?? '')),
    ];
    $ip = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt());   // never stores the raw IP
    $key = 'wpwf_rl_' . substr($ip, 0, 32);
    $count = (int) get_transient($key);
    $result = WPWF\Form_Logic::validate($raw, $count);
    if ($result['spam']) { return 'Thanks!'; }   // silent success for bots
    if ($result['errors']) { return implode(' ', $result['errors']); }
    $url = wpwf_url();
    if (!WPWF\Form_Logic::is_safe_webhook($url)) { return 'The form is not configured yet.'; }
    set_transient($key, $count + 1, HOUR_IN_SECONDS);
    $res = wp_remote_post($url, [
        'timeout' => 10,
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode(WPWF\Form_Logic::payload($result['data'], home_url())),
    ]);
    $code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
    return ($code >= 200 && $code < 300) ? 'Thank you - your message was sent.' : 'Sorry, something went wrong. Please try again later.';
}

add_action('admin_menu', static function () {
    add_options_page('Webhook Form', 'Webhook Form', 'manage_options', 'wpwf', static function () {
        if (!current_user_can('manage_options')) { return; }
        echo '<div class="wrap"><h1>Webhook Form</h1><form method="post" action="options.php">';
        settings_fields('wpwf');
        printf('<table class="form-table"><tr><th>Webhook URL (https)</th><td><input type="url" class="large-text" name="%s" value="%s"></td></tr></table>',
            esc_attr(WPWF_OPTION), esc_attr((string) get_option(WPWF_OPTION, '')));
        echo '<p>Add the form to any page with <code>[webhook_form]</code>.</p>';
        submit_button();
        echo '</form></div>';
    });
});

add_action('admin_init', static function () {
    register_setting('wpwf', WPWF_OPTION, ['sanitize_callback' => static fn($v) => WPWF\Form_Logic::is_safe_webhook((string) $v) ? esc_url_raw((string) $v) : '']);
});
