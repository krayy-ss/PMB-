@php
    // Satu notifikasi per pemuatan halaman. Prioritas: kesalahan validasi,
    // lalu flash error, warning, success, dan info. Dengan begitu tidak pernah
    // ada dua pop-up yang tampil bersamaan.
    $swalNotifikasi = null;

    if (isset($errors) && $errors->any()) {
        $swalNotifikasi = [
            'icon' => 'error',
            'title' => 'Data belum lengkap',
            'intro' => 'Periksa kembali isian berikut:',
            'daftar' => $errors->all(),
        ];
    } elseif (session('error')) {
        $swalNotifikasi = [
            'icon' => 'error',
            'title' => 'Gagal diproses',
            'teks' => session('error'),
        ];
    } elseif (session('warning')) {
        $swalNotifikasi = [
            'icon' => 'warning',
            'title' => 'Perhatian',
            'teks' => session('warning'),
        ];
    } elseif (session('success')) {
        $swalNotifikasi = [
            'icon' => 'success',
            'title' => 'Berhasil',
            'teks' => session('success'),
        ];
    } elseif (session('info')) {
        $swalNotifikasi = [
            'icon' => 'info',
            'title' => 'Informasi',
            'teks' => session('info'),
        ];
    }
@endphp

<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
(function () {
    'use strict';

    var notifikasi = @json($swalNotifikasi);

    function escapeHtml(nilai) {
        return String(nilai).replace(/[&<>"']/g, function (karakter) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[karakter];
        });
    }

    if (typeof Swal === 'undefined') {
        return;
    }

    // Tampilkan pesan dari backend sebagai SweetAlert2.
    if (notifikasi) {
        var opsi = {
            icon: notifikasi.icon || 'info',
            title: notifikasi.title || 'Pemberitahuan',
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#0d6b46',
            allowOutsideClick: true,
            allowEscapeKey: true
        };

        if (notifikasi.daftar && notifikasi.daftar.length) {
            opsi.html = '<div style="text-align:left;">'
                + '<p style="margin-bottom:.5rem;">' + escapeHtml(notifikasi.intro || '') + '</p>'
                + '<ul style="margin:0;padding-left:1.25rem;">'
                + notifikasi.daftar.map(function (pesan) {
                    return '<li style="margin-bottom:.35rem;">' + escapeHtml(pesan) + '</li>';
                }).join('')
                + '</ul></div>';
        } else {
            opsi.text = notifikasi.teks || '';
        }

        // Pesan berhasil/informasi menutup sendiri agar tidak mengganggu.
        if (notifikasi.icon === 'success' || notifikasi.icon === 'info') {
            opsi.timer = 4000;
            opsi.timerProgressBar = true;
        }

        Swal.fire(opsi);
    }

    // Konfirmasi tindakan penting lewat atribut data-confirm pada form.
    // Listener dipasang di fase bubble agar validasi form halaman berjalan
    // lebih dulu; konfirmasi hanya muncul bila form lolos validasi.
    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.dataset.swalConfirmed === '1') {
            delete form.dataset.swalConfirmed;
            return;
        }

        if (event.defaultPrevented) {
            return;
        }

        var pesan = form.getAttribute('data-confirm');

        if (!pesan) {
            return;
        }

        event.preventDefault();

        Swal.fire({
            icon: form.getAttribute('data-confirm-icon') || 'warning',
            title: form.getAttribute('data-confirm-title') || 'Konfirmasi',
            text: pesan,
            showCancelButton: true,
            confirmButtonText: form.getAttribute('data-confirm-yes') || 'Ya, lanjutkan',
            cancelButtonText: form.getAttribute('data-confirm-no') || 'Batal',
            confirmButtonColor: form.getAttribute('data-confirm-color') || '#0d6b46',
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: true,
            allowOutsideClick: false
        }).then(function (hasil) {
            if (!hasil.isConfirmed) {
                return;
            }

            form.dataset.swalConfirmed = '1';

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    });
})();
</script>
