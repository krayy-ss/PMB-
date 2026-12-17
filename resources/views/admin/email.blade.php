@extends('layouts.dashboard')

@section('title', 'Pemantauan Email')
@section('page_title', 'Pemantauan Email & OTP')
@section('page_subtitle', 'Riwayat pengiriman kode OTP verifikasi dan reset kata sandi')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card card-modern p-3 h-100">
            <div class="text-muted small">Total Pengiriman</div>
            <div class="fs-3 fw-bold text-dark">{{ $ringkasan['total'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-modern p-3 h-100">
            <div class="text-muted small">Berhasil</div>
            <div class="fs-3 fw-bold text-success">{{ $ringkasan['berhasil'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-modern p-3 h-100">
            <div class="text-muted small">Gagal</div>
            <div class="fs-3 fw-bold text-danger">{{ $ringkasan['gagal'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-modern p-3 h-100">
            <div class="text-muted small">Gagal 24 Jam Terakhir</div>
            <div class="fs-3 fw-bold {{ $ringkasan['gagal_24_jam'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $ringkasan['gagal_24_jam'] }}</div>
        </div>
    </div>
</div>

<div class="card card-modern p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold text-dark font-display mb-0">
            <i class="fa-solid fa-envelope-circle-check text-green-mic me-2"></i> Riwayat Pengiriman OTP
        </h5>
        <span class="badge bg-success-subtle text-success border border-success-subtle">
            Kode OTP tidak ditampilkan
        </span>
    </div>

    <div class="alert alert-info border-0 border-start border-info border-4 small">
        <i class="fa-solid fa-shield-halved me-2 text-info"></i>
        Halaman ini hanya menampilkan status pengiriman. Kode OTP disimpan sebagai hash dan
        hanya dikirim ke email pengguna, sehingga tidak dapat dibaca dari sini.
    </div>

    <form action="{{ route('admin.email.index') }}" method="GET" class="row g-2 align-items-end mb-4">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <option value="berhasil" @selected(request('status') === 'berhasil')>Berhasil</option>
                <option value="gagal" @selected(request('status') === 'gagal')>Gagal</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Jenis</label>
            <select name="jenis" class="form-select">
                <option value="">Semua jenis</option>
                <option value="verifikasi" @selected(request('jenis') === 'verifikasi')>Verifikasi email</option>
                <option value="reset" @selected(request('jenis') === 'reset')>Reset kata sandi</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Cari akun / keterangan</label>
            <input type="text" name="q" class="form-control" placeholder="contoh: nama@email.com" value="{{ request('q') }}">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-mic-primary w-100">Filter</button>
            @if(request()->hasAny(['status', 'jenis', 'q']))
                <a href="{{ route('admin.email.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 150px;">Waktu</th>
                    <th>Jenis</th>
                    <th>Akun</th>
                    <th style="width: 100px;">Status</th>
                    <th>Kategori Gagal</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $gagal = in_array($log->action, ['otp.gagal_dikirim', 'password_reset.otp_gagal_dikirim'], true);
                        $jenisLabel = str_starts_with($log->action, 'password_reset') ? 'Reset Kata Sandi' : 'Verifikasi Email';
                        $emailAkun = data_get($log->new_values, 'email', '-');
                        $kategori = data_get($log->new_values, 'kategori_gagal');
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $log->created_at?->translatedFormat('d M Y') }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $log->created_at?->format('H:i:s') }}</div>
                        </td>
                        <td>{{ $jenisLabel }}</td>
                        <td>
                            <div class="text-dark">{{ $emailAkun }}</div>
                            @if($log->user)
                                <div class="text-muted" style="font-size: 0.75rem;">oleh {{ $log->user->name }}</div>
                            @endif
                        </td>
                        <td>
                            @if($gagal)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Gagal</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Berhasil</span>
                            @endif
                        </td>
                        <td>
                            @if($kategori)
                                <code class="small">{{ $kategori }}</code>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-muted">{{ $log->description }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <i class="fa-regular fa-envelope fs-4 d-block mb-2"></i>
                            Belum ada riwayat pengiriman OTP yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</div>
@endsection
