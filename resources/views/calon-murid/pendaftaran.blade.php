@extends('layouts.dashboard')

@section('title', 'Pendaftaran PSB & Pilihan Jalur Pendidikan')
@section('page_title', 'Pendaftaran PSB MIC')
@section('page_subtitle', 'Pilih Jalur Pendidikan dan Submit Formulir Pendaftaran')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <!-- Status Box if already submitted -->
        @if($pendaftaran->nomor_pendaftaran)
            <div class="alert alert-success card-modern border-0 border-start border-success border-4 p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">
                            <i class="fa-solid fa-circle-check text-success me-2"></i> Pendaftaran Telah Dikirim
                        </h5>
                        <p class="text-muted small mb-0">
                            Nomor Pendaftaran: <strong>{{ $pendaftaran->nomor_pendaftaran }}</strong> |
                            Tanggal Submit: <strong>{{ $pendaftaran->tanggal_pendaftaran ? $pendaftaran->tanggal_pendaftaran->format('d/m/Y H:i') : '-' }}</strong> |
                            Jalur Pendidikan: <strong>{{ $pendaftaran->jalur_pendidikan }}</strong>
                        </p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('calon-murid.ringkasan') }}" class="btn btn-mic-primary btn-sm">
                            <i class="fa-solid fa-file-invoice me-1"></i> Ringkasan Pendaftaran
                        </a>
                        <a href="{{ route('calon-murid.cetak-bukti') }}" class="btn btn-mic-gold btn-sm" target="_blank">
                            <i class="fa-solid fa-print me-1"></i> Cetak Bukti
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <!-- Card Pilihan Jalur Pendidikan -->
        <div class="card card-modern p-4 p-md-5 mb-4">
            <div class="d-flex align-items-center justify-content-between pb-3 border-bottom mb-4">
                <div>
                    <h4 class="fw-bold text-dark font-display mb-1">Pilihan Jalur Pendidikan</h4>
                    <p class="text-muted small mb-0">Calon Santri <strong>WAJIB memilih salah satu</strong> dari tiga pilihan Jalur Pendidikan berikut.</p>
                </div>
                <span class="badge bg-gold-gradient text-white px-3 py-2 rounded-pill small fw-bold">PILIHAN TUNGGAL</span>
            </div>

            @php
                // Gunakan validasi lengkap (usia + jenjang pendidikan) agar
                // kartu yang tampil dapat dipilih benar-benar bisa disimpan.
                $mtsInfo = $kelayakanPerJalur['MTs MIC'];
                $maInfo = $kelayakanPerJalur['MA MIC'];
                $tahfidzInfo = $kelayakanPerJalur['Tahfidz MIC'];
            @endphp

            <div class="alert alert-info border-0 border-start border-info border-4 mb-4" role="note">
                <div class="d-flex align-items-start gap-2">
                    <i class="fa-solid fa-cake-candles text-info fs-4 mt-1"></i>
                    <div class="small">
                        <strong>Validasi Usia Otomatis (Tahun Penerimaan {{ $tahunPenerimaan }}):</strong>
                        @if($calonMurid->tanggal_lahir)
                            usia calon santri <strong>{{ $calonMurid->usiaPadaTahunPenerimaan($tahunPenerimaan) }} tahun</strong>
                            (Tahun Penerimaan &minus; Tahun Lahir).
                        @else
                            tanggal lahir belum diisi, lengkapi Data Diri terlebih dahulu.
                        @endif
                        <div class="mt-2 d-flex flex-wrap gap-2">
                            @foreach($kelayakanPerJalur as $jalur => $info)
                                <span class="badge {{ $info['valid'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }}">
                                    {{ $jalur }}:
                                    @if($info['batas_usia'] === null)
                                        tanpa batas usia
                                    @else
                                        {{ $info['batas_min'] }}&ndash;{{ $info['batas_usia'] }} th
                                    @endif
                                    ({{ $info['valid'] ? 'memenuhi' : 'tidak memenuhi' }})
                                </span>
                            @endforeach
                        </div>
                        <div class="mt-2">
                            <strong>Jenjang pendidikan sebelumnya:</strong>
                            {{ \App\Models\CalonMurid::JENJANG_PENDIDIKAN_SEBELUMNYA[$calonMurid->jenjang_pendidikan_sebelumnya] ?? 'belum diisi' }}.
                        </div>
                    </div>
                </div>
            </div>

            <form action="{{ route('calon-murid.simpan-jalur') }}" method="POST" id="formPilihJalur">
                @csrf

                <div id="jalurFeedback" class="alert alert-danger d-none" role="alert"></div>

                <div class="row g-4 mb-4">
                    <!-- MTs MIC -->
                    <div class="col-md-4">
                        <div class="jalur-select-card {{ $pendaftaran->jalur_pendidikan === 'MTs MIC' ? 'selected' : '' }} {{ $mtsInfo['valid'] ? '' : 'opacity-75' }}" onclick="selectJalur('MTs MIC', {{ $mtsInfo['valid'] ? 'true' : 'false' }}, this)">
                            <div class="form-check position-absolute top-0 end-0 m-3">
                                <input class="form-check-input" type="radio" name="jalur_pendidikan" id="jalur_mts" value="MTs MIC" {{ $pendaftaran->jalur_pendidikan === 'MTs MIC' ? 'checked' : '' }} {{ ($pendaftaran->nomor_pendaftaran || !$mtsInfo['valid']) ? 'disabled' : '' }}>
                            </div>
                            <div class="rounded-circle bg-green-mic bg-opacity-10 text-green-mic d-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                                <i class="fa-solid fa-graduation-cap fs-4"></i>
                            </div>
                            <h5 class="fw-bold text-dark font-display mb-1">MTs MIC</h5>
                            <small class="text-muted d-block fw-semibold mb-2">Madrasah Tsanawiyah (SMP)</small>
                            <p class="text-muted small mb-3">
                                Terakreditasi A. Kurikulum terpadu Kemenag & Pesantren, Tahfidz 5 Juz, dan sains modern.
                            </p>
                            <span class="badge bg-light text-dark border small">Usia 12&ndash;15 tahun &amp; Ijazah SD/MI</span>
                            @if(!$mtsInfo['valid'])
                                <div class="alert alert-danger p-2 mt-2 mb-0 small">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> {{ $mtsInfo['pesan'] }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- MA MIC -->
                    <div class="col-md-4">
                        <div class="jalur-select-card {{ $pendaftaran->jalur_pendidikan === 'MA MIC' ? 'selected' : '' }} {{ $maInfo['valid'] ? '' : 'opacity-75' }}" onclick="selectJalur('MA MIC', {{ $maInfo['valid'] ? 'true' : 'false' }}, this)">
                            <div class="form-check position-absolute top-0 end-0 m-3">
                                <input class="form-check-input" type="radio" name="jalur_pendidikan" id="jalur_ma" value="MA MIC" {{ $pendaftaran->jalur_pendidikan === 'MA MIC' ? 'checked' : '' }} {{ ($pendaftaran->nomor_pendaftaran || !$maInfo['valid']) ? 'disabled' : '' }}>
                            </div>
                            <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                                <i class="fa-solid fa-award fs-4"></i>
                            </div>
                            <h5 class="fw-bold text-dark font-display mb-1">MA MIC</h5>
                            <small class="text-muted d-block fw-semibold mb-2">Madrasah Aliyah (SMA)</small>
                            <p class="text-muted small mb-3">
                                Terakreditasi A Unggul. Persiapan tembus PTN favorit dan beasiswa Universitas Timur Tengah.
                            </p>
                            <span class="badge bg-light text-dark border small">Usia 15&ndash;21 tahun &amp; Ijazah SMP/MTs</span>
                            @if(!$maInfo['valid'])
                                <div class="alert alert-danger p-2 mt-2 mb-0 small">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> {{ $maInfo['pesan'] }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Tahfidz MIC -->
                    <div class="col-md-4">
                        <div class="jalur-select-card {{ $pendaftaran->jalur_pendidikan === 'Tahfidz MIC' ? 'selected' : '' }} {{ $tahfidzInfo['valid'] ? '' : 'opacity-75' }}" onclick="selectJalur('Tahfidz MIC', {{ $tahfidzInfo['valid'] ? 'true' : 'false' }}, this)">
                            <div class="form-check position-absolute top-0 end-0 m-3">
                                <input class="form-check-input" type="radio" name="jalur_pendidikan" id="jalur_madin" value="Tahfidz MIC" {{ $pendaftaran->jalur_pendidikan === 'Tahfidz MIC' ? 'checked' : '' }} {{ ($pendaftaran->nomor_pendaftaran || !$tahfidzInfo['valid']) ? 'disabled' : '' }}>
                            </div>
                            <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center mb-3" style="width: 50px; height: 50px;">
                                <i class="fa-solid fa-book-quran fs-4"></i>
                            </div>
                            <h5 class="fw-bold text-dark font-display mb-1">Tahfidz MIC</h5>
                            <small class="text-muted d-block fw-semibold mb-2">Madrasah Diniyah & Tahfidz</small>
                            <p class="text-muted small mb-3">
                                Fokus mendalam kitab kuning mu'tabarah, ilmu syar'i, dan program tahfidz Al-Qur'an 30 Juz.
                            </p>
                            <span class="badge bg-light text-dark border small">Tanpa batasan usia</span>
                            @if(!$tahfidzInfo['valid'])
                                <div class="alert alert-danger p-2 mt-2 mb-0 small">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> {{ $tahfidzInfo['pesan'] }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if(!$pendaftaran->nomor_pendaftaran)
                    <div class="text-end">
                        <button type="submit" class="btn btn-mic-primary">
                            <i class="fa-solid fa-check me-1"></i> Simpan Pilihan Jalur Pendidikan
                        </button>
                    </div>
                @endif
            </form>
        </div>

        <!-- Card Validasi & Submit Pendaftaran -->
        <div class="card card-modern p-4 p-md-5 mb-4">
            <h4 class="fw-bold text-dark font-display mb-2">
                <i class="fa-solid fa-paper-plane text-green-mic me-2"></i> Submit Pendaftaran Final
            </h4>
            <p class="text-muted small mb-4">
                Sebelum menekan tombol Submit Pendaftaran, sistem akan memverifikasi bahwa seluruh kelengkapan formulir dan dokumen telah terpenuhi:
            </p>

            @php
                $validasiTerpilih = $pendaftaran->jalur_pendidikan
                    ? $calonMurid->validasiPendaftaranJalur($pendaftaran->jalur_pendidikan, $tahunPenerimaan)
                    : null;
                $syaratValid = $validasiTerpilih ? $validasiTerpilih['valid'] : false;
            @endphp

            @if($validasiTerpilih && !$validasiTerpilih['valid'])
                <div class="alert alert-danger border-0 border-start border-danger border-4 mb-4" role="alert">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-danger fs-4 mt-1"></i>
                        <div class="small">
                            <strong class="d-block">Pendaftaran pada jalur ini dibatasi:</strong>
                            {{ $validasiTerpilih['pesan'] }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- Verification Status Checklist -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="p-3 rounded border {{ $dataDiriLengkap ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' }} d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold small text-dark">1. Data Calon Santri</div>
                            <small class="text-muted">{{ $dataDiriLengkap ? 'Biodata diri lengkap' : 'Data diri belum lengkap' }}</small>
                        </div>
                        <i class="fa-solid {{ $dataDiriLengkap ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' }} fs-4"></i>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="p-3 rounded border {{ $orangTuaLengkap ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' }} d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold small text-dark">2. Data Orang Tua / Wali</div>
                            <small class="text-muted">{{ $orangTuaLengkap ? 'Data orang tua lengkap' : 'Data orang tua belum lengkap' }}</small>
                        </div>
                        <i class="fa-solid {{ $orangTuaLengkap ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' }} fs-4"></i>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="p-3 rounded border {{ !empty($pendaftaran->jalur_pendidikan) ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' }} d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold small text-dark">3. Pilihan Jalur Pendidikan</div>
                            <small class="text-muted">{{ !empty($pendaftaran->jalur_pendidikan) ? 'Dipilih: ' . $pendaftaran->jalur_pendidikan : 'Belum memilih Jalur Pendidikan' }}</small>
                        </div>
                        <i class="fa-solid {{ !empty($pendaftaran->jalur_pendidikan) ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' }} fs-4"></i>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="p-3 rounded border {{ ($validasiUsiaTerpilih && $validasiUsiaTerpilih['valid']) ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' }} d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold small text-dark">4. Validasi Usia &amp; Jenjang Pendidikan</div>
                            <small class="text-muted">
                                @if($validasiTerpilih)
                                    {{ $validasiTerpilih['valid'] ? 'Memenuhi' : 'Tidak memenuhi' }} — {{ $validasiTerpilih['syarat_ijazah'] }}
                                @else
                                    Pilih Jalur Pendidikan terlebih dahulu
                                @endif
                            </small>
                        </div>
                        <i class="fa-solid {{ ($validasiTerpilih && $validasiTerpilih['valid']) ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' }} fs-4"></i>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="p-3 rounded border {{ $allDocsUploaded ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' }} d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold small text-dark">5. Upload 5 Dokumen Persyaratan</div>
                            <small class="text-muted">{{ $allDocsUploaded ? 'Seluruh berkas wajib terunggah' : 'Belum semua dokumen diupload' }}</small>
                        </div>
                        <i class="fa-solid {{ $allDocsUploaded ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' }} fs-4"></i>
                    </div>
                </div>
            </div>

            <!-- Submit Action -->
            @php
                $siapSubmit = $dataDiriLengkap && $orangTuaLengkap && !empty($pendaftaran->jalur_pendidikan) && $allDocsUploaded && $syaratValid;
            @endphp

            @if(!$pendaftaran->nomor_pendaftaran)
                @if($siapSubmit)
                    <div class="alert alert-success card-modern border-0 border-start border-success border-4 p-3 mb-4">
                        <i class="fa-solid fa-circle-check text-success me-2"></i>
                        Seluruh persyaratan telah lengkap. Klik tombol di bawah untuk mengirim formulir pendaftaran dan menerbitkan Nomor Pendaftaran otomatis Anda.
                    </div>

                    <form action="{{ route('calon-murid.submit-pendaftaran') }}" method="POST"
                          data-confirm="Apakah Anda yakin data yang diisi sudah benar? Nomor pendaftaran akan diterbitkan otomatis dan data tidak dapat diubah setelah dikirim."
                          data-confirm-title="Submit Pendaftaran"
                          data-confirm-yes="Ya, submit sekarang">
                        @csrf
                        <button type="submit" class="btn btn-mic-gold btn-lg w-100 py-3 fw-bold">
                            <i class="fa-solid fa-paper-plane me-2"></i> Submit Pendaftaran Sekarang
                        </button>
                    </form>
                @else
                    <div class="alert alert-warning card-modern border-0 border-start border-warning border-4 p-3 mb-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-warning fs-4 mt-1"></i>
                            <div class="small">
                                <strong>Pemberitahuan Sistem:</strong> Pendaftaran belum dapat disubmit. Silakan lengkapi data calon Santri, data orang tua, pilihan Jalur Pendidikan, dan seluruh dokumen wajib terlebih dahulu.
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-secondary btn-lg w-100 py-3" disabled>
                        <i class="fa-solid fa-lock me-2"></i> Submit Pendaftaran (Lengkapi Data & Dokumen Terlebih Dahulu)
                    </button>
                @endif
            @else
                <div class="text-center py-3">
                    <span class="badge bg-success px-4 py-2 fs-6 mb-3">
                        <i class="fa-solid fa-check-double me-1"></i> Pendaftaran Telah Dikirim ({{ $pendaftaran->nomor_pendaftaran }})
                    </span>
                    <p class="text-muted small">Status saat ini: <strong>{{ $pendaftaran->status_pendaftaran }}</strong>. Berkas Anda sedang dalam proses verifikasi panitia.</p>
                    <a href="{{ route('calon-murid.ringkasan') }}" class="btn btn-mic-primary">
                        <i class="fa-solid fa-file-invoice me-1"></i> Buka Halaman Ringkasan Pendaftaran
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function selectJalur(jalurVal, memenuhiUsia, cardEl) {
        @if(!$pendaftaran->nomor_pendaftaran)
            const feedback = document.getElementById('jalurFeedback');

            if (!memenuhiUsia) {
                feedback.innerHTML = '<i class="fa-solid fa-circle-xmark me-1"></i> Jalur ' + jalurVal + ' tidak dapat dipilih karena usia atau jenjang pendidikan sebelumnya belum sesuai. Silakan pilih jalur lain yang sesuai atau perbaiki Data Diri.';
                feedback.classList.remove('d-none');
                feedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            feedback.classList.add('d-none');

            if (jalurVal === 'MTs MIC') document.getElementById('jalur_mts').checked = true;
            if (jalurVal === 'MA MIC') document.getElementById('jalur_ma').checked = true;
            if (jalurVal === 'Tahfidz MIC') document.getElementById('jalur_madin').checked = true;

            document.querySelectorAll('.jalur-select-card').forEach(el => el.classList.remove('selected'));
            if (cardEl) cardEl.classList.add('selected');
        @endif
    }
</script>
@endpush
