{{-- Kop Surat Resmi PPSDMAP Kementerian Perhubungan (Ukuran F4) --}}
<div class="kop-wrapper">
    <table class="kop-table" cellspacing="0" cellpadding="0">
        <tr>
            {{-- Kolom Kiri: Logo Kementerian Perhubungan --}}
            <td class="kop-logo-cell" rowspan="2">
                @if(!empty($logoKemenhubSrc))
                    <img src="{{ $logoKemenhubSrc }}" alt="Logo Kementerian Perhubungan" class="kop-logo-img">
                @endif
            </td>

            {{-- Kolom Tengah: Judul Kementerian & Badan --}}
            <td class="kop-title-cell">
                <div class="kop-instansi-utama">KEMENTERIAN PERHUBUNGAN</div>
                <div class="kop-instansi-sub">BADAN PENGEMBANGAN SUMBER DAYA MANUSIA PERHUBUNGAN</div>
            </td>

            {{-- Kolom Kanan: Slot Logo TNV / ISO 9001 (dikosongkan sementara sesuai arahan) --}}
            <td class="kop-right-logo-cell">
                @if(!empty($logoIsoSrc))
                    <img src="{{ $logoIsoSrc }}" alt="Logo ISO" class="kop-iso-img">
                @endif
            </td>
        </tr>
        <tr>
            {{-- Baris Kontak 3 Kolom (membentang di bawah judul & slot logo kanan sesuai referensi) --}}
            <td class="kop-contact-cell" colspan="2">
                <table class="kop-contact-table" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="kop-addr-col">
                            JL. RAYA PARUNG - BOGOR KM. 26<br>
                            KABUPATEN BOGOR, JAWA BARAT<br>
                            16310
                        </td>
                        <td class="kop-telp-col">
                            TELP. (0251) 7540094
                        </td>
                        <td class="kop-email-col">
                            E-mail : ppsdmap@dephub.go.id<br>
                            https://ppsdmap.bpsdm.dephub.go.id
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <div class="kop-divider-thick"></div>
    <div class="kop-divider-thin"></div>
</div>
