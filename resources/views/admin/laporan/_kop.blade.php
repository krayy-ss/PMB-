@php
    $logoSrc = !empty($pdf) ? public_path('images/logo.png') : asset('images/logo.png');
@endphp
<table style="width: 100%; border-bottom: 3px double #073822; margin-bottom: 18px;">
    <tr>
        <td style="width: 90px; text-align: center; vertical-align: middle;">
            <img src="{{ $logoSrc }}" alt="Logo Pesantren MIC" style="width: 72px; height: 72px;">
        </td>
        <td style="text-align: center; vertical-align: middle;">
            <div style="font-size: 13px; font-weight: 700; color: #073822; letter-spacing: 0.05em; text-transform: uppercase;">Pondok Pesantren</div>
            <div style="font-size: 20px; font-weight: 800; color: #1a202c; letter-spacing: 0.03em;">MUSLIMIN INDONESIA CENTER (MIC)</div>
            <div style="font-size: 10px; color: #64748b; line-height: 1.5;">
                Kompleks Pesantren MIC, Jl. Raya Pesantren No. 101, Cisarua, Jawa Barat 40551<br>
                Telepon: (022) 8765-4321 | WhatsApp: 0812-3456-7890 | Website: https://pmb.mic.sch.id
            </div>
        </td>
    </tr>
</table>
