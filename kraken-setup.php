<?php
/**
 * Plugin Name: Kraken Setup
 * Description: Preparación inicial de WordPress e importación de Krakenand WebKit.
 * Version: 0.1.2
 * Author: Krakenand
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Text Domain: kraken-setup
 * Update URI: https://github.com/krakenand/kraken-setup
 */
namespace Krakenand\Setup;
if (!defined('ABSPATH')) exit;
const VERSION = '0.1.2';
const FILE = __FILE__;
require_once __DIR__ . '/core/bootstrap.php';
add_action('plugins_loaded', __NAMESPACE__ . '\boot');
