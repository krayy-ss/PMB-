@extends('layouts.dashboard')

@section('title', 'Manajemen Akun Admin')
@section('page_title', 'Manajemen Akun Admin')
@section('page_subtitle', 'Menu khusus Super Admin untuk mengatur hak akses administrator PSB MIC')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-11">
        <div class="alert alert-danger border-0 border-start border-danger border-4 mb-4" role="note">
            <div class="d-flex align-items-start gap-2">
                <i class="fa-solid fa-shield-halved text-danger fs-4 mt-1"></i>
                <div class="small">
                    <strong>Area Terbatas Super Admin.</strong>
                    Halaman ini hanya dapat diakses oleh akun Super Admin. Password admin wajib kuat (minimal 12 karakter,
                    mengandung huruf besar, huruf kecil, angka, dan simbol). Akun yang salah password beberapa kali akan terkunci sementara.
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Form Tambah Admin -->
            <div class="col-lg-5">
                <div class="card card-modern p-4">
                    <h5 class="fw-bold text-dark font-display mb-1">
                        <i class="fa-solid fa-user-plus text-green-mic me-2"></i> Buat Akun Admin Baru
                    </h5>
                    <p class="text-muted small mb-4">Akun baru langsung aktif dan wajib mengganti password secara berkala.</p>

                    <form action="{{ route('admin.super-admin.akun-admin.store') }}" method="POST" id="formTambahAdmin" novalidate>
                        @csrf

                        <div id="adminFeedback" class="alert alert-danger d-none" role="alert"></div>

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold small text-dark">Nama Admin <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold small text-dark">Email Admin <span class="text-danger">*</span></label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label fw-semibold small text-dark">Nomor Handphone <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold small text-dark">Password Kuat <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Min. 12 karakter, huruf besar/kecil, angka, simbol" required>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-semibold small text-dark">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                        </div>

                        <button type="submit" class="btn btn-mic-primary w-100">
                            <i class="fa-solid fa-user-shield me-1"></i> Buat Akun Admin
                        </button>
                    </form>
                </div>
            </div>

            <!-- Daftar Admin -->
            <div class="col-lg-7">
                <div class="card card-modern p-4">
                    <h5 class="fw-bold text-dark font-display mb-1">
                        <i class="fa-solid fa-users-gear text-green-mic me-2"></i> Daftar Akun Admin
                    </h5>
                    <p class="text-muted small mb-3">Super Admin dapat mengaktifkan/menonaktifkan akun dan mereset password admin.</p>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama / Email</th>
                                    <th>Status</th>
                                    <th>Keamanan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($admins as $admin)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                {{ $admin->name }}
                                                @if($admin->isSuperAdmin())
                                                    <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">SUPER ADMIN</span>
                                                @endif
                                            </div>
                                            <div class="text-muted">{{ $admin->email }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $admin->phone ?? '-' }}</div>
                                        </td>
                                        <td>
                                            @if($admin->is_active)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($admin->isLocked())
                                                <span class="badge bg-warning text-dark">Terkunci</span>
                                                <div class="text-muted" style="font-size: 0.72rem;">
                                                    sampai {{ $admin->locked_until->format('d/m/Y H:i') }}
                                                </div>
                                            @else
                                                <span class="badge bg-light text-dark border">Normal</span>
                                            @endif
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                Gagal login: {{ $admin->failed_login_attempts }}x
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-1 flex-wrap">
                                                @if(!$admin->isSuperAdmin())
                                                    <form action="{{ route('admin.super-admin.akun-admin.toggle', $admin->id) }}" method="POST"
                                                          data-confirm="Ubah status aktif akun {{ $admin->email }}?"
                                                          data-confirm-title="Ubah Status Akun"
                                                          data-confirm-yes="Ya, ubah status"
                                                          data-confirm-color="{{ $admin->is_active ? '#b02a37' : '#0d6b46' }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm {{ $admin->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} py-0 px-2">
                                                            {{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                @endif

                                                <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalReset{{ $admin->id }}">
                                                    Reset Password
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal Reset Password -->
                                    <div class="modal fade" id="modalReset{{ $admin->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="{{ route('admin.super-admin.akun-admin.reset-password', $admin->id) }}" method="POST"
                                                      data-confirm="Reset password akun {{ $admin->email }}? Password lama tidak akan berlaku lagi."
                                                      data-confirm-title="Reset Password"
                                                      data-confirm-yes="Ya, reset password">
                                                    @csrf
                                                    <div class="modal-header bg-warning text-dark">
                                                        <h5 class="modal-title font-display">Reset Password: {{ $admin->name }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="small text-muted">Password baru minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</p>
                                                        <div class="mb-3">
                                                            <label for="pw{{ $admin->id }}" class="form-label fw-semibold small text-dark">Password Baru <span class="text-danger">*</span></label>
                                                            <input type="password" class="form-control" id="pw{{ $admin->id }}" name="password" required>
                                                        </div>
                                                        <div class="mb-0">
                                                            <label for="pwc{{ $admin->id }}" class="form-label fw-semibold small text-dark">Konfirmasi Password <span class="text-danger">*</span></label>
                                                            <input type="password" class="form-control" id="pwc{{ $admin->id }}" name="password_confirmation" required>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-warning text-dark btn-sm">Simpan Password Baru</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const formTambahAdmin = document.getElementById('formTambahAdmin');
    const adminFeedback = document.getElementById('adminFeedback');

    formTambahAdmin.addEventListener('submit', function (event) {
        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        const phone = document.getElementById('phone').value.trim();
        const password = document.getElementById('password').value;
        const confirmation = document.getElementById('password_confirmation').value;
        const errors = [];

        if (name === '') errors.push('Nama admin wajib diisi.');
        if (email === '') {
            errors.push('Email admin wajib diisi.');
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errors.push('Format email admin tidak valid.');
        }
        if (phone === '') errors.push('Nomor handphone admin wajib diisi.');
        if (password.length < 12) errors.push('Password admin minimal 12 karakter.');
        if (!/[a-z]/.test(password) || !/[A-Z]/.test(password)) errors.push('Password harus mengandung huruf besar dan huruf kecil.');
        if (!/\d/.test(password)) errors.push('Password harus mengandung angka.');
        if (!/[^A-Za-z0-9]/.test(password)) errors.push('Password harus mengandung simbol khusus.');
        if (password !== confirmation) errors.push('Konfirmasi password tidak cocok.');

        if (errors.length > 0) {
            event.preventDefault();
            adminFeedback.innerHTML = '<strong>Akun admin belum dapat dibuat:</strong><ul class="mb-0 ps-4">' +
                errors.map(function (error) { return '<li>' + error + '</li>'; }).join('') + '</ul>';
            adminFeedback.classList.remove('d-none');
            adminFeedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
</script>
@endpush
