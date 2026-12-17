@extends('layouts.dashboard')

@section('title', 'Log Aktivitas')
@section('page_title', 'Log Aktivitas Sistem')
@section('page_subtitle', 'Riwayat tindakan penting pengguna dan panitia PSB MIC')

@section('content')
<div class="card card-modern p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold text-dark font-display mb-0">
            <i class="fa-solid fa-clock-rotate-left text-green-mic me-2"></i> Riwayat Aktivitas
        </h5>
        <span class="text-muted small">Total: {{ $logs->total() }} catatan</span>
    </div>

    <form action="{{ route('admin.aktivitas.index') }}" method="GET" class="row g-2 align-items-end mb-4">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Jenis aksi</label>
            <select name="action" class="form-select">
                <option value="">Semua aksi</option>
                @foreach($actions as $aksi)
                    <option value="{{ $aksi }}" @selected(request('action') === $aksi)>{{ $aksi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Pengguna</label>
            <select name="user_id" class="form-select">
                <option value="">Semua pengguna</option>
                @foreach($pengguna as $orang)
                    <option value="{{ $orang->id }}" @selected((string) request('user_id') === (string) $orang->id)>
                        {{ $orang->name }} ({{ $orang->role }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Cari</label>
            <input type="text" name="q" class="form-control" placeholder="keterangan, aksi, nama, atau email" value="{{ request('q') }}">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-mic-primary w-100">Filter</button>
            @if(request()->hasAny(['action', 'user_id', 'q']))
                <a href="{{ route('admin.aktivitas.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 150px;">Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Keterangan</th>
                    <th>Subjek</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $log->created_at?->translatedFormat('d M Y') }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $log->created_at?->format('H:i:s') }}</div>
                        </td>
                        <td>
                            @if($log->user)
                                <div class="text-dark">{{ $log->user->name }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $log->user->email }} · {{ $log->user->role }}</div>
                            @else
                                <span class="text-muted">Sistem / tamu</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $log->action_label }}</span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ $log->action }}</div>
                        </td>
                        <td class="text-muted">{{ $log->description ?? '-' }}</td>
                        <td class="text-muted" style="font-size: 0.75rem;">
                            @if($log->subject_type)
                                {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                            @else
                                -
                            @endif
                            @if($log->ip_address)
                                <div>IP: {{ $log->ip_address }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="fa-solid fa-clock-rotate-left fs-4 d-block mb-2"></i>
                            Belum ada aktivitas yang sesuai filter.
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
