window.ESM_SignerEngine = {
    // Хеширование файла
    getHash: async function(file) {
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                const hash = btoa(e.target.result).substring(0, 16); // Упрощенно
                resolve(hash);
            };
            reader.readAsArrayBuffer(file);
        });
    },

    // Наложение штампа ЭП
    signPdf: async function(file, postID, vars) {
        const arrayBuffer = await file.arrayBuffer();
        const pdfDoc = await PDFLib.PDFDocument.load(arrayBuffer);
        pdfDoc.registerFontkit(fontkit);
        
        const fontBytes = await fetch(vars.fontReg).then(res => res.arrayBuffer());
        const font = await pdfDoc.embedFont(fontBytes);

        const pages = pdfDoc.getPages();
        const firstPage = pages[0];
        
        // Рисуем рамку штампа
        firstPage.drawRectangle({
            x: 50, y: 50, width: 250, height: 80,
            borderWidth: 1.5,
            borderColor: PDFLib.rgb(0.1, 0.4, 0.7),
        });

        firstPage.drawText(`ДОКУМЕНТ ПОДПИСАН ЭП\nВладелец: ${vars.userName}\nID: ${postID}`, {
            x: 60, y: 110, size: 8, font: font,
            lineHeight: 10,
            color: PDFLib.rgb(0.1, 0.4, 0.7),
        });

        const pdfBytes = await pdfDoc.save();
        return new Blob([pdfBytes], { type: 'application/pdf' });
    }
};
console.log('ESM Engine: Loaded');