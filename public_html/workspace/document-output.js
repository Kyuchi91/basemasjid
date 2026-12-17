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
async function downloadDocumentPdf(source, filename, button) {
    if (!source || button.disabled) return;
    const stage = document.createElement('div');
    const copy = source.cloneNode(true);
    setButtonBusy(button, true);
    const landscape = source.matches('.receipt-landscape');
    stage.className = landscape ? 'pdf-stage landscape-stage' : 'pdf-stage';
    stage.replaceChildren(copy);
    document.body.append(stage);
    try {
        await Promise.all(['html2canvas-1.4.1', 'jspdf-4.2.1'].map(loadDocumentLibrary));
        await document.fonts.ready;
        const scale = 2;
        let boundaries = [];
        const bitmap = await window.html2canvas(copy, {
            scale, backgroundColor: '#fff', windowWidth: 1000, logging: false,
            onclone: (_, documentCopy) => {
                const top = documentCopy.getBoundingClientRect().top;
                boundaries = [...documentCopy.querySelectorAll(':scope > *, tr, .tots > div, .ft li')]
                    .map(section => Math.round((section.getBoundingClientRect().bottom - top) * scale))
                    .sort((a, b) => b - a);
            }
        });
        const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation: landscape ? 'landscape' : 'portrait', compress: true });
        const margin = 14;
        const width = pdf.internal.pageSize.getWidth() - 2 * margin;
        const pageHeight = pdf.internal.pageSize.getHeight() - 2 * margin;
        const limit = Math.floor(bitmap.width * pageHeight / width);
        const pageImage = document.createElement('canvas');
        pageImage.width = bitmap.width;
        for (let start = 0; start < bitmap.height;) {
            const maxEnd = Math.min(start + limit, bitmap.height);
            const end = maxEnd === bitmap.height ? maxEnd :
                boundaries.find(boundary => boundary > start + limit / 2 && boundary <= maxEnd) ?? maxEnd;
            const height = end - start;
            pageImage.height = height;
            pageImage.getContext('2d').drawImage(bitmap, 0, start, bitmap.width, height, 0, 0, bitmap.width, height);
            if (start > 0) pdf.addPage();
            pdf.addImage(pageImage, 'PNG', margin, margin, width, height * width / bitmap.width, undefined, 'FAST');
            start = end;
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

async function statementImage(source, maxSize = 240) {
    if (!source) return null;
    try {
        const image = new Image();
        image.src = source;
        await image.decode();
        if (!image.naturalWidth || !image.naturalHeight) return null;
        const scale = Math.min(1, maxSize / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        return { data: canvas.toDataURL('image/png'), width: canvas.width, height: canvas.height };
    } catch {
        return null;
    }
}

const statementPalettes = {
    sakura: {
        accent: '#20594B', ink: '#193A31', muted: '#496057', rule: '#B9D0C4',
        wash: '#EEF6F1', header: '#DFEDE4', stripe: '#F8FBF9', tiles: ['#3E7964', '#7AAE98', '#C3A66F'],
    },
    forest: {
        accent: '#465B38', ink: '#2C3825', muted: '#566448', rule: '#BFCCB0',
        wash: '#F2F5E9', header: '#E4ECD6', stripe: '#F9FAF6', tiles: ['#617B4B', '#91A673', '#C6A77B'],
    },
    sunset: {
        accent: '#795637', ink: '#3E3024', muted: '#6B5846', rule: '#D7C4AA',
        wash: '#F8F0E4', header: '#ECDFCB', stripe: '#FCF8F1', tiles: ['#9A714D', '#B69367', '#C9AD84'],
    },
    violet: {
        accent: '#345C6B', ink: '#233A47', muted: '#4B606B', rule: '#BDCFD6',
        wash: '#EEF4F6', header: '#E0EDF0', stripe: '#F8FBFC', tiles: ['#456F80', '#78A4A5', '#BB9E67'],
    },
    apricot: {
        accent: '#81482D', ink: '#422C24', muted: '#705443', rule: '#DEBEA9',
        wash: '#FFF1E6', header: '#FAE2D0', stripe: '#FDF8F4', tiles: ['#AE6747', '#D58E67', '#E7AE8C'],
    },
};

function statementPalette(theme) {
    return Object.hasOwn(statementPalettes, theme) ? statementPalettes[theme] : statementPalettes.sakura;
}

async function statementMotif(source, tiles) {
    if (!source) return null;
    try {
        const response = await fetch(source);
        if (!response.ok) return null;
        let svg = await response.text();
        ['#01445D', '#50B498', '#E75D5F'].forEach((fill, index) => {
            svg = svg.replaceAll(fill, tiles[index]);
        });
        const url = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml' }));
        try {
            return await statementImage(url, 440);
        } finally {
            URL.revokeObjectURL(url);
        }
    } catch {
        return null;
    }
}

function buildStatementPdf(pdf, statement, logo, motif) {
    const title = statement.title ?? 'Penyata Bulanan';
    const scoped = statement.scope === 'income' || statement.scope === 'expense';
    const income = statement.scope === 'income';
    const friday = statement.scope === 'friday';
    const annual = statement.scope === 'annual';
    const pack = annual && Array.isArray(statement.tables) && statement.tables.length > 0;
    const cashflow = !scoped && !friday && !annual;
    const margin = 14;
    const pageWidth = pdf.internal.pageSize.getWidth();
    const pageHeight = pdf.internal.pageSize.getHeight();
    const right = pageWidth - margin;
    const width = right - margin;
    const bottom = pageHeight - 22;
    const { accent, ink, muted, rule, wash, header, stripe } = statementPalette(statement.theme);
    let rowFont = 8.5;
    const lineHeight = pack ? 3.2 : 4.15;
    const padding = pack ? 0.9 : 2.15;
    const columnWidths = annual ? [width - 38, 38] : friday ? [33, width - 69, 36]
        : scoped ? [22, 72, width - 123, 29] : [22, 57, 39, 21, 21, width - 160];
    const commonHeaders = ['Tarikh', 'Butiran / Kategori', 'Akaun / Kaedah'];
    let headers = annual ? ['Butiran / Akaun', 'Amaun (RM)'] : friday ? ['Minggu', 'Tempoh', 'Kutipan (RM)']
        : scoped ? [...commonHeaders, income ? 'Masuk (RM)' : 'Keluar (RM)']
            : [...commonHeaders, 'Masuk (RM)', 'Keluar (RM)', 'Baki (RM)'];
    let tableTitle = annual ? 'RINGKASAN KEWANGAN TAHUNAN'
        : friday ? 'KUTIPAN JUMAAT MENGIKUT MINGGU' : 'AKTIVITI ALIRAN TUNAI';
    let columns = tableColumns(columnWidths, annual ? 1 : friday ? 2 : 3);
    let y;
    let tableStart;

    function tableColumns(widths, numericFrom) {
        let offset = margin;
        return widths.map((size, index) => {
            const column = { x: offset, size, numeric: index >= numericFrom };
            offset += size;
            return column;
        });
    }

    function font(size, bold = false, tone = ink) {
        pdf.setFont('helvetica', bold ? 'bold' : 'normal');
        pdf.setFontSize(size);
        pdf.setTextColor(tone);
    }

    function wrap(values, size) {
        return [values].flat(1).flatMap(value => {
            const text = String(value ?? '').replace(/\s+/g, ' ').trim();
            return text ? pdf.splitTextToSize(text, size) : [];
        });
    }

    function pageHeader(withTable, newPage = false, continued = newPage) {
        if (newPage) pdf.addPage();
        const top = 12;
        const left = margin + (logo ? 28 : 7);
        const motifScale = motif ? Math.min((continued ? 31 : 45) / motif.width, (continued ? 24 : pack ? 26 : 34) / motif.height) : 0;
        const motifWidth = motif ? motif.width * motifScale : 0;
        const motifHeight = motif ? motif.height * motifScale : 0;
        const textWidth = right - motifWidth - left - 5;
        font(continued ? 12 : 13.4, true);
        const name = wrap(statement.mosque, textWidth);
        font(8.5, false, muted);
        const particulars = continued ? [] : wrap(statement.particulars, textWidth);
        const mastheadHeight = Math.max(continued ? 24 : pack ? 26 : 34, 12 + name.length * 5.1 + particulars.length * 3.8);
        pdf.setFillColor(wash);
        pdf.rect(margin, top, width, mastheadHeight, 'F');
        if (motif) pdf.addImage(motif.data, 'PNG', right - motifWidth, top, motifWidth, motifHeight, 'statement-motif');
        pdf.setFillColor(accent);
        pdf.rect(margin, top, 1.4, mastheadHeight, 'F');

        if (logo) {
            const scale = Math.min(17 / logo.width, 17 / logo.height);
            pdf.addImage(logo.data, 'PNG', margin + 6, top + 5, logo.width * scale, logo.height * scale);
        }

        font(continued ? 12 : 13.4, true);
        let detailsY = top + 8.7;
        for (const line of name) {
            pdf.text(line, left, detailsY);
            detailsY += 5.1;
        }
        font(8.5, false, muted);
        for (const line of particulars) {
            pdf.text(line, left, detailsY);
            detailsY += 3.8;
        }

        y = top + mastheadHeight + 9;
        font(continued ? 15 : 18, true, accent);
        pdf.text(title, margin, y);
        font(8, true, muted);
        pdf.text('TEMPOH PENYATA', right, y - 4, { align: 'right' });
        font(9.5);
        pdf.text(statement.period, right, y, { align: 'right' });
        y += 5;
        if (withTable) tableHeader(continued);
    }

    function tableHeader(continued = false) {
        pdf.setFillColor(accent);
        pdf.rect(margin, y, width, 7, 'F');
        font(9, true, '#FFFFFF');
        pdf.text(tableTitle + (continued ? '  (SAMBUNGAN)' : ''), margin + 3, y + 4.7);
        y += 7;
        pdf.setFillColor(header);
        pdf.rect(margin, y, width, 7, 'F');
        font(8, true);
        columns.forEach((column, index) => pdf.text(headers[index], column.x + (column.numeric ? column.size - padding : padding), y + 4.6,
            { align: column.numeric ? 'right' : 'left' }));
        y += 7;
        tableStart = y;
    }

    function transactionRow(values, emphasis = false, alternate = false) {
        font(rowFont, emphasis);
        const cells = columns.map((column, index) => wrap(values[index], column.size - 2 * padding));
        const lines = Math.max(1, ...cells.map(cell => cell.length));
        const fullHeight = lines * lineHeight + 2 * padding;
        if (y > tableStart && fullHeight <= bottom - tableStart && y + fullHeight > bottom) pageHeader(true, true);

        for (let start = 0; start < lines;) {
            if (bottom - y < lineHeight + 2 * padding) pageHeader(true, true);
            const visible = Math.min(lines - start, Math.floor((bottom - y - 2 * padding) / lineHeight));
            const height = visible * lineHeight + 2 * padding;
            if (emphasis || alternate) {
                pdf.setFillColor(emphasis ? wash : stripe);
                pdf.rect(margin, y, width, height, 'F');
            }
            font(rowFont, emphasis);
            columns.forEach((column, index) => {
                cells[index].slice(start, start + visible).forEach((line, lineIndex) => {
                    const x = column.x + (column.numeric ? column.size - padding : padding);
                    pdf.text(line, x, y + padding + 2.9 + lineIndex * lineHeight,
                        { align: column.numeric ? 'right' : 'left' });
                });
            });
            y += height;
            pdf.setDrawColor(rule);
            pdf.line(margin, y, right, y);
            start += visible;
        }
    }

    const signatures = [
        { title: 'Disediakan oleh', values: statement.preparedBy, x: margin, align: 'left' },
        { title: 'Disahkan oleh', values: statement.verifiedBy, x: right, align: 'right' },
    ];
    font(9);
    for (const signature of signatures) {
        signature.lines = wrap([...signature.values, statement.mosque], (width - 22) / 2);
    }
    const signatureGap = pack ? 10 : 14;
    const approvalHeight = (pack ? 24 : 40) + Math.max(...signatures.map(signature => signature.lines.length)) * 4.3;
    const approvalBottom = pack ? pageHeight - 17 : bottom;

    if (pack) {
        let priorGroup = null;
        for (const [index, table] of statement.tables.entries()) {
            headers = table.headers;
            tableTitle = statement.annualGroup && table.group !== 'summary' ? 'PECAHAN BULANAN' : table.title;
            const matrix = table.group === 'income' || table.group === 'expense';
            const firstWidth = matrix ? 52 : table.group === 'friday' ? 42 : width - 40 * (headers.length - 1);
            const finalWidth = matrix ? 26 : table.group === 'friday' ? 30 : 40;
            const middleWidth = (width - firstWidth - finalWidth) / Math.max(1, headers.length - 2);
            columns = tableColumns([firstWidth, ...Array(headers.length - 2).fill(middleWidth), finalWidth], 1);
            rowFont = matrix ? 7.6 : 8.5;

            if (table.group !== priorGroup) {
                pageHeader(true, priorGroup !== null, false);
            } else if (y + 25 > bottom) {
                pageHeader(true, true, false);
            } else {
                y += 4;
                tableHeader();
            }

            if (table.rows.length === 0) transactionRow(['Tiada catatan dalam tahun ini.']);
            table.rows.forEach((row, index) => transactionRow(row, false, index % 2 === 1));
            const lastTable = index === statement.tables.length - 1;
            const remainingHeight = lineHeight + 2 * padding + (table.note ? 9 : 0);
            if (lastTable && y + remainingHeight + approvalHeight > approvalBottom) pageHeader(true, true);
            transactionRow(table.total, true);
            if (table.note) {
                if (y + 9 > bottom) pageHeader(false, true);
                y += 5;
                font(8, false, muted);
                pdf.text(table.note, margin, y);
                y += 4;
            }
            priorGroup = table.group;
        }
    } else if (annual) {
        pageHeader(true);
        for (const section of statement.sections) {
            if (y + 2 * (lineHeight + 2 * padding) > bottom) pageHeader(true, true);
            transactionRow([section.title, ''], true);
            section.rows.forEach(([label, amount, total], index) => transactionRow([label, amount], total === true, index % 2 === 1));
        }
    } else {
        pageHeader(true);
        if (cashflow) transactionRow([statement.from, 'Baki Awal', '', '', '', statement.opening], true);
        statement.entries.forEach((entry, index) => {
            const row = scoped ? [...entry.slice(0, 3), entry[income ? 3 : 4]] : entry;
            transactionRow(row, false, index % 2 === 1);
        });
        if (!statement.entries.length) transactionRow(['', 'Tiada transaksi untuk bulan ini.']);
        const totals = friday ? ['', 'Jumlah Bulanan', statement.totalReceived]
            : scoped ? [statement.to, income ? 'Jumlah Pendapatan' : 'Jumlah Perbelanjaan', '', income ? statement.totalReceived : statement.totalPaid]
            : [statement.to, 'Baki Akhir', '', statement.totalReceived, statement.totalPaid, statement.closing];
        transactionRow(totals, true);
    }

    const note = pack ? '' : (annual || friday) ? statement.note
        : scoped ? 'Merangkumi semua akaun tunai dan bank bagi bulan yang dipilih. Pindahan dalaman dikecualikan.'
        : 'Baki merangkumi tunai dan semua akaun bank. Pindahan dalaman tidak mengubah jumlah baki.';
    if (y + approvalHeight > approvalBottom) pageHeader(false, true);
    y += 6;
    if (note) {
        font(8, false, muted);
        pdf.text(wrap(note, width), margin, y, { lineHeightFactor: 1.25 });
        y += 11;
    }
    for (const signature of signatures) {
        font(10, true);
        pdf.text(signature.title, signature.x, y, { align: signature.align });
        const lineStart = signature.align === 'left' ? signature.x : signature.x - 65;
        pdf.setDrawColor(rule);
        pdf.line(lineStart, y + signatureGap, lineStart + 65, y + signatureGap);
        font(8, false, muted);
        pdf.text('Tandatangan', signature.x, y + signatureGap + 4, { align: signature.align });
        font(9);
        signature.lines.forEach((line, index) => pdf.text(line, signature.x, y + signatureGap + 9 + 4.3 * index, { align: signature.align }));
    }

    const pageCount = pdf.getNumberOfPages();
    for (let page = 1; page <= pageCount; page++) {
        pdf.setPage(page);
        pdf.setDrawColor(rule);
        pdf.line(margin, pageHeight - 15, right, pageHeight - 15);
        font(8, false, muted);
        pdf.text('Base Masjid', margin, pageHeight - 10);
        pdf.text(`Muka surat ${page} / ${pageCount}`, right, pageHeight - 10, { align: 'right' });
    }
    pdf.setProperties({ title, subject: statement.period, author: statement.mosque });
}

async function downloadStatementPdf(button) {
    const status = button.closest('[data-statement-result]')?.querySelector('[data-statement-status]');
    setButtonBusy(button, true);
    if (status) status.textContent = 'Menyediakan PDF…';
    try {
        const url = button.dataset.statementUrl;
        let statement;
        if (url) {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) throw new Error('Statement data unavailable.');
            statement = await response.json();
        } else {
            statement = JSON.parse(document.getElementById('monthly-statement-pdf-data').textContent);
        }
        const group = button.dataset.annualGroup;
        if (group) {
            const tables = statement.tables?.filter(table => table.group === group);
            if (!tables?.length) throw new Error('Annual section unavailable.');
            const names = { summary: 'Ringkasan', income: 'Pendapatan', expense: 'Perbelanjaan', friday: 'Kutipan-Jumaat' };
            const year = statement.year ?? statement.title?.match(/\d{4}$/)?.[0];
            const title = group === 'summary' ? 'Ringkasan Kewangan Tahunan' : tables[0].title;
            statement = { ...statement, tables, annualGroup: group, title: year ? title + ' ' + year : title,
                filename: statement.filename + '-' + names[group] };
        }
        const filename = statement.filename || button.dataset.statementDownload;
        if (!filename) throw new Error('Statement filename missing.');
        const [, logo, motif] = await Promise.all([
            loadDocumentLibrary('jspdf-4.2.1'),
            statementImage(statement.logo),
            statementMotif(statement.motif, statementPalette(statement.theme).tiles),
        ]);
        const orientation = statement.tables?.length ? 'landscape' : 'portrait';
        const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation, compress: true });
        buildStatementPdf(pdf, statement, logo, motif);
        pdf.save(filename + '.pdf');
        if (status) status.textContent = '';
    } catch {
        const message = 'PDF tidak dapat dimuat turun. Sila cuba lagi.';
        if (status) status.textContent = message;
        else showOutputError(message);
    } finally {
        setButtonBusy(button, false);
    }
}

document.addEventListener('click', event => {
    const button = event.target.closest('[data-statement-download], [data-document-download], [data-receipt-download], [data-document-print], [data-receipt-print]');
    if (!button || button.disabled) return;
    if (button.hasAttribute('data-statement-download')) {
        downloadStatementPdf(button);
        return;
    }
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
