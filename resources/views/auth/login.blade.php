@extends('layouts.app')

@section('title', 'Login Masuk')

@section('content')
<div class="py-5" style="min-height: 80vh; background: radial-gradient(circle at 10% 20%, rgba(15, 92, 56, 0.05) 0%, rgba(212, 175, 55, 0.04) 90%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-8">
                <div class="card card-modern border-0 overflow-hidden shadow-lg">
                    <!-- Card Header -->
                    <div class="bg-green-gradient text-white text-center p-4">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2 shadow-sm p-1" style="width: 68px; height: 68px; border: 2px solid var(--mic-gold-500);">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Pondok Pesantren MIC" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        <h4 class="fw-bold mb-1 font-display">Masuk ke PSB MIC</h4>
                        <p class="text-white-50 small mb-0">Silakan masukkan akun Anda untuk mengakses sistem</p>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body p-4 p-md-5">
                        <form action="{{ route('login.post') }}" method="POST" id="formLogin" novalidate>
                            @csrf

                            <div id="loginFeedback" class="alert alert-danger d-none" role="alert"></div>

                            <!-- Username / Email Input -->
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold small text-dark">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-regular fa-envelope"></i></span>
                                    <input type="text" class="form-control bg-light border-start-0 @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com atau 0812xxxx" required autofocus>
                                </div>
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Password Input -->
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="password" class="form-label fw-semibold small text-dark mb-0">Password</label>
                                    <a href="{{ route('password.request') }}" class="small text-green-mic text-decoration-none">Lupa Password?</a>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                                    <input type="password" class="form-control bg-light border-start-0 @error('password') is-invalid @enderror" id="password" name="password" placeholder="Minimal 8 karakter" required>
                                </div>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Remember Me -->
                            <div class="mb-4 form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label small text-muted" for="remember">Ingat Sesi Saya</label>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-mic-primary w-100 py-2 mb-3">
                                <i class="fa-solid fa-right-to-bracket me-2"></i> Masuk Sekarang
                            </button>

                            <!-- Register Redirect -->
                            <div class="text-center small text-muted">
                                Belum memiliki akun pendaftaran?
                                <a href="{{ route('register') }}" class="text-green-mic fw-bold text-decoration-none">Daftar Akun Baru</a>
                            </div>

                            <div class="text-center small text-muted mt-2">
                                Belum / gagal menerima kode verifikasi?
                                <a href="{{ route('verification.notice') }}" class="text-green-mic fw-semibold text-decoration-none">Buka Halaman Verifikasi Email</a>
                            </div>
                        </form>

                        <div class="alert alert-light border small mt-4 mb-0" role="note">
                            <i class="fa-solid fa-shield-halved text-green-mic me-2"></i>
                            Demi keamanan, akun akan <strong>terkunci sementara</strong> setelah beberapa kali percobaan login gagal.
                            Email calon santri wajib diverifikasi sebelum pendaftaran dapat dilanjutkan.
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const formLogin = document.getElementById('formLogin');
    const loginFeedback = document.getElementById('loginFeedback');

    formLogin.addEventListener('submit', function (event) {
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value.trim();
        const errors = [];

        if (email === '') {
            errors.push('Email atau nomor handphone wajib diisi.');
        }

        if (password === '') {
            errors.push('Password wajib diisi.');
        }

        if (errors.length > 0) {
            event.preventDefault();
            loginFeedback.innerHTML = '<strong>Periksa kembali data Anda:</strong><ul class="mb-0 ps-4">' +
                errors.map(function (error) { return '<li>' + error + '</li>'; }).join('') + '</ul>';
            loginFeedback.classList.remove('d-none');
        }
    });
</script>
@endpush
