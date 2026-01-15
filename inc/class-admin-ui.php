<?php
/**
 * Класс управления интерфейсом админки
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ESM_Admin_UI {

    public function __construct() {
        // Убираем стандартную страницу "Добавить новый", так как у нас модалка
        add_action('admin_menu', [$this, 'clean_admin_menu']);
        
        // Подключаем скрипты и стили
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        
        // Добавляем ссылку "Открыть PDF" в список файлов
        add_filter('post_row_actions', [$this, 'filter_row_actions'], 10, 2);
        
        // Внедряем HTML модального окна в подвал страницы
        add_action('admin_footer-edit.php', [$this, 'inject_modal']);
        
        // Регистрируем Gutenberg блок (из папки build)
        add_action('init', [$this, 'esm_register_block']);
    }

    /**
     * Регистрация блока, который мы собрали через npm run build
     */
    public function esm_register_block() {
        if ( file_exists( ESM_PATH . 'build/block.json' ) ) {
            register_block_type( ESM_PATH . 'build' );
        }
    }

    /**
     * Скрываем стандартный пункт меню "Добавить новый"
     */
    public function clean_admin_menu() {
        remove_submenu_page('edit.php?post_type=edu_document', 'post-new.php?post_type=edu_document');
    }

    /**
     * Подключение скриптов только там, где они нужны
     */
    public function enqueue_assets($hook) {
        global $post_type;

        // Работаем только в списке документов (edit.php) нашего типа записи
        if ($hook !== 'edit.php' || $post_type !== 'edu_document') {
            return;
        }

        // 1. Внешние библиотеки (PDF-lib для подписи)
        wp_enqueue_script('pdf-lib', 'https://unpkg.com/pdf-lib@1.17.1/dist/pdf-lib.min.js', [], null, true);
        wp_enqueue_script('fontkit', 'https://unpkg.com/@pdf-lib/fontkit@1.1.1/dist/fontkit.umd.min.js', [], null, true);
        
        // 2. Наш движок подписи (signer-engine.js)
        wp_enqueue_script('esm-engine', ESM_URL . 'assets/js/signer-engine.js', ['pdf-lib', 'fontkit'], ESM_VERSION, true);
        
        // 3. Главный файл управления интерфейсом (esm-admin.js)
        wp_enqueue_script('esm-admin-js', ESM_URL . 'assets/js/esm-admin.js', ['jquery', 'esm-engine'], ESM_VERSION, true);
        
        // 4. Стили админки
        wp_enqueue_style('esm-admin-css', ESM_URL . 'assets/css/admin-style.css', [], ESM_VERSION);

        // Передаем данные из PHP в JavaScript
        wp_localize_script('esm-admin-js', 'eduSignVars', [
            'ajaxurl'  => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('edu-sign-nonce'),
            'userName' => wp_get_current_user()->display_name,
            'fontReg'  => ESM_URL . 'fonts/GolosText-Regular.ttf', // Убедись, что шрифт лежит тут
        ]);

        // Данные для Проводника (категории)
        wp_localize_script('esm-admin-js', 'esmData', [
            'categories' => get_terms(['taxonomy' => 'edu_cat', 'hide_empty' => false])
        ]);
    }

    /**
     * Добавляем кнопки действий в таблицу записей
     */
    public function filter_row_actions($actions, $post) {
        if ($post->post_type !== 'edu_document') return $actions;
        
        $signed_url = get_post_meta($post->ID, '_edu_signed_url', true);
        
        if ($signed_url) {
            $actions['view_pdf'] = '<a href="' . esc_url($signed_url) . '" target="_blank" style="font-weight:bold; color:#2271b1;">📄 Открыть PDF</a>';
        }
        
        // Оставляем только "Удалить" и нашу ссылку, убираем "Свойства" и "Изменить"
        unset($actions['inline hide-if-no-js'], $actions['edit']);
        
        return $actions;
    }

    /**
     * HTML-код модального окна загрузки
     */
    public function inject_modal() {
        global $post_type;
        if ($post_type !== 'edu_document') return;
        ?>
        <div id="esm-modal-overlay" style="display:none;">
            <div class="esm-modal">
                <div class="esm-modal-header">
                    <h2>Загрузка и подпись документов</h2>
                    <button type="button" class="esm-modal-close" onclick="jQuery('#esm-modal-overlay').fadeOut()">×</button>
                </div>
                
                <div class="esm-modal-body">
                    <p class="description">Выберите PDF-файлы. Они будут автоматически подписаны и добавлены в систему.</p>
                    
                    <div class="esm-upload-zone">
                        <input type="file" id="edu_pdf_file" accept="application/pdf" multiple>
                    </div>

                    <div class="esm-options">
                        <label>
                            <input type="checkbox" id="edu_do_sign" checked> 
                            <strong>Наложить штамп подписи</strong> (Приказ №1493)
                        </label>
                    </div>

                    <div id="edu_progress_list"></div>
                </div>

                <div class="esm-modal-footer">
                    <button type="button" class="button" onclick="jQuery('#esm-modal-overlay').fadeOut()">Отмена</button>
                    <button type="button" id="edu_start_upload" class="button button-primary button-large">Начать загрузку</button>
                </div>
            </div>
        </div>

        <style>
            #esm-modal-overlay {
                position: fixed; top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.7); z-index: 99999; display: flex; align-items: center; justify-content: center;
            }
            .esm-modal {
                background: #fff; width: 500px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                overflow: hidden; display: flex; flex-direction: column;
            }
            .esm-modal-header { padding: 15px 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
            .esm-modal-header h2 { margin: 0; font-size: 18px; }
            .esm-modal-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #999; }
            .esm-modal-body { padding: 20px; }
            .esm-upload-zone { border: 2px dashed #ccc; padding: 20px; text-align: center; margin-bottom: 20px; border-radius: 4px; }
            .esm-progress-item { padding: 8px; margin-top: 5px; background: #f9f9f9; border-left: 3px solid #2271b1; font-size: 12px; }
            .esm-modal-footer { padding: 15px 20px; background: #fcfcfc; border-top: 1px solid #eee; text-align: right; }
        </style>
        <?php
    }
}