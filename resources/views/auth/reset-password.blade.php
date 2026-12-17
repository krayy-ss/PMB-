@extends('layouts.app')

@section('title', 'Reset Kata Sandi')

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
                        <h4 class="fw-bold mb-1 font-display">Reset Kata Sandi</h4>
                        <p class="text-white-50 small mb-0">Masukkan kode OTP dan kata sandi baru</p>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        <div class="alert alert-light border small mb-4" role="note">
                            <i class="fa-regular fa-envelope text-green-mic me-2"></i>
                            Kode OTP dikirim ke <strong>{{ $email }}</strong>.
                            Berlaku {{ $expiryMinutes }} menit dan hanya dapat dipakai sekali.
                        </div>

                        <form action="{{ route('password.update') }}" method="POST" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="code" class="form-label fw-semibold small text-dark">Kode OTP</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-shield-halved"></i></span>
                                    <input type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" class="form-control bg-light border-start-0 @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code') }}" placeholder="6 digit angka" required autofocus>
                                </div>
                                @error('code')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold small text-dark">Kata Sandi Baru</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                                    <input type="password" class="form-control bg-light border-start-0 @error('password') is-invalid @enderror" id="password" name="password" placeholder="Minimal 8 karakter" required>
                                </div>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label fw-semibold small text-dark">Ulangi Kata Sandi Baru</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-lock"></i></span>
                                    <input type="password" class="form-control bg-light border-start-0" id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi baru" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-mic-primary w-100 py-2 mb-3">
                                <i class="fa-solid fa-key me-2"></i> Simpan Kata Sandi Baru
                            </button>
                        </form>

                        <form action="{{ route('password.email') }}" method="POST" class="text-center small text-muted" id="formKirimUlang">
                            @csrf
                            <input type="hidden" name="email" value="{{ $email }}">
                            <span>Belum menerima kode?</span>
                            <button type="submit" class="btn btn-link btn-sm text-green-mic fw-bold text-decoration-none p-0 align-baseline" id="tombolKirimUlang" @disabled($resendTersediaDalam > 0)>
                                Kirim ulang kode
                            </button>
                            <span id="hitungMundur" class="text-muted" data-detikers="{{ $resendTersediaDalam }}"></span>
                        </form>

                        <div class="text-center small text-muted mt-3">
                            <a href="{{ route('login') }}" class="text-green-mic fw-bold text-decoration-none">Kembali ke Login</a>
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
    (function () {
        const tombol = document.getElementById('tombolKirimUlang');
        const label = document.getElementById('hitungMundur');
        let sisa = parseInt(label.dataset.detikers || '0', 10);

        if (!tombol || sisa <= 0) {
            return;
        }

        const render = function () {
            if (sisa <= 0) {
                tombol.disabled = false;
                label.textContent = '';
                return;
            }

            tombol.disabled = true;
            label.textContent = '(tersedia dalam ' + sisa + ' detik)';
            sisa--;
            window.setTimeout(render, 1000);
        };

        render();
    })();
</script>
@endpush
