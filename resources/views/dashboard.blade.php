@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    
    <!-- Flash Messages -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
        </div>
    @endif

    <!-- Page Title -->
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard</h1>
        <div class="text-xs text-slate-400">
            Pembaruan Terakhir: <span class="font-medium text-slate-600">{{ date('d M Y') }}</span>
        </div>
    </div>

    <!-- Row 1: 4 Metric KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5">
        <!-- Card 1: Total Pegawai -->
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs hover:shadow-sm transition">
            <p class="text-xs font-medium text-slate-500">Total Pegawai</p>
            <div class="mt-2.5 flex items-baseline gap-1">
                <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($totalPegawai ?? 146, 0, ',', '.') }}</span>
            </div>
            <p class="mt-2 text-xs text-slate-400">dari {{ $totalUnitKerja ?? 5 }} unit kerja</p>
        </div>

        <!-- Card 2: PNS / PPPK -->
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs hover:shadow-sm transition">
            <p class="text-xs font-medium text-slate-500">PNS / PPPK</p>
            <div class="mt-2.5 flex items-baseline gap-1.5">
                <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($totalPns ?? 120, 0, ',', '.') }}</span>
                <span class="text-xl font-semibold text-slate-400">/ {{ number_format($totalPppk ?? 26, 0, ',', '.') }}</span>
            </div>
            <p class="mt-2 text-xs text-slate-400">{{ $persenPns ?? '82' }}% PNS</p>
        </div>

        <!-- Card 3: Rata-rata Usia -->
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs hover:shadow-sm transition">
            <p class="text-xs font-medium text-slate-500">Rata-rata Usia</p>
            <div class="mt-2.5 flex items-baseline gap-1.5">
                <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ $rataUsia ?? '40,5' }}</span>
                <span class="text-base font-medium text-slate-400">tahun</span>
            </div>
            <p class="mt-2 text-xs text-slate-400">termuda {{ $usiaTermuda ?? 23 }}, tertua {{ $usiaTertua ?? 64 }}</p>
        </div>

        <!-- Card 4: Pensiun <= 5 Tahun (With Amber Border Alert) -->
        <div class="bg-white rounded-xl p-5 border-2 border-amber-400/90 shadow-xs hover:shadow-sm transition relative overflow-hidden">
            <p class="text-xs font-medium text-slate-500">Pensiun ≤ 5 Tahun</p>
            <div class="mt-2.5 flex items-baseline">
                <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ $pensiunSegera ?? 18 }}</span>
            </div>
            <div class="mt-2">
                <a href="{{ route('pegawai.index', ['pensiun' => '1']) }}" class="text-xs font-semibold text-sky-600 hover:text-sky-700 hover:underline inline-flex items-center gap-1">
                    Lihat daftar &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Row 2: 4 Analytics Breakdown Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5">
        
        <!-- Chart Card 1: Golongan (Horizontal Bars) -->
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <h3 class="text-sm font-bold text-slate-900">Golongan</h3>
            <div class="mt-4 space-y-3">
                <!-- Gol I -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-7 text-slate-600 font-medium shrink-0">I</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-[#0e578c] h-2.5 rounded-full" style="width: {{ $golonganStats['I']['pct'] ?? 1 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $golonganStats['I']['pct'] ?? 1 }}%</span>
                </div>
                <!-- Gol II -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-7 text-slate-600 font-medium shrink-0">II</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-[#0e578c] h-2.5 rounded-full" style="width: {{ $golonganStats['II']['pct'] ?? 10 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $golonganStats['II']['pct'] ?? 10 }}%</span>
                </div>
                <!-- Gol III -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-7 text-slate-600 font-medium shrink-0">III</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-[#0e578c] h-2.5 rounded-full" style="width: {{ $golonganStats['III']['pct'] ?? 53 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $golonganStats['III']['pct'] ?? 53 }}%</span>
                </div>
                <!-- Gol IV -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-7 text-slate-600 font-medium shrink-0">IV</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-[#0e578c] h-2.5 rounded-full" style="width: {{ $golonganStats['IV']['pct'] ?? 19 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $golonganStats['IV']['pct'] ?? 19 }}%</span>
                </div>
                <!-- PPPK -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-7 text-slate-600 font-medium shrink-0">PPPK</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-amber-500 h-2.5 rounded-full" style="width: {{ $golonganStats['PPPK']['pct'] ?? 17 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $golonganStats['PPPK']['pct'] ?? 17 }}%</span>
                </div>
            </div>
            <div class="mt-3 text-[11px] text-slate-400 text-right">Dominan: Golongan III ({{ $golonganStats['III']['pct'] ?? 53 }}%)</div>
        </div>

        <!-- Chart Card 2: Pendidikan Terakhir (Horizontal Bars) -->
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <h3 class="text-sm font-bold text-slate-900">Pendidikan Terakhir</h3>
            <div class="mt-4 space-y-3">
                <!-- SMA -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-8 text-slate-600 font-medium shrink-0">SMA</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-amber-500 h-2.5 rounded-full" style="width: {{ $pendidikanStats['SMA']['pct'] ?? 14 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $pendidikanStats['SMA']['pct'] ?? 14 }}%</span>
                </div>
                <!-- D3 -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-8 text-slate-600 font-medium shrink-0">D3</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-amber-500 h-2.5 rounded-full" style="width: {{ $pendidikanStats['D3']['pct'] ?? 19 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $pendidikanStats['D3']['pct'] ?? 19 }}%</span>
                </div>
                <!-- S1 -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-8 text-slate-600 font-medium shrink-0">S1</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-amber-500 h-2.5 rounded-full" style="width: {{ $pendidikanStats['S1']['pct'] ?? 31 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $pendidikanStats['S1']['pct'] ?? 31 }}%</span>
                </div>
                <!-- S2 -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-8 text-slate-600 font-medium shrink-0">S2</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-amber-500 h-2.5 rounded-full" style="width: {{ $pendidikanStats['S2']['pct'] ?? 33 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $pendidikanStats['S2']['pct'] ?? 33 }}%</span>
                </div>
                <!-- S3 -->
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-8 text-slate-600 font-medium shrink-0">S3</span>
                    <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-amber-500 h-2.5 rounded-full" style="width: {{ $pendidikanStats['S3']['pct'] ?? 3 }}%"></div>
                    </div>
                    <span class="w-8 text-right text-slate-500 font-medium">{{ $pendidikanStats['S3']['pct'] ?? 3 }}%</span>
                </div>
            </div>
            <div class="mt-3 text-[11px] text-slate-400 text-right">Dominan: S2 ({{ $pendidikanStats['S2']['pct'] ?? 33 }}%) & S1 ({{ $pendidikanStats['S1']['pct'] ?? 31 }}%)</div>
        </div>

        <!-- Chart Card 3: Jenis Kelamin (Donut Chart) -->
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <h3 class="text-sm font-bold text-slate-900">Jenis Kelamin</h3>
            <div class="mt-2 flex items-center justify-between gap-3">
                <div class="relative w-28 h-28 shrink-0 flex items-center justify-center">
                    <canvas id="genderDonutChart" width="112" height="112"></canvas>
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <span class="text-xs font-bold text-slate-800">{{ number_format($totalPegawai ?? 146, 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="space-y-2 text-xs flex-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0e578c] shrink-0"></span>
                        <div class="flex flex-col">
                            <span class="text-slate-500 text-[11px]">Laki-laki</span>
                            <span class="font-bold text-slate-800">{{ $genderStats['pct_laki'] ?? 61 }}% <span class="text-[10px] font-normal text-slate-400">({{ $genderStats['laki'] ?? 89 }})</span></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                        <div class="flex flex-col">
                            <span class="text-slate-500 text-[11px]">Perempuan</span>
                            <span class="font-bold text-slate-800">{{ $genderStats['pct_perempuan'] ?? 39 }}% <span class="text-[10px] font-normal text-slate-400">({{ $genderStats['perempuan'] ?? 57 }})</span></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-2 text-[11px] text-slate-400 text-right">Total: {{ $totalPegawai ?? 146 }} Pegawai</div>
        </div>

        <!-- Chart Card 4: Sebaran Usia (Vertical Bar Chart) -->
        <div class="bg-white rounded-xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <h3 class="text-sm font-bold text-slate-900">Sebaran Usia</h3>
            <div class="mt-3 h-32 w-full">
                <canvas id="ageDistributionChart"></canvas>
            </div>
            <div class="mt-2 flex justify-between text-[10px] text-slate-400 font-medium">
                <span>&lt;25</span>
                <span>25–34</span>
                <span>35–44</span>
                <span>45–54</span>
                <span>55+</span>
            </div>
        </div>

    </div>

    <!-- Row 3: Quick Summary Table (Daftar Pegawai) -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Table Header Bar -->
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar Pegawai</h2>
                <p class="text-xs text-slate-400 mt-0.5">Pegawai aktif di lingkungan PPSDM Aparatur Perhubungan</p>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-xs text-slate-500 font-medium">
                    Menampilkan 1–{{ count($samplePegawai ?? []) }} dari {{ number_format($totalPegawai ?? 146, 0, ',', '.') }}
                </span>
                <a href="{{ route('pegawai.index') }}" class="text-xs font-semibold text-[#0c6396] hover:underline">
                    Buka Master Pegawai &rarr;
                </a>
            </div>
        </div>

        <!-- Table Container with Horizontal Scroll -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama</th>
                        <th class="py-3 px-4">NIP</th>
                        <th class="py-3 px-4">Jabatan</th>
                        <th class="py-3 px-4 text-center">Gol</th>
                        <th class="py-3 px-4">Unit Kerja</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Usia</th>
                        <th class="py-3 px-4">Pendidikan</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($samplePegawai ?? [] as $index => $pegawai)
                    <tr class="hover:bg-slate-50/80 transition duration-75">
                        <td class="py-3.5 px-4 text-center text-slate-400 font-medium">{{ $index + 1 }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-900">{{ $pegawai->nama }}</td>
                        <td class="py-3.5 px-4 text-slate-500 font-mono text-[11px]">{{ $pegawai->nip }}</td>
                        <td class="py-3.5 px-4 text-slate-700 max-w-xs truncate" title="{{ $pegawai->jabatan }}">{{ $pegawai->jabatan }}</td>
                        <td class="py-3.5 px-4 text-center font-medium text-slate-600">{{ $pegawai->gol }}</td>
                        <td class="py-3.5 px-4 text-slate-600 max-w-xs truncate" title="{{ $pegawai->unit_kerja }}">{{ $pegawai->unit_kerja }}</td>
                        <td class="py-3.5 px-4 text-center">
                            @if(str_contains(strtoupper($pegawai->status), 'PNS'))
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                    PNS
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                    PPPK
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center font-medium text-slate-600">{{ $pegawai->usia }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $pegawai->pendidikan }}</td>
                        <td class="py-3.5 px-4 text-center">
                            <a href="{{ route('pegawai.index', ['search' => $pegawai->nama]) }}" class="text-[#0c6396] hover:text-[#084c74] font-semibold text-xs hover:underline">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-8 text-center text-slate-400">Belum ada data pegawai.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Pagination Footer -->
        <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-end gap-3 bg-white">
            <a href="{{ route('pegawai.index') }}" class="px-4 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50 transition cursor-pointer">
                Lihat Seluruh Pegawai &rarr;
            </a>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Donut Chart Jenis Kelamin
    const genderCtx = document.getElementById('genderDonutChart');
    if (genderCtx) {
        new Chart(genderCtx, {
            type: 'doughnut',
            data: {
                labels: ['Laki-laki', 'Perempuan'],
                datasets: [{
                    data: [{{ $genderStats['laki'] ?? 89 }}, {{ $genderStats['perempuan'] ?? 57 }}],
                    backgroundColor: ['#0e578c', '#f59e0b'],
                    borderWidth: 0,
                    hoverOffset: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ` ${ctx.label}: ${ctx.raw} pegawai`;
                            }
                        }
                    }
                }
            }
        });
    }

    // 2. Bar Chart Sebaran Usia
    const ageCtx = document.getElementById('ageDistributionChart');
    if (ageCtx) {
        new Chart(ageCtx, {
            type: 'bar',
            data: {
                labels: ['<25', '25-34', '35-44', '45-54', '55+'],
                datasets: [{
                    data: [
                        {{ $ageStats['under25'] ?? 4 }},
                        {{ $ageStats['age25to34'] ?? 45 }},
                        {{ $ageStats['age35to44'] ?? 56 }},
                        {{ $ageStats['age45to54'] ?? 32 }},
                        {{ $ageStats['age55plus'] ?? 9 }}
                    ],
                    backgroundColor: '#0e578c',
                    borderRadius: 4,
                    barPercentage: 0.65
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ` ${ctx.raw} pegawai`;
                            }
                        }
                    }
                },
                scales: {
                    x: { display: false },
                    y: { display: false, beginAtZero: true }
                }
            }
        });
    }
});
</script>
@endpush
