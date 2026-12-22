import * as pdfjsLib from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjsLib.GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

/**
 * Render halaman 1 file PDF Kop Surat menjadi gambar JPEG resolusi tinggi (~240 DPI untuk F4)
 * agar kompatibel dengan semua versi PDF (Word, Canva, Google Docs, dll.) pada DomPDF.
 */
export async function renderKopPdfToImage(file) {
    const arrayBuffer = await file.arrayBuffer();
    const loadingTask = pdfjsLib.getDocument({ data: new Uint8Array(arrayBuffer) });
    const pdf = await loadingTask.promise;
    const pageCount = pdf.numPages;
    const page = await pdf.getPage(1);

    const baseViewport = page.getViewport({ scale: 1 });
    const widthMm = Math.round((baseViewport.width / 72) * 25.4);
    const heightMm = Math.round((baseViewport.height / 72) * 25.4);

    // Target lebar 2030px (~240 DPI pada lebar F4 215mm) agar hasil print tajam dan ukuran file tetap ringan
    const targetWidth = 2030;
    const scale = Math.min(4, Math.max(1.5, targetWidth / baseViewport.width));
    const viewport = page.getViewport({ scale });

    const canvas = document.createElement('canvas');
    canvas.width = Math.round(viewport.width);
    canvas.height = Math.round(viewport.height);

    const ctx = canvas.getContext('2d', { alpha: false });
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    await page.render({ canvasContext: ctx, viewport }).promise;

    const blob = await new Promise((resolve, reject) => {
        canvas.toBlob(
            (result) => (result ? resolve(result) : reject(new Error('Gagal memproses halaman 1 PDF menjadi gambar latar.'))),
            'image/jpeg',
            0.94
        );
    });

    const previewDataUrl = canvas.toDataURL('image/jpeg', 0.72);

    try {
        if (typeof page.cleanup === 'function') {
            page.cleanup();
        }
        if (typeof loadingTask.destroy === 'function') {
            await loadingTask.destroy();
        } else if (typeof pdf.destroy === 'function') {
            await pdf.destroy();
        } else if (typeof pdf.cleanup === 'function') {
            await pdf.cleanup();
        }
    } catch {
        // Abaikan error cleanup agar hasil gambar latar tetap dipakai.
    }

    return {
        blob,
        previewDataUrl,
        pageCount,
        widthMm,
        heightMm,
    };
}
