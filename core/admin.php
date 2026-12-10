<?php
namespace Krakenand\Setup;
if (!defined('ABSPATH')) exit;
function modules() {
    return [
        'home' => ['Inicio', 'Preparación inicial del sitio.'],
        'install' => ['Plugins y temas', 'Catálogo e instalación de dependencias.'],
        'config' => ['Configuración', 'Ajustes iniciales de WordPress.'],
        'webkit' => ['WebKit', 'Validación e importación de paquetes ZIP.'],
        'identity' => ['Identidad corporativa', 'Colores, tipografías, logotipos e iconos.'],
        'history' => ['Historial', 'Copias y restauración de identidad.'],
        'updates' => ['Actualizaciones', 'Versiones oficiales de GitHub.'],
        'diagnostics' => ['Diagnóstico', 'Información del entorno.'],
    ];
}
function register_menu() {
    add_menu_page('Kraken Setup', 'Kraken Setup', 'manage_options', 'kraken-setup', __NAMESPACE__ . '\\render', 'dashicons-admin-tools');
}
function assets($hook) {
    if ($hook !== 'toplevel_page_kraken-setup' || !current_user_can('manage_options')) return;
    wp_enqueue_style('kraken-setup-admin', plugins_url('assets/admin.css', FILE), [], VERSION);
}
function diagnostics() {
    return [
        'WordPress' => get_bloginfo('version'),
        'PHP' => PHP_VERSION,
        'Tema activo' => wp_get_theme()->get('Name'),
        'Elementor' => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : 'No detectado como activo',
        'Elementor Pro' => defined('ELEMENTOR_PRO_VERSION') ? ELEMENTOR_PRO_VERSION : 'No detectado como activo',
        'ZipArchive' => class_exists('ZipArchive') ? 'Disponible' : 'No disponible',
        'Límite de subida' => size_format(wp_max_upload_size()),
        'Memoria PHP' => ini_get('memory_limit'),
        'Multisitio' => is_multisite() ? 'Sí (sin validar)' : 'No',
    ];
}
function render() {
    if (!current_user_can('manage_options')) wp_die('Acceso no autorizado.');
    $items = modules();
    $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'home';
    if (!isset($items[$tab])) $tab = 'home';
    echo '<div class="wrap ks-wrap"><header class="ks-header"><div><h1>Kraken Setup</h1><p>Website Setup &amp; WebKit Builder</p></div><span>v' . esc_html(VERSION) . '</span></header><nav class="ks-nav" aria-label="Módulos">';
    foreach ($items as $key => $item) {
        $url = add_query_arg(['page'=>'kraken-setup','tab'=>$key], admin_url('admin.php'));
        echo '<a href="' . esc_url($url) . '"' . ($key === $tab ? ' aria-current="page"' : '') . '>' . esc_html($item[0]) . '</a>';
    }
    echo '</nav><section class="ks-panel"><h2>' . esc_html($items[$tab][0]) . '</h2><p>' . esc_html($items[$tab][1]) . '</p>';
    if ($tab === 'home') {
        echo '<p>Versión inicial: no modifica la configuración del sitio.</p><div class="ks-grid">';
        foreach ($items as $key => $item) {
            if ($key === 'home') continue;
            echo '<a class="ks-card" href="' . esc_url(add_query_arg(['page'=>'kraken-setup','tab'=>$key], admin_url('admin.php'))) . '"><strong>' . esc_html($item[0]) . '</strong><p>' . esc_html($item[1]) . '</p><small>' . (in_array($key, ['diagnostics','updates'], true) ? 'Disponible' : 'Pendiente de desarrollo') . '</small></a>';
        }
        echo '</div>';
    } elseif ($tab === 'updates') {
        render_updates();
    } elseif ($tab === 'diagnostics') {
        echo '<table class="widefat striped"><tbody>';
        foreach (diagnostics() as $label => $value) echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . esc_html((string)$value) . '</td></tr>';
        echo '</tbody></table>';
    } else echo '<p class="ks-pending">Módulo reservado. Funcionalidad todavía no implementada.</p>';
    echo '</section></div>';
}
