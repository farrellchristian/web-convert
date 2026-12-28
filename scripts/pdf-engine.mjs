import fs from 'node:fs/promises';
import { PDFDocument, degrees } from 'pdf-lib';
import JSZip from 'jszip';

function fail(message) {
    process.stderr.write(JSON.stringify({ error: message }));
    process.exit(1);
}

async function loadPdfSafe(filePath, displayName) {
    const bytes = await fs.readFile(filePath);

    try {
        return await PDFDocument.load(bytes, { updateMetadata: false });
    } catch (err) {
        const msg = String(err?.message || err);
        if (/encrypted/i.test(msg)) {
            fail(`File '${displayName}' terkunci enkripsi/password sehingga tidak dapat digabung atau diedit otomatis.`);
        }
        fail(`File '${displayName}' tidak dapat dibaca sebagai dokumen PDF yang valid.`);
    }
}

function parsePageRanges(raw, totalPages, allowDuplicates) {
    const cleaned = String(raw || '').trim();
    if (!cleaned) {
        fail(`Masukkan rentang halaman yang diinginkan (misalnya: 1-3, 5). Dokumen ini memiliki ${totalPages} halaman.`);
    }

    const tokens = cleaned.split(',').map((t) => t.trim()).filter(Boolean);
    const pages = [];

    for (const token of tokens) {
        const single = token.match(/^(\d+)$/);
        const range = token.match(/^(\d+)\s*-\s*(\d+)$/);

        if (single) {
            const p = Number(single[1]);
            if (p < 1 || p > totalPages) {
                fail(`Halaman ${p} berada di luar jangkauan (PDF ini memiliki ${totalPages} halaman).`);
            }
            pages.push(p);
        } else if (range) {
            const start = Number(range[1]);
            const end = Number(range[2]);
            if (start < 1 || start > totalPages) {
                fail(`Halaman ${start} berada di luar jangkauan (PDF ini memiliki ${totalPages} halaman).`);
            }
            if (end < 1 || end > totalPages) {
                fail(`Halaman ${end} berada di luar jangkauan (PDF ini memiliki ${totalPages} halaman).`);
            }
            if (start > end) {
                fail(`Rentang halaman '${token}' tidak valid (angka awal lebih besar dari akhir).`);
            }
            for (let p = start; p <= end; p++) {
                pages.push(p);
            }
        } else {
            fail(`Format rentang halaman '${token}' tidak dikenali. Gunakan format angka seperti 1-3, 5.`);
        }
    }

    if (pages.length === 0) {
        fail('Tidak ada halaman valid yang dipilih.');
    }

    return allowDuplicates ? pages : [...new Set(pages)];
}

async function runMerge(job) {
    const merged = await PDFDocument.create();
    merged.setCreator('WebConvert');
    merged.setProducer('WebConvert');
    if (job.title) merged.setTitle(job.title);

    let totalPages = 0;

    for (const item of job.inputs) {
        const src = await loadPdfSafe(item.path, item.name);
        const indices = src.getPageIndices();
        const copiedPages = await merged.copyPages(src, indices);
        for (const page of copiedPages) {
            merged.addPage(page);
            totalPages++;
        }
    }

    const outBytes = await merged.save();
    await fs.writeFile(job.outputPath, outBytes);

    process.stdout.write(JSON.stringify({
        page_count: totalPages,
        file_count: job.inputs.length,
    }));
}

async function runSplit(job) {
    const src = await loadPdfSafe(job.input.path, job.input.name);
    const totalPages = src.getPageCount();

    if (job.mode === 'burst') {
        const zip = new JSZip();
        const padLen = Math.max(2, String(totalPages).length);

        for (let i = 0; i < totalPages; i++) {
            const singleDoc = await PDFDocument.create();
            singleDoc.setCreator('WebConvert');
            singleDoc.setProducer('WebConvert');
            const [copied] = await singleDoc.copyPages(src, [i]);
            singleDoc.addPage(copied);
            const pdfBytes = await singleDoc.save();
            const num = String(i + 1).padStart(padLen, '0');
            zip.file(`${job.baseName}-halaman-${num}.pdf`, pdfBytes);
        }

        const zipBytes = await zip.generateAsync({ type: 'uint8array', compression: 'DEFLATE' });
        await fs.writeFile(job.outputPath, zipBytes);

        process.stdout.write(JSON.stringify({
            page_count: totalPages,
            total_pages: totalPages,
        }));
        return;
    }

    const pages = parsePageRanges(job.ranges, totalPages, true);
    const extracted = await PDFDocument.create();
    extracted.setCreator('WebConvert');
    extracted.setProducer('WebConvert');
    if (job.title) extracted.setTitle(job.title);

    const zeroBased = pages.map((p) => p - 1);
    const copied = await extracted.copyPages(src, zeroBased);
    for (const page of copied) {
        extracted.addPage(page);
    }

    const outBytes = await extracted.save();
    await fs.writeFile(job.outputPath, outBytes);

    process.stdout.write(JSON.stringify({
        page_count: pages.length,
        total_pages: totalPages,
    }));
}

async function runRotate(job) {
    const angle = Number(job.angle);
    if (![90, 180, 270].includes(angle)) {
        fail('Sudut rotasi harus 90, 180, atau 270 derajat.');
    }

    const doc = await loadPdfSafe(job.input.path, job.input.name);
    const totalPages = doc.getPageCount();
    const pages = doc.getPages();

    let targetSet = null;
    if (job.ranges && String(job.ranges).trim() !== '') {
        targetSet = new Set(parsePageRanges(job.ranges, totalPages, false));
    }

    let rotatedCount = 0;
    for (let i = 0; i < totalPages; i++) {
        const pageNo = i + 1;
        if (!targetSet || targetSet.has(pageNo)) {
            const current = pages[i].getRotation().angle || 0;
            pages[i].setRotation(degrees((current + angle) % 360));
            rotatedCount++;
        }
    }

    const outBytes = await doc.save();
    await fs.writeFile(job.outputPath, outBytes);

    process.stdout.write(JSON.stringify({
        page_count: totalPages,
        rotated_count: rotatedCount,
    }));
}

async function main() {
    const jobFile = process.argv[2];
    if (!jobFile) {
        fail('Argumen file job tidak ditemukan.');
    }

    const raw = await fs.readFile(jobFile, 'utf8');
    const job = JSON.parse(raw);

    if (job.action === 'merge') {
        await runMerge(job);
    } else if (job.action === 'split') {
        await runSplit(job);
    } else if (job.action === 'rotate') {
        await runRotate(job);
    } else {
        fail(`Aksi '${job.action}' tidak dikenali.`);
    }
}

main().catch(() => {
    fail('Terjadi kesalahan saat memproses dokumen PDF.');
});
