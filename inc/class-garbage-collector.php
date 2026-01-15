<?php
class ESM_Garbage_Collector {
    public function __construct() {
        add_action('admin_menu', [$this, 'add_tools_page']);
    }

    public function add_tools_page() {
        add_submenu_page(
            'edit.php?post_type=edu_document',
            'Сбор мусора', 'Сбор мусора',
            'manage_options', 'esm-cleanup',
            [$this, 'render_cleanup_page']
        );
    }

    public function render_cleanup_page() {
        ?>
        <div class="wrap">
            <h1>Сборщик мусора</h1>
            <p>Этот инструмент поможет найти файлы, которые не используются на страницах сайта.</p>
            <div class="notice notice-info"><p>Модуль находится в разработке.</p></div>
        </div>
        <?php
    }
}