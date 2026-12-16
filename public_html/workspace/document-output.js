/* Print documents and load image/PDF export libraries on demand. */

function setButtonBusy(button, busy) {
    button.disabled = busy;
    if (busy) button.setAttribute('aria-busy', 'true');
    else button.removeAttribute('aria-busy');
}

function showOutputError(message) {
    if (typeof toast === 'function') toast(message);
    else window.alert(message);
}

const outputImagesReady = node => Promise.all(
    [...node.querySelectorAll('img')].map(image => image.decode().catch(() => {}))
);

// Distribute black dots over midtones before the print driver sees the image.
function ditherThermalLogo({data, width, height}) {
    const bayer = [0, 8, 2, 10, 12, 4, 14, 6, 3, 11, 1, 9, 15, 7, 13, 5];
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            const i = (y * width + x) * 4;
            const shade = (0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]) / 255;
            const threshold = (bayer[(y % 4) * 4 + x % 4] + 0.5) / 16;
            const dot = Math.pow(shade, 0.82) > threshold ? 255 : 0;
            data[i] = data[i + 1] = data[i + 2] = dot;
        }
    }
}

async function prepareThermalLogo(logo) {
    if (!logo?.naturalWidth || !logo.naturalHeight) return;

    const source = logo.getAttribute('src');
    try {
        const box = logo.getBoundingClientRect();
        // The XP-N160II prints at 203 dpi. CSS measurements use 96 px per inch.
        const scale = Math.min(box.width / logo.naturalWidth, box.height / logo.naturalHeight) * 203 / 96;
        const width = Math.round(logo.naturalWidth * scale);
        const height = Math.round(logo.naturalHeight * scale);
        if (width < 1 || height < 1) return;

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(logo, 0, 0, width, height);
        const pixels = ctx.getImageData(0, 0, width, height);
        ditherThermalLogo(pixels);
        ctx.putImageData(pixels, 0, 0);

        logo.src = canvas.toDataURL('image/png');
        await logo.decode();
        logo.style.imageRendering = 'pixelated';
    } catch {
        // If a custom logo cannot be rasterized, keep the normal grayscale print fallback.
        logo.setAttribute('src', source);
        await logo.decode().catch(() => {});
    }
}

let titleBeforePrint;

function clearDocumentPrint() {
    if (titleBeforePrint !== undefined) {
        document.title = titleBeforePrint;
        titleBeforePrint = undefined;
    }
    document.body.classList.remove('pdoc');
    document.getElementById('pdoc')?.remove();
    document.getElementById('document-paper-size')?.remove();
}
window.addEventListener('afterprint', clearDocumentPrint);

async function printDocument(source, button, filename = button.dataset.receiptPrint || button.dataset.documentPrint) {
    if (!source || document.getElementById('pdoc')) return;
    const receipt = source.matches('.thermal-receipt');
    const landscape = source.matches('.receipt-landscape');
    const narrow = button.dataset.paperWidth === '58';
    const stage = document.createElement('div');
    const copy = source.cloneNode(true);
    copy.hidden = false;
    stage.id = 'pdoc';
    if (landscape) stage.classList.add('landscape-stage');
    if (receipt) {
        stage.classList.add('roll-stage');
        if (narrow) stage.classList.add('roll-58');
    }
    stage.append(copy);
    document.body.append(stage);
    setButtonBusy(button, true);
    try {
        await outputImagesReady(copy);
        if (receipt) {
            const logo = copy.querySelector('.receipt-logo');
            let useThermalFallback = true;
            if (logo && button.dataset.printLogo) {
                const regularLogo = logo.getAttribute('src');
                logo.src = button.dataset.printLogo;
                try {
                    await logo.decode();
                    logo.style.filter = 'none';
                    useThermalFallback = false;
                } catch {
                    logo.setAttribute('src', regularLogo);
                    await logo.decode().catch(() => {});
                }
            }
            if (useThermalFallback) await prepareThermalLogo(logo);
        }
        await document.fonts.ready;
        const height = receipt ? Math.max(60, Math.ceil(copy.getBoundingClientRect().height * 25.4 / 96) + 9) : 0;
        const paper = document.createElement('style');
        paper.id = 'document-paper-size';
        paper.textContent = receipt
            ? `@page { size: ${narrow ? 58 : 80}mm ${height}mm; margin: 3mm ${narrow ? 5 : 4}mm; }`
            : `@page { size: A4${landscape ? ' landscape' : ''}; margin: 14mm; }`;
        document.head.append(paper);
        document.body.classList.add('pdoc');
        titleBeforePrint = document.title;
        document.title = filename || titleBeforePrint;
        window.print();
    } catch {
        clearDocumentPrint();
        showOutputError('Could not open printing. Please try again.');
    } finally {
        setButtonBusy(button, false);
    }
}

const documentLibraries = new Map();
function loadDocumentLibrary(name) {
    if (!documentLibraries.has(name)) {
        const pending = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = '/workspace/vendor/' + name + '.min.js';
            script.onload = resolve;
            script.onerror = () => {
                script.remove();
                reject(new Error('Could not load the document exporter.'));
            };
            document.head.append(script);
        }).catch(error => {
            documentLibraries.delete(name);
            throw error;
        });
        documentLibraries.set(name, pending);
    }
    return documentLibraries.get(name);
}

function fitReceiptLogo(logo) {
    if (!logo?.naturalWidth || !logo.naturalHeight) return;
    // html2canvas paints the entire image box and does not apply object-fit.
    const {width, height} = logo.getBoundingClientRect();
    const fit = Math.min(width / logo.naturalWidth, height / logo.naturalHeight);
    logo.style.width = (logo.naturalWidth * fit) + 'px';
    logo.style.height = (logo.naturalHeight * fit) + 'px';
}

async function downloadReceiptPng(source, number, button) {
    if (!source) return;
    setButtonBusy(button, true);
    const stage = document.createElement('div');
    stage.className = 'receipt-image-stage';
    const copy = source.cloneNode(true);
    copy.hidden = false;
    stage.append(copy);
    document.body.append(stage);
    try {
        await loadDocumentLibrary('html2canvas-1.4.1');
        await document.fonts.ready;
        await outputImagesReady(stage);
        fitReceiptLogo(stage.querySelector('.receipt-logo'));
        const scale = Math.min(3, 4096 / stage.offsetHeight);
        const bitmap = await window.html2canvas(stage, {
            scale, backgroundColor: '#fff', windowWidth: 1000, logging: false
        });
        const png = await new Promise(resolve => bitmap.toBlob(resolve, 'image/png'));
        if (!png) throw new Error('PNG encoding failed.');
        const url = URL.createObjectURL(png);
        const link = document.createElement('a');
        link.href = url;
        link.download = number + '.png';
        link.hidden = true;
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 30000);
    } catch {
        showOutputError('Could not download the receipt PNG. Please try again.');
    } finally {
        stage.remove();
        setButtonBusy(button, false);
    }
}
function documentPdfPages(height, limit, boundaries, continuation) {
    const pages = [];
    for (let start = 0; start < height;) {
        const repeated = start > 0 && continuation
            ? (start < continuation.tableEnd ? continuation.tableHeader : continuation.masthead) : 0;
        const header = repeated < limit / 2 ? repeated : 0;
        const available = limit - header;
        const maxEnd = Math.min(start + available, height);
        const end = maxEnd === height ? maxEnd :
            boundaries.find(boundary => boundary > start + available / 2 && boundary <= maxEnd) ?? maxEnd;
        pages.push({ start, end, header });
        start = end;
    }
    return pages;
}

async function downloadDocumentPdf(source, filename, button) {
    if (!source || button.disabled) return;
    const stage = document.createElement('div');
    const copy = source.cloneNode(true);
    setButtonBusy(button, true);
    const landscape = source.matches('.receipt-landscape');
    const officialStatement = source.matches('.official-statement');
    stage.className = landscape ? 'pdf-stage landscape-stage' : 'pdf-stage';
    stage.replaceChildren(copy);
    document.body.append(stage);
    try {
        await Promise.all(['html2canvas-1.4.1', 'jspdf-4.2.1'].map(loadDocumentLibrary));
        await Promise.all([document.fonts.ready, outputImagesReady(copy)]);
        if (officialStatement) fitReceiptLogo(copy.querySelector('.statement-logo'));
        const scale = 2;
        let boundaries = [];
        let continuation;
        const bitmap = await window.html2canvas(copy, {
            scale, backgroundColor: '#fff', windowWidth: 1000, logging: false,
            onclone: (_, documentCopy) => {
                const top = documentCopy.getBoundingClientRect().top;
                const bottom = section => Math.round((section.getBoundingClientRect().bottom - top) * scale);
                boundaries = [...documentCopy.querySelectorAll(':scope > *, tr, .tots > div, .ft li')].map(bottom).sort((a, b) => b - a);
                if (officialStatement) {
                    continuation = {
                        masthead: bottom(documentCopy.querySelector('.official-statement-header')),
                        tableHeader: bottom(documentCopy.querySelector('thead')),
                        tableEnd: bottom(documentCopy.querySelector('table')),
                    };
                }
            }
        });
        const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation: landscape ? 'landscape' : 'portrait', compress: true });
        const margin = 14;
        const width = pdf.internal.pageSize.getWidth() - 2 * margin;
        const pageHeight = pdf.internal.pageSize.getHeight() - 2 * margin - (officialStatement ? 7 : 0);
        const limit = Math.floor(bitmap.width * pageHeight / width);
        if (limit < 1 || bitmap.height < 1) throw new Error('Document has no printable area.');
        const pageImage = document.createElement('canvas');
        pageImage.width = bitmap.width;
        const pages = documentPdfPages(bitmap.height, limit, boundaries, continuation);
        for (const [index, page] of pages.entries()) {
            const height = page.end - page.start;
            pageImage.height = page.header + height;
            const context = pageImage.getContext('2d');
            if (page.header > 0) {
                context.drawImage(bitmap, 0, 0, bitmap.width, page.header, 0, 0, bitmap.width, page.header);
            }
            context.drawImage(bitmap, 0, page.start, bitmap.width, height, 0, page.header, bitmap.width, height);
            if (index > 0) pdf.addPage();
            pdf.addImage(pageImage, 'PNG', margin, margin, width, pageImage.height * width / bitmap.width, undefined, 'FAST');
            if (officialStatement) {
                pdf.setFontSize(8);
                pdf.setTextColor(66, 90, 82);
                pdf.text(`Muka surat ${index + 1} / ${pages.length}`, margin + width, margin + pageHeight + 5, { align: 'right' });
            }
        }
        pdf.setProperties({ title: filename });
        pdf.save(filename + '.pdf');
    } catch (error) {
        const message = 'Could not download the PDF. Try again or use Print / Save PDF.';
        if (typeof toast === 'function') toast(message);
        else window.alert(message);
    } finally {
        stage.remove();
        setButtonBusy(button, false);
    }
}

document.addEventListener('click', event => {
    const button = event.target.closest('[data-document-download], [data-receipt-download], [data-document-print], [data-receipt-print]');
    if (!button || button.disabled) return;
    const source = button.dataset.outputSource
        ? document.getElementById(button.dataset.outputSource)
        : button.closest('dialog')?.querySelector('.doc, .thermal-receipt') ?? document.querySelector('.book-invoice');
    if (button.hasAttribute('data-receipt-download')) {
        downloadReceiptPng(source, button.dataset.receiptDownload, button);
    } else if (button.hasAttribute('data-document-download')) {
        downloadDocumentPdf(source, button.dataset.documentDownload, button);
    } else {
        printDocument(source, button);
    }
});
