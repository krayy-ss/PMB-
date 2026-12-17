@extends('layouts.dashboard')

@section('title', 'Kelola Proses Seleksi PSB')
@section('page_title', 'Proses Seleksi PSB MIC')
@section('page_subtitle', 'Penjadwalan ujian, penilaian tes, dan penetapan status kelulusan santri')

@section('content')
<div class="card card-modern p-4 mb-4">
    <!-- Filter Toolbar -->
    <div class="p-3 rounded bg-light mb-4 border">
        <form action="{{ route('admin.seleksi.index') }}" method="GET">
            <div class="row g-3 align-items-end">
                <!-- Filter Jalur Pendidikan -->
                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-muted mb-1">Filter Jalur Pendidikan</label>
                    <select name="jalur_pendidikan" class="form-select">
                        <option value="Semua" {{ request('jalur_pendidikan') === 'Semua' ? 'selected' : '' }}>Semua Jalur Pendidikan</option>
                        <option value="MTs MIC" {{ request('jalur_pendidikan') === 'MTs MIC' ? 'selected' : '' }}>MTs MIC</option>
                        <option value="MA MIC" {{ request('jalur_pendidikan') === 'MA MIC' ? 'selected' : '' }}>MA MIC</option>
                        <option value="Tahfidz MIC" {{ request('jalur_pendidikan') === 'Tahfidz MIC' ? 'selected' : '' }}>Tahfidz MIC</option>
                    </select>
                </div>

                <!-- Filter Status Kelulusan -->
                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-muted mb-1">Filter Status Kelulusan</label>
                    <select name="status_kelulusan" class="form-select">
                        <option value="Semua" {{ request('status_kelulusan') === 'Semua' ? 'selected' : '' }}>Semua Status</option>
                        <option value="Belum Seleksi" {{ request('status_kelulusan') === 'Belum Seleksi' ? 'selected' : '' }}>Belum Seleksi</option>
                        <option value="Dalam Proses Seleksi" {{ request('status_kelulusan') === 'Dalam Proses Seleksi' ? 'selected' : '' }}>Dalam Proses Seleksi</option>
                        <option value="Diterima" {{ request('status_kelulusan') === 'Diterima' ? 'selected' : '' }}>Diterima</option>
                        <option value="Ditolak" {{ request('status_kelulusan') === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-mic-primary w-100">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Table of Seleksi -->
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>No. Pendaftaran</th>
                    <th>Nama Calon Murid</th>
                    <th>Jalur Pendidikan</th>
                    <th>Jadwal Seleksi</th>
                    <th>Ruang Ujian</th>
                    <th>Nilai</th>
                    <th>Status Kelulusan</th>
                    <th style="width: 120px;" class="text-center">Aksi Kelola</th>
                </tr>
            </thead>
            <tbody>
                @forelse($seleksis as $index => $sel)
                    @php
                        $p = $sel->pendaftaran;
                    @endphp
                    <tr>
                        <td class="fw-bold text-center">{{ $seleksis->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-green-mic">{{ $p->nomor_pendaftaran }}</strong>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $p->calonMurid->nama_lengkap }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">NISN: {{ $p->calonMurid->nisn ?? '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $p->jalur_pendidikan }}</span>
                        </td>
                        <td>
                            @if($sel->jadwal_seleksi)
                                <span>{{ $sel->jadwal_seleksi->format('d/m/Y H:i') }} WIB</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>{{ $sel->lokasi_ruang ?? '-' }}</td>
                        <td>
                            @if($sel->nilai)
                                <span class="fw-bold text-success">{{ number_format($sel->nilai, 2) }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $sel->getStatusKelulusanBadgeClass() }}">
                                {{ $sel->status_kelulusan }}
                            </span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSeleksi{{ $sel->id }}">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Nilai / Status
                            </button>
                        </td>
                    </tr>

                    <!-- Modal Update Seleksi -->
                    <div class="modal fade" id="modalSeleksi{{ $sel->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="{{ route('admin.seleksi.update', $sel->id) }}" method="POST"
                                      data-confirm="Simpan hasil seleksi ini? Perubahan status kelulusan akan langsung terlihat oleh calon murid."
                                      data-confirm-title="Simpan Hasil Seleksi"
                                      data-confirm-yes="Ya, simpan">
                                    @csrf
                                    <div class="modal-header bg-green-gradient text-white">
                                        <h5 class="modal-title font-display"><i class="fa-solid fa-ranking-star me-2 text-gold-mic"></i> Input Hasil Seleksi</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="p-3 rounded bg-light mb-3 border small">
                                            <div><strong>Nama:</strong> {{ $p->calonMurid->nama_lengkap }}</div>
                                            <div><strong>No. Pendaftaran:</strong> {{ $p->nomor_pendaftaran }}</div>
                                            <div><strong>Jalur Pendidikan:</strong> {{ $p->jalur_pendidikan }}</div>
                                        </div>

                                        <!-- Jadwal Seleksi -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-dark">Jadwal Pelaksanaan Tes</label>
                                            <input type="datetime-local" name="jadwal_seleksi" class="form-control" value="{{ $sel->jadwal_seleksi ? $sel->jadwal_seleksi->format('Y-m-d\TH:i') : '' }}">
                                        </div>

                                        <!-- Lokasi / Ruang -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-dark">Ruang / Lokasi Ujian</label>
                                            <input type="text" name="lokasi_ruang" class="form-control" placeholder="Contoh: Gedung A - Ruang 102" value="{{ $sel->lokasi_ruang }}">
                                        </div>

                                        <!-- Nilai Tes -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-dark">Nilai Hasil Seleksi (Skala 0 - 100)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="nilai" class="form-control" placeholder="Contoh: 85.50" value="{{ $sel->nilai }}">
                                        </div>

                                        <!-- Status Kelulusan (Section 20) -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-dark">Status Kelulusan <span class="text-danger">*</span></label>
                                            <select name="status_kelulusan" class="form-select" required>
                                                <option value="Belum Seleksi" {{ $sel->status_kelulusan === 'Belum Seleksi' ? 'selected' : '' }}>Belum Seleksi</option>
                                                <option value="Dalam Proses Seleksi" {{ $sel->status_kelulusan === 'Dalam Proses Seleksi' ? 'selected' : '' }}>Dalam Proses Seleksi</option>
                                                <option value="Diterima" {{ $sel->status_kelulusan === 'Diterima' ? 'selected' : '' }}>Diterima (Lulus)</option>
                                                <option value="Ditolak" {{ $sel->status_kelulusan === 'Ditolak' ? 'selected' : '' }}>Ditolak (Tidak Lulus)</option>
                                            </select>
                                        </div>

                                        <!-- Catatan Seleksi -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold text-dark">Catatan Evaluasi / Penguji</label>
                                            <textarea name="catatan_seleksi" class="form-control" rows="2" placeholder="Catatan hasil tes Al-Quran, akademik, atau wawancara...">{{ $sel->catatan_seleksi }}</textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-mic-primary btn-sm">
                                            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Hasil Seleksi
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            Tidak ditemukan data seleksi yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $seleksis->links() }}
    </div>
</div>
@endsection
