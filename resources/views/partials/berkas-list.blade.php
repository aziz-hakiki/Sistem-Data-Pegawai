@if(!empty($files))
    <div class="w-full min-w-[228px] max-w-[300px] space-y-2">
        @foreach($files as $file)
            @php
                $fileUrl = asset('storage/' . $file['file_path']);
                $originalName = $file['original_name'] ?? 'Lihat Berkas';
                $displayName = \App\Models\DynamicTableRow::resolveFileDisplayName($file);
                $fileSize = $file['file_size'] ?? '';
            @endphp
            <div class="flex items-center justify-between gap-3">
                <span
                    class="flex-1 min-w-0 text-xs font-medium text-slate-700 truncate"
                    title="{{ $displayName }}">
                    {{ $displayName }}
                </span>

                <button
                    type="button"
                    @click="openPreviewModal({{ Js::from($fileUrl) }}, {{ Js::from($displayName) }}, {{ Js::from($fileSize) }}, {{ Js::from($originalName) }})"
                    class="w-8 h-8 rounded-lg border border-[#0e578c]/25 bg-sky-50/80 text-[#0e578c] hover:bg-[#0e578c] hover:text-white hover:border-[#0e578c] flex items-center justify-center shrink-0 transition duration-150 shadow-2xs cursor-pointer"
                    title="Lihat {{ $displayName }}"
                    aria-label="Lihat {{ $displayName }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </button>
            </div>
        @endforeach
    </div>
@else
    <span class="text-slate-400 italic text-[11px]">Belum ada berkas</span>
@endif
