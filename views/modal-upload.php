<?php if (!defined('ABSPATH')) exit; ?>
<div id="esm-modal-overlay">
    <div class="esm-modal">
        <h2>Загрузка и подпись документов</h2>
        <hr>
        <div class="esm-upload-form">
            <p>Выберите PDF-файлы для автоматической обработки:</p>
            <input type="file" id="edu_pdf_file" accept="application/pdf" multiple style="margin: 20px 0;">
            
            <div style="background: #f0f6fb; padding: 15px; border-radius: 4px;">
                <label>
                    <input type="checkbox" id="edu_do_sign" checked> 
                    <strong>Наложить штамп подписи</strong> (Приказ №1493)
                </label>
            </div>
        </div>
        
        <div id="edu_progress_list" style="max-height: 200px; overflow-y: auto; margin-top: 15px;"></div>

        <div style="margin-top: 25px; text-align: right;">
            <button class="button" onclick="jQuery('#esm-modal-overlay').fadeOut()">Отмена</button>
            <button id="edu_start_upload" class="button button-primary">Начать загрузку</button>
        </div>
    </div>
</div>