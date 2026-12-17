@extends('layouts.app')

@section('title', 'Tanya Jawab (FAQ) - PSB MIC')

@section('content')
<div class="bg-green-gradient text-white py-5">
    <div class="container text-center">
        <h1 class="fw-bold font-display mb-2">Tanya Jawab (FAQ)</h1>
        <p class="text-white-50 lead mb-0">Pertanyaan umum seputar Penerimaan Santri Baru MIC</p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="accordion card-modern p-3" id="faqPageAccordion">
                <div class="accordion-item border-0 mb-3 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button fw-bold text-dark rounded" type="button" data-bs-toggle="collapse" data-bs-target="#f1">
                            <i class="fa-solid fa-circle-question text-green-mic me-2"></i> Apa saja 3 pilihan Jalur Pendidikan di PSB MIC?
                        </button>
                    </h2>
                    <div id="f1" class="accordion-collapse collapse show" data-bs-parent="#faqPageAccordion">
                        <div class="accordion-body text-muted small ps-4">
                            Pondok Pesantren Muslimin Indonesia Center (MIC) menyediakan tiga pilihan <strong>Jalur Pendidikan</strong>:
                            <ul class="mt-2 mb-0">
                                <li><strong>MTs MIC</strong>: Madrasah Tsanawiyah (setingkat SMP) dengan kurikulum integrasi Kemenag dan tahfidz kepesantrenan.</li>
                                <li><strong>MA MIC</strong>: Madrasah Aliyah (setingkat SMA) dengan persiapan ke perguruan tinggi negeri dan Timur Tengah.</li>
                                <li><strong>Tahfidz MIC</strong>: Program pendidikan yang berfokus pada hafalan Al-Qur'an hingga 30 Juz secara mutqin serta pendalaman ilmu keislaman.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 mb-3 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold text-dark rounded" type="button" data-bs-toggle="collapse" data-bs-target="#f2">
                            <i class="fa-solid fa-circle-question text-green-mic me-2"></i> Kapan Nomor Pendaftaran diterbitkan?
                        </button>
                    </h2>
                    <div id="f2" class="accordion-collapse collapse" data-bs-parent="#faqPageAccordion">
                        <div class="accordion-body text-muted small ps-4">
                            Nomor Pendaftaran dibuat secara <strong>otomatis oleh sistem</strong> (contoh: <code>PSB-2026-001</code>) tepat setelah Anda melengkapi biodata diri, data orang tua/wali, memilih Jalur Pendidikan, mengunggah seluruh dokumen wajib, dan menekan tombol <strong>Submit Pendaftaran</strong>.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 mb-3 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold text-dark rounded" type="button" data-bs-toggle="collapse" data-bs-target="#f3">
                            <i class="fa-solid fa-circle-question text-green-mic me-2"></i> Bagaimana jika dokumen persyaratan saya ditolak oleh Admin?
                        </button>
                    </h2>
                    <div id="f3" class="accordion-collapse collapse" data-bs-parent="#faqPageAccordion">
                        <div class="accordion-body text-muted small ps-4">
                            Jangan khawatir, Admin PSB akan menyertakan alasan penolakan secara spesifik (misalnya: "Foto buram, silakan upload ulang dengan foto berlatar merah"). Anda dapat melihat alasan penolakan tersebut di menu <strong>Dokumen Persyaratan</strong> pada Dashboard Calon Santri dan langsung mengunggah ulang dokumen perbaikan.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 mb-3 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold text-dark rounded" type="button" data-bs-toggle="collapse" data-bs-target="#f4">
                            <i class="fa-solid fa-circle-question text-green-mic me-2"></i> Apakah ada tes seleksi yang harus dijalani?
                        </button>
                    </h2>
                    <div id="f4" class="accordion-collapse collapse" data-bs-parent="#faqPageAccordion">
                        <div class="accordion-body text-muted small ps-4">
                            Ya, setelah seluruh dokumen Anda diverifikasi dan berstatus <strong>Dokumen Lengkap</strong>, status pendaftaran akan dilanjutkan menjadi <strong>Dalam Proses Seleksi</strong>. Tes meliputi: Tes Potensi Akademik (TPA), Tes Kemampuan Membaca Al-Qur'an, serta Wawancara Calon Santri dan Wali Santri.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 mb-3 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold text-dark rounded" type="button" data-bs-toggle="collapse" data-bs-target="#f5">
                            <i class="fa-solid fa-circle-question text-green-mic me-2"></i> Bagaimana cara mencetak Bukti Pendaftaran?
                        </button>
                    </h2>
                    <div id="f5" class="accordion-collapse collapse" data-bs-parent="#faqPageAccordion">
                        <div class="accordion-body text-muted small ps-4">
                            Setelah pendaftaran berhasil disubmit, Anda dapat membuka halaman <strong>Ringkasan Pendaftaran</strong> atau tombol <strong>Cetak Bukti Pendaftaran</strong> di dashboard untuk mencetak atau menyimpannya sebagai file PDF resmi.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
