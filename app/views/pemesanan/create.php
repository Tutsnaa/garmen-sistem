<?php
// app/views/pemesanan/create.php

$pageTitle     = 'Buat Pemesanan Baru';
$members       = $members ?? [];
$modelPakaians = $modelPakaians ?? [];
$kodeOtomatis  = $kodeOtomatis ?? 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
$flashError    = $flashError ?? (
    isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger'
        ? (string) $_GET['pesan']
        : null
);

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
/* PINDAHKAN SELURUH CSS DARI FILE LAMA KE SINI */
</style>

<div class="container my-5">

    <!-- HEADER HALAMAN -->
    <!-- Pertahankan header dan tombol kembali dari kode lama -->

    <!-- NAVIGASI SLIDE -->
    <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top" id="stepNav">
        <button type="button" class="step-pill active" data-step="1">
            <span>1</span> Data Member
        </button>

        <button type="button" class="step-pill" data-step="2">
            <span>2</span> Model Pakaian
        </button>

        <button type="button" class="step-pill" data-step="3">
            <span>3</span> Ukuran &amp; Item
        </button>

        <button type="button" class="step-pill" data-step="4">
            <span>4</span> Pesanan &amp; Bayar
        </button>
    </div>

    <!-- ALERT ERROR -->
    <?php if (!empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        <?= htmlspecialchars($flashError); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <div id="wizardAlert" class="alert alert-warning d-none rounded-3 shadow-sm" role="alert"></div>

    <!-- FORM UTAMA -->
    <form action="index.php?action=pemesanan_store" method="POST" enctype="multipart/form-data" id="formPemesanan">

        <?php require __DIR__ . '/slides/slide_1_member.php'; ?>

        <?php require __DIR__ . '/slides/slide_2_model.php'; ?>

        <?php require __DIR__ . '/slides/slide_3_ukuran.php'; ?>

        <?php require __DIR__ . '/slides/slide_4_pembayaran.php'; ?>

    </form>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {

    // ==========================================
    // KONFIGURASI
    // ==========================================

    const totalSlide = 4;
    const STORAGE_KEY = 'draft_pemesanan_garmen';

    const form = document.getElementById('formPemesanan');

    if (!form) return;

    let sedangRestore = false;

    // Mencatat elemen yang sudah berhasil dipulihkan
    const elemenDipulihkan = new WeakSet();


    // ==========================================
    // SIMPAN DRAFT FORM
    // ==========================================

    function simpanDraft() {

        if (sedangRestore) return;

        const data = {
            slide: window.currentSlide || 1,
            fields: []
        };

        const semuaInput = Array.from(form.elements);

        semuaInput.forEach(function(element) {

            if (!element.name || element.disabled) return;

            const type = (element.type || '').toLowerCase();

            // File tidak dapat disimpan ke localStorage
            if (type === 'file') return;

            // Tombol tidak perlu disimpan
            if (['submit', 'button', 'reset'].includes(type)) return;

            const indexNama = semuaInput
                .filter(function(item) {
                    return item.name === element.name;
                })
                .indexOf(element);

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


    // ==========================================
    // PULIHKAN DATA FORM
    // ==========================================

    let draftTersimpan = null;

    try {

        const draft = localStorage.getItem(STORAGE_KEY);

        if (draft) {
            draftTersimpan = JSON.parse(draft);
        }

    } catch (error) {

        console.error('Draft tidak dapat dibaca:', error);

    }


    function pulihkanDraft() {

        if (!draftTersimpan || !Array.isArray(draftTersimpan.fields)) {
            return;
        }

        sedangRestore = true;

        const semuaInput = Array.from(form.elements);

        draftTersimpan.fields.forEach(function(field) {

            // Cari input berdasarkan name dan urutannya
            const element = semuaInput.filter(function(item) {
                return item.name === field.name;
            })[field.index];

            if (!element || elemenDipulihkan.has(element)) return;

            const type = (element.type || '').toLowerCase();

            if (type === 'file') return;

            // Pastikan pilihan select tersedia terlebih dahulu
            if (
                element.tagName === 'SELECT' &&
                !Array.from(element.options).some(function(option) {
                    return option.value === field.value;
                })
            ) {
                return;
            }

            if (type === 'checkbox' || type === 'radio') {

                element.checked = Boolean(field.checked);

            } else {

                element.value = field.value ?? '';

            }

            // Tandai sudah dipulihkan
            elemenDipulihkan.add(element);

            // Jalankan event agar perhitungan dan tampilan ikut diperbarui
            element.dispatchEvent(new Event('input', {
                bubbles: true
            }));

            element.dispatchEvent(new Event('change', {
                bubbles: true
            }));

        });

        sedangRestore = false;

    }


    // ==========================================
    // AUTO SAVE SAAT INPUT BERUBAH
    // ==========================================

    form.addEventListener('input', function() {
        simpanDraft();
    });

    form.addEventListener('change', function() {
        simpanDraft();
    });


    // ==========================================
    // PULIHKAN ELEMEN DINAMIS
    // ==========================================

    // Berguna ketika pilihan model atau rincian ukuran
    // dibuat melalui JavaScript setelah halaman dimuat.

    const observer = new MutationObserver(function() {

        pulihkanDraft();

    });

    observer.observe(form, {
        childList: true,
        subtree: true
    });


    // ==========================================
    // NAVIGASI WIZARD
    // ==========================================

    window.showSlide = function(nomorSlide) {

        nomorSlide = parseInt(nomorSlide);

        if (
            isNaN(nomorSlide) ||
            nomorSlide < 1 ||
            nomorSlide > totalSlide
        ) {
            return;
        }

        document.querySelectorAll('.slide-panel').forEach(function(slide) {

            const nomor = parseInt(slide.dataset.slide);

            slide.classList.toggle(
                'd-none',
                nomor !== nomorSlide
            );

        });


        // Update navigasi
        document.querySelectorAll('#stepNav [data-step]').forEach(function(button) {

            const nomor = parseInt(button.dataset.step);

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

        // Simpan draft termasuk posisi slide
        simpanDraft();

        // Beri tahu script slide lainnya
        document.dispatchEvent(
            new CustomEvent('wizard:slide-changed', {
                detail: {
                    slide: nomorSlide
                }
            })
        );

        const formElement = document.getElementById('formPemesanan');

        if (formElement) {
            formElement.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

    };


    // ==========================================
    // KLIK NAVIGASI STEP
    // ==========================================

    document.querySelectorAll('#stepNav [data-step]').forEach(function(button) {

        button.addEventListener('click', function() {

            const nomor = parseInt(this.dataset.step);

            if (nomor <= (window.currentSlide || 1)) {
                window.showSlide(nomor);
            }

        });

    });


    // ==========================================
    // TOMBOL KEMBALI
    // ==========================================

    document.querySelectorAll('.btn-prev-slide').forEach(function(button) {

        button.addEventListener('click', function() {

            const tujuan = parseInt(this.dataset.prev);

            if (tujuan) {
                window.showSlide(tujuan);
            }

        });

    });


    // ==========================================
    // PULIHKAN DRAFT SAAT HALAMAN DIBUKA
    // ==========================================

    pulihkanDraft();

    // Coba pulihkan kembali setelah komponen dinamis selesai dibuat
    setTimeout(function() {

        pulihkanDraft();

        const slide = parseInt(draftTersimpan?.slide);

        if (
            !isNaN(slide) &&
            slide >= 1 &&
            slide <= totalSlide
        ) {
            window.showSlide(slide);
        } else {
            window.showSlide(1);
        }

    }, 300);


    // ==========================================
    // SIMPAN SEBELUM MENINGGALKAN HALAMAN
    // ==========================================

    window.addEventListener('beforeunload', function() {

        simpanDraft();

    });

});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>