@extends('layouts.app')

@section('title', 'Lupa Kata Sandi')

@section('content')
<div class="py-5" style="min-height: 80vh; background: radial-gradient(circle at 10% 20%, rgba(15, 92, 56, 0.05) 0%, rgba(212, 175, 55, 0.04) 90%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-8">
                <div class="card card-modern border-0 overflow-hidden shadow-lg">
                    <div class="bg-green-gradient text-white text-center p-4">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2 shadow-sm p-1" style="width: 68px; height: 68px; border: 2px solid var(--mic-gold-500);">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Pondok Pesantren MIC" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        <h4 class="fw-bold mb-1 font-display">Lupa Kata Sandi</h4>
                        <p class="text-white-50 small mb-0">Masukkan email akun untuk menerima kode OTP</p>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        <p class="text-muted small mb-4">
                            Kode OTP akan dikirim ke alamat email yang terdaftar pada akun PSB MIC Anda.
                            Kode berlaku selama {{ (int) config('pmb.password_reset.expiry_minutes', 15) }} menit.
                        </p>

                        <form action="{{ route('password.email') }}" method="POST" novalidate>
                            @csrf

                            <div class="mb-4">
                                <label for="email" class="form-label fw-semibold small text-dark">Email Akun</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-regular fa-envelope"></i></span>
                                    <input type="email" class="form-control bg-light border-start-0 @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
                                </div>
                                @error('email')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-mic-primary w-100 py-2 mb-3">
                                <i class="fa-solid fa-paper-plane me-2"></i> Kirim Kode OTP
                            </button>

                            <div class="text-center small text-muted">
                                Ingat kata sandi Anda?
                                <a href="{{ route('login') }}" class="text-green-mic fw-bold text-decoration-none">Kembali ke Login</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
