{{-- Footer Surat Resmi PPSDMAP (Kiri: Competency, Kanan: Slot LKPP / LAN dikosongkan sementara) --}}
<div class="surat-footer">
    <table class="footer-table" cellspacing="0" cellpadding="0">
        <tr>
            <td class="footer-left">
                @if(!empty($logoCompetencySrc))
                    <img src="{{ $logoCompetencySrc }}" alt="Competency - Integritas Kuat, Layanan Hebat" class="footer-competency-img">
                @endif
            </td>
            <td class="footer-right">
                @if(!empty($logoLkppSrc))
                    <img src="{{ $logoLkppSrc }}" alt="LKPP" class="footer-badge-img">
                @endif
                @if(!empty($logoLanSrc))
                    <img src="{{ $logoLanSrc }}" alt="LAN" class="footer-badge-img">
                @endif
            </td>
        </tr>
    </table>
</div>
