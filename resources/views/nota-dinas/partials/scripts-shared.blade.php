<script>
    window.createNotaDinasSharedHelpers = function (stageRoles = null) {
        const defaultRoles = {
            1: 'Kepala Tim',
            2: 'Kepala Bagian',
            3: 'Kepala Pusat',
        };
        const resolvedRoles = { ...defaultRoles, ...(stageRoles || {}) };

        return {
            stageRoles: resolvedRoles,

            stageRoleName(stage) {
                return this.stageRoles[Number(stage)] || ('Tahap ' + stage);
            },

            stageShortLabel(stage) {
                const name = String(this.stageRoleName(stage) || '').trim();
                const lower = name.toLowerCase();
                const shortMap = {
                    'kepegawaian': 'Kepeg',
                    'kepala bagian umum': 'KBU',
                    'kabag umum': 'KBU',
                    'kepala tim': 'Tim',
                    'kepala bagian': 'Kabag',
                    'kepala pusat': 'Kapus',
                };
                if (shortMap[lower]) return shortMap[lower];
                const compact = name
                    .replace(/\bKepala Bagian Umum\b/gi, 'KBU')
                    .replace(/\bKepala Bagian\b/gi, 'Kabag')
                    .replace(/\bKepala Pusat\b/gi, 'Kapus')
                    .replace(/\bKepala Tim\b/gi, 'Ka. Tim')
                    .replace(/\bKepegawaian\b/gi, 'Kepeg');
                return compact.length > 18 ? (compact.slice(0, 16) + '…') : compact;
            },

            statusBadgeClass(code) {
                const map = {
                    menunggu_kepala_tim: 'bg-amber-50 text-amber-700 border-amber-200',
                    menunggu_kepala_bagian: 'bg-sky-50 text-sky-700 border-sky-200',
                    menunggu_kepala_pusat: 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    ditolak: 'bg-rose-50 text-rose-700 border-rose-200',
                };
                return map[code] || 'bg-slate-100 text-slate-700 border-slate-200';
            },

            stageStatus(item, stage) {
                const entry = (item?.riwayat || []).find((r) => Number(r.tahap) === Number(stage));
                return entry ? entry.status : 'waiting';
            },

            stageNodeClass(item, stage) {
                const st = this.stageStatus(item, stage);
                if (st === 'approved') return 'bg-emerald-500 text-white border-emerald-500';
                if (st === 'rejected') return 'bg-rose-500 text-white border-rose-500';
                if (st === 'pending') return 'bg-amber-50 text-amber-700 border-amber-400';
                return 'bg-slate-100 text-slate-400 border-slate-200';
            },

            stageProgressSummary(item) {
                const riwayat = item?.riwayat || [];
                if (item?.status_code === 'selesai') {
                    const last = riwayat.find((r) => Number(r.tahap) === 3);
                    const at = last?.waktu && last.waktu !== '-' ? ' (' + last.waktu + ')' : '';
                    return 'TTD ' + this.stageShortLabel(3) + ': ' + (last?.verifikator || this.stageRoleName(3)) + at;
                }
                if (item?.status_code === 'ditolak') {
                    const rejected = riwayat.find((r) => r.status === 'rejected');
                    return rejected
                        ? 'Ditolak ' + rejected.peran + ' · ' + (rejected.verifikator || '-')
                        : 'Perlu Revisi';
                }
                const approved = riwayat.filter((r) => r.status === 'approved');
                const pending = riwayat.find((r) => r.status === 'pending');
                if (approved.length > 0) {
                    const latestSigned = approved[approved.length - 1];
                    return 'TTD ' + latestSigned.peran + ': ' + (latestSigned.verifikator || '-') +
                        (pending ? ' • Menunggu ' + pending.peran : '');
                }
                return pending ? ('Posisi: Tahap ' + pending.tahap + ' (' + pending.peran + ')') : '-';
            },
        };
    };
</script>
