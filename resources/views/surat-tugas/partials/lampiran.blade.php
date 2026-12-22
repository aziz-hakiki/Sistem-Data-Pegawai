{{-- Halaman 2 (Lampiran Daftar Nama Pegawai) — muncul otomatis saat pegawai ditugaskan > 1 orang --}}
<div class="page-lampiran">
    <table class="lampiran-header-table" cellspacing="0" cellpadding="0">
        <tr>
            <td class="lampiran-header-spacer"></td>
            <td class="lampiran-header-content">
                <div class="lampiran-header-title">
                    Lampiran Surat Tugas Kepala Pusat Pengembangan SDM Aparatur Perhubungan
                </div>
                <table class="lampiran-meta-table" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="lampiran-meta-label">Nomor</td>
                        <td class="lampiran-meta-colon">:</td>
                        <td>
                            @if(!empty($nomorSurat))
                                ST-PPSDMAP {{ $nomorSurat }} Tahun {{ $tahunSurat ?? date('Y') }}
                            @else
                                ST-PPSDMAP &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Tahun {{ $tahunSurat ?? date('Y') }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="lampiran-meta-label">Tanggal</td>
                        <td class="lampiran-meta-colon">:</td>
                        <td>
                            @if(!empty($tanggalSuratLengkap))
                                {{ $tanggalSuratLengkap }}
                            @else
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; {{ $bulanTahunSurat ?? now()->translatedFormat('F Y') }}
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="lampiran-title">DAFTAR NAMA PEGAWAI</div>

    <table class="lampiran-table" cellspacing="0" cellpadding="0">
        <thead>
            <tr>
                <th class="col-l-no">NO</th>
                <th class="col-l-nama">NAMA</th>
                <th class="col-l-pangkat">PANGKAT</th>
                <th class="col-l-jabatan">JABATAN</th>
                <th class="col-l-tanggal">TANGGAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pegawaiList as $idx => $p)
            <tr>
                <td class="col-l-no">{{ $idx + 1 }}</td>
                <td class="col-l-nama">
                    <div class="lampiran-nama-text">{{ strtoupper($p['nama']) }}</div>
                    <div class="lampiran-nip-text">{{ $p['nip'] }}</div>
                </td>
                <td class="col-l-pangkat">{{ $p['pangkat_gol'] }}</td>
                <td class="col-l-jabatan">{{ $p['jabatan'] }}</td>
                <td class="col-l-tanggal">
                    @if(!empty($tanggalMulaiShort) && !empty($tanggalSelesaiShort))
                        {{ $tanggalMulaiShort }} &nbsp;s/d<br>{{ $tanggalSelesaiShort }}
                    @else
                        -
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="ttd-lampiran-wrapper">
        <table class="ttd-table" cellspacing="0" cellpadding="0">
            <tr>
                <td class="ttd-spacer"></td>
                <td class="ttd-content">
                    Kepala Pusat Pengembangan<br>
                    SDM Aparatur Perhubungan,
                    <div class="ttd-space"></div>
                    {{ $penandatanganNama ?? 'Ali Fikri' }}<br>
                    NIP. {{ $penandatanganNip ?? '19780618 200212 1 006' }}
                </td>
            </tr>
        </table>
    </div>
</div>
