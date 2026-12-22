<!-- Modal Pop-up Preview Berkas Dokumen -->
<div
    id="berkasPreviewModal"
    x-show="previewModal.open"
    x-cloak
    @keydown.escape.window="if (previewModal.open) { $event.stopImmediatePropagation(); closePreviewModal(); }"
    class="fixed inset-0 z-[60] overflow-y-auto"
    role="dialog"
    aria-modal="true">
    <!-- Backdrop -->
    <div
        x-show="previewModal.open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
        @click="closePreviewModal()"></div>

    <!-- Konten Modal Preview -->
    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
        <div
            x-show="previewModal.open"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95"
            class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all w-full max-w-4xl border border-slate-200">
            <!-- Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-900 truncate" :title="previewModal.name" x-text="previewModal.name"></h3>
                        <p x-show="previewModal.size" class="text-[11px] text-slate-400 mt-0.5" x-text="previewModal.size"></p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closePreviewModal()"
                    class="text-slate-400 hover:text-slate-600 rounded-lg p-1.5 hover:bg-slate-100 transition cursor-pointer shrink-0"
                    title="Tutup"
                    aria-label="Tutup pratinjau berkas">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Area Pratinjau -->
            <div class="p-4 sm:p-6 bg-slate-50/70">
                <!-- Preview Gambar -->
                <template x-if="previewModal.open && previewModal.type === 'image'">
                    <div class="flex items-center justify-center">
                        <img
                            :src="previewModal.url"
                            :alt="previewModal.name"
                            class="max-w-full max-h-[70vh] mx-auto rounded-xl border border-slate-200 bg-white shadow-xs object-contain">
                    </div>
                </template>

                <!-- Preview PDF -->
                <template x-if="previewModal.open && previewModal.type === 'pdf'">
                    <iframe
                        x-ref="previewPdfFrame"
                        :src="previewModal.url"
                        class="w-full h-[72vh] rounded-xl border border-slate-200 bg-white"
                        title="Pratinjau Berkas PDF"></iframe>
                </template>

                <!-- Fallback Word / Excel / Format Lain -->
                <template x-if="previewModal.open && previewModal.type === 'other'">
                    <div class="bg-white rounded-xl border border-slate-200 py-12 px-6 text-center max-w-md mx-auto shadow-2xs">
                        <div class="w-12 h-12 rounded-2xl bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center mx-auto mb-3.5">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-slate-800 break-all" x-text="previewModal.name"></p>
                        <p x-show="previewModal.size" class="text-[11px] text-slate-400 mt-1" x-text="previewModal.size"></p>
                        <p class="text-xs text-slate-500 mt-3 leading-relaxed">
                            Pratinjau langsung tidak tersedia untuk format berkas ini. Silakan unduh berkas untuk membukanya.
                        </p>
                        <a
                            :href="previewModal.url"
                            :download="previewModal.downloadName || previewModal.name"
                            class="mt-5 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0e578c] hover:bg-[#0b4670] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Unduh File</span>
                        </a>
                    </div>
                </template>
            </div>

            <!-- Footer -->
            <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex items-center justify-end gap-2.5 flex-wrap">
                <button
                    type="button"
                    x-show="previewModal.type === 'pdf' && previewModal.url"
                    @click="printPreviewPdf()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-[#0e578c]/30 bg-sky-50 hover:bg-[#0e578c] hover:text-white text-[#0e578c] text-xs font-semibold shadow-xs transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak</span>
                </button>
                <a
                    :href="previewModal.url"
                    :download="previewModal.downloadName || previewModal.name"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0e578c] hover:bg-[#0b4670] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh</span>
                </a>
                <button
                    type="button"
                    @click="closePreviewModal()"
                    class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    function createBerkasPreviewState() {
        return {
            previewModal: {
                open: false,
                url: '',
                name: '',
                downloadName: '',
                size: '',
                type: 'other',
            },

            extractFileExtension(value) {
                const clean = (value || '').split('?')[0].split('#')[0].trim();
                if (!clean) return '';
                const segment = clean.split('/').pop() || '';
                if (!segment.includes('.')) return '';
                return segment.split('.').pop().toLowerCase();
            },

            detectPreviewType(url, name) {
                const ext = this.extractFileExtension(url) || this.extractFileExtension(name);
                if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                    return 'image';
                }
                if (ext === 'pdf') {
                    return 'pdf';
                }
                return 'other';
            },

            openPreviewModal(url, name = '', size = '', originalName = '') {
                const fallbackName = originalName || (url ? url.split('/').pop() : 'Berkas');
                const resolvedName = (name || '').trim() || fallbackName;
                const ext = this.extractFileExtension(originalName) || this.extractFileExtension(url);
                const resolvedDownloadName = (ext && !resolvedName.toLowerCase().endsWith('.' + ext))
                    ? `${resolvedName}.${ext}`
                    : resolvedName;

                this.previewModal.url = url || '';
                this.previewModal.name = resolvedName;
                this.previewModal.downloadName = resolvedDownloadName;
                this.previewModal.size = size || '';
                this.previewModal.type = this.detectPreviewType(url, fallbackName);
                this.previewModal.open = true;
            },

            printPreviewPdf() {
                const frame = this.$refs.previewPdfFrame;
                if (frame && frame.contentWindow) {
                    try {
                        frame.contentWindow.focus();
                        frame.contentWindow.print();
                    } catch (e) {
                        window.print();
                    }
                }
            },

            closePreviewModal() {
                if (this.previewModal.url && this.previewModal.url.startsWith('blob:')) {
                    URL.revokeObjectURL(this.previewModal.url);
                }
                this.previewModal.open = false;
                this.previewModal.url = '';
                this.previewModal.downloadName = '';
            },
        };
    }
</script>
@endpush
@endonce
