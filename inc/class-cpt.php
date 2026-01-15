<?php
class ESM_CPT {
    public function __construct() {
        add_action('init', [$this, 'register_all']);
    }

    public function register_all() {
        // Регистрация CPT
        register_post_type('edu_document', [
            'labels' => ['name' => 'Документы', 'singular_name' => 'Документ'],
            'public' => false,
            'show_ui' => true,
            'menu_icon' => 'dashicons-portfolio',
            'supports' => ['title', 'author'],
            'has_archive' => false,
			'show_in_rest'       => true,
			'rest_base'          => 'edu_document',
			'rest_controller_class' => 'WP_REST_Posts_Controller',
		]);
		
		register_post_meta('edu_document', '_edu_signed_url', [
		    'show_in_rest' => true,
		    'single'       => true,
		    'type'         => 'string',
		]);

		register_post_meta('edu_document', '_edu_hash', [
		    'show_in_rest' => true,
		    'single'       => true,
		    'type'         => 'string',
		]);

        // Рубрики (Проводник)
        register_taxonomy('edu_cat', 'edu_document', [
            'label' => 'Рубрики (Папки)',
            'hierarchical' => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => false,
        ]);

        // Теги (Связи)
        register_taxonomy('edu_tag', 'edu_document', [
            'label' => 'Теги (Связи)',
            'hierarchical' => false,
            'show_admin_column' => true,
        ]);
    }
}