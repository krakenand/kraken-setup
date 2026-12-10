<?php
namespace Krakenand\Setup;
if (!defined('ABSPATH')) exit;
const RELEASE_API = 'https://api.github.com/repos/krakenand/kraken-setup/releases/latest';
const RELEASE_CACHE = 'kraken_setup_release_v1';
function register_updater() {
    add_filter('update_plugins_github.com', __NAMESPACE__ . '\\offer_update', 10, 4);
    add_filter('plugins_api', __NAMESPACE__ . '\\plugin_details', 10, 3);
    add_filter('upgrader_pre_download', __NAMESPACE__ . '\\verified_download', 10, 4);
    add_action('admin_post_kraken_setup_check', __NAMESPACE__ . '\\manual_check');
}
function release_info($force = false) {
    if (!$force && false !== ($cached = get_site_transient(RELEASE_CACHE))) return $cached;
    $response = wp_safe_remote_get(RELEASE_API, ['timeout'=>12,'headers'=>['Accept'=>'application/vnd.github+json']]);
    if (is_wp_error($response)) return $response;
    $status = wp_remote_retrieve_response_code($response);
    if ($status !== 200) return new \WP_Error('ks_release_http', 'GitHub HTTP ' . $status . '. No se ha podido consultar una versión publicada.');
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || !empty($data['draft']) || !empty($data['prerelease']) || !preg_match('/^v?(\d+\.\d+\.\d+)$/D', $data['tag_name'] ?? '', $m)) return new \WP_Error('ks_release_format','Release no válida.');
    $version = $m[1];
    $name = 'kraken-setup-' . $version . '.zip';
    $tag = $data['tag_name'];
    $url = 'https://github.com/krakenand/kraken-setup/releases/download/' . $tag . '/' . $name;
    foreach (($data['assets'] ?? []) as $asset) {
        if (($asset['name'] ?? '') !== $name || ($asset['browser_download_url'] ?? '') !== $url) continue;
        if (!preg_match('/^sha256:([a-f0-9]{64})$/D', $asset['digest'] ?? '', $hash)) return new \WP_Error('ks_digest','La release no incluye SHA-256 verificable.');
        $info = ['version'=>$version,'package'=>$url,'sha256'=>$hash[1],'notes'=>sanitize_textarea_field($data['body'] ?? '')];
        set_site_transient(RELEASE_CACHE, $info, 6 * HOUR_IN_SECONDS);
        return $info;
    }
    return new \WP_Error('ks_asset','No se encuentra el ZIP oficial de la release.');
}
function offer_update($update, $plugin_data, $plugin_file, $locales) {
    if ($plugin_file !== plugin_basename(FILE)) return $update;
    $info = release_info();
    if (is_wp_error($info) || !version_compare($info['version'], VERSION, '>')) return false;
    return ['id'=>'https://github.com/krakenand/kraken-setup','slug'=>'kraken-setup','version'=>$info['version'],'url'=>'https://github.com/krakenand/kraken-setup/releases','package'=>$info['package'],'requires'=>'6.4','requires_php'=>'7.4'];
}
function plugin_details($result, $action, $args) {
    if ($action !== 'plugin_information' || ($args->slug ?? '') !== 'kraken-setup') return $result;
    $info = release_info();
    if (is_wp_error($info)) return $info;
    return (object)['name'=>'Kraken Setup','slug'=>'kraken-setup','version'=>$info['version'],'author'=>'Krakenand','requires'=>'6.4','requires_php'=>'7.4','homepage'=>'https://github.com/krakenand/kraken-setup','download_link'=>$info['package'],'sections'=>['description'=>'Preparación inicial de WordPress.','changelog'=>nl2br(esc_html($info['notes']))]];
}
function verified_download($reply, $package, $upgrader, $extra) {
    if (strpos((string)$package, 'https://github.com/krakenand/kraken-setup/releases/download/') !== 0) return $reply;
    if (is_wp_error($reply)) return $reply;
    $info = release_info();
    if (is_wp_error($info) || $package !== $info['package']) return new \WP_Error('ks_verify','No se puede verificar el paquete oficial.');
    $file = is_string($reply) ? $reply : download_url($package, 120);
    if (is_wp_error($file)) return $file;
    if (!is_file($file) || !hash_equals($info['sha256'], (string)hash_file('sha256', $file))) {
        if (is_file($file)) wp_delete_file($file);
        return new \WP_Error('ks_hash','SHA-256 incorrecto. Actualización cancelada.');
    }
    return $file;
}
function manual_check() {
    if (!current_user_can('update_plugins')) wp_die('Acceso no autorizado.');
    check_admin_referer('kraken_setup_check');
    delete_site_transient(RELEASE_CACHE);
    $info = release_info(true);
    if (!is_wp_error($info)) { delete_site_transient('update_plugins'); wp_update_plugins(); }
    wp_safe_redirect(add_query_arg(['page'=>'kraken-setup','tab'=>'updates'], admin_url('admin.php')));
    exit;
}
function render_updates() {
    echo '<p>Versión instalada: <strong>' . esc_html(VERSION) . '</strong></p>';
    $info = release_info();
    if (is_wp_error($info)) echo '<p>' . esc_html($info->get_error_message()) . '</p>';
    else {
        echo '<p>Última versión publicada: <strong>' . esc_html($info['version']) . '</strong></p><p>' . (version_compare($info['version'],VERSION,'>') ? 'Actualización disponible.' : 'No hay una versión superior publicada.') . '</p><pre style="white-space:pre-wrap">' . esc_html($info['notes']) . '</pre>';
    }
    if (current_user_can('update_plugins')) {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="kraken_setup_check">';
        wp_nonce_field('kraken_setup_check'); submit_button('Comprobar actualizaciones'); echo '</form><p><a href="' . esc_url(network_admin_url('update-core.php')) . '">Abrir actualizaciones de WordPress</a></p>';
    }
}
