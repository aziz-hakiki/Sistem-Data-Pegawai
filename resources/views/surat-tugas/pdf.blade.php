<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle ?? 'Surat Tugas - PPSDMAP' }}</title>
    <style>
        @php
            $bookmanRegular = 'file://' . str_replace('\\', '/', public_path('fonts/BOOKOS.TTF'));
            $bookmanBold = 'file://' . str_replace('\\', '/', public_path('fonts/BOOKOSB.TTF'));
            $bookmanItalic = 'file://' . str_replace('\\', '/', public_path('fonts/BOOKOSI.TTF'));
            $bookmanBoldItalic = 'file://' . str_replace('\\', '/', public_path('fonts/BOOKOSBI.TTF'));
        @endphp

        @font-face {
            font-family: "Bookman Old Style";
            src: url("{{ $bookmanRegular }}") format("truetype");
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: "Bookman Old Style";
            src: url("{{ $bookmanBold }}") format("truetype");
            font-weight: bold;
            font-style: normal;
        }

        @font-face {
            font-family: "Bookman Old Style";
            src: url("{{ $bookmanItalic }}") format("truetype");
            font-weight: normal;
            font-style: italic;
        }

        @font-face {
            font-family: "Bookman Old Style";
            src: url("{{ $bookmanBoldItalic }}") format("truetype");
            font-weight: bold;
            font-style: italic;
        }

        /* Ukuran Kertas F4 / Folio Indonesia: 215mm x 330mm (margin 0 agar latar PDF template pas penuh ke tepi) */
        @page {
            size: 215mm 330mm;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            color: #111111;
            font-family: "Bookman Old Style", "DejaVu Serif", Georgia, "Times New Roman", serif;
            font-size: 11pt;
            line-height: 1.0;
        }

        /* Kontainer Halaman 1 tepat setinggi kertas F4 agar footer / latar penuh tidak meluber ke halaman kosong */
        .page-main {
            position: relative;
            width: 215mm;
            height: 328mm;
            overflow: hidden;
        }

        .page-default-pad {
            padding: 11mm 13mm 10mm 13mm;
        }

        .kop-pdf-bg-img {
            position: absolute;
            top: 0;
            left: 0;
            width: 215mm;
            height: 328mm;
            z-index: 0;
        }

        .body-inner-template {
            position: relative;
            z-index: 1;
        }

        /* ==================== KOP SURAT ==================== */
        .kop-wrapper {
            width: 100%;
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            margin-bottom: 6mm;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kop-logo-cell {
            width: 24.5mm;
            vertical-align: middle;
            text-align: left;
            padding-right: 1.5mm;
        }

        .kop-logo-img {
            width: 22mm;
            height: auto;
            display: block;
        }

        .kop-title-cell {
            vertical-align: top;
            text-align: center;
            padding: 0.5mm 1.5mm 1.5mm 1mm;
        }

        .kop-instansi-utama {
            font-size: 13.8pt;
            font-weight: bold;
            letter-spacing: 0.25pt;
            color: #111111;
            line-height: 1.15;
        }

        .kop-instansi-sub {
            font-size: 9.1pt;
            font-weight: bold;
            letter-spacing: 0.1pt;
            color: #111111;
            margin-top: 1mm;
            line-height: 1.2;
        }

        .kop-right-logo-cell {
            width: 22mm;
            vertical-align: top;
            text-align: right;
            padding-left: 1.5mm;
        }

        .kop-iso-img {
            max-width: 21mm;
            max-height: 11mm;
            height: auto;
        }

        .kop-contact-cell {
            vertical-align: top;
            padding-top: 1mm;
            padding-left: 1mm;
        }

        .kop-contact-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kop-contact-table td {
            font-size: 6.7pt;
            line-height: 1.32;
            color: #111111;
            vertical-align: top;
        }

        .kop-addr-col {
            width: 39%;
            padding-right: 3mm;
        }

        .kop-telp-col {
            width: 24%;
            border-left: 0.75pt solid #222222;
            padding: 0 3mm;
            text-align: center;
        }

        .kop-email-col {
            width: 37%;
            border-left: 0.75pt solid #222222;
            padding-left: 3mm;
        }

        .kop-divider-thick {
            margin-top: 2mm;
            border-top: 2.2pt solid #1f2937;
            height: 0;
        }

        .kop-divider-thin {
            margin-top: 0.9mm;
            border-top: 0.75pt solid #1f2937;
            height: 0;
        }

        /* ==================== ISI SURAT TUGAS ==================== */
        .body-inner {
            padding: 0 7mm;
        }

        .surat-title-block {
            text-align: center;
            margin-top: 2mm;
            margin-bottom: 5mm;
            line-height: 1.0;
        }

        .surat-title {
            font-size: 12pt;
            font-weight: normal;
            letter-spacing: 0.3pt;
            margin: 0;
        }

        .surat-nomor {
            font-size: 11pt;
            margin-top: 1mm;
        }

        .section-table {
            width: 100%;
            border-collapse: collapse;
        }

        .section-table td {
            vertical-align: top;
            padding-bottom: 1.4mm;
            line-height: 1.0;
        }

        .col-label {
            width: 24mm;
        }

        .col-colon {
            width: 4mm;
            text-align: center;
        }

        .col-num {
            width: 6.5mm;
        }

        .text-justify {
            text-align: justify;
        }

        .memberi-tugas {
            text-align: center;
            margin: 4.5mm 0 4mm 0;
            font-size: 11pt;
            line-height: 1.0;
        }

        .nested-table {
            width: 100%;
            border-collapse: collapse;
        }

        .nested-table td {
            vertical-align: top;
            padding-bottom: 0.6mm;
            line-height: 1.0;
        }

        .kepada-single-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kepada-single-table td {
            vertical-align: top;
            padding: 0;
            line-height: 1.0;
        }

        .kepada-single-label {
            width: 32mm;
        }

        .nested-label {
            width: 39mm;
        }

        .nested-colon {
            width: 3.5mm;
            text-align: center;
        }

        .ttd-wrapper {
            width: 100%;
            margin-top: 12mm;
        }

        .ttd-table {
            width: 100%;
            border-collapse: collapse;
        }

        .ttd-spacer {
            width: 52%;
        }

        .ttd-content {
            width: 48%;
            vertical-align: top;
            font-size: 11pt;
            line-height: 1.0;
        }

        .ttd-space {
            height: 19mm;
        }

        /* ==================== FOOTER SURAT ==================== */
        .surat-footer {
            position: absolute;
            bottom: 10mm;
            left: 13mm;
            right: 13mm;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .footer-left {
            width: 55%;
            vertical-align: bottom;
            text-align: left;
        }

        .footer-right {
            width: 45%;
            vertical-align: bottom;
            text-align: right;
        }

        .footer-competency-img {
            width: 38mm;
            height: auto;
            display: block;
        }

        .footer-badge-img {
            height: 11mm;
            width: auto;
            margin-left: 2mm;
        }

        .preview-placeholder {
            color: #6b7280;
            font-style: italic;
        }

        /* ==================== HALAMAN 2: LAMPIRAN ==================== */
        .page-lampiran {
            page-break-before: always;
            padding: 14mm 15mm 12mm 15mm;
        }

        .lampiran-header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7mm;
        }

        .lampiran-header-spacer {
            width: 36%;
        }

        .lampiran-header-content {
            width: 64%;
            vertical-align: top;
            font-size: 11pt;
            line-height: 1.0;
        }

        .lampiran-header-title {
            margin-bottom: 1.5mm;
        }

        .lampiran-meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .lampiran-meta-table td {
            font-size: 11pt;
            line-height: 1.0;
            padding: 0.6mm 0;
            vertical-align: top;
        }

        .lampiran-meta-label {
            width: 20mm;
        }

        .lampiran-meta-colon {
            width: 4mm;
            text-align: center;
        }

        .lampiran-title {
            text-align: center;
            font-size: 11pt;
            font-weight: normal;
            letter-spacing: 0.3pt;
            margin-bottom: 4.5mm;
            line-height: 1.0;
        }

        .lampiran-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11pt;
            line-height: 1.0;
        }

        .lampiran-table thead {
            display: table-header-group;
        }

        .lampiran-table tr {
            page-break-inside: avoid;
        }

        .lampiran-table th {
            border: 0.75pt solid #111111;
            background-color: #d9dde2;
            padding: 2.2mm 1.8mm;
            text-align: center;
            font-weight: normal;
            font-size: 11pt;
            line-height: 1.0;
        }

        .lampiran-table td {
            border: 0.75pt solid #111111;
            padding: 2.2mm 1.8mm;
            vertical-align: top;
            line-height: 1.0;
        }

        .col-l-no {
            width: 6.5%;
            text-align: center;
        }

        .col-l-nama {
            width: 31.5%;
        }

        .lampiran-nama-text {
            font-size: 11pt;
            margin-bottom: 1.5mm;
        }

        .lampiran-nip-text {
            font-size: 11pt;
        }

        .col-l-pangkat {
            width: 18%;
            text-align: center;
        }

        .col-l-jabatan {
            width: 26%;
        }

        .col-l-tanggal {
            width: 18%;
            text-align: center;
        }

        .ttd-lampiran-wrapper {
            width: 100%;
            margin-top: 10mm;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <div class="page-main">
        @if(!empty($kopTemplateBgSrc))
            <img src="{{ $kopTemplateBgSrc }}" alt="Template Kop Surat" class="kop-pdf-bg-img">
            <div class="body-inner-template" style="padding: {{ $contentTopMm ?? 44 }}mm 20mm {{ $contentBottomMm ?? 22 }}mm 20mm;">
        @else
            <div class="page-default-pad">
                @include('surat-tugas.partials.kop-surat')
                <div class="body-inner">
        @endif
            <div class="surat-title-block">
                <div class="surat-title">SURAT TUGAS</div>
                <div class="surat-nomor">
                    @if(!empty($nomorSurat))
                        Nomor ST-PPSDMAP {{ $nomorSurat }} Tahun {{ $tahunSurat ?? date('Y') }}
                    @else
                        Nomor ST-PPSDMAP &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Tahun {{ $tahunSurat ?? date('Y') }}
                    @endif
                </div>
            </div>

            <table class="section-table" cellspacing="0" cellpadding="0">
                @if(!empty($dasarItems))
                    @foreach($dasarItems as $idx => $barisDasar)
                    <tr>
                        <td class="col-label">{{ $idx === 0 ? 'Dasar' : '' }}</td>
                        <td class="col-colon">{{ $idx === 0 ? ':' : '' }}</td>
                        <td class="col-num">{{ $idx + 1 }}.</td>
                        <td class="text-justify">{{ $barisDasar }}</td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td class="col-label">Dasar</td>
                        <td class="col-colon">:</td>
                        <td class="col-num">1.</td>
                        <td class="text-justify">
                            @if(!empty($dasarSurat))
                                {{ $dasarSurat }}
                            @else
                                <span class="preview-placeholder">Nota Dinas / Dasar Surat Tugas Nomor ... Tanggal ... Hal ...;</span>
                            @endif
                        </td>
                    </tr>
                @endif
            </table>

            <div class="memberi-tugas">Memberi Tugas</div>

            <table class="section-table" cellspacing="0" cellpadding="0">
                <tr>
                    <td class="col-label">Kepada</td>
                    <td class="col-colon">:</td>
                    <td colspan="2">
                        @if(isset($pegawaiList) && count($pegawaiList) === 1)
                            @php($p = $pegawaiList[0])
                            <table class="kepada-single-table" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td class="kepada-single-label">Nama</td>
                                    <td class="nested-colon">:</td>
                                    <td>{{ $p['nama'] }}</td>
                                </tr>
                                <tr>
                                    <td class="kepada-single-label">NIP</td>
                                    <td class="nested-colon">:</td>
                                    <td>{{ $p['nip'] }}</td>
                                </tr>
                                <tr>
                                    <td class="kepada-single-label">Pangkat/Gol.</td>
                                    <td class="nested-colon">:</td>
                                    <td>{{ $p['pangkat_gol'] }}</td>
                                </tr>
                                <tr>
                                    <td class="kepada-single-label">Jabatan</td>
                                    <td class="nested-colon">:</td>
                                    <td>{{ $p['jabatan'] }}</td>
                                </tr>
                            </table>
                        @elseif(isset($pegawaiList) && count($pegawaiList) > 1)
                            (Daftar Terlampir)
                        @else
                            <span class="preview-placeholder">(Daftar Terlampir / Identitas Pegawai Ditugaskan)</span>
                        @endif
                    </td>
                </tr>
            </table>

            <table class="section-table" cellspacing="0" cellpadding="0" style="margin-top: 2.5mm;">
                <tr>
                    <td class="col-label">Untuk</td>
                    <td class="col-colon">:</td>
                    <td class="col-num">1.</td>
                    <td>
                        <table class="nested-table" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="nested-label">Pergi ke</td>
                                <td class="nested-colon">:</td>
                                <td class="text-justify">
                                    @if(!empty($lokasiDinas))
                                        {!! nl2br(e($lokasiDinas)) !!}
                                    @else
                                        <span class="preview-placeholder">Lokasi Dinas tujuan</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="nested-label">Keperluan</td>
                                <td class="nested-colon">:</td>
                                <td class="text-justify">
                                    @if(!empty($keperluan))
                                        {!! nl2br(e($keperluan)) !!}
                                    @else
                                        <span class="preview-placeholder">Uraian keperluan tugas dinas</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="nested-label">Berkendaraan</td>
                                <td class="nested-colon">:</td>
                                <td>{{ !empty($berkendara) ? $berkendara : 'Umum' }}</td>
                            </tr>
                            <tr>
                                <td class="nested-label">Mulai s/d tanggal</td>
                                <td class="nested-colon">:</td>
                                <td>
                                    @if(!empty($rentangTanggal))
                                        {{ $rentangTanggal }}
                                    @else
                                        <span class="preview-placeholder">Tanggal Mulai s/d Tanggal Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="col-label"></td>
                    <td class="col-colon"></td>
                    <td class="col-num">2.</td>
                    <td>Tidak memberikan atau menerima bentuk gratifikasi apapun;</td>
                </tr>
                <tr>
                    <td class="col-label"></td>
                    <td class="col-colon"></td>
                    <td class="col-num">3.</td>
                    <td class="text-justify">Melaporkan hasilnya secara tertulis kepada atasan langsung setelah selesai melaksanakan tugas;</td>
                </tr>
                <tr>
                    <td class="col-label"></td>
                    <td class="col-colon"></td>
                    <td class="col-num">4.</td>
                    <td>Melaksanakan perintah ini dengan penuh tanggung jawab.</td>
                </tr>
            </table>

            <div class="ttd-wrapper">
                <table class="ttd-table" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="ttd-spacer"></td>
                        <td class="ttd-content">
                            @if(!empty($tanggalSuratLengkap))
                                Bogor, {{ $tanggalSuratLengkap }}<br>
                            @else
                                Bogor, &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; {{ $bulanTahunSurat ?? now()->translatedFormat('F Y') }}<br>
                            @endif
                            Kepala Pusat Pengembangan<br>
                            SDM Aparatur Perhubungan,
                            <div class="ttd-space"></div>
                            {{ $penandatanganNama ?? 'Ali Fikri' }}<br>
                            NIP. {{ $penandatanganNip ?? '19780618 200212 1 006' }}
                        </td>
                    </tr>
                </table>
            </div>
        @if(!empty($kopTemplateBgSrc))
            </div>
        @else
                </div>
            </div>
            @include('surat-tugas.partials.footer-surat')
        @endif
    </div>

    @if(isset($pegawaiList) && count($pegawaiList) > 1)
        @include('surat-tugas.partials.lampiran')
    @endif
</body>
</html>
