<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pendaftaran PSB - {{ $pendaftaran->nomor_pendaftaran }}</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1a202c;
            background: #f8fafc;
        }
        .kop-surat {
            border-bottom: 3px double #073822;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .print-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 35px;
            max-width: 800px;
            margin: 20px auto;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
            .print-card {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="container py-3">
    <!-- Action Bar for Browser Printing -->
    <div class="text-end mb-3 no-print max-w-800 mx-auto" style="max-width: 800px;">
        <button onclick="window.print()" class="btn btn-success px-4 fw-bold">
            <i class="fa-solid fa-print me-1"></i> Cetak Dokumen / Simpan PDF
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary ms-2">
            Tutup
        </button>
    </div>

    <!-- Official Proof Card -->
    <div class="print-card">
        <!-- Kop Surat Pesantren MIC -->
        <div class="kop-surat text-center position-relative">
            <div class="row align-items-center">
                <div class="col-2 text-center">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Pesantren MIC" style="width: 75px; height: 75px; object-fit: contain;">
                </div>
                <div class="col-10 text-center">
                    <h5 class="fw-bold mb-0 text-success text-uppercase" style="letter-spacing: 0.05em;">Pondok Pesantren</h5>
                    <h3 class="fw-bold mb-0 text-dark" style="font-family: serif; letter-spacing: 0.03em;">MUSLIMIN INDONESIA CENTER (MIC)</h3>
                    <small class="text-muted d-block" style="font-size: 0.78rem;">
                        Kompleks Pesantren MIC, Jl. Raya Pesantren No. 101, Cisarua, Jawa Barat 40551<br>
                        Telepon: (022) 8765-4321 | WhatsApp: 0812-3456-7890 | Website: https://psb.mic.sch.id
                    </small>
                </div>
            </div>
        </div>

        <!-- Judul Bukti Pendaftaran -->
        <div class="text-center my-3">
            <h5 class="fw-bold text-uppercase text-decoration-underline mb-1 font-display">TANDA BUKTI PENDAFTARAN PSB</h5>
            <small class="text-muted">TAHUN AJARAN 2026/2027</small>
        </div>

        <!-- Nomor Pendaftaran Highlight Box -->
        <div class="row g-2 align-items-center p-3 mb-3 rounded bg-light border">
            <div class="col-8">
                <small class="text-muted text-uppercase fw-semibold d-block">Nomor Pendaftaran Resmi:</small>
                <div class="h4 fw-bold text-success font-display mb-0">{{ $pendaftaran->nomor_pendaftaran }}</div>
            </div>
            <div class="col-4 text-end">
                <span class="badge bg-success fs-6 px-3 py-2">
                    {{ $pendaftaran->jalur_pendidikan }}
                </span>
            </div>
        </div>

        <!-- Data Calon Santri -->
        <h6 class="fw-bold text-success text-uppercase border-bottom pb-1 mb-2 font-display">I. Data Calon Santri</h6>
        <table class="table table-sm table-borderless small mb-3">
            <tbody>
                <tr>
                    <td style="width: 25%;" class="text-muted">Nama Lengkap</td>
                    <td style="width: 2%;">:</td>
                    <td class="fw-bold">{{ $calonMurid->nama_lengkap }}</td>
                </tr>
                <tr>
                    <td class="text-muted">NISN / NIK</td>
                    <td>:</td>
                    <td>{{ $calonMurid->nisn ?? '-' }} / {{ $calonMurid->nik ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Tempat, Tanggal Lahir</td>
                    <td>:</td>
                    <td>{{ $calonMurid->tempat_lahir }}, {{ $calonMurid->tanggal_lahir ? $calonMurid->tanggal_lahir->translatedFormat('d F Y') : '-' }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Jenis Kelamin / Agama</td>
                    <td>:</td>
                    <td>{{ $calonMurid->jenis_kelamin }} / {{ $calonMurid->agama }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Asal Sekolah / NPSN</td>
                    <td>:</td>
                    <td>{{ $calonMurid->asal_sekolah ?? '-' }} / {{ $calonMurid->npsn ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Bantuan Pendidikan</td>
                    <td>: </td>
                    <td>{{ $calonMurid->getBantuanPendidikanDisplay() }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Alamat Domisili</td>
                    <td>:</td>
                    <td>{{ $calonMurid->alamat }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Data Orang Tua / Wali -->
        <h6 class="fw-bold text-success text-uppercase border-bottom pb-1 mb-2 font-display">II. Data Orang Tua / Wali</h6>
        <table class="table table-sm table-borderless small mb-3">
            <tbody>
                <tr>
                    <td style="width: 25%;" class="text-muted">Nama Ayah Kandung</td>
                    <td style="width: 2%;">:</td>
                    <td>{{ $calonMurid->orangTuaWali->nama_ayah ?? '-' }} (HP: {{ $calonMurid->orangTuaWali->no_hp_ayah ?? '-' }})</td>
                </tr>
                <tr>
                    <td class="text-muted">Nama Ibu Kandung</td>
                    <td>:</td>
                    <td>{{ $calonMurid->orangTuaWali->nama_ibu ?? '-' }} (HP: {{ $calonMurid->orangTuaWali->no_hp_ibu ?? '-' }})</td>
                </tr>
                @if(!empty($calonMurid->orangTuaWali->nama_wali))
                    <tr>
                        <td class="text-muted">Nama Wali</td>
                        <td>:</td>
                        <td>{{ $calonMurid->orangTuaWali->nama_wali }} (HP: {{ $calonMurid->orangTuaWali->no_hp_wali ?? '-' }})</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- Rincian Status Pendaftaran -->
        <h6 class="fw-bold text-success text-uppercase border-bottom pb-1 mb-2 font-display">III. Informasi Pendaftaran</h6>
        <table class="table table-sm table-borderless small mb-4">
            <tbody>
                <tr>
                    <td style="width: 25%;" class="text-muted">Jalur Pendidikan</td>
                    <td style="width: 2%;">:</td>
                    <td class="fw-bold text-success">{{ $pendaftaran->jalur_pendidikan }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Tanggal Pendaftaran</td>
                    <td>:</td>
                    <td>{{ $pendaftaran->tanggal_pendaftaran ? $pendaftaran->tanggal_pendaftaran->translatedFormat('d F Y H:i') : '-' }} WIB</td>
                </tr>
                <tr>
                    <td class="text-muted">Status Administrasi</td>
                    <td>:</td>
                    <td><strong>{{ $pendaftaran->status_pendaftaran }}</strong> (Kelengkapan Dokumen: {{ $pendaftaran->status_kelengkapan }})</td>
                </tr>
            </tbody>
        </table>

        <!-- Tanda Tangan & Pengesahan -->
        <div class="row text-center mt-4 pt-2">
            <div class="col-6">
                <small class="text-muted d-block mb-4">Calon Santri / Wali Santri,</small>
                <br>
                <div class="fw-bold mt-4">({{ $calonMurid->nama_lengkap }})</div>
            </div>
            <div class="col-6">
                <small class="text-muted d-block mb-1">Cisarua, {{ $pendaftaran->tanggal_pendaftaran ? $pendaftaran->tanggal_pendaftaran->translatedFormat('d F Y') : date('d F Y') }}</small>
                <small class="text-muted d-block mb-4">Panitia Penerimaan Santri Baru (PSB) MIC,</small>
                <br>
                <div class="fw-bold text-success text-decoration-underline mt-4">Panitia PSB MIC</div>
                <small class="text-muted d-block">NIP. PSB-2026-MIC</small>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top text-center text-muted small" style="font-size: 0.72rem;">
            * Harap membawa tanda bukti pendaftaran ini beserta berkas fisik asli pada saat pelaksanaan tes seleksi / daftar ulang di kampus Pondok Pesantren MIC.
        </div>
    </div>
</div>

</body>
</html>
