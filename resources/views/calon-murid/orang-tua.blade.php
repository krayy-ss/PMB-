@extends('layouts.dashboard')

@section('title', 'Data Orang Tua / Wali')
@section('page_title', 'Data Orang Tua / Wali')
@section('page_subtitle', 'Lengkapi identitas orang tua atau wali calon Santri')

@php
    $opsiPenghasilan = [
        'Kurang dari Rp 1.000.000',
        'Rp 1.000.000 - Rp 2.000.000',
        'Rp 2.000.000 - Rp 5.000.000',
        'Rp 5.000.000 - Rp 10.000.000',
        'Lebih dari Rp 10.000.000',
        'Tidak berpenghasilan',
    ];

    $bagian = [
        'ayah' => [
            'judul' => 'A. Data Ayah Kandung', 'ikon' => 'fa-user-tie', 'label' => 'Ayah', 'wajib' => true,
            'ph_nama' => 'Nama lengkap beserta gelar (jika ada)',
            'ph_kerja' => 'Contoh: Wiraswasta / PNS / Guru / Petani',
            'ph_hp' => '0812xxxx',
        ],
        'ibu' => [
            'judul' => 'B. Data Ibu Kandung', 'ikon' => 'fa-person-dress', 'label' => 'Ibu', 'wajib' => true,
            'ph_nama' => 'Nama lengkap ibu kandung',
            'ph_kerja' => 'Contoh: Ibu Rumah Tangga / Guru / Karyawan',
            'ph_hp' => '0813xxxx',
        ],
        'wali' => [
            'judul' => 'C. Data Wali Santri (Opsional)', 'ikon' => 'fa-user-shield', 'label' => 'Wali', 'wajib' => false,
            'ph_nama' => 'Nama wali (jika ada)',
            'ph_kerja' => 'Pekerjaan wali (jika ada)',
            'ph_hp' => '081xxxx (jika ada)',
        ],
    ];
@endphp

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card card-modern p-4 p-md-5 mb-4">
            <div class="d-flex align-items-center justify-content-between pb-3 border-bottom mb-4">
                <div>
                    <h4 class="fw-bold text-dark font-display mb-1">Data Orang Tua / Wali Santri</h4>
                    <p class="text-muted small mb-0">Isi data ayah dan ibu kandung, atau data wali santri jika tinggal bersama wali.</p>
                </div>
                <div>
                    @if($orangTua && $orangTua->isDataLengkap())
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold">
                            <i class="fa-solid fa-circle-check me-1"></i> Data Orang Tua Lengkap
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2 rounded-pill fw-semibold">
                            <i class="fa-solid fa-clock me-1"></i> Belum Lengkap
                        </span>
                    @endif
                </div>
            </div>

            <form action="{{ route('calon-murid.orang-tua.update') }}" method="POST" id="formOrangTua" novalidate>
                @csrf

                <div id="orangTuaFeedback" class="alert alert-danger d-none" role="alert"></div>

                @foreach($bagian as $k => $b)
                    <div class="p-3 rounded bg-light mb-4 border">
                        @if($k === 'wali')
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h5 class="fw-bold text-green-mic font-display mb-0">
                                    <i class="fa-solid {{ $b['ikon'] }} me-2"></i> {{ $b['judul'] }}
                                </h5>
                                <span class="badge bg-secondary-subtle text-secondary border">Opsional</span>
                            </div>
                            <p class="text-muted small mb-3">Kosongkan bagian ini jika calon Santri tinggal bersama orang tua kandung.</p>
                        @else
                            <h5 class="fw-bold text-green-mic font-display mb-3">
                                <i class="fa-solid {{ $b['ikon'] }} me-2"></i> {{ $b['judul'] }}
                            </h5>
                        @endif

                        <div class="row g-3">
                            <!-- Nama -->
                            <div class="col-md-6">
                                <label for="nama_{{ $k }}" class="form-label fw-semibold small text-dark">Nama Lengkap {{ $b['label'] }} @if($b['wajib'])<span class="text-danger">*</span>@endif</label>
                                <input type="text" class="form-control" id="nama_{{ $k }}" name="nama_{{ $k }}" value="{{ old('nama_'.$k, $orangTua->{'nama_'.$k} ?? '') }}" placeholder="{{ $b['ph_nama'] }}">
                            </div>

                            <!-- Pekerjaan -->
                            <div class="col-md-6">
                                <label for="pekerjaan_{{ $k }}" class="form-label fw-semibold small text-dark">Pekerjaan {{ $b['label'] }} @if($b['wajib'])<span class="text-danger">*</span>@endif</label>
                                <input type="text" class="form-control" id="pekerjaan_{{ $k }}" name="pekerjaan_{{ $k }}" value="{{ old('pekerjaan_'.$k, $orangTua->{'pekerjaan_'.$k} ?? '') }}" placeholder="{{ $b['ph_kerja'] }}">
                            </div>

                            <!-- Tempat Lahir -->
                            <div class="col-md-4">
                                <label for="tempat_lahir_{{ $k }}" class="form-label fw-semibold small text-dark">Tempat Lahir {{ $b['label'] }}</label>
                                <input type="text" class="form-control" id="tempat_lahir_{{ $k }}" name="tempat_lahir_{{ $k }}" value="{{ old('tempat_lahir_'.$k, $orangTua->{'tempat_lahir_'.$k} ?? '') }}" placeholder="Kota / Kabupaten">
                            </div>

                            <!-- Tanggal Lahir -->
                            <div class="col-md-4">
                                <label for="tanggal_lahir_{{ $k }}" class="form-label fw-semibold small text-dark">Tanggal Lahir {{ $b['label'] }}</label>
                                <input type="date" class="form-control" id="tanggal_lahir_{{ $k }}" name="tanggal_lahir_{{ $k }}" value="{{ old('tanggal_lahir_'.$k, $orangTua && $orangTua->{'tanggal_lahir_'.$k} ? $orangTua->{'tanggal_lahir_'.$k}->format('Y-m-d') : '') }}">
                            </div>

                            <!-- No HP -->
                            <div class="col-md-4">
                                <label for="no_hp_{{ $k }}" class="form-label fw-semibold small text-dark">Nomor Handphone / WA {{ $b['label'] }} @if($b['wajib'])<span class="text-danger">*</span>@endif</label>
                                <input type="text" class="form-control" id="no_hp_{{ $k }}" name="no_hp_{{ $k }}" value="{{ old('no_hp_'.$k, $orangTua->{'no_hp_'.$k} ?? '') }}" placeholder="{{ $b['ph_hp'] }}">
                            </div>

                            <!-- Penghasilan per Bulan -->
                            <div class="col-md-6">
                                <label for="penghasilan_{{ $k }}" class="form-label fw-semibold small text-dark">Penghasilan per Bulan {{ $b['label'] }}</label>
                                <select class="form-select" id="penghasilan_{{ $k }}" name="penghasilan_{{ $k }}">
                                    <option value="">-- Pilih Penghasilan --</option>
                                    @foreach($opsiPenghasilan as $opsi)
                                        <option value="{{ $opsi }}" {{ old('penghasilan_'.$k, $orangTua->{'penghasilan_'.$k} ?? '') === $opsi ? 'selected' : '' }}>{{ $opsi }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Status Hidup / Meninggal -->
                            <div class="col-md-6">
                                <label for="status_{{ $k }}" class="form-label fw-semibold small text-dark">Status {{ $b['label'] }}</label>
                                <select class="form-select" id="status_{{ $k }}" name="status_{{ $k }}">
                                    @foreach(['Hidup', 'Meninggal Dunia'] as $status)
                                        <option value="{{ $status }}" {{ old('status_'.$k, $orangTua->{'status_'.$k} ?? 'Hidup') === $status ? 'selected' : '' }}>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="{{ route('calon-murid.dashboard') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
                    </a>
                    <button type="submit" class="btn btn-mic-primary px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Data Orang Tua / Wali
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const formOrangTua = document.getElementById('formOrangTua');
    const orangTuaFeedback = document.getElementById('orangTuaFeedback');

    formOrangTua.addEventListener('submit', function (event) {
        const errors = [];
        const namaAyah = document.getElementById('nama_ayah').value.trim();
        const namaIbu = document.getElementById('nama_ibu').value.trim();
        const namaWali = document.getElementById('nama_wali').value.trim();

        if (namaAyah === '' && namaIbu === '' && namaWali === '') {
            errors.push('Minimal isi data Ayah, Ibu, atau Wali. Data orang tua/wali tidak boleh kosong seluruhnya.');
        }

        [
            { key: 'ayah', nama: namaAyah, label: 'Ayah' },
            { key: 'ibu', nama: namaIbu, label: 'Ibu' },
        ].forEach(function (orang) {
            if (orang.nama === '') return;

            const status = document.getElementById('status_' + orang.key).value;
            const pekerjaan = document.getElementById('pekerjaan_' + orang.key).value.trim();
            const noHp = document.getElementById('no_hp_' + orang.key).value.trim();

            if (status !== 'Meninggal' && status !== 'Meninggal Dunia') {
                if (pekerjaan === '') errors.push('Pekerjaan ' + orang.label + ' wajib diisi karena status masih hidup.');
                if (noHp === '') errors.push('Nomor HP ' + orang.label + ' wajib diisi karena status masih hidup.');
            }
        });

        if (namaWali !== '' && document.getElementById('no_hp_wali').value.trim() === '') {
            errors.push('Nomor HP Wali wajib diisi jika data Wali diisi.');
        }

        if (errors.length > 0) {
            event.preventDefault();
            orangTuaFeedback.innerHTML = '<strong>Data orang tua/wali belum dapat disimpan:</strong><ul class="mb-0 ps-4">' +
                [...new Set(errors)].map(function (error) { return '<li>' + error + '</li>'; }).join('') + '</ul>';
            orangTuaFeedback.classList.remove('d-none');
            orangTuaFeedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    document.querySelectorAll('#formOrangTua input, #formOrangTua select').forEach(function (input) {
        input.addEventListener('input', function () {
            orangTuaFeedback.classList.add('d-none');
        });
        input.addEventListener('change', function () {
            orangTuaFeedback.classList.add('d-none');
        });
    });
</script>
@endpush