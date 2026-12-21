<div class="flex items-center gap-1.5">
    <template x-for="st in [1, 2, 3]" :key="st">
        <div class="flex items-center gap-1">
            <span
                class="w-6 h-6 rounded-full border text-[10px] font-bold flex items-center justify-center"
                :class="stageNodeClass(item, st)"
                x-text="stageStatus(item, st) === 'approved' ? '✓' : (stageStatus(item, st) === 'rejected' ? '✕' : st)"
            ></span>
            <span
                class="text-[10px] font-semibold text-slate-600"
                :title="stageRoleName(st)"
                x-text="stageShortLabel(st)"
            ></span>
            <span x-show="st < 3" class="text-slate-300 text-xs">→</span>
        </div>
    </template>
</div>
