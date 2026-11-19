{{-- Flash Messages with Auto-Dismiss --}}
@if(session('success'))
    <div 
        x-data="{ show: true }" 
        x-show="show" 
        x-init="setTimeout(() => show = false, 3500)" 
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100 transform translate-y-0"
        x-transition:leave-end="opacity-0 transform -translate-y-2"
        class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-xs transition"
        role="alert"
    >
        <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
        <button 
            @click="show = false" 
            type="button" 
            class="text-emerald-500 hover:text-emerald-700 text-lg leading-none cursor-pointer p-0.5 transition"
            title="Tutup"
        >&times;</button>
    </div>
@endif

@if(session('error'))
    <div 
        x-data="{ show: true }" 
        x-show="show" 
        x-init="setTimeout(() => show = false, 4500)" 
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100 transform translate-y-0"
        x-transition:leave-end="opacity-0 transform -translate-y-2"
        class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between shadow-xs transition"
        role="alert"
    >
        <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" stroke-width="2"/>
                <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/>
                <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/>
            </svg>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
        <button 
            @click="show = false" 
            type="button" 
            class="text-rose-500 hover:text-rose-700 text-lg leading-none cursor-pointer p-0.5 transition"
            title="Tutup"
        >&times;</button>
    </div>
@endif

@if(session('info'))
    <div 
        x-data="{ show: true }" 
        x-show="show" 
        x-init="setTimeout(() => show = false, 4000)" 
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100 transform translate-y-0"
        x-transition:leave-end="opacity-0 transform -translate-y-2"
        class="p-4 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-xs flex items-center justify-between shadow-xs transition"
        role="alert"
    >
        <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-sky-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" stroke-width="2"/>
                <line x1="12" y1="16" x2="12" y2="12" stroke-width="2"/>
                <line x1="12" y1="8" x2="12.01" y2="8" stroke-width="2"/>
            </svg>
            <span class="font-medium">{{ session('info') }}</span>
        </div>
        <button 
            @click="show = false" 
            type="button" 
            class="text-sky-500 hover:text-sky-700 text-lg leading-none cursor-pointer p-0.5 transition"
            title="Tutup"
        >&times;</button>
    </div>
@endif
