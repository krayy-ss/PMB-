@extends('layouts.dashboard')

@section('title', 'Profil Admin PSB')
@section('page_title', 'Profil Admin')
@section('page_subtitle', 'Kelola akun administrator sistem PSB MIC')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-modern p-4 p-md-5 mb-4">
            <h4 class="fw-bold text-dark font-display pb-3 border-bottom mb-4">
                <i class="fa-solid fa-user-shield text-green-mic me-2"></i> Pengaturan Akun Administrator
                @if($user->isSuperAdmin())
                    <span class="badge bg-danger ms-2 align-middle" style="font-size: 0.7rem;">SUPER ADMIN</span>
                @endif
            </h4>

            <div class="alert alert-light border small">
                <i class="fa-solid fa-lock text-green-mic me-2"></i>
                Email administrator terkunci. Password wajib kuat: minimal 12 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol.
            </div>

            <form action="{{ route('admin.profil.update') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold small text-dark">Nama Administrator <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small text-dark">Email Administrator</label>
                    <input type="email" class="form-control bg-light" id="email" value="{{ $user->email }}" disabled>
                </div>

                <div class="mb-4">
                    <label for="phone" class="form-label fw-semibold small text-dark">Nomor Handphone / WhatsApp <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required>
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <hr class="my-4">
                <h6 class="fw-bold text-dark font-display mb-1"><i class="fa-solid fa-key text-gold-mic me-1"></i> Ganti Password</h6>
                <p class="text-muted small mb-3">Kosongkan jika Anda tidak ingin mengganti password akun.</p>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small text-dark">Password Baru</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Minimal 8 karakter">
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-semibold small text-dark">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password baru">
                </div>

                <div class="d-flex justify-content-between pt-3 border-top">
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-mic-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Profil Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
