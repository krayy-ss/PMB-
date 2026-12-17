@extends('layouts.dashboard')

@section('title', 'Data Diri Calon Santri')
@section('page_title', 'Data Diri Calon Santri')
@section('page_subtitle', 'Lengkapi biodata diri calon Santri secara benar dan valid')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card card-modern p-4 p-md-5 mb-4">
            <div class="d-flex align-items-center justify-content-between pb-3 border-bottom mb-4">
                <div>
                    <h4 class="fw-bold text-dark font-display mb-1">Formulir Identitas Calon Santri</h4>
                    <p class="text-muted small mb-0">Pastikan seluruh data sesuai dengan Akta Kelahiran dan Kartu Keluarga (KK).</p>
                </div>
                <div>
                    @if($calonMurid->isDataLengkap())
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold">
                            <i class="fa-solid fa-circle-check me-1"></i> Data Diri Lengkap
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2 rounded-pill fw-semibold">
                            <i class="fa-solid fa-clock me-1"></i> Belum Lengkap
                        </span>
                    @endif
                </div>
            </div>

            @if($usiaAktif && !$usiaAktif['valid'])
                <div class="alert alert-warning border-0 border-start border-warning border-4 mb-4" role="alert">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-warning fs-4 mt-1"></i>
                        <div>
                            <strong class="d-block">Peringatan Validasi Usia &amp; Jenjang Pendidikan</strong>
                            <span class="small">{{ $usiaAktif['pesan'] }}</span>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card border mb-4">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="fa-solid fa-cake-candles text-green-mic me-1"></i>
                            Perhitungan Usia Otomatis
                        </h6>
                        <span class="badge bg-light text-dark border">
                            Tahun Penerimaan: {{ $tahunPenerimaan }}
                        </span>
                    </div>

                    @if($calonMurid->tanggal_lahir)
                        @php $usia = $calonMurid->usiaPadaTahunPenerimaan($tahunPenerimaan); @endphp
                        <p class="small text-muted mb-2">
                            Usia berdasarkan Tahun Penerimaan {{ $tahunPenerimaan }} &minus; Tahun Lahir {{ $calonMurid->tanggal_lahir->year }}:
                            <strong class="text-dark">{{ $usia }} tahun</strong>.
                            Perhitungan hanya menggunakan tahun penerimaan dan tahun lahir; bulan, tanggal lahir,
                            dan tanggal pengisian formulir tidak dipakai.
                        </p>
                    @else
                        <p class="small text-muted mb-2">Isi tanggal lahir untuk melihat perhitungan usia otomatis.</p>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        @foreach($kelayakanPerJalur as $jalur => $info)
                            <span class="badge {{ $info['valid'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }} px-2 py-1">
                                <i class="fa-solid {{ $info['valid'] ? 'fa-circle-check' : 'fa-circle-xmark' }} me-1"></i>
                                {{ $jalur }}
                                @if($info['batas_usia'] === null)
                                    (tanpa batas usia)
                                @else
                                    ({{ $info['batas_min'] }}&ndash;{{ $info['batas_usia'] }} th)
                                @endif
                            </span>
                        @endforeach
                    </div>

                    <div class="mt-3 small text-muted">
                        <strong>Kesesuaian jenjang pendidikan:</strong>
                        @if(empty($calonMurid->jenjang_pendidikan_sebelumnya))
                            <span class="text-danger">pilih jenjang pendidikan sebelumnya terlebih dahulu.</span>
                        @else
                            <span class="text-dark">{{ \App\Models\CalonMurid::JENJANG_PENDIDIKAN_SEBELUMNYA[$calonMurid->jenjang_pendidikan_sebelumnya] ?? $calonMurid->jenjang_pendidikan_sebelumnya }}</span>.
                        @endif
                        <a href="#jenjang_pendidikan_sebelumnya" class="ms-1">Ubah di formulir</a>
                    </div>
                </div>
            </div>

            <form action="{{ route('calon-murid.data-diri.update') }}" method="POST" id="formDataDiri" novalidate>
                @csrf

                <div id="dataDiriFeedback" class="alert alert-danger d-none" role="alert"></div>

                <div class="row g-3 mb-4">
                    <!-- Nama Lengkap -->
                    <div class="col-md-12">
                        <label for="nama_lengkap" class="form-label fw-semibold small text-dark">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nama_lengkap') is-invalid @enderror" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $calonMurid->nama_lengkap) }}" placeholder="Sesuai Akta Kelahiran / Ijazah" required>
                        @error('nama_lengkap')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- NISN -->
                    <div class="col-md-6">
                        <label for="nisn" class="form-label fw-semibold small text-dark">NISN (Nomor Induk Siswa Nasional) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nisn') is-invalid @enderror" id="nisn" name="nisn" value="{{ old('nisn', $calonMurid->nisn) }}" placeholder="10 digit angka NISN dari Kemdikbud" required maxlength="10" inputmode="numeric" pattern="[0-9]{10}">
                        @error('nisn')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- NIK -->
                    <div class="col-md-6">
                        <label for="nik" class="form-label fw-semibold small text-dark">NIK (Nomor Induk Kependudukan) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik', $calonMurid->nik) }}" placeholder="16 digit angka NIK sesuai Kartu Keluarga" required maxlength="16" inputmode="numeric" pattern="[0-9]{16}">
                        @error('nik')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tempat Lahir -->
                    <div class="col-md-6">
                        <label for="tempat_lahir" class="form-label fw-semibold small text-dark">Tempat Lahir <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('tempat_lahir') is-invalid @enderror" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir', $calonMurid->tempat_lahir) }}" placeholder="Kota / Kabupaten Kelahiran" required>
                        @error('tempat_lahir')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tanggal Lahir -->
                    <div class="col-md-6">
                        <label for="tanggal_lahir" class="form-label fw-semibold small text-dark">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('tanggal_lahir') is-invalid @enderror" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $calonMurid->tanggal_lahir ? $calonMurid->tanggal_lahir->format('Y-m-d') : '') }}" max="{{ now()->format('Y-m-d') }}" required>
                        @error('tanggal_lahir')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Jenis Kelamin -->
                    <div class="col-md-6">
                        <label for="jenis_kelamin" class="form-label fw-semibold small text-dark">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select class="form-select @error('jenis_kelamin') is-invalid @enderror" id="jenis_kelamin" name="jenis_kelamin" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="Laki-laki" {{ old('jenis_kelamin', $calonMurid->jenis_kelamin) === 'Laki-laki' ? 'selected' : '' }}>Laki-laki (Santri Putra)</option>
                            <option value="Perempuan" {{ old('jenis_kelamin', $calonMurid->jenis_kelamin) === 'Perempuan' ? 'selected' : '' }}>Perempuan (Santri Putri)</option>
                        </select>
                        @error('jenis_kelamin')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Agama -->
                    <div class="col-md-6">
                        <label for="agama" class="form-label fw-semibold small text-dark">Agama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('agama') is-invalid @enderror" id="agama" name="agama" value="{{ old('agama', $calonMurid->agama ?? 'Islam') }}" required>
                        @error('agama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Asal Sekolah -->
                    <div class="col-md-8">
                        <label for="asal_sekolah" class="form-label fw-semibold small text-dark">Nama Sekolah Asal <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('asal_sekolah') is-invalid @enderror" id="asal_sekolah" name="asal_sekolah" value="{{ old('asal_sekolah', $calonMurid->asal_sekolah) }}" placeholder="Contoh: SDIT Insan Mandiri / SMP Negeri 1" required>
                        @error('asal_sekolah')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- NPSN Sekolah Asal -->
                    <div class="col-md-4">
                        <label for="npsn" class="form-label fw-semibold small text-dark">NPSN Sekolah Asal <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('npsn') is-invalid @enderror" id="npsn" name="npsn" value="{{ old('npsn', $calonMurid->npsn) }}" placeholder="8 digit NPSN" required maxlength="8" inputmode="numeric" pattern="[0-9]{8}">
                        <div class="form-text">Nomor Pokok Sekolah Nasional, 8 digit angka.</div>
                        @error('npsn')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Jenjang Pendidikan Sebelumnya -->
                    <div class="col-md-12">
                        <label for="jenjang_pendidikan_sebelumnya" class="form-label fw-semibold small text-dark">Jenjang Pendidikan Sebelumnya <span class="text-danger">*</span></label>
                        <select class="form-select @error('jenjang_pendidikan_sebelumnya') is-invalid @enderror" id="jenjang_pendidikan_sebelumnya" name="jenjang_pendidikan_sebelumnya" required>
                            <option value="">-- Pilih Jenjang Pendidikan Sebelumnya --</option>
                            @foreach($jenjangOptions as $value => $label)
                                <option value="{{ $value }}" {{ old('jenjang_pendidikan_sebelumnya', $calonMurid->jenjang_pendidikan_sebelumnya) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            MTs MIC wajib lulusan SD/MI, MA MIC wajib lulusan SMP/MTs. Tahfidz MIC terbuka untuk semua jenjang.
                        </div>
                        @error('jenjang_pendidikan_sebelumnya')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Status Penerima Bantuan Pendidikan -->
                    <div class="col-md-12">
                        @php
                            $bantuanTerpilih = old('bantuan_pendidikan', $calonMurid->bantuan_pendidikan ?? []);
                            if (is_string($bantuanTerpilih)) {
                                $decoded = json_decode($bantuanTerpilih, true);
                                $bantuanTerpilih = is_array($decoded) ? $decoded : [];
                            }
                            $bantuanTerpilih = is_array($bantuanTerpilih) ? $bantuanTerpilih : [];
                            $bantuanTerpilih = array_map(fn ($v) => $v === 'tidak_memiliki' ? 'tidak_ada' : $v, $bantuanTerpilih);
                        @endphp
                        <label class="form-label fw-semibold small text-dark">Status Penerima Bantuan Pendidikan / Kepemilikan Kartu Bantuan <span class="text-danger">*</span></label>
                        <div class="border rounded-3 p-3 @error('bantuan_pendidikan') border-danger @enderror" id="bantuanPendidikanGroup">
                            @foreach(\App\Models\CalonMurid::BANTUAN_PENDIDIKAN_OPTIONS as $key => $label)
                                <div class="form-check {{ $key === 'lainnya' ? 'mb-1' : 'mb-2' }}">
                                    <input class="form-check-input bantuan-checkbox" type="checkbox" name="bantuan_pendidikan[]" id="bantuan_{{ $key }}" value="{{ $key }}" {{ in_array($key, $bantuanTerpilih, true) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="bantuan_{{ $key }}">{{ $label }}</label>
                                </div>
                            @endforeach

                            <div id="bantuanLainnyaWrapper" class="{{ in_array('lainnya', $bantuanTerpilih, true) ? '' : 'd-none' }} mt-2">
                                <label for="bantuan_pendidikan_lainnya" class="form-label small fw-semibold text-muted mb-1">Sebutkan bantuan pendidikan lainnya:</label>
                                <input type="text" class="form-control form-control-sm @error('bantuan_pendidikan_lainnya') is-invalid @enderror" id="bantuan_pendidikan_lainnya" name="bantuan_pendidikan_lainnya" value="{{ old('bantuan_pendidikan_lainnya', $calonMurid->bantuan_pendidikan_lainnya) }}" maxlength="255" placeholder="Contoh: Beasiswa Baznas / Bantuan Yayasan">
                                @error('bantuan_pendidikan_lainnya')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">Centang semua yang sesuai. Pilih "Tidak Ada / Umum" jika tidak menerima bantuan/kartu bantuan apa pun.</div>
                        </div>
                        @error('bantuan_pendidikan')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- No HP -->
                    <div class="col-md-12">
                        <label for="no_hp" class="form-label fw-semibold small text-dark">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ old('no_hp', $calonMurid->no_hp) }}" placeholder="Contoh: 081234567890" required maxlength="20">
                        @error('no_hp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Alamat Lengkap -->
                    <div class="col-md-12">
                        <label for="alamat" class="form-label fw-semibold small text-dark">Alamat Tempat Tinggal Lengkap <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('alamat') is-invalid @enderror" id="alamat" name="alamat" rows="3" placeholder="Nama Jalan, No. Rumah, RT/RW, Kelurahan/Desa, Kecamatan, Kota/Kabupaten, Kode Pos" required>{{ old('alamat', $calonMurid->alamat) }}</textarea>
                        @error('alamat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="{{ route('calon-murid.dashboard') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
                    </a>
                    <button type="submit" class="btn btn-mic-primary px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Data Diri
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const formDataDiri = document.getElementById('formDataDiri');
    const dataDiriFeedback = document.getElementById('dataDiriFeedback');

    const fieldWajib = [
        { id: 'nama_lengkap', label: 'Nama Lengkap' },
        { id: 'nisn', label: 'NISN' },
        { id: 'nik', label: 'NIK' },
        { id: 'tempat_lahir', label: 'Tempat Lahir' },
        { id: 'tanggal_lahir', label: 'Tanggal Lahir' },
        { id: 'jenis_kelamin', label: 'Jenis Kelamin' },
        { id: 'agama', label: 'Agama' },
        { id: 'no_hp', label: 'Nomor HP / WhatsApp' },
        { id: 'alamat', label: 'Alamat Tempat Tinggal' },
        { id: 'asal_sekolah', label: 'Nama Sekolah Asal' },
        { id: 'npsn', label: 'NPSN Sekolah Asal' },
        { id: 'jenjang_pendidikan_sebelumnya', label: 'Jenjang Pendidikan Sebelumnya' },
    ];

    const bantuanCheckboxes = Array.from(document.querySelectorAll('.bantuan-checkbox'));
    const bantuanTidakAda = document.getElementById('bantuan_tidak_ada');
    const bantuanLainnya = document.getElementById('bantuan_lainnya');
    const bantuanLainnyaWrapper = document.getElementById('bantuanLainnyaWrapper');
    const bantuanLainnyaInput = document.getElementById('bantuan_pendidikan_lainnya');

    function sinkronBantuan(source) {
        if (source === bantuanTidakAda && bantuanTidakAda.checked) {
            bantuanCheckboxes.forEach(function (cb) {
                if (cb !== bantuanTidakAda) cb.checked = false;
            });
        } else if (source !== bantuanTidakAda && source && source.checked && bantuanTidakAda) {
            bantuanTidakAda.checked = false;
        }

        const lainnyaAktif = bantuanLainnya && bantuanLainnya.checked;
        if (bantuanLainnyaWrapper) {
            bantuanLainnyaWrapper.classList.toggle('d-none', !lainnyaAktif);
        }
        if (!lainnyaAktif && bantuanLainnyaInput) {
            bantuanLainnyaInput.value = '';
        }
    }

    bantuanCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
            sinkronBantuan(cb);
            dataDiriFeedback.classList.add('d-none');
        });
    });

    formDataDiri.addEventListener('submit', function (event) {
        const errors = [];

        fieldWajib.forEach(function (field) {
            const input = document.getElementById(field.id);
            if (!input) return;

            if (input.value.trim() === '') {
                errors.push(field.label + ' wajib diisi.');
                input.classList.add('is-invalid');
            }
        });

        const nisn = document.getElementById('nisn').value.trim();
        const nik = document.getElementById('nik').value.trim();

        if (nisn !== '' && !/^\d{10}$/.test(nisn)) {
            errors.push('NISN harus terdiri dari tepat 10 digit angka.');
        }

        if (nik !== '' && !/^\d{16}$/.test(nik)) {
            errors.push('NIK harus terdiri dari tepat 16 digit angka.');
        }

        const npsn = document.getElementById('npsn').value.trim();
        if (npsn !== '' && !/^\d{8}$/.test(npsn)) {
            errors.push('NPSN harus terdiri dari tepat 8 digit angka.');
        }

        const bantuanTerpilih = bantuanCheckboxes.filter(function (cb) { return cb.checked; });
        if (bantuanTerpilih.length === 0) {
            errors.push('Status penerima bantuan pendidikan wajib dipilih (pilih "Tidak Ada / Umum" bila tidak ada).');
        }

        const lainnyaDicenthang = bantuanLainnya && bantuanLainnya.checked;
        if (lainnyaDicenthang && bantuanLainnyaInput && bantuanLainnyaInput.value.trim() === '') {
            errors.push('Keterangan "Lainnya" wajib diisi jika memilih opsi Lainnya.');
        }

        const tanggalLahir = document.getElementById('tanggal_lahir').value;
        const hariIni = new Date().toISOString().slice(0, 10);

        if (tanggalLahir !== '' && tanggalLahir > hariIni) {
            errors.push('Tanggal lahir tidak boleh melebihi tanggal hari ini.');
        }

        if (errors.length > 0) {
            event.preventDefault();
            const unik = [...new Set(errors)];
            dataDiriFeedback.innerHTML = '<strong>Data diri belum dapat disimpan. Periksa kolom berikut:</strong><ul class="mb-0 ps-4">' +
                unik.map(function (error) { return '<li>' + error + '</li>'; }).join('') + '</ul>';
            dataDiriFeedback.classList.remove('d-none');
            dataDiriFeedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    document.querySelectorAll('#formDataDiri input, #formDataDiri select, #formDataDiri textarea').forEach(function (input) {
        input.addEventListener('input', function () {
            input.classList.remove('is-invalid');
            dataDiriFeedback.classList.add('d-none');
        });
    });

    ['nisn', 'nik', 'npsn'].forEach(function (id) {
        const input = document.getElementById(id);
        input.addEventListener('input', function () {
            input.value = input.value.replace(/\D/g, '');
        });
    });
</script>
@endpush