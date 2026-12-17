@extends('layouts.app')

@section('title', 'Persyaratan Dokumen PSB MIC')

@section('content')
<div class="bg-green-gradient text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold font-display mb-2">Persyaratan Dokumen PSB</h1>
        <p class="text-white-50 lead mb-0">Berkas administrasi wajib calon santri Pondok Pesantren MIC</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card card-modern p-4 p-md-5 mb-4">
                <h4 class="fw-bold text-dark font-display mb-3">Daftar Dokumen Wajib</h4>
                <p class="text-muted">
                    Sebelum melakukan submit formulir pendaftaran, calon santri diwajibkan mengunggah 5 dokumen berikut ke dalam sistem:
                </p>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>Jenis Dokumen</th>
                                <th>Format File</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold text-center">1</td>
                                <td>
                                    <div class="fw-bold text-green-mic"><i class="fa-solid fa-image me-2"></i> Pas Foto Resmi</div>
                                </td>
                                <td><span class="badge bg-secondary">JPG, JPEG, PNG</span></td>
                                <td class="small text-muted">Pas foto formal berwarna ukuran 3x4 terbaru berlatar belakang merah/biru, berpakaian rapi/berbusana muslim.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-center">2</td>
                                <td>
                                    <div class="fw-bold text-green-mic"><i class="fa-solid fa-file-shield me-2"></i> Akta Kelahiran</div>
                                </td>
                                <td><span class="badge bg-secondary">PDF, JPG, PNG</span></td>
                                <td class="small text-muted">Scan atau foto jelas lembar Akta Kelahiran asli yang diterbitkan oleh Dinas Kependudukan dan Pencatatan Sipil.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-center">3</td>
                                <td>
                                    <div class="fw-bold text-green-mic"><i class="fa-solid fa-people-roof me-2"></i> Kartu Keluarga (KK)</div>
                                </td>
                                <td><span class="badge bg-secondary">PDF, JPG, PNG</span></td>
                                <td class="small text-muted">Scan Kartu Keluarga terbaru yang memuat nama calon santri dan kedua orang tua/wali.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-center">4</td>
                                <td>
                                    <div class="fw-bold text-green-mic"><i class="fa-solid fa-file-lines me-2"></i> Ijazah / SKL</div>
                                </td>
                                <td><span class="badge bg-secondary">PDF, JPG, PNG</span></td>
                                <td class="small text-muted">Cukup unggah salah satu: scan Ijazah asli atau Surat Keterangan Lulus (SKL) / Surat Keterangan Aktif Belajar dari sekolah asal.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-center">5</td>
                                <td>
                                    <div class="fw-bold text-green-mic"><i class="fa-solid fa-file-circle-check me-2"></i> Nilai Rapor Terakhir</div>
                                </td>
                                <td><span class="badge bg-secondary">PDF, JPG, PNG</span></td>
                                <td class="small text-muted">Scan lembar nilai rapor semester terakhir yang telah dilegalisir oleh pihak sekolah asal.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="alert alert-warning card-modern border-0 border-start border-warning border-4 p-3 mt-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-warning fs-4"></i>
                        <div class="small">
                            <strong>Aturan Ukuran File:</strong> Setiap file dokumen maksimal berukuran <strong>3 MB</strong>. Pastikan hasil scan tidak terpotong, tidak buram, dan teks dapat dibaca dengan jelas oleh Panitia Verifikasi Admin PSB.
                        </div>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="{{ route('register') }}" class="btn btn-mic-primary btn-lg px-4">
                        <i class="fa-solid fa-user-plus me-2"></i> Buat Akun & Upload Berkas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
