jQuery(document).ready(function($) {
    console.log('ESM Admin: Ready');

    function initUI() {
        // Ищем кнопку "Добавить новый"
        const $addNewBtn = $('.page-title-action');
        
        if ($addNewBtn.length) {
            console.log('ESM Admin: Button found, replacing...');
            $addNewBtn
                .attr('href', '#')
                .addClass('esm-upload-btn')
                .text('➕ Добавить документ')
                .on('click', function(e) {
                    e.preventDefault();
                    console.log('ESM Admin: Button clicked!');
                    $('#esm-modal-overlay').show(); // Показываем модалку
                });
        }
    }

    // Обработка самой загрузки
    $('#edu_start_upload').on('click', async function() {
        console.log('ESM Admin: Upload started');
        const fileInput = document.getElementById('edu_pdf_file');
        if (!fileInput.files.length) return alert('Выберите файлы');

        $(this).prop('disabled', true).text('Обработка...');
        
        const engine = window.ESM_SignerEngine;
        const progressList = $('#edu_progress_list');

        for (let file of fileInput.files) {
            const item = $('<div class="edu-progress-item"></div>').text('⏳ ' + file.name).appendTo(progressList);
            
            try {
                // 1. Резерв ID
                const idResp = await $.post(eduSignVars.ajaxurl, {
                    action: 'esm_reserve_id',
                    nonce: eduSignVars.nonce,
                    title: file.name
                });
                
                // 2. Подпись
                const hash = await engine.getHash(file);
                let signedBlob = await engine.signPdf(file, idResp.data.post_id, eduSignVars);

                // 3. Сохранение
                const fd = new FormData();
                fd.append('action', 'esm_save_doc');
                fd.append('nonce', eduSignVars.nonce);
                fd.append('post_id', idResp.data.post_id);
                fd.append('hash', hash);
                fd.append('original', file);
                fd.append('signed', signedBlob, 'signed.pdf');

                await fetch(eduSignVars.ajaxurl, { method: 'POST', body: fd });
                item.css('color', 'green').text('✅ ' + file.name);
            } catch (e) {
                console.error(e);
                item.css('color', 'red').text('❌ Ошибка: ' + file.name);
            }
        }
        
        setTimeout(() => location.reload(), 1500);
    });

    initUI();
});