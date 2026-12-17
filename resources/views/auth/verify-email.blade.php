@extends('layouts.app')

@section('title', 'Verifikasi Email')

@section('content')
<div class="py-5" style="min-height: 80vh; background: radial-gradient(circle at 10% 20%, rgba(15, 92, 56, 0.05) 0%, rgba(212, 175, 55, 0.04) 90%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card card-modern border-0 overflow-hidden shadow-lg">
                    <div class="bg-green-gradient text-white text-center p-4">
                        <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2 shadow-sm p-1" style="width: 68px; height: 68px; border: 2px solid var(--mic-gold-500);">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo Pondok Pesantren MIC" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        <h4 class="fw-bold mb-1 font-display">Verifikasi Email Anda</h4>
                        <p class="text-white-50 small mb-0">Langkah wajib sebelum memulai pendaftaran PSB MIC</p>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        @if($kodeAktif ?? false)
                            <div class="alert alert-info border-0 border-start border-info border-4 small">
                                <i class="fa-solid fa-envelope-circle-check me-2 text-info"></i>
                                Kode OTP 6 angka telah dikirim ke <strong>{{ $email }}</strong>.
                                Kode berlaku selama <strong>{{ $expiryMinutes }} menit</strong>.
                            </div>
                        @else
                            <div class="alert alert-warning border-0 border-start border-warning border-4 small">
                                <i class="fa-solid fa-triangle-exclamation me-2 text-warning"></i>
                                Belum ada kode OTP aktif untuk <strong>{{ $email }}</strong>.
                                Klik <strong>Kirim Ulang Kode OTP</strong> di bawah ini.
                                Jika masih gagal, hubungi panitia PSB MIC.
                            </div>
                        @endif

                        <form action="{{ route('verification.verify-code') }}" method="POST" id="formOtp" novalidate>
                            @csrf

                            <div id="otpFeedback" class="alert alert-danger d-none" role="alert"></div>

                            <div class="mb-3">
                                <label for="code" class="form-label fw-semibold small text-dark">Kode OTP <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control form-control-lg text-center fw-bold @error('code') is-invalid @enderror"
                                       id="code"
                                       name="code"
                                       inputmode="numeric"
                                       autocomplete="one-time-code"
                                       maxlength="6"
                                       pattern="[0-9]{6}"
                                       placeholder="000000"
                                       style="letter-spacing: 0.6em;"
                                       required>
                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Masukkan 6 angka yang tercantum pada email verifikasi.</div>
                            </div>

                            <button type="submit" class="btn btn-mic-primary w-100 py-2 mb-3">
                                <i class="fa-solid fa-circle-check me-2"></i> Verifikasi Email Sekarang
                            </button>
                        </form>

                        <form action="{{ route('verification.resend') }}" method="POST" id="formResend" class="text-center">
                            @csrf
                            <button type="submit" class="btn btn-link text-green-mic fw-semibold text-decoration-none" id="btnResend">
                                <i class="fa-solid fa-paper-plane me-1"></i> Kirim Ulang Kode OTP
                            </button>
                            <div class="text-muted small" id="resendInfo"></div>
                        </form>

                        <hr class="my-4">

                        <div class="text-center small text-muted">
                            Salah alamat email atau butuh bantuan?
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
    const otpInput = document.getElementById('code');
    const otpFeedback = document.getElementById('otpFeedback');
    const formOtp = document.getElementById('formOtp');

    otpInput.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 6);
        otpFeedback.classList.add('d-none');
        this.classList.remove('is-invalid');
    });

    formOtp.addEventListener('submit', function (event) {
        if (!/^\d{6}$/.test(otpInput.value.trim())) {
            event.preventDefault();
            otpFeedback.textContent = 'Kode OTP wajib diisi dengan 6 angka. Periksa kembali email Anda.';
            otpFeedback.classList.remove('d-none');
            otpInput.classList.add('is-invalid');
            otpInput.focus();
        }
    });

    // Hitung mundur tombol kirim ulang sesuai cooldown dari server
    let seconds = {{ (int) ($resendTersediaDalam ?? 0) }};
    const btnResend = document.getElementById('btnResend');
    const resendInfo = document.getElementById('resendInfo');

    function updateResendButton() {
        if (seconds > 0) {
            btnResend.disabled = true;
            btnResend.classList.add('disabled');
            resendInfo.textContent = 'Dapat dikirim ulang dalam ' + seconds + ' detik.';
            seconds--;
            setTimeout(updateResendButton, 1000);
        } else {
            btnResend.disabled = false;
            btnResend.classList.remove('disabled');
            resendInfo.textContent = 'Belum menerima kode? Silakan kirim ulang.';
        }
    }

    updateResendButton();
</script>
@endpush
