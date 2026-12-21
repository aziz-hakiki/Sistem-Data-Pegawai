@extends('layouts.app', ['title' => 'Profil Saya'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">

    <!-- Flash Messages (Sukses / Error) -->
    @include('partials.alerts')

    <!-- Header Halaman -->
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Profil Saya</h1>
        <p class="text-xs text-slate-500 mt-1">Data kepegawaian Anda hanya bisa diubah oleh admin.</p>
    </div>

    <!-- Card 1: Identitas Singkat (Avatar, Nama, NIP, Badges) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 shadow-xs">
        <div class="flex items-center gap-5">
            <div class="w-16 h-16 rounded-full bg-[#dbeafe] text-[#1e40af] flex items-center justify-center font-bold text-xl shrink-0">
                {{ strtoupper(substr($pegawai ? $pegawai->nama : $user->name, 0, 2)) }}
            </div>
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                    {{ $pegawai ? $pegawai->nama : $user->name }}
                </h2>
                <p class="text-xs text-slate-500 font-mono tracking-wide mt-1">
                    NIP {{ $pegawai ? $pegawai->nip : ($user->nip ?? '-') }}
                </p>
                <div class="flex items-center gap-2 mt-2.5 flex-wrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        {{ $pegawai ? $pegawai->status : 'PNS' }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                        Golongan {{ $pegawai ? ($pegawai->gol ?: '-') : '-' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Data Pribadi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 shadow-xs">
        <h3 class="text-sm font-bold text-slate-900 mb-5">Data Pribadi</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-left">
            <div>
                <span class="text-xs text-slate-500 block">NIK</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai ? ($pegawai->nik ?: '-') : '-' }}
                </span>
            </div>
            <div>
                <span class="text-xs text-slate-500 block">Jenis Kelamin</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    @if($pegawai && $pegawai->jk)
                        {{ $pegawai->jk === 'L' ? 'Laki-laki' : ($pegawai->jk === 'P' ? 'Perempuan' : $pegawai->jk) }}
                    @else
                        -
                    @endif
                </span>
            </div>
            <div>
                <span class="text-xs text-slate-500 block">Agama</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai ? ($pegawai->agama ?: '-') : '-' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Card 3: Data Kepegawaian -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 shadow-xs">
        <h3 class="text-sm font-bold text-slate-900 mb-5">Data Kepegawaian</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 text-left">
            <div>
                <span class="text-xs text-slate-500 block">Nama Jabatan</span>
                <span class="text-sm font-bold text-slate-900 block mt-1 leading-snug">
                    {{ $pegawai ? ($pegawai->jabatan ?: '-') : '-' }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block">Unit Kerja</span>
                <span class="text-sm font-bold text-slate-900 block mt-1 leading-snug">
                    {{ $pegawai ? ($pegawai->unit_kerja ?: '-') : '-' }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block">Jabatan Unit Kerja</span>
                <span class="text-sm font-bold text-slate-900 block mt-1 leading-snug">
                    {{ $pegawai ? ($pegawai->jabatan_unit_kerja ?: '-') : '-' }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block">Pangkat / Golongan</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai ? ($pegawai->gol ?: '-') : '-' }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block">TMT Golongan</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai ? ($pegawai->tmt_gol ?: '-') : '-' }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block">Status Kepegawaian</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai ? ($pegawai->status ?: '-') : '-' }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block">Jenjang Pendidikan</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai ? ($pegawai->tingkat_pendidikan ?: ($pegawai->pendidikan ?: '-')) : '-' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Card 4: Kontak (Hanya Menampilkan Data) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 shadow-xs">
        <h3 class="text-sm font-bold text-slate-900 mb-5">Kontak</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-left">
            <div>
                <span class="text-xs text-slate-500 block">Email Resmi</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai && $pegawai->email ? $pegawai->email : ($user->email ?? '-') }}
                </span>
            </div>

            <div>
                <span class="text-xs text-slate-500 block">Nomor HP</span>
                <span class="text-sm font-bold text-slate-900 block mt-1">
                    {{ $pegawai && $pegawai->no_hp ? $pegawai->no_hp : '-' }}
                </span>
            </div>

            <div class="sm:col-span-2">
                <span class="text-xs text-slate-500 block">Alamat Domisili</span>
                <span class="text-sm font-bold text-slate-900 block mt-1 leading-relaxed">
                    {{ $pegawai && $pegawai->alamat ? $pegawai->alamat : '-' }}
                </span>
            </div>
        </div>
    </div>

</div>
@endsection
