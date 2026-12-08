@if(!empty($files))
<div class="w-full min-w-[228px] max-w-[300px]">
    @foreach($files as $file)
    @php
    $fileUrl = asset('storage/' . $file['file_path']);
    $fileName = $file['original_name'] ?? 'Lihat Berkas';
    $fileSize = $file['file_size'] ?? '';
    @endphp
    <div class="group flex items-center gap-2.5 px-3 py-2 mb-2 last:mb-0 rounded-lg border border-slate-200/90 bg-slate-50/70 hover:bg-sky-50/70 hover:border-[#0e578c]/40 transition duration-150 shadow-2xs">
        <div class="w-6 h-6 rounded-md bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center shrink-0 group-hover:bg-[#0e578c] group-hover:text-white transition duration-150">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>
        <a
            href="{{ $fileUrl }}"
            @click.prevent="openPreviewModal({{ Js::from($fileUrl) }}, {{ Js::from($fileName) }}, {{ Js::from($fileSize) }})"
            class="flex-1 min-w-0 text-xs font-medium text-[#0e578c] group-hover:text-[#0b4670] transition truncate cursor-pointer"
            title="{{ $fileName }}">
            {{ $fileName }}
        </a>
    </div>
    @endforeach
</div>
@else
<span class="text-slate-400 italic text-[11px]">Belum ada berkas</span>
@endif