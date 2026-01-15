<?php
/**
 * Plugin Name: Edu Sign Manager Pro
 * Description: Система управления документами с ЭП (Приказ №1493).
 * Version: 2.0
 */

if (!defined('ABSPATH')) exit;

// Константы для путей
define('ESM_PATH', plugin_dir_path(__FILE__));
define('ESM_URL', plugin_dir_url(__FILE__));
define('ESM_VERSION', '2.0.0');

// Загрузка модулей
require_once ESM_PATH . 'inc/class-cpt.php';
require_once ESM_PATH . 'inc/class-signer.php';
require_once ESM_PATH . 'inc/class-admin-ui.php';
require_once ESM_PATH . 'inc/class-garbage-collector.php';

// Инициализация
new ESM_CPT();
new ESM_Signer();
new ESM_Admin_UI();
new ESM_Garbage_Collector();