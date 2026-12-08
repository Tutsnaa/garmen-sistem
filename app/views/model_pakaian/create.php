
<?php
// app/views/model_pakaian/create.php

$pageTitle = 'Tambah Model Pakaian';
$members = $members ?? [];
$flashError = $flashError ?? (
    isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger'
        ? (string) $_GET['pesan']
        : null
);

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.form-card {
    border: none;
    border-radius: .75rem;
    box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
    background-color: #fff;
    overflow: hidden;
}
.ukuran-table th {
    font-size: .78rem;
    text-transform: uppercase;
    letter-spacing: .03em;
    color: #495057;
    background-color: #eef3f1 !important;
    white-space: nowrap;
}
.ukuran-table td {
    vertical-align: middle;
}
.ukuran-table input,
.ukuran-table select {
    min-width: 100px;
}
</style>

<div class="container my-5">
    <div class="p-4 bg-white rounded-4 shadow-sm border-start border-4 mb-4"
        style="border-color:var(--primary-color,#2b5748)!important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-shirt me-2" style="color:var(--primary-color,#2b5748);"></i>
                    Tambah Model Pakaian
                </h3>
                <p class="text-muted small mb-0">
                    Satu model pakaian dapat memiliki banyak ukuran beserta rincian pengukurannya.
                </p>
            </div>
            <a href="index.php?action=model_pakaian" class="btn btn-outline-secondary btn-sm px-3 py-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>
    </div>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="card form-card">
        <form id="formTambahModel"
            action="index.php?action=model_pakaian_store"
            method="POST"
            enctype="multipart/form-data">

            <div class="card-body p-4 p-md-5">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="namaModel" class="form-label fw-semibold">
                            Nama Model <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                            id="namaModel"
                            name="nama_model"
                            class="form-control"
                            maxlength="100"
                            placeholder="Contoh: Kemeja Seragam atau Celana Chino"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label for="kategoriModel" class="form-label fw-semibold">
                            Kategori <span class="text-danger">*</span>
                        </label>
                        <select id="kategoriModel" name="kategori" class="form-select" required>
                            <option value="atasan" selected>Atasan (Baju/Kemeja)</option>
                            <option value="bawahan">Bawahan (Celana/Rok)</option>
                            <option value="terusan">Terusan (Gamis/Dress)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="idMember" class="form-label fw-semibold">Member</label>
                        <select id="idMember" name="id_member" class="form-select">
                            <option value="">-- Pilih Member (Opsional) --</option>
                            <?php foreach ($members as $m): ?>
                                <option value="<?= (int) $m['id']; ?>">
                                    <?= htmlspecialchars($m['nama_lengkap'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                    <?= !empty($m['nama_pic'])
                                        ? ' - ' . htmlspecialchars($m['nama_pic'], ENT_QUOTES, 'UTF-8')
                                        : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="hargaDasarDisplay" class="form-label fw-semibold">
                            Harga Dasar <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text fw-semibold">Rp</span>
                            <input type="text"
                                id="hargaDasarDisplay"
                                class="form-control text-end fw-semibold"
                                inputmode="numeric"
                                placeholder="0"
                                value="0"
                                required>
                        </div>
                        <input type="hidden" id="hargaDasar" name="harga_dasar" value="0">
                    </div>

                    <div class="col-md-4">
                        <label for="fotoSampel" class="form-label fw-semibold">Foto Sampel</label>
                        <input type="file"
                            id="fotoSampel"
                            name="foto_sampel"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text">Format JPG, PNG, atau WEBP (maks. 3 MB).</div>
                    </div>

                    <div class="col-12">
                        <label for="catatan" class="form-label fw-semibold">Catatan</label>
                        <textarea id="catatan"
                            name="catatan"
                            class="form-control"
                            rows="2"
                            placeholder="Catatan bahan, bordir, atau detail model..."></textarea>
                    </div>
                </div>

                <div class="pt-3 border-top">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold text-dark mb-1">
                                <i class="fa-solid fa-ruler me-1"
                                    style="color:var(--primary-color,#2b5748);"></i>
                                Rincian Ukuran per Size
                            </h6>
                            <p class="text-muted small mb-0">
                                Masukkan label ukuran seperti S, M, L, XL, kemudian tambahkan blok ukuran sesuai kategori.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text"
                                id="inputLabelUkuranBaru"
                                class="form-control form-control-sm"
                                style="width:135px;"
                                maxlength="20"
                                placeholder="Size (S/M/L/XL)">

                            <button type="button"
                                class="btn btn-custom btn-sm px-3 py-2"
                                id="btnTambahBlokUkuran">
                                <i class="fa-solid fa-layer-group me-1"></i>
                                Tambah Blok Ukuran
                            </button>

                            <button type="button"
                                class="btn btn-outline-secondary btn-sm px-3 py-2"
                                id="btnTambahUkuran">
                                <i class="fa-solid fa-plus me-1"></i>
                                1 Baris
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                            id="tabelDetailUkuran">
                            <thead>
                                <tr>
                                    <th style="width:16%;">Ukuran</th>
                                    <th style="width:32%;">Nama Bagian</th>
                                    <th style="width:20%;">Ukuran (cm)</th>
                                    <th style="width:22%;">Jenis Ukuran</th>
                                    <th style="width:10%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyUkuran">
                                <tr id="rowKosongUkuran">
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        Belum ada rincian ukuran. Masukkan label ukuran lalu klik
                                        <strong>Tambah Blok Ukuran</strong>.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <input type="hidden"
                    name="detail_ukuran_json"
                    id="detailUkuranJson"
                    value="[]">
            </div>

            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-end gap-2">
                <a href="index.php?action=model_pakaian"
                    class="btn btn-secondary btn-sm px-3 py-2">
                    Batal
                </a>
                <button type="submit" class="btn btn-custom btn-sm px-4 py-2" id="btnSimpanModel">
                    <i class="fa-solid fa-floppy-disk me-1"></i>
                    Simpan Model Pakaian
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formTambahModel');
    const hargaDisplay = document.getElementById('hargaDasarDisplay');
    const hargaHidden = document.getElementById('hargaDasar');
    const kategoriSelect = document.getElementById('kategoriModel');
    const inputLabelUkuran = document.getElementById('inputLabelUkuranBaru');
    const btnTambahBlok = document.getElementById('btnTambahBlokUkuran');
    const btnTambahSatu = document.getElementById('btnTambahUkuran');
    const tbody = document.getElementById('tbodyUkuran');
    const rowKosong = document.getElementById('rowKosongUkuran');
    const detailUkuranJson = document.getElementById('detailUkuranJson');
    const fotoSampel = document.getElementById('fotoSampel');

    if (!form || !tbody) return;

    const templateBagian = {
        atasan: [
            'Lingkar Dada',
            'Lebar Bahu',
            'Panjang Baju',
            'Panjang Lengan'
        ],
        bawahan: [
            'Lingkar Pinggang',
            'Lingkar Pinggul',
            'Lingkar Paha',
            'Panjang Celana'
        ],
        terusan: [
            'Lingkar Dada',
            'Lebar Bahu',
            'Lingkar Pinggang',
            'Panjang Baju',
            'Panjang Lengan'
        ]
    };

    function formatRupiahInput(value) {
        const digits = String(value ?? '').replace(/\D/g, '');
        if (!digits) return '0';
        return parseInt(digits, 10).toLocaleString('id-ID');
    }

    function sinkronkanHarga() {
        const digits = String(hargaDisplay.value ?? '').replace(/\D/g, '');
        const numericValue = digits ? parseInt(digits, 10) : 0;
        hargaDisplay.value = formatRupiahInput(numericValue);
        hargaHidden.value = String(numericValue);
    }

    hargaDisplay.addEventListener('input', sinkronkanHarga);
    hargaDisplay.addEventListener('blur', sinkronkanHarga);

    function escapeAttr(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function cekBarisKosong() {
        const adaBaris = tbody.querySelectorAll('tr.row-ukuran').length > 0;
        rowKosong.style.display = adaBaris ? 'none' : '';
    }

    function tambahBarisUkuran(sizeLabel = '', namaBagian = '', ukuranCm = '', isCustom = 0) {
        rowKosong.style.display = 'none';

        const customVal = Number(isCustom) === 1 ? '1' : '0';
        const tr = document.createElement('tr');
        tr.className = 'row-ukuran';

        tr.innerHTML = `
            <td>
                <input type="text"
                    name="detail_size_label[]"
                    class="form-control form-control-sm text-center fw-semibold input-size-label"
                    maxlength="20"
                    placeholder="S / M / L / XL"
                    value="${escapeAttr(sizeLabel)}"
                    required>
            </td>
            <td>
                <input type="text"
                    name="detail_nama_bagian[]"
                    class="form-control form-control-sm input-nama-bagian"
                    maxlength="50"
                    placeholder="Contoh: Lingkar Dada"
                    value="${escapeAttr(namaBagian)}"
                    required>
            </td>
            <td>
                <input type="number"
                    step="0.01"
                    min="0"
                    max="999.99"
                    name="detail_ukuran_cm[]"
                    class="form-control form-control-sm text-end input-ukuran-cm"
                    placeholder="0.00"
                    value="${escapeAttr(ukuranCm)}"
                    required>
            </td>
            <td>
                <select name="detail_is_custom[]"
                    class="form-select form-select-sm select-is-custom">
                    <option value="0" ${customVal === '0' ? 'selected' : ''}>
                        0 - Standar / Bawaan
                    </option>
                    <option value="1" ${customVal === '1' ? 'selected' : ''}>
                        1 - Diubah / Custom
                    </option>
                </select>
            </td>
            <td class="text-center">
                <button type="button"
                    class="btn btn-sm btn-outline-danger btn-hapus-ukuran"
                    title="Hapus baris">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        cekBarisKosong();
    }

    function ambilDataUkuran() {
        const rows = tbody.querySelectorAll('tr.row-ukuran');
        const listDetail = [];

        for (const row of rows) {
            const sizeLabel = (row.querySelector('.input-size-label')?.value || '').trim();
            const namaBagian = (row.querySelector('.input-nama-bagian')?.value || '').trim();
            const rawCm = (row.querySelector('.input-ukuran-cm')?.value || '').trim();
            const isCustom = row.querySelector('.select-is-custom')?.value === '1' ? 1 : 0;

            if (!sizeLabel || !namaBagian || rawCm === '') {
                throw new Error('Lengkapi ukuran, nama bagian, dan nilai cm pada semua baris.');
            }

            const ukuranCm = Number(rawCm);

            if (!Number.isFinite(ukuranCm) || ukuranCm < 0 || ukuranCm > 999.99) {
                throw new Error('Nilai ukuran harus antara 0 sampai 999.99 cm.');
            }

            listDetail.push({
                size_label: sizeLabel,
                nama_bagian: namaBagian,
                ukuran_cm: ukuranCm,
                is_custom: isCustom
            });
        }

        if (listDetail.length === 0) {
            throw new Error('Tambahkan minimal satu rincian ukuran model pakaian.');
        }

        return listDetail;
    }

    function sinkronkanDataUkuran() {
        const listDetail = ambilDataUkuran();
        detailUkuranJson.value = JSON.stringify(listDetail);
        return listDetail;
    }

    btnTambahBlok.addEventListener('click', function() {
        const kategori = kategoriSelect.value || 'atasan';
        const daftarBagian = templateBagian[kategori] || templateBagian.atasan;
        let label = (inputLabelUkuran.value || '').trim();

        if (!label) {
            const existingSizes = Array.from(tbody.querySelectorAll('.input-size-label'))
                .map(el => el.value.trim().toUpperCase());

            const urutan = ['S', 'M', 'L', 'XL', 'XXL'];
            label = urutan.find(size => !existingSizes.includes(size)) || '';

            if (!label) {
                alert('Masukkan label ukuran baru.');
                inputLabelUkuran.focus();
                return;
            }
        }

        const ukuranSudahAda = Array.from(tbody.querySelectorAll('.input-size-label'))
            .some(el => el.value.trim().toUpperCase() === label.toUpperCase());

        if (ukuranSudahAda) {
            alert('Label ukuran ' + label + ' sudah ditambahkan.');
            inputLabelUkuran.focus();
            return;
        }

        daftarBagian.forEach(function(bagian) {
            tambahBarisUkuran(label, bagian, '', 0);
        });

        inputLabelUkuran.value = '';
        inputLabelUkuran.focus();
    });

    btnTambahSatu.addEventListener('click', function() {
        const label = (inputLabelUkuran.value || '').trim();

        if (!label) {
            alert('Masukkan label ukuran terlebih dahulu.');
            inputLabelUkuran.focus();
            return;
        }

        tambahBarisUkuran(label, '', '', 0);
        inputLabelUkuran.value = '';
        inputLabelUkuran.focus();
    });

    tbody.addEventListener('click', function(event) {
        const btnHapus = event.target.closest('.btn-hapus-ukuran');
        if (!btnHapus) return;

        const tr = btnHapus.closest('tr.row-ukuran');
        if (tr) {
            tr.remove();
            cekBarisKosong();
        }
    });

    fotoSampel.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const maxSize = 3 * 1024 * 1024;

        if (!allowedTypes.includes(file.type)) {
            alert('Foto harus berformat JPG, PNG, atau WEBP.');
            this.value = '';
            return;
        }

        if (file.size > maxSize) {
            alert('Ukuran foto maksimal 3 MB.');
            this.value = '';
        }
    });

    form.addEventListener('submit', function(event) {
        sinkronkanHarga();

        try {
            const harga = Number(hargaHidden.value || 0);

            if (!Number.isFinite(harga) || harga <= 0) {
                throw new Error('Harga dasar harus lebih besar dari 0.');
            }

            sinkronkanDataUkuran();
        } catch (error) {
            event.preventDefault();
            alert(error.message);
        }
    });

    cekBarisKosong();
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
