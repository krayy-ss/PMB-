@extends('layouts.dashboard')

@section('title', 'Notifikasi Admin')
@section('page_title', 'Notifikasi Admin PSB')
@section('page_subtitle', 'Pemberitahuan aktivitas sistem PSB MIC')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card card-modern p-4 p-md-5 mb-4">
            <h4 class="fw-bold text-dark font-display pb-3 border-bottom mb-4">
                <i class="fa-solid fa-bell text-gold-mic me-2"></i> Daftar Notifikasi Sistem
            </h4>

            @forelse($notifications as $notif)
                <div class="p-3 mb-3 rounded bg-light border-start border-4 {{ $notif->status_dibaca ? 'border-secondary' : 'border-success' }}">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="fw-bold text-dark mb-0">{{ $notif->judul }}</h6>
                        <small class="text-muted"><i class="fa-regular fa-clock me-1"></i> {{ $notif->created_at->translatedFormat('d F Y - H:i') }}</small>
                    </div>
                    <p class="text-muted small mb-2">{{ $notif->pesan }}</p>
                    @if($notif->tautan)
                        <a href="{{ $notif->tautan }}" class="btn btn-sm btn-outline-success py-0 px-2 small">
                            Lihat Rincian <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    @endif
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="fa-regular fa-bell-slash fs-1 d-block mb-3 text-secondary"></i>
                    Belum ada notifikasi baru untuk Admin.
                </div>
            @endforelse

            <div class="mt-4">
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
