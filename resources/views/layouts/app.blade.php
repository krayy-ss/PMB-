<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PSB MIC') - Pondok Pesantren Muslimin Indonesia Center</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    @stack('styles')
</head>
<body>

    <!-- Top Notice Bar -->
    <div class="bg-green-mic text-white py-1 small no-print">
        <div class="container d-flex justify-content-between align-items-center">
            <div>
                <i class="fa-solid fa-bullhorn text-gold-mic me-2"></i>
                <span>Penerimaan Santri Baru (PSB) Tahun Ajaran 2026/2027 Resmi Dibuka!</span>
            </div>
            <div class="d-none d-md-flex align-items-center gap-3">
                <span><i class="fa-solid fa-phone me-1"></i> (022) 8765-4321</span>
                <span><i class="fa-solid fa-envelope me-1"></i> psb@mic.sch.id</span>
            </div>
        </div>
    </div>

    <!-- Main Navigation Bar -->
    <nav class="navbar navbar-expand-lg mic-navbar sticky-top no-print">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
                <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm p-1" style="width: 44px; height: 44px; border: 2px solid var(--mic-gold-500);">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Pondok Pesantren MIC" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <div>
                    <span class="d-block fw-bold text-green-mic lh-1 fs-5 font-display">PSB MIC</span>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.05em;">Pesantren Muslimin Indonesia Center</small>
                </div>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPsb">
                <i class="fa-solid fa-bars-staggered text-green-mic fs-4"></i>
            </button>

            <div class="collapse navbar-collapse" id="navbarPsb">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active fw-bold' : '' }}" href="{{ route('home') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.informasi') ? 'active fw-bold' : '' }}" href="{{ route('public.informasi') }}">Informasi PSB</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.persyaratan') ? 'active fw-bold' : '' }}" href="{{ route('public.persyaratan') }}">Persyaratan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.alur') ? 'active fw-bold' : '' }}" href="{{ route('public.alur') }}">Alur Pendaftaran</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.jadwal') ? 'active fw-bold' : '' }}" href="{{ route('public.jadwal') }}">Jadwal</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.faq') ? 'active fw-bold' : '' }}" href="{{ route('public.faq') }}">FAQ</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @auth
                        @php
                            $dashRoute = match(auth()->user()->role) {
                                'admin' => route('admin.dashboard'),
                                'kepala_sekolah' => route('kepala-sekolah.dashboard'),
                                default => route('calon-murid.dashboard'),
                            };
                        @endphp
                        <a href="{{ $dashRoute }}" class="btn btn-mic-primary">
                            <i class="fa-solid fa-gauge-high me-1"></i> Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-mic-outline">
                            <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Login
                        </a>
                        <a href="{{ route('register') }}" class="btn btn-mic-primary">
                            <i class="fa-solid fa-user-plus me-1"></i> Daftar
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Page Content -->
    <main>
        @yield('content')
    </main>

    <!-- Public Footer -->
    <footer class="bg-pattern text-white pt-5 pb-4 mt-5 no-print" style="border-top: 4px solid var(--mic-gold-500);">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="bg-white rounded-circle d-flex align-items-center justify-content-center p-1 shadow-sm" style="width: 48px; height: 48px; border: 2px solid var(--mic-gold-500);">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Pondok Pesantren MIC" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-white font-display">PSB MIC</h5>
                            <small class="text-gold-mic fw-semibold">Muslimin Indonesia Center</small>
                        </div>
                    </div>
                    <p class="text-white-50 small pe-lg-3">
                        Pondok Pesantren Muslimin Indonesia Center (MIC) mencetak generasi muttaqin, berakhlak mulia, unggul dalam sains, dan berwawasan keislaman global.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="#" class="btn btn-sm btn-outline-light rounded-circle" style="width: 34px; height: 34px;"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="btn btn-sm btn-outline-light rounded-circle" style="width: 34px; height: 34px;"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="btn btn-sm btn-outline-light rounded-circle" style="width: 34px; height: 34px;"><i class="fab fa-youtube"></i></a>
                        <a href="#" class="btn btn-sm btn-outline-light rounded-circle" style="width: 34px; height: 34px;"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <h6 class="text-gold-mic fw-bold text-uppercase mb-3" style="letter-spacing: 0.05em;">Jalur Pendidikan</h6>
                    <ul class="list-unstyled small text-white-50">
                        <li class="mb-2"><a href="{{ route('home') }}#jalur-pendidikan" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> MTs MIC</a></li>
                        <li class="mb-2"><a href="{{ route('home') }}#jalur-pendidikan" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> MA MIC</a></li>
                        <li class="mb-2"><a href="{{ route('home') }}#jalur-pendidikan" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> Tahfidz MIC</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h6 class="text-gold-mic fw-bold text-uppercase mb-3" style="letter-spacing: 0.05em;">Tautan Penting</h6>
                    <ul class="list-unstyled small text-white-50">
                        <li class="mb-2"><a href="{{ route('public.alur') }}" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> Alur Pendaftaran</a></li>
                        <li class="mb-2"><a href="{{ route('public.persyaratan') }}" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> Dokumen Persyaratan</a></li>
                        <li class="mb-2"><a href="{{ route('public.jadwal') }}" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> Jadwal & Gelombang</a></li>
                        <li class="mb-2"><a href="{{ route('public.faq') }}" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> Tanya Jawab (FAQ)</a></li>
                        <li class="mb-2"><a href="{{ route('login') }}" class="text-white-50 text-decoration-none hover-white"><i class="fa-solid fa-angle-right me-1 text-gold-mic"></i> Login Calon Santri</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h6 class="text-gold-mic fw-bold text-uppercase mb-3" style="letter-spacing: 0.05em;">Kontak & Lokasi</h6>
                    <ul class="list-unstyled small text-white-50">
                        <li class="mb-2 d-flex align-items-start gap-2">
                            <i class="fa-solid fa-location-dot text-gold-mic mt-1"></i>
                            <span>Kompleks Pondok Pesantren MIC, Jl. Raya Pesantren No. 101, Cisarua, Jawa Barat</span>
                        </li>
                        <li class="mb-2 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-phone text-gold-mic"></i>
                            <span>(022) 8765-4321 / 0812-3456-7890</span>
                        </li>
                        <li class="mb-2 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-envelope text-gold-mic"></i>
                            <span>psb@mic.sch.id / sekretariat@mic.sch.id</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-clock text-gold-mic"></i>
                            <span>Senin - Sabtu: 08:00 - 16:00 WIB</span>
                        </li>
                    </ul>
                </div>
            </div>

            <hr class="border-secondary opacity-25 my-4">

            <div class="row align-items-center small text-white-50">
                <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                    &copy; {{ date('Y') }} Pondok Pesantren Muslimin Indonesia Center (MIC). Hak Cipta Dilindungi.
                </div>
                <div class="col-md-6 text-center text-md-end">
                    Sistem Penerimaan Santri Baru (PSB) Terpadu
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5.3 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('partials.sweetalert')
    @stack('scripts')
</body>
</html>
