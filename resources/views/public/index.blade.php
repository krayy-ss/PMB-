@extends('layouts.app')

@section('title', 'Beranda PSB MIC')

@section('content')
<!-- Hero Section -->
<section class="hero-wrapper text-center text-lg-start position-relative">
    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-white bg-opacity-10 border border-white border-opacity-20 text-gold-mic small fw-semibold mb-3">
                    <i class="fa-solid fa-star text-gold-mic"></i> Tahun Ajaran 2026/2027 Telah Dibuka
                </div>
                <h1 class="hero-title text-white mb-3">
                    Penerimaan Santri Baru<br>
                    <span class="text-gold-mic">Pondok Pesantren MIC</span>
                </h1>
                <p class="lead text-white-50 mb-4" style="max-width: 620px;">
                    Membina generasi qur'ani berakhlak mulia, berwawasan kebangsaan, dan unggul dalam sains modern di <strong>Pondok Pesantren Muslimin Indonesia Center (MIC)</strong>.
                </p>
                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <a href="{{ route('register') }}" class="btn btn-mic-gold btn-lg px-4 py-3 fs-6">
                        <i class="fa-solid fa-file-pen me-2"></i> Daftar Sekarang
                    </a>
                    <a href="#jalur-pendidikan" class="btn btn-outline-light btn-lg px-4 py-3 fs-6">
                        <i class="fa-solid fa-circle-info me-2"></i> Lihat Informasi PSB
                    </a>
                </div>

                <!-- Stats Quick Counter -->
                <div class="row g-3 mt-4 pt-3 border-top border-white border-opacity-10 text-white">
                    <div class="col-6 col-sm-3">
                        <div class="h3 fw-bold text-gold-mic mb-0">1.500+</div>
                        <small class="text-white-50">Santri Aktif</small>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="h3 fw-bold text-gold-mic mb-0">3 Pilihan</div>
                        <small class="text-white-50">Jalur Pendidikan</small>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="h3 fw-bold text-gold-mic mb-0">100%</div>
                        <small class="text-white-50">Sistem Online</small>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="h3 fw-bold text-gold-mic mb-0">Akreditasi A</div>
                        <small class="text-white-50">Unggul Resmi</small>
                    </div>
                </div>
            </div>

            <!-- Hero Illustration Card -->
            <div class="col-lg-5">
                <div class="card card-modern p-4 text-dark border-0 shadow-lg position-relative" style="background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px);">
                    <div class="d-flex align-items-center justify-content-between pb-3 border-bottom mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo PSB MIC" class="rounded-circle shadow-sm" style="width: 24px; height: 24px; object-fit: contain;">
                            <span class="fw-bold small text-green-mic">STATUS PENDAFTARAN PSB</span>
                        </div>
                        <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold">ONLINE 24/7</span>
                    </div>

                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="bg-white rounded-circle shadow-sm p-1 border border-2 border-warning d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; flex-shrink: 0;">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Pesantren MIC" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark font-display mb-0">Alur Cepat PSB MIC</h5>
                            <small class="text-muted">Pondok Pesantren Muslimin Indonesia Center</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">Pendaftaran terintegrasi dari registrasi akun, verifikasi berkas hingga seleksi dan pengumuman.</p>

                    <div class="list-group list-group-flush mb-3 small">
                        <div class="list-group-item px-0 py-2 border-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-check text-green-mic fs-5"></i>
                            <span>1. Registrasi Akun & Isi Biodata</span>
                        </div>
                        <div class="list-group-item px-0 py-2 border-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-check text-green-mic fs-5"></i>
                            <span>2. Pilih Jalur Pendidikan: <strong>MTs / MA / Tahfidz</strong></span>
                        </div>
                        <div class="list-group-item px-0 py-2 border-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-check text-green-mic fs-5"></i>
                            <span>3. Upload 5 Dokumen Persyaratan Wajib</span>
                        </div>
                        <div class="list-group-item px-0 py-2 border-0 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-check text-green-mic fs-5"></i>
                            <span>4. Submit & Dapatkan Nomor Pendaftaran Otomatis</span>
                        </div>
                    </div>

                    <a href="{{ route('register') }}" class="btn btn-mic-primary w-100 py-2 fw-semibold">
                        <i class="fa-solid fa-user-plus me-2"></i> Mulai Pendaftaran Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Informasi Jalur Pendidikan Section -->
<section id="jalur-pendidikan" class="py-5 bg-white">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="badge bg-green-mic bg-opacity-10 text-green-mic px-3 py-2 rounded-pill fw-bold text-uppercase" style="letter-spacing: 0.05em;">PILIHAN PENDIDIKAN</span>
            <h2 class="fw-bold text-dark font-display mt-2">Informasi Jalur Pendidikan</h2>
            <p class="text-muted" style="max-width: 600px; margin: 0 auto;">
                Pondok Pesantren MIC menyediakan tiga pilihan <strong>Jalur Pendidikan</strong> yang dirancang untuk mengintegrasikan ilmu agama, hafalan Al-Qur'an, dan sains modern.
            </p>
        </div>

        <div class="row g-4">
            @foreach($jalurList as $jalur)
                <div class="col-lg-4 col-md-6">
                    <div class="card card-modern card-hover h-100 p-4 border-top border-4" style="border-top-color: {{ $jalur['color'] }} !important;">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 52px; height: 52px; background-color: {{ $jalur['color'] }};">
                                <i class="fa-solid {{ $jalur['icon'] }} fs-4"></i>
                            </div>
                            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill small fw-semibold">{{ $jalur['badge'] }}</span>
                        </div>

                        <h4 class="fw-bold text-dark font-display mb-1">{{ $jalur['nama'] }}</h4>
                        <small class="text-muted fw-semibold mb-3 d-block">{{ $jalur['jenjang'] }}</small>
                        <p class="text-muted small mb-4">{{ $jalur['deskripsi'] }}</p>

                        <h6 class="fw-bold small text-uppercase text-green-mic mb-2">Program Unggulan:</h6>
                        <ul class="list-unstyled small text-muted mb-4">
                            @foreach($jalur['keunggulan'] as $item)
                                <li class="mb-2 d-flex align-items-start gap-2">
                                    <i class="fa-solid fa-check text-green-mic mt-1"></i>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-auto pt-3 border-top">
                            <a href="{{ route('register') }}" class="btn btn-mic-outline w-100">
                                Pilih Jalur {{ $jalur['nama'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Alur Pendaftaran Section -->
<section id="alur-pendaftaran" class="py-5" style="background-color: var(--mic-bg-light);">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="badge bg-green-mic bg-opacity-10 text-green-mic px-3 py-2 rounded-pill fw-bold text-uppercase" style="letter-spacing: 0.05em;">LANGKAH SISTEM</span>
            <h2 class="fw-bold text-dark font-display mt-2">Alur Pendaftaran PSB MIC</h2>
            <p class="text-muted" style="max-width: 600px; margin: 0 auto;">
                Ikuti 10 tahapan alur pendaftaran secara berurutan untuk menyelesaikan proses seleksi penerimaan santri baru.
            </p>
        </div>

        <div class="row g-4">
            @foreach($alurSteps as $step)
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card card-modern h-100 p-3 card-hover">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="rounded-circle bg-green-gradient text-white d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 40px; height: 40px; flex-shrink: 0;">
                                {{ $step['no'] }}
                            </div>
                            <div class="text-green-mic fs-5">
                                <i class="fa-solid {{ $step['icon'] }}"></i>
                            </div>
                        </div>
                        <h6 class="fw-bold text-dark font-display mb-1">{{ $step['title'] }}</h6>
                        <p class="text-muted small mb-0">{{ $step['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Persyaratan Dokumen Section -->
<section id="persyaratan" class="py-5 bg-white">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <span class="badge bg-green-mic bg-opacity-10 text-green-mic px-3 py-2 rounded-pill fw-bold text-uppercase" style="letter-spacing: 0.05em;">BERKAS WAJIB</span>
                <h2 class="fw-bold text-dark font-display mt-2 mb-3">Persyaratan Dokumen Pendaftaran</h2>
                <p class="text-muted mb-4">
                    Calon santri wajib mempersiapkan dan mengunggah dokumen-dokumen berikut dalam format digital (JPG, JPEG, PNG, atau PDF dengan ukuran maksimal 3MB per file) saat pendaftaran.
                </p>
                <div class="p-3 rounded bg-light border border-warning border-opacity-50 mb-3">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-warning fs-5 mt-1"></i>
                        <div class="small">
                            <strong>Penting:</strong> Seluruh dokumen wajib diunggah sebelum pendaftaran dapat disubmit. Pastikan berkas terlihat jelas dan dapat dibaca.
                        </div>
                    </div>
                </div>
                <a href="{{ route('register') }}" class="btn btn-mic-primary">
                    <i class="fa-solid fa-cloud-arrow-up me-2"></i> Daftar & Upload Berkas
                </a>
            </div>

            <div class="col-lg-7">
                <div class="row g-3">
                    @foreach($persyaratan as $index => $item)
                        <div class="col-12">
                            <div class="card card-modern p-3 d-flex flex-row align-items-center gap-3">
                                <div class="rounded-circle bg-green-mic bg-opacity-10 text-green-mic d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; flex-shrink: 0;">
                                    <i class="fa-solid {{ $item['icon'] }} fs-5"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-1 font-display">{{ $item['title'] }}</h6>
                                    <p class="text-muted small mb-0">{{ $item['desc'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Jadwal PSB Section -->
<section id="jadwal" class="py-5" style="background-color: var(--mic-bg-light);">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="badge bg-green-mic bg-opacity-10 text-green-mic px-3 py-2 rounded-pill fw-bold text-uppercase" style="letter-spacing: 0.05em;">AGENDA KEGIATAN</span>
            <h2 class="fw-bold text-dark font-display mt-2">Jadwal PSB Periode 2026/2027</h2>
            <p class="text-muted" style="max-width: 600px; margin: 0 auto;">
                Perhatikan tanggal-tanggal penting proses penerimaan santri baru berikut ini.
            </p>
        </div>

        <div class="row g-4 justify-content-center">
            @foreach($jadwal as $j)
                <div class="col-lg-6">
                    <div class="card card-modern p-4 h-100 {{ $j['active'] ? 'border-start border-4 border-success' : '' }}">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="fw-bold text-dark font-display mb-0">{{ $j['gelombang'] }}</h5>
                            <span class="badge {{ $j['active'] ? 'bg-success' : 'bg-secondary' }} px-3 py-2 rounded-pill">
                                {{ $j['status'] }}
                            </span>
                        </div>
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                <span class="text-muted"><i class="fa-solid fa-calendar-plus text-green-mic me-2"></i> Pendaftaran Online:</span>
                                <strong class="text-dark">{{ $j['pendaftaran'] }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                <span class="text-muted"><i class="fa-solid fa-file-circle-check text-green-mic me-2"></i> Verifikasi Berkas:</span>
                                <strong class="text-dark">{{ $j['verifikasi'] }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                <span class="text-muted"><i class="fa-solid fa-clipboard-question text-green-mic me-2"></i> Pelaksanaan Tes Seleksi:</span>
                                <strong class="text-dark">{{ $j['tes'] }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                <span class="text-muted"><i class="fa-solid fa-bullhorn text-green-mic me-2"></i> Pengumuman Kelulusan:</span>
                                <strong class="text-success fw-bold">{{ $j['pengumuman'] }}</strong>
                            </li>
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section id="faq" class="py-5 bg-white">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="badge bg-green-mic bg-opacity-10 text-green-mic px-3 py-2 rounded-pill fw-bold text-uppercase" style="letter-spacing: 0.05em;">PERTANYAAN UMUM</span>
            <h2 class="fw-bold text-dark font-display mt-2">Pertanyaan yang Sering Diajukan (FAQ)</h2>
            <p class="text-muted" style="max-width: 600px; margin: 0 auto;">
                Temukan jawaban cepat atas pertanyaan seputar PSB di Pondok Pesantren MIC.
            </p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion card-modern p-2" id="faqAccordion">
                    @foreach($faq as $index => $item)
                        <div class="accordion-item border-0 mb-2">
                            <h2 class="accordion-header" id="heading{{ $index }}">
                                <button class="accordion-button {{ $index !== 0 ? 'collapsed' : '' }} fw-semibold rounded" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $index }}">
                                    <i class="fa-regular fa-circle-question text-green-mic me-2"></i> {{ $item['q'] }}
                                </button>
                            </h2>
                            <div id="collapse{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" data-bs-parent="#faqAccordion">
                                <div class="accordion-body text-muted small ps-4">
                                    {{ $item['a'] }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Banner -->
<section class="py-5 bg-green-gradient text-white text-center">
    <div class="container py-4">
        <h2 class="fw-bold font-display mb-3">Siap Menjadi Bagian dari Keluarga Besar MIC?</h2>
        <p class="lead text-white-50 mb-4" style="max-width: 600px; margin: 0 auto;">
            Daftarkan diri Anda sekarang juga sebelum kuota pendaftaran terpenuhi.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="{{ route('register') }}" class="btn btn-mic-gold btn-lg px-4 py-3">
                <i class="fa-solid fa-user-plus me-2"></i> Daftar Calon Santri Sekarang
            </a>
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4 py-3">
                <i class="fa-solid fa-right-to-bracket me-2"></i> Masuk ke Akun
            </a>
        </div>
    </div>
</section>
@endsection
