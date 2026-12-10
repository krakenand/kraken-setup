<?php
namespace Krakenand\Setup;
if (!defined('ABSPATH')) exit;
function boot() {
    require_once __DIR__ . "/updater.php";
    register_updater();
    if (!is_admin()) return;
    require_once __DIR__ . '/admin.php';
    add_action('admin_menu', __NAMESPACE__ . '\\register_menu');
    add_action('admin_enqueue_scripts', __NAMESPACE__ . '\\assets');
}
