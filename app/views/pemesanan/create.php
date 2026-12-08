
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
/* Pertahankan CSS wizard yang digunakan pada file sebelumnya. */
</style>
<div class="container my-5">
    <!-- HEADER HALAMAN -->
    <!-- Pertahankan header dan tombol kembali dari kode lama -->
    <!-- NAVIGASI SLIDE -->
    <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top" id="stepNav">
        <button type="button" class="step-pill active" data-step="1"><span>1</span> Data Member</button>
        <button type="button" class="step-pill" data-step="2"><span>2</span> Model Pakaian</button>
        <button type="button" class="step-pill" data-step="3"><span>3</span> Ukuran &amp; Item</button>
        <button type="button" class="step-pill" data-step="4"><span>4</span> Pesanan &amp; Bayar</button>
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
    <form action="index.php?action=pemesanan_store" method="POST" enctype="multipart/form-data" id="formPemesanan" autocomplete="off">
        <?php require __DIR__ . '/slides/slide_1_member.php'; ?>
        <?php require __DIR__ . '/slides/slide_2_model.php'; ?>
        <?php require __DIR__ . '/slides/slide_3_ukuran.php'; ?>
        <?php require __DIR__ . '/slides/slide_4_pembayaran.php'; ?>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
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

    // Hapus draft lama saat membuka pemesanan baru.
    if (!PRESERVE_DRAFT) {
        localStorage.removeItem(STORAGE_KEY);
    }

    function formatRupiah(nilai) {
        return new Intl.NumberFormat('id-ID').format(Number(nilai) || 0);
    }

    function sinkronisasiJumlahBayar() {
        const display = document.getElementById('jumlahBayarDisplay');
        const hidden = document.getElementById('jumlahBayar');
        if (!display || !hidden) return;
        const angka = String(display.value).replace(/\D/g, '');
        hidden.value = angka || '0';
        display.value = formatRupiah(angka || 0);
    }

    // Simpan seluruh input form ke localStorage.
    function simpanDraft() {
        if (sedangRestore || formSedangDikirim) return;
        const data = {
            slide: window.currentSlide || 1,
            fields: []
        };
        const semuaInput = Array.from(form.elements);
        semuaInput.forEach(function (element) {
            if (!element.name || element.disabled) return;
            const type = (element.type || '').toLowerCase();
            if (type === 'file' || ['submit', 'button', 'reset'].includes(type)) return;
            const indexNama = semuaInput.filter(function (item) {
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
            localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
        } catch (error) {
            console.error('Gagal menyimpan draft:', error);
        }
    }

    function bacaDraft() {
        try {
            const draft = localStorage.getItem(STORAGE_KEY);
            draftTersimpan = draft ? JSON.parse(draft) : null;
        } catch (error) {
            console.error('Draft tidak dapat dibaca:', error);
            draftTersimpan = null;
        }
    }

    // Pulihkan draft ketika kembali setelah penyimpanan gagal.
    function pulihkanDraft() {
        if (!PRESERVE_DRAFT || !draftTersimpan || !Array.isArray(draftTersimpan.fields)) return;
        sedangRestore = true;
        const semuaInput = Array.from(form.elements);
        draftTersimpan.fields.forEach(function (field) {
            const element = semuaInput.filter(function (item) {
                return item.name === field.name;
            })[field.index];
            if (!element || elemenDipulihkan.has(element)) return;
            const type = (element.type || '').toLowerCase();
            if (type === 'file') return;
            if (element.tagName === 'SELECT' && !Array.from(element.options).some(function (option) {
                return option.value === String(field.value ?? '');
            })) return;
            if (type === 'checkbox' || type === 'radio') {
                element.checked = Boolean(field.checked);
            } else {
                element.value = field.value ?? '';
            }
            if (field.name === 'jumlah_bayar') {
                const displayBayar = document.getElementById('jumlahBayarDisplay');
                const hiddenBayar = document.getElementById('jumlahBayar');
                const nilaiBayar = String(field.value ?? '0').replace(/\D/g, '');
                if (hiddenBayar) hiddenBayar.value = nilaiBayar || '0';
                if (displayBayar) displayBayar.value = formatRupiah(nilaiBayar || 0);
            }
            elemenDipulihkan.add(element);
            element.dispatchEvent(new Event('input', { bubbles: true }));
            element.dispatchEvent(new Event('change', { bubbles: true }));
        });
        sedangRestore = false;
        sinkronisasiJumlahBayar();
    }

    // Autosave ketika input berubah.
    form.addEventListener('input', function (e) {
        if (sedangRestore || formSedangDikirim) return;
        if (e.target && e.target.id === 'jumlahBayarDisplay') {
            const angka = String(e.target.value).replace(/\D/g, '');
            const hidden = document.getElementById('jumlahBayar');
            if (hidden) hidden.value = angka || '0';
        }
        simpanDraft();
    });

    form.addEventListener('change', function () {
        if (sedangRestore || formSedangDikirim) return;
        simpanDraft();
    });

    // Amati elemen dinamis seperti rincian ukuran.
    const observer = new MutationObserver(function () {
        if (PRESERVE_DRAFT && !sedangRestore) pulihkanDraft();
    });
    observer.observe(form, {
        childList: true,
        subtree: true
    });

    // Navigasi wizard.
    window.showSlide = function (nomorSlide) {
        nomorSlide = parseInt(nomorSlide, 10);
        if (isNaN(nomorSlide) || nomorSlide < 1 || nomorSlide > totalSlide) return;
        document.querySelectorAll('.slide-panel').forEach(function (slide) {
            slide.classList.toggle('d-none', parseInt(slide.dataset.slide, 10) !== nomorSlide);
        });
        document.querySelectorAll('#stepNav [data-step]').forEach(function (button) {
            const nomor = parseInt(button.dataset.step, 10);
            button.classList.toggle('active', nomor === nomorSlide);
            if (nomor === nomorSlide) {
                button.setAttribute('aria-current', 'step');
            } else {
                button.removeAttribute('aria-current');
            }
        });
        window.currentSlide = nomorSlide;
        simpanDraft();
        document.dispatchEvent(new CustomEvent('wizard:slide-changed', {
            detail: { slide: nomorSlide }
        }));
        if (nomorSlide === 4) sinkronisasiJumlahBayar();
        form.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    };

    // Klik navigasi step.
    document.querySelectorAll('#stepNav [data-step]').forEach(function (button) {
        button.addEventListener('click', function () {
            const nomor = parseInt(this.dataset.step, 10);
            if (nomor <= (window.currentSlide || 1)) {
                window.showSlide(nomor);
            }
        });
    });

    // Tombol kembali.
    document.querySelectorAll('.btn-prev-slide').forEach(function (button) {
        button.addEventListener('click', function () {
            const tujuan = parseInt(this.dataset.prev, 10);
            if (tujuan) window.showSlide(tujuan);
        });
    });

    // Validasi dan pengiriman form.
    form.addEventListener('submit', function (e) {
        sinkronisasiJumlahBayar();
        const jumlahBayar = Number(document.getElementById('jumlahBayar')?.value || 0);
        const metodePembayaran = document.getElementById('metodePembayaran');
        if (jumlahBayar > 0 && metodePembayaran && !metodePembayaran.value) {
            e.preventDefault();
            alert('Silakan pilih metode pembayaran terlebih dahulu.');
            window.showSlide(4);
            metodePembayaran.focus();
            return;
        }
        // Cegah beforeunload menyimpan ulang draft lama.
        formSedangDikirim = true;
        localStorage.removeItem(STORAGE_KEY);
    });

    // Pulihkan draft hanya jika controller mengizinkannya.
    if (PRESERVE_DRAFT) {
        bacaDraft();
        pulihkanDraft();
    }

    setTimeout(function () {
        if (PRESERVE_DRAFT && draftTersimpan) {
            pulihkanDraft();
            const slide = parseInt(draftTersimpan.slide, 10);
            window.showSlide(!isNaN(slide) && slide >= 1 && slide <= totalSlide ? slide : 1);
        } else {
            window.showSlide(1);
        }
    }, 300);

    // Simpan draft ketika halaman ditinggalkan, kecuali form sedang dikirim.
    window.addEventListener('beforeunload', function () {
        if (!formSedangDikirim) simpanDraft();
    });
});
</script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
