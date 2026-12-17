@extends('layouts.app')

@section('title', 'Registrasi Akun Calon Santri')

@section('content')
<div class="py-5" style="min-height: 80vh; background: radial-gradient(circle at 10% 20%, rgba(15, 92, 56, 0.05) 0%, rgba(212, 175, 55, 0.04) 90%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card card-modern border-0 overflow-hidden shadow-lg">
                    <!-- Card Header -->
                    <div class="bg-green-gradient text-white text-center p-4">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2 shadow-sm p-1" style="width: 68px; height: 68px; border: 2px solid var(--mic-gold-500);">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Pondok Pesantren MIC" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        <h4 class="fw-bold mb-1 font-display">Registrasi Akun Calon Santri</h4>
                        <p class="text-white-50 small mb-0">Buat akun untuk memulai pendaftaran di Pondok Pesantren MIC</p>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body p-4 p-md-5">
                        <div class="alert alert-info border-0 border-start border-info border-4 small mb-4" role="note">
                            <i class="fa-solid fa-envelope-circle-check text-info me-2"></i>
                            Setelah mendaftar, Anda <strong>wajib memverifikasi email</strong> melalui kode OTP atau tautan verifikasi.
                            Email yang telah terverifikasi <strong>terkunci untuk perubahan biasa</strong>; jika email diganti, sistem akan meminta verifikasi ulang.
                        </div>

                        <form action="{{ route('register.post') }}" method="POST" id="formRegister" novalidate>
                            @csrf

                            <div id="registerFeedback" class="alert alert-danger d-none" role="alert"></div>

                            <!-- Nama Lengkap -->
                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold small text-dark">Nama Lengkap Calon Santri <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-regular fa-user"></i></span>
                                    <input type="text" class="form-control bg-light border-start-0 @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Muhammad Fauzan" required autofocus>
                                </div>
                                @error('name')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Email / Username -->
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold small text-dark">Alamat Email Aktif <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-regular fa-envelope"></i></span>
                                    <input type="email" class="form-control bg-light border-start-0 @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required>
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.75rem;">Email akan digunakan untuk masuk, menerima notifikasi, dan <strong>wajib diverifikasi</strong>. Perubahan email memerlukan verifikasi ulang.</div>
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Password -->
                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold small text-dark">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                                    <input type="password" class="form-control bg-light border-start-0 @error('password') is-invalid @enderror" id="password" name="password" placeholder="Minimal 8 karakter" required>
                                </div>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Konfirmasi Password -->
                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label fw-semibold small text-dark">Konfirmasi Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-shield-halved"></i></span>
                                    <input type="password" class="form-control bg-light border-start-0" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password di atas" required>
                                </div>
                            </div>

                            <!-- Tombol Daftar -->
                            <button type="submit" class="btn btn-mic-primary w-100 py-2 mb-3">
                                <i class="fa-solid fa-user-plus me-2"></i> Buat Akun & Kirim Kode Verifikasi
                            </button>

                            <!-- Link Login -->
                            <div class="text-center small text-muted">
                                Sudah memiliki akun?
                                <a href="{{ route('login') }}" class="text-green-mic fw-bold text-decoration-none">Masuk ke Akun</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const formRegister = document.getElementById('formRegister');
    const registerFeedback = document.getElementById('registerFeedback');

    formRegister.addEventListener('submit', function (event) {
        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const confirmation = document.getElementById('password_confirmation').value;
        const errors = [];

        if (name === '') errors.push('Nama lengkap wajib diisi.');
        if (email === '') {
            errors.push('Alamat email wajib diisi.');
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errors.push('Format email tidak valid. Contoh: nama@email.com.');
        }
        if (password.length < 8) errors.push('Password minimal 8 karakter.');
        if (password !== confirmation) errors.push('Konfirmasi password tidak cocok.');

        if (errors.length > 0) {
            event.preventDefault();
            registerFeedback.innerHTML = '<strong>Periksa kembali data pendaftaran Anda:</strong><ul class="mb-0 ps-4">' +
                errors.map(function (error) { return '<li>' + error + '</li>'; }).join('') + '</ul>';
            registerFeedback.classList.remove('d-none');
            registerFeedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
</script>
@endpush
