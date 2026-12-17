<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - PSB MIC</title>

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

<div class="dashboard-wrapper">
    <!-- Sidebar Navigation -->
    <aside class="dashboard-sidebar" id="dashboardSidebar">
        <!-- Brand Header -->
        <div class="sidebar-brand d-flex align-items-center justify-content-between">
            <a href="{{ route('home') }}" class="text-white text-decoration-none d-flex align-items-center gap-2">
                <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm p-1" style="width: 42px; height: 42px; border: 2px solid var(--mic-gold-500);">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo PSB MIC" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-white font-display">PSB MIC</h6>
                    <small class="text-gold-mic fw-semibold" style="font-size: 0.7rem;">Pesantren MIC</small>
                </div>
            </a>
            <button class="btn btn-sm btn-link text-white-50 d-lg-none" onclick="toggleSidebar()">
                <i class="fa-solid fa-xmark fs-5"></i>
            </button>
        </div>

        <!-- Role Badge Display -->
        <div class="px-3 pt-3 pb-2">
            <div class="p-2 rounded bg-white bg-opacity-10 border border-white border-opacity-10 d-flex align-items-center gap-2">
                <div class="rounded-circle bg-gold-gradient text-white d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 0.85rem;">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <div class="text-white fw-semibold small text-truncate">{{ auth()->user()->name }}</div>
                    @if(auth()->user()->isSuperAdmin())
                        <span class="badge bg-danger py-0 px-2" style="font-size: 0.65rem;">Super Admin</span>
                    @elseif(auth()->user()->isAdmin())
                        <span class="badge bg-danger py-0 px-2" style="font-size: 0.65rem;">Admin PSB</span>
                    @elseif(auth()->user()->isKepalaSekolah())
                        <span class="badge bg-warning text-dark py-0 px-2" style="font-size: 0.65rem;">Pimpinan Pondok</span>
                    @else
                        <span class="badge bg-success py-0 px-2" style="font-size: 0.65rem;">Calon Santri</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar Navigation Items -->
        <div class="sidebar-menu">
            @if(auth()->user()->isCalonMurid())
                <!-- MENU CALON SANTRI -->
                <div class="sidebar-heading">Menu Calon Santri</div>
                <a href="{{ route('calon-murid.dashboard') }}" class="sidebar-link {{ request()->routeIs('calon-murid.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
                <a href="{{ route('calon-murid.data-diri') }}" class="sidebar-link {{ request()->routeIs('calon-murid.data-diri*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-pen"></i> Data Diri
                </a>
                <a href="{{ route('calon-murid.orang-tua') }}" class="sidebar-link {{ request()->routeIs('calon-murid.orang-tua*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i> Data Orang Tua/Wali
                </a>
                <a href="{{ route('calon-murid.pendaftaran') }}" class="sidebar-link {{ request()->routeIs('calon-murid.pendaftaran*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-signature"></i> Pendaftaran PSB
                </a>
                <a href="{{ route('calon-murid.ringkasan') }}" class="sidebar-link {{ request()->routeIs('calon-murid.ringkasan*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-invoice"></i> Ringkasan Pendaftaran
                </a>
                <a href="{{ route('calon-murid.dokumen') }}" class="sidebar-link {{ request()->routeIs('calon-murid.dokumen*') ? 'active' : '' }}">
                    <i class="fa-solid fa-folder-open"></i> Dokumen Persyaratan
                </a>
                <a href="{{ route('calon-murid.status-seleksi') }}" class="sidebar-link {{ request()->routeIs('calon-murid.status-seleksi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-clipboard-check"></i> Status Seleksi
                </a>
                <a href="{{ route('calon-murid.notifikasi') }}" class="sidebar-link {{ request()->routeIs('calon-murid.notifikasi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-bell"></i> Notifikasi
                    @if(auth()->user()->unreadNotificationsCount() > 0)
                        <span class="badge bg-danger ms-auto">{{ auth()->user()->unreadNotificationsCount() }}</span>
                    @endif
                </a>
                <a href="{{ route('calon-murid.profil') }}" class="sidebar-link {{ request()->routeIs('calon-murid.profil*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-gear"></i> Profil
                </a>

            @elseif(auth()->user()->isAdmin())
                <!-- MENU ADMIN PSB -->
                <div class="sidebar-heading">Menu Admin PSB</div>
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
                <a href="{{ route('admin.calon-murid.index') }}" class="sidebar-link {{ request()->routeIs('admin.calon-murid*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-graduate"></i> Data Calon Santri
                </a>
                <a href="{{ route('admin.pendaftaran.index') }}" class="sidebar-link {{ request()->routeIs('admin.pendaftaran*') ? 'active' : '' }}">
                    <i class="fa-solid fa-table-list"></i> Data Pendaftaran
                </a>
                <a href="{{ route('admin.verifikasi.index') }}" class="sidebar-link {{ request()->routeIs('admin.verifikasi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-circle-check"></i> Verifikasi Dokumen
                </a>
                <a href="{{ route('admin.seleksi.index') }}" class="sidebar-link {{ request()->routeIs('admin.seleksi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-ranking-star"></i> Seleksi PSB
                </a>
                <a href="{{ route('admin.laporan.index') }}" class="sidebar-link {{ request()->routeIs('admin.laporan*') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-pie"></i> Laporan PSB
                </a>
                <a href="{{ route('admin.email.index') }}" class="sidebar-link {{ request()->routeIs('admin.email*') ? 'active' : '' }}">
                    <i class="fa-solid fa-envelope-circle-check"></i> Pemantauan Email
                </a>
                <a href="{{ route('admin.aktivitas.index') }}" class="sidebar-link {{ request()->routeIs('admin.aktivitas*') ? 'active' : '' }}">
                    <i class="fa-solid fa-clock-rotate-left"></i> Log Aktivitas
                </a>
                <a href="{{ route('admin.notifikasi') }}" class="sidebar-link {{ request()->routeIs('admin.notifikasi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-bell"></i> Notifikasi
                    @if(auth()->user()->unreadNotificationsCount() > 0)
                        <span class="badge bg-danger ms-auto">{{ auth()->user()->unreadNotificationsCount() }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.profil') }}" class="sidebar-link {{ request()->routeIs('admin.profil*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-gear"></i> Profil Admin
                </a>
                @if(auth()->user()->isSuperAdmin())
                    <div class="sidebar-heading mt-2">Keamanan & Hak Akses</div>
                    <a href="{{ route('admin.super-admin.akun-admin.index') }}" class="sidebar-link {{ request()->routeIs('admin.super-admin.akun-admin*') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-shield"></i> Manajemen Akun Admin
                    </a>
                    <a href="{{ route('admin.super-admin.tahun-ajaran.index') }}" class="sidebar-link {{ request()->routeIs('admin.super-admin.tahun-ajaran*') ? 'active' : '' }}">
                        <i class="fa-solid fa-calendar-days"></i> Tahun Ajaran
                    </a>
                @endif

            @elseif(auth()->user()->isKepalaSekolah())
                <!-- MENU PIMPINAN PONDOK -->
                <div class="sidebar-heading">PIMPINAN PONDOK</div>
                <a href="{{ route('kepala-sekolah.dashboard') }}" class="sidebar-link {{ request()->routeIs('kepala-sekolah.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-line"></i> Dashboard Eksekutif
                </a>
                <a href="{{ route('kepala-sekolah.laporan') }}" class="sidebar-link {{ request()->routeIs('kepala-sekolah.laporan*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-waveform"></i> Laporan PSB
                </a>
                <a href="{{ route('kepala-sekolah.rekapitulasi') }}" class="sidebar-link {{ request()->routeIs('kepala-sekolah.rekapitulasi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-pie"></i> Rekapitulasi Jalur
                </a>
            @endif

            <hr class="border-white border-opacity-10 my-3">
            <a href="{{ route('home') }}" class="sidebar-link" target="_blank">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Kunjungi Beranda
            </a>

            <!-- Logout Form -->
            <form action="{{ route('logout') }}" method="POST" id="logoutForm" class="mt-2 px-3"
          data-confirm="Apakah Anda yakin ingin keluar dari sistem?"
          data-confirm-title="Keluar dari Sistem"
          data-confirm-yes="Ya, keluar"
          data-confirm-icon="question">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm w-100 d-flex align-items-center justify-content-center gap-2 py-2">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar (Logout)
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="dashboard-main">
        <!-- Topbar Header -->
        <header class="dashboard-topbar shadow-sm">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-light border d-lg-none" type="button" onclick="toggleSidebar()">
                    <i class="fa-solid fa-bars fs-5 text-green-mic"></i>
                </button>
                <div class="d-none d-sm-block">
                    <h5 class="fw-bold mb-0 text-green-mic font-display">@yield('page_title', 'Dashboard')</h5>
                    <small class="text-muted">@yield('page_subtitle', 'Sistem Penerimaan Santri Baru MIC')</small>
                </div>
            </div>

            <!-- Topbar Right Utilities -->
            <div class="d-flex align-items-center gap-3">
                <!-- Notifications Bell -->
                @php
                    $notifRoute = match(auth()->user()->role) {
                        'admin' => route('admin.notifikasi'),
                        default => route('calon-murid.notifikasi'),
                    };
                @endphp
                <a href="{{ $notifRoute }}" class="btn btn-light rounded-circle position-relative border" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <i class="fa-regular fa-bell text-muted"></i>
                    @if(auth()->user()->unreadNotificationsCount() > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            {{ auth()->user()->unreadNotificationsCount() }}
                        </span>
                    @endif
                </a>

                <!-- User Dropdown Menu -->
                <div class="dropdown">
                    <button class="btn btn-light border d-flex align-items-center gap-2 py-1 px-2 rounded-pill" type="button" data-bs-toggle="dropdown">
                        <div class="rounded-circle bg-green-gradient text-white d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.85rem;">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <span class="d-none d-md-inline small fw-semibold text-dark">{{ auth()->user()->name }}</span>
                        <i class="fa-solid fa-angle-down text-muted small pe-1"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 card-modern mt-2" style="min-width: 200px;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold text-dark small">{{ auth()->user()->name }}</div>
                            <div class="text-muted small" style="font-size: 0.75rem;">{{ auth()->user()->email }}</div>
                        </li>
                        @if(auth()->user()->isCalonMurid())
                            <li><a class="dropdown-item py-2 small" href="{{ route('calon-murid.profil') }}"><i class="fa-solid fa-user me-2 text-muted"></i> Profil Akun</a></li>
                        @elseif(auth()->user()->isAdmin())
                            <li><a class="dropdown-item py-2 small" href="{{ route('admin.profil') }}"><i class="fa-solid fa-user me-2 text-muted"></i> Profil Admin</a></li>
                        @endif
                        <li>
                            <form action="{{ route('logout') }}" method="POST"
                  data-confirm="Apakah Anda yakin ingin keluar dari sistem?"
                  data-confirm-title="Keluar dari Sistem"
                  data-confirm-yes="Ya, keluar"
                  data-confirm-icon="question">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 small text-danger"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Body Dashboard Content -->
        <main class="dashboard-content">
            @yield('content')
        </main>
    </div>
</div>

<!-- Bootstrap 5.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('dashboardSidebar');
        sidebar.classList.toggle('show');
    }
</script>
@include('partials.sweetalert')
@stack('scripts')
</body>
</html>