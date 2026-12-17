@extends('layouts.dashboard')

@section('title', 'Profil Akun Calon Santri')
@section('page_title', 'Profil Akun')
@section('page_subtitle', 'Pengaturan akun dan keamanan login calon Santri')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-modern p-4 p-md-5 mb-4">
            <h4 class="fw-bold text-dark font-display pb-3 border-bottom mb-4">
                <i class="fa-solid fa-user-gear text-green-mic me-2"></i> Pengaturan Akun
            </h4>

            <form action="{{ route('calon-murid.profil.update') }}" method="POST">
                @csrf

                <!-- Nama Lengkap -->
                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold small text-dark">Nama Pengguna <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small text-dark">Alamat Email (Akun Utama) <span class="text-danger">*</span></label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                    <div class="form-text text-muted small">
                        Perubahan email wajib dikonfirmasi dengan password saat ini dan akan memerlukan <strong>verifikasi ulang</strong> melalui kode OTP ke alamat email baru.
                    </div>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Nomor Handphone -->
                <div class="mb-3">
                    <label for="phone" class="form-label fw-semibold small text-dark">Nomor Handphone / WhatsApp</label>
                    <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
                    <div class="form-text text-muted small">Opsional. Nomor HP utama juga dapat diisi pada menu Data Diri.</div>
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Konfirmasi Password untuk Perubahan Email -->
                <div class="mb-4">
                    <label for="current_password" class="form-label fw-semibold small text-dark">Password Saat Ini</label>
                    <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" placeholder="Wajib diisi hanya jika mengganti email">
                    <div class="form-text text-muted small">Diperlukan sebagai konfirmasi keamanan ketika Anda mengubah alamat email.</div>
                    @error('current_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <hr class="my-4">
                <h6 class="fw-bold text-dark font-display mb-1"><i class="fa-solid fa-key text-gold-mic me-1"></i> Ganti Password Akun</h6>
                <p class="text-muted small mb-3">Kosongkan jika Anda tidak ingin mengubah password saat ini.</p>

                <!-- Password Baru -->
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small text-dark">Password Baru</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Minimal 8 karakter">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Konfirmasi Password Baru -->
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-semibold small text-dark">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password baru">
                </div>

                <div class="d-flex justify-content-between pt-3 border-top">
                    <a href="{{ route('calon-murid.dashboard') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-mic-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
