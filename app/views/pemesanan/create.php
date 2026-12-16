<?php
// app/views/pemesanan/create.php

$pageTitle = 'Buat Pemesanan Baru';
$members = $members ?? [];
$modelPakaians = $modelPakaians ?? [];
$kodeOtomatis = $kodeOtomatis ?? 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
$preserveDraft = $preserveDraft ?? false;
$flashError = $flashError ?? (
    isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger'
        ? (string) $_GET['pesan']
        : null
);

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
#stepNav .nav-link {
    color: #555;
    background-color: #f1f3f5;
    border-radius: 8px;
    font-weight: 600;
    padding: 12px 10px;
    transition: all 0.2s ease;
}

#stepNav .nav-link.active {
    background-color: #2b5748;
    color: #fff;
}

#stepNav .nav-link:not(.active):hover {
    background-color: #e2e8e5;
    color: #2b5748;
}

#stepNav .badge {
    font-size: 12px;
    width: 23px;
    height: 23px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

@media (max-width: 576px) {
    #stepNav .nav-item {
        flex: 1 1 calc(50% - 8px);
    }
}
</style>

<div class="container my-5">
    <!-- HEADER HALAMAN -->
    <!-- Pertahankan header dan tombol kembali dari kode lama -->

    <!-- NAVIGASI SLIDE -->
    <div class="mt-4 pt-3 border-top">
        <ul class="nav nav-pills nav-fill gap-2" id="stepNav">
            <li class="nav-item">
                <button type="button" class="nav-link active w-100" data-step="1">
                    <span class="badge bg-white text-primary rounded-circle me-1">1</span>
                    Data Member
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link w-100" data-step="2">
                    <span class="badge bg-secondary-subtle text-secondary rounded-circle me-1">2</span>
                    Model Pakaian
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link w-100" data-step="3">
                    <span class="badge bg-secondary-subtle text-secondary rounded-circle me-1">3</span>
                    Ukuran &amp; Item
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link w-100" data-step="4">
                    <span class="badge bg-secondary-subtle text-secondary rounded-circle me-1">4</span>
                    Pesanan &amp; Bayar
                </button>
            </li>
        </ul>
    </div>

    <!-- ALERT ERROR -->
    <?php if (!empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <div id="wizardAlert" class="alert alert-warning d-none rounded-3 shadow-sm" role="alert"></div>

    <!-- FORM UTAMA PEMESANAN -->
    <form action="index.php?action=pemesanan_store" method="POST" enctype="multipart/form-data" id="formPemesanan"
        autocomplete="off" novalidate>
        <?php require __DIR__ . '/slides/slide_1_member.php'; ?>
        <?php require __DIR__ . '/slides/slide_2_model.php'; ?>
        <?php require __DIR__ . '/slides/slide_3_ukuran.php'; ?>
        <?php require __DIR__ . '/slides/slide_4_pembayaran.php'; ?>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // =====================================================
    // KONFIGURASI
    // =====================================================

    const totalSlide = 4;
    const STORAGE_KEY = 'draft_pemesanan_garmen';
    const PRESERVE_DRAFT = <?= json_encode((bool) $preserveDraft); ?>;

    const form = document.getElementById('formPemesanan');

    if (!form) return;

    let sedangRestore = false;
    let formSedangDikirim = false;
    let draftTersimpan = null;

    const elemenDipulihkan = new WeakSet();

    window.currentSlide = 1;

    // =====================================================
    // PENGELOLAAN DRAFT
    // =====================================================

    // Hapus draft lama saat membuka pemesanan baru.
    if (!PRESERVE_DRAFT) {
        localStorage.removeItem(STORAGE_KEY);
    }

    function formatRupiah(nilai) {
        return new Intl.NumberFormat('id-ID').format(
            Number(nilai) || 0
        );
    }

    function sinkronisasiJumlahBayar() {
        const display = document.getElementById('jumlahBayarDisplay');
        const hidden = document.getElementById('jumlahBayar');

        if (!display || !hidden) return;

        const angka = String(display.value).replace(/\D/g, '');

        hidden.value = angka || '0';

        display.value = formatRupiah(angka || 0);
    }

    // =====================================================
    // SIMPAN DRAFT
    // =====================================================

    function simpanDraft() {
        if (sedangRestore || formSedangDikirim) return;

        const data = {
            slide: window.currentSlide || 1,
            fields: []
        };

        const semuaInput = Array.from(form.elements);

        semuaInput.forEach(function(element) {
            if (!element.name || element.disabled) return;

            const type = (element.type || '').toLowerCase();

            if (
                type === 'file' || ['submit', 'button', 'reset'].includes(type)
            ) {
                return;
            }

            const indexNama = semuaInput.filter(function(item) {
                return item.name === element.name;
            }).indexOf(element);

            const field = {
                name: element.name,
                index: indexNama,
                type: type,
                value: element.value
            };

            if (type === 'checkbox' || type === 'radio') {
                field.checked = element.checked;
            }

            data.fields.push(field);
        });

        try {
            localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify(data)
            );
        } catch (error) {
            console.error('Gagal menyimpan draft:', error);
        }
    }

    // =====================================================
    // BACA DRAFT
    // =====================================================

    function bacaDraft() {
        try {
            const draft = localStorage.getItem(STORAGE_KEY);

            draftTersimpan = draft ?
                JSON.parse(draft) :
                null;

        } catch (error) {
            console.error('Draft tidak dapat dibaca:', error);
            draftTersimpan = null;
        }
    }

    // =====================================================
    // PULIHKAN DRAFT
    // =====================================================

    function pulihkanDraft() {
        if (
            !PRESERVE_DRAFT ||
            !draftTersimpan ||
            !Array.isArray(draftTersimpan.fields)
        ) {
            return;
        }

        sedangRestore = true;

        const semuaInput = Array.from(form.elements);

        draftTersimpan.fields.forEach(function(field) {
            const element = semuaInput.filter(function(item) {
                return item.name === field.name;
            })[field.index];

            if (!element || elemenDipulihkan.has(element)) return;

            const type = (element.type || '').toLowerCase();

            if (type === 'file') return;

            if (
                element.tagName === 'SELECT' &&
                !Array.from(element.options).some(function(option) {
                    return option.value === String(field.value ?? '');
                })
            ) {
                return;
            }

            if (type === 'checkbox' || type === 'radio') {
                element.checked = Boolean(field.checked);
            } else {
                element.value = field.value ?? '';
            }

            // Sinkronisasi jumlah pembayaran.
            if (field.name === 'jumlah_bayar') {
                const displayBayar = document.getElementById('jumlahBayarDisplay');
                const hiddenBayar = document.getElementById('jumlahBayar');

                const nilaiBayar = String(
                    field.value ?? '0'
                ).replace(/\D/g, '');

                if (hiddenBayar) {
                    hiddenBayar.value = nilaiBayar || '0';
                }

                if (displayBayar) {
                    displayBayar.value = formatRupiah(
                        nilaiBayar || 0
                    );
                }
            }

            elemenDipulihkan.add(element);

            element.dispatchEvent(
                new Event('input', {
                    bubbles: true
                })
            );

            element.dispatchEvent(
                new Event('change', {
                    bubbles: true
                })
            );
        });

        sedangRestore = false;

        sinkronisasiJumlahBayar();
    }

    // =====================================================
    // AUTOSAVE INPUT
    // =====================================================

    form.addEventListener('input', function(e) {
        if (sedangRestore || formSedangDikirim) return;

        if (
            e.target &&
            e.target.id === 'jumlahBayarDisplay'
        ) {
            const angka = String(e.target.value).replace(/\D/g, '');

            const hidden = document.getElementById('jumlahBayar');

            if (hidden) {
                hidden.value = angka || '0';
            }
        }

        simpanDraft();
    });

    form.addEventListener('change', function() {
        if (sedangRestore || formSedangDikirim) return;

        simpanDraft();
    });

    // =====================================================
    // AMATI ELEMEN DINAMIS
    // =====================================================

    const observer = new MutationObserver(function() {
        if (PRESERVE_DRAFT && !sedangRestore) {
            pulihkanDraft();
        }
    });

    observer.observe(form, {
        childList: true,
        subtree: true
    });

    // =====================================================
    // NAVIGASI WIZARD
    // =====================================================

    window.showSlide = function(nomorSlide) {
        nomorSlide = parseInt(nomorSlide, 10);

        if (
            isNaN(nomorSlide) ||
            nomorSlide < 1 ||
            nomorSlide > totalSlide
        ) {
            return;
        }

        document.querySelectorAll('.slide-panel').forEach(function(slide) {
            slide.classList.toggle(
                'd-none',
                parseInt(slide.dataset.slide, 10) !== nomorSlide
            );
        });

        document.querySelectorAll('#stepNav [data-step]').forEach(function(button) {
            const nomor = parseInt(button.dataset.step, 10);

            button.classList.toggle(
                'active',
                nomor === nomorSlide
            );

            if (nomor === nomorSlide) {
                button.setAttribute('aria-current', 'step');
            } else {
                button.removeAttribute('aria-current');
            }
        });

        window.currentSlide = nomorSlide;

        simpanDraft();

        document.dispatchEvent(
            new CustomEvent('wizard:slide-changed', {
                detail: {
                    slide: nomorSlide
                }
            })
        );

        if (nomorSlide === 4) {
            sinkronisasiJumlahBayar();
        }

        form.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    };

    // =====================================================
    // KLIK NAVIGASI STEP
    // =====================================================

    document.querySelectorAll('#stepNav [data-step]').forEach(function(button) {
        button.addEventListener('click', function() {
            const nomor = parseInt(this.dataset.step, 10);

            if (nomor <= (window.currentSlide || 1)) {
                window.showSlide(nomor);
            }
        });
    });

    // =====================================================
    // TOMBOL KEMBALI
    // =====================================================

    document.querySelectorAll('.btn-prev-slide').forEach(function(button) {
        button.addEventListener('click', function() {
            const tujuan = parseInt(this.dataset.prev, 10);

            if (tujuan) {
                window.showSlide(tujuan);
            }
        });
    });

    // =====================================================
    // VALIDASI INPUT FORM
    // =====================================================

    function cariInputTidakValid() {
        const semuaInput = Array.from(
            form.querySelectorAll('input, select, textarea')
        );

        return semuaInput.find(function(input) {
            if (input.disabled) return false;

            // Abaikan tombol dan file yang tidak wajib.
            const type = (input.type || '').toLowerCase();

            if (
                type === 'submit' ||
                type === 'button' ||
                type === 'reset'
            ) {
                return false;
            }

            // Abaikan input yang berada dalam elemen tersembunyi
            // secara kondisional, bukan sekadar slide yang sedang tidak aktif.
            if (
                input.closest('[hidden]') ||
                input.closest('.d-none:not(.slide-panel)')
            ) {
                return false;
            }

            // Input wajib yang tidak valid.
            return !input.checkValidity();
        }) || null;
    }

    // =====================================================
    // PENGIRIMAN FORM
    // =====================================================

    form.addEventListener('submit', function(e) {
        sinkronisasiJumlahBayar();

        const jumlahBayar = Number(
            document.getElementById('jumlahBayar')?.value || 0
        );

        const metodePembayaran = document.getElementById(
            'metodePembayaran'
        );

        // Periksa semua input wajib.
        const inputTidakValid = cariInputTidakValid();

        if (inputTidakValid) {
            e.preventDefault();

            const slide = inputTidakValid.closest('.slide-panel');

            if (slide) {
                const nomorSlide = Number(slide.dataset.slide);

                window.showSlide(nomorSlide);
            }

            requestAnimationFrame(function() {
                inputTidakValid.reportValidity();
                inputTidakValid.focus();
            });

            return;
        }

        // Metode pembayaran wajib dipilih jika ada pembayaran.
        if (
            jumlahBayar > 0 &&
            metodePembayaran &&
            !metodePembayaran.value
        ) {
            e.preventDefault();

            window.showSlide(4);

            alert(
                'Silakan pilih metode pembayaran terlebih dahulu.'
            );

            metodePembayaran.focus();
            metodePembayaran.reportValidity();

            return;
        }

        // Cegah pengiriman jika deadline tidak valid.
        const tanggalPesan = document.getElementById('tanggalPesan');
        const tanggalDeadline = document.getElementById('tanggalDeadline');

        if (tanggalPesan && tanggalDeadline) {
            if (
                !tanggalPesan.value ||
                !tanggalDeadline.value ||
                tanggalDeadline.value < tanggalPesan.value
            ) {
                e.preventDefault();

                window.showSlide(4);

                tanggalDeadline.setCustomValidity(
                    'Tanggal deadline tidak boleh lebih awal dari tanggal pesan.'
                );

                tanggalDeadline.reportValidity();
                tanggalDeadline.focus();

                return;
            }

            tanggalDeadline.setCustomValidity('');
        }

        // Tandai form sedang dikirim.
        formSedangDikirim = true;

        // Hapus draft setelah form benar-benar siap dikirim.
        localStorage.removeItem(STORAGE_KEY);
    });

    // =====================================================
    // PULIHKAN DRAFT SAAT HALAMAN DIBUKA
    // =====================================================

    if (PRESERVE_DRAFT) {
        bacaDraft();
        pulihkanDraft();
    }

    setTimeout(function() {
        if (PRESERVE_DRAFT && draftTersimpan) {
            pulihkanDraft();

            const slide = parseInt(
                draftTersimpan.slide,
                10
            );

            window.showSlide(
                !isNaN(slide) &&
                slide >= 1 &&
                slide <= totalSlide ?
                slide :
                1
            );
        } else {
            window.showSlide(1);
        }
    }, 300);

    // =====================================================
    // SIMPAN DRAFT SAAT HALAMAN DITINGGALKAN
    // =====================================================

    window.addEventListener('beforeunload', function() {
        if (!formSedangDikirim) {
            simpanDraft();
        }
    });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>