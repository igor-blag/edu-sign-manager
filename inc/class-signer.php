<?php
/**
 * Класс ESM_Signer
 * Отвечает за AJAX-запросы: резервирование ID и сохранение подписанных файлов.
 */

if (!defined('ABSPATH')) exit;

class ESM_Signer {

    public function __construct() {
        // Резервирование ID
        add_action('wp_ajax_esm_reserve_id', [$this, 'ajax_reserve_id']);
        // Финальное сохранение
        add_action('wp_ajax_esm_save_doc', [$this, 'ajax_save_document']);
        add_action('wp_ajax_esm_add_cat', [$this, 'ajax_add_category']);
        add_action('wp_ajax_esm_del_cat', [$this, 'ajax_delete_category']);
    }

    /**
     * Получает пути и URL для хранения файлов текущего сайта.
     * Создает папки и защитные файлы, если их нет.
     */
    private function get_storage() {
        $blog_id = get_current_blog_id();
        $base_dir = WP_CONTENT_DIR . '/edu-sign';
        $site_dir = $base_dir . '/' . $blog_id;
        $site_url = content_url('edu-sign/' . $blog_id);

        if (!file_exists($site_dir)) {
            wp_mkdir_p($site_dir);
            // Защита папок
            file_put_contents($base_dir . '/index.php', '<?php // Silence');
            file_put_contents($site_dir . '/index.php', '<?php // Silence');
            
            // .htaccess для запрета прямого доступа к PHP и листинга
            if (!file_exists($base_dir . '/.htaccess')) {
                $rules = "Options -Indexes\n";
                $rules .= "<Files ~ \"\.(php|phtml|php3|php4|php5|phps)\$\">\nOrder allow,deny\nDeny from all\n</Files>";
                file_put_contents($base_dir . '/.htaccess', $rules);
            }
        }

        return [
            'path' => $site_dir . '/',
            'url'  => $site_url . '/'
        ];
    }

    /**
     * ШАГ 1: Создание черновика записи для получения ID.
     */
    public function ajax_reserve_id() {
        check_ajax_referer('edu-sign-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Недостаточно прав для загрузки документов.');
        }

        $title = !empty($_POST['title']) ? sanitize_text_field($_POST['title']) : 'Без названия';
        
        $post_id = wp_insert_post([
            'post_type'   => 'edu_document',
            'post_title'  => $title,
            'post_status' => 'draft',
        ]);

        if (is_wp_error($post_id)) {
            wp_send_json_error('Ошибка БД: не удалось зарезервировать ID.');
        }

        wp_send_json_success(['post_id' => $post_id]);
    }

    /**
     * ШАГ 2: Прием файлов, их сохранение и публикация записи.
     */
    public function ajax_save_document() {
        check_ajax_referer('edu-sign-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Доступ запрещен.');
        }

        $post_id     = intval($_POST['post_id']);
        $description = sanitize_text_field($_POST['description']);
        $hash        = sanitize_text_field($_POST['hash']);
        
        if (!$post_id) {
            wp_send_json_error('ID записи потерян в процессе передачи.');
        }

        $storage = $this->get_storage();
        $original_url = '';
        $signed_url   = '';

        // 1. Сохраняем Оригинал
        if (!empty($_FILES['original'])) {
            $orig_ext = pathinfo($_FILES['original']['name'], PATHINFO_EXTENSION);
            // Именуем файл по ID записи для порядка
            $orig_filename = 'orig_' . $post_id . '.' . $orig_ext;
            
            if (move_uploaded_file($_FILES['original']['tmp_name'], $storage['path'] . $orig_filename)) {
                $original_url = $storage['url'] . $orig_filename;
            }
        }

        // 2. Сохраняем Подписанный PDF (если был создан)
        if (!empty($_FILES['signed'])) {
            $signed_ext = pathinfo($_FILES['signed']['name'], PATHINFO_EXTENSION);
            $signed_filename = 'signed_' . $post_id . '.' . $signed_ext;
            
            if (move_uploaded_file($_FILES['signed']['tmp_name'], $storage['path'] . $signed_filename)) {
                $signed_url = $storage['url'] . $signed_filename;
            }
        }

        // 3. Обновляем статус и метаданные записи
        wp_update_post([
            'ID'           => $post_id,
            'post_status'  => 'publish',
            'post_excerpt' => $description, // Описание сохраним в цитату для удобства
        ]);

        // Сохраняем кастомные поля
        update_post_meta($post_id, '_edu_description', $description);
        update_post_meta($post_id, '_edu_hash', $hash);
        update_post_meta($post_id, '_edu_original_url', $original_url);
        update_post_meta($post_id, '_edu_signed_url', $signed_url);
        update_post_meta($post_id, '_edu_sign_date', current_time('mysql'));

        // Также можно привязать таксономии, если они были переданы
        if (!empty($_POST['category_id'])) {
            wp_set_post_terms($post_id, [intval($_POST['category_id'])], 'edu_cat');
        }

        wp_send_json_success([
            'post_id' => $post_id,
            'message' => 'Документ успешно сохранен и подписан.'
        ]);
    }
    
    public function ajax_add_category() {
        check_ajax_referer('edu-sign-nonce', 'nonce');
        $name = sanitize_text_field($_POST['name']);
        $term = wp_insert_term($name, 'edu_cat');
        if (is_wp_error($term)) wp_send_json_error($term->get_error_message());
        wp_send_json_success($term);
    }
    
    public function ajax_delete_category() {
        check_ajax_referer('edu-sign-nonce', 'nonce');
        $id = intval($_POST['id']);
        wp_delete_term($id, 'edu_cat');
        wp_send_json_success();
    }
}