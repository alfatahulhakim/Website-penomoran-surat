<!doctype html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:Poppins,DejaVu Sans,sans-serif;font-size:9px;color:#1e293b}h1{text-align:center;font-size:16px;margin:0 0 4px}p{text-align:center;margin:0 0 16px;font-size:10px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #cbd5e1;padding:6px;text-align:left;vertical-align:top}th{background:#eff6ff}</style></head>
<body><h1>REGISTER SURAT KELUAR</h1><p>{{ setting('nama_instansi', 'Dinas Komunikasi, Informatika dan Persandian') }}</p>
<table><thead><tr><th>No</th><th>Nomor</th><th>Tanggal</th><th>Jenis</th><th>Bidang</th><th>Pemohon</th><th>Perihal</th><th>Tujuan</th><th>Penandatangan / Ket.</th><th>Status</th></tr></thead><tbody>
@foreach($surat as $index => $item)
    <tr>
        <td>{{ $index + 1 }}</td>
        <td>
            {{ $item->nomor_lengkap }}
            @if($item->paketBooking)
                <br><small>[{{ $item->paketBooking->kode_paket }}]</small>
            @endif
        </td>
        <td>{{ $item->tgl_surat?->format('d/m/Y') }}</td>
        <td>{{ $item->jenis->nama }}</td>
        <td>{{ $item->bidang->nama }}</td>
        <td>{{ $item->nama_pemohon }}</td>
        <td>{{ $item->perihal }}</td>
        <td>{{ $item->tujuan }}</td>
        <td>
            {{ $item->penandatangan?->nama ?? '-' }}
            @if($item->penandatangan_pengganti_nama)
                <br><small>(Plh/Pengganti: {{ $item->penandatangan_pengganti_nama }})</small>
            @endif
        </td>
        <td>{{ $item->status->value }}</td>
    </tr>
@endforeach
</tbody></table></body></html>