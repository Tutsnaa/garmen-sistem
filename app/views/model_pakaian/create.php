<?php
// app/views/model_pakaian/create.php
// Variabel yang diharapkan dari controller:
// $members (array), $flashError (?string)
$pageTitle  = 'Tambah Model Pakaian';
$members    = $members ?? [];
$flashError = $flashError ?? (isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger' ? (string) $_GET['pesan'] : null);

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.form-card {
    border: none;
    border-radius: 0.75rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    background-color: #ffffff;
    overflow: hidden;
}

.ukuran-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #495057;
    background-color: #eef3f1 !important;
    white-space: nowrap;
}

.ukuran-table td {
    vertical-align: middle;
}
</style>

<div class="container my-5">
    <!-- Header Halaman -->
    <div class="p-4 bg-white rounded-4 shadow-sm border-start border-4 mb-4"
        style="border-color: var(--primary-color, #2b5748) !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-shirt me-2" style="color: var(--primary-color, #2b5748);"></i>Tambah Model
                    Pakaian
                </h3>
                <p class="text-muted small mb-0">
                    Satu model pakaian dapat memiliki banyak ukuran (S, M, L, XL, dll.) beserta rincian ukurannya.
                </p>
            </div>
            <a href="index.php?action=model_pakaian" class="btn btn-outline-secondary btn-sm px-3 py-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>
    </div>

    <!-- Alert Error -->
    <?php if (!empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($flashError); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <!-- Form Tambah Model Pakaian -->
    <div class="card form-card">
        <form id="formTambahModel" action="index.php?action=model_pakaian_store" method="POST"
            enctype="multipart/form-data">
            <div class="card-body p-4 p-md-5">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="namaModel" class="form-label fw-semibold">
                            Nama Model <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="namaModel" name="nama_model" class="form-control" maxlength="100"
                            placeholder="Contoh: Kemeja Seragam atau Celana Chino" required>
                    </div>

                    <div class="col-md-3">
                        <label for="kategoriModel" class="form-label fw-semibold">
                            Kategori <span class="text-danger">*</span>
                        </label>
                        <select id="kategoriModel" name="kategori" class="form-select" required>
                            <option value="atasan" selected>Atasan (Baju/Kemeja)</option>
                            <option value="bawahan">Bawahan (Celana/Rok)</option>
                            <option value="terusan">Terusan (Gamis/Dress)</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="ukuranDasar" class="form-label fw-semibold">Ukuran Dasar</label>
                        <select id="ukuranDasar" name="ukuran_dasar" class="form-select">
                            <option value="">-- Pilih / Kosongkan --</option>
                            <option value="S">S</option>
                            <option value="M">M</option>
                            <option value="L">L</option>
                            <option value="XL">XL</option>
                            <option value="XXL">XXL</option>
                            <option value="Multi Size">Multi Size</option>
                            <option value="Custom">Custom</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="idMember" class="form-label fw-semibold">Member</label>
                        <select id="idMember" name="id_member" class="form-select">
                            <option value="">-- Pilih Member (Opsional) --</option>
                            <?php foreach ($members as $m): ?>
                            <option value="<?= (int) $m['id']; ?>">
                                <?= htmlspecialchars($m['nama_lengkap'] ?? ''); ?>
                                <?= !empty($m['nama_pic']) ? ' - ' . htmlspecialchars($m['nama_pic']) : ''; ?>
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
                            <input type="text" id="hargaDasarDisplay" class="form-control text-end fw-semibold"
                                inputmode="numeric" placeholder="0" value="0" required>
                        </div>
                        <input type="hidden" id="hargaDasar" name="harga_dasar" value="0">
                    </div>

                    <div class="col-md-4">
                        <label for="fotoSampel" class="form-label fw-semibold">Foto Sampel</label>
                        <input type="file" id="fotoSampel" name="foto_sampel" class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text">Format JPG, PNG, atau WEBP (maks. 3 MB).</div>
                    </div>

                    <div class="col-12">
                        <label for="catatan" class="form-label fw-semibold">Catatan</label>
                        <textarea id="catatan" name="catatan" class="form-control" rows="2"
                            placeholder="Catatan bahan, bordir, atau detail model..."></textarea>
                    </div>
                </div>

                <!-- Tabel Detail Ukuran Multi-Size -->
                <div class="pt-3 border-top">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold text-dark mb-1">
                                <i class="fa-solid fa-ruler me-1"
                                    style="color: var(--primary-color, #2b5748);"></i>Rincian
                                Ukuran per Size (S, M, L, XL, dll.)
                            </h6>
                            <p class="text-muted small mb-0">
                                Ketik label ukuran (misal: <strong>S</strong>, <strong>M</strong>, <strong>L</strong>,
                                <strong>XL</strong>), lalu klik <strong>Tambah Blok Ukuran</strong> untuk membuat baris
                                bagian sesuai kategori.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text" id="inputLabelUkuranBaru" class="form-control form-control-sm"
                                style="width: 135px;" placeholder="Size (S/M/L/XL)">
                            <button type="button" class="btn btn-custom btn-sm px-3 py-2" id="btnTambahBlokUkuran">
                                <i class="fa-solid fa-layer-group me-1"></i> Tambah Blok Ukuran
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2"
                                id="btnTambahUkuran">
                                <i class="fa-solid fa-plus me-1"></i> 1 Baris
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                            id="tabelDetailUkuran">
                            <thead>
                                <tr>
                                    <th style="width: 16%;">Ukuran</th>
                                    <th style="width: 32%;">Nama Bagian</th>
                                    <th style="width: 20%;">Ukuran (cm)</th>
                                    <th style="width: 22%;">Jenis Ukuran</th>
                                    <th style="width: 10%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyUkuran">
                                <tr id="rowKosongUkuran">
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        Belum ada rincian ukuran. Masukkan ukuran (misal <strong>S</strong>,
                                        <strong>M</strong>, <strong>L</strong>, <strong>XL</strong>) lalu klik
                                        <strong>Tambah Blok Ukuran</strong>.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <input type="hidden" name="detail_ukuran_json" id="detailUkuranJson" value="[]">
            </div>

            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-end gap-2">
                <a href="index.php?action=model_pakaian" class="btn btn-secondary btn-sm px-3 py-2">Batal</a>
                <button type="submit" class="btn btn-custom btn-sm px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Model Pakaian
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

    if (!form || !btnTambahBlok || !btnTambahSatu || !tbody) return;

    function formatRupiahInput(rawVal) {
        const digitsOnly = String(rawVal ?? '').replace(/\D/g, '');
        if (!digitsOnly) return '0';
        const num = parseInt(digitsOnly, 10);
        return num.toLocaleString('id-ID');
    }

    function sinkronkanHarga() {
        if (!hargaDisplay || !hargaHidden) return;
        const digitsOnly = String(hargaDisplay.value ?? '').replace(/\D/g, '');
        const numericVal = digitsOnly ? parseInt(digitsOnly, 10) : 0;
        hargaDisplay.value = formatRupiahInput(numericVal);
        hargaHidden.value = String(numericVal);
    }

    if (hargaDisplay) {
        sinkronkanHarga();
        hargaDisplay.addEventListener('input', sinkronkanHarga);
        hargaDisplay.addEventListener('blur', sinkronkanHarga);
    }

    const templateBagian = {
        atasan: ['Lingkar Dada', 'Lebar Bahu', 'Panjang Baju', 'Panjang Lengan'],
        bawahan: ['Lingkar Pinggang', 'Lingkar Pinggul', 'Lingkar Paha', 'Panjang Celana'],
        terusan: ['Lingkar Dada', 'Lebar Bahu', 'Lingkar Pinggang', 'Panjang Baju', 'Panjang Lengan']
    };

    function escapeAttr(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function cekBarisKosong() {
        const adaBaris = tbody.querySelectorAll('tr.row-ukuran').length > 0;
        if (rowKosong) {
            rowKosong.style.display = adaBaris ? 'none' : '';
        }
    }

    function tambahBarisUkuran(sizeLabel = 'M', namaBagian = '', ukuranCm = '', isCustom = 0) {
        if (rowKosong) {
            rowKosong.style.display = 'none';
        }

        const customVal = Number(isCustom) === 1 ? '1' : '0';
        const tr = document.createElement('tr');
        tr.className = 'row-ukuran';
        tr.innerHTML = `
            <td>
                <input type="text" name="detail_size_label[]"
                    class="form-control form-control-sm text-center fw-semibold input-size-label"
                    maxlength="20" placeholder="S / M / L / XL" value="${escapeAttr(sizeLabel)}" required>
            </td>
            <td>
                <input type="text" name="detail_nama_bagian[]"
                    class="form-control form-control-sm input-nama-bagian"
                    maxlength="50" placeholder="Contoh: Lingkar Dada" value="${escapeAttr(namaBagian)}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="detail_ukuran_cm[]"
                    class="form-control form-control-sm text-end input-ukuran-cm"
                    placeholder="0.00" value="${escapeAttr(ukuranCm)}" required>
            </td>
            <td>
                <select name="detail_is_custom[]" class="form-select form-select-sm select-is-custom">
                    <option value="0" ${customVal === '0' ? 'selected' : ''}>0 - Standar / Bawaan</option>
                    <option value="1" ${customVal === '1' ? 'selected' : ''}>1 - Diubah / Custom</option>
                </select>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-ukuran" title="Hapus baris">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        cekBarisKosong();
    }

    function sinkronkanDataUkuran() {
        const rows = tbody.querySelectorAll('tr.row-ukuran');
        const listDetail = [];

        rows.forEach(function(row) {
            const namaBagian = (row.querySelector('.input-nama-bagian')?.value || '').trim();
            if (!namaBagian) return;

            let sizeLabel = (row.querySelector('.input-size-label')?.value || '').trim();
            if (!sizeLabel) sizeLabel = 'All Size';

            const rawCm = (row.querySelector('.input-ukuran-cm')?.value || '').trim();
            const ukuranCm = rawCm !== '' && !Number.isNaN(parseFloat(rawCm)) ? parseFloat(rawCm) :
            0.00;
            const isCustom = row.querySelector('.select-is-custom')?.value === '1' ? 1 : 0;

            listDetail.push({
                size_label: sizeLabel,
                nama_bagian: namaBagian,
                ukuran_cm: ukuranCm,
                is_custom: isCustom
            });
        });

        detailUkuranJson.value = JSON.stringify(listDetail);
    }

    btnTambahBlok.addEventListener('click', function() {
        const kat = kategoriSelect?.value || 'atasan';
        const daftarBagian = templateBagian[kat] || templateBagian.atasan;
        let label = (inputLabelUkuran?.value || '').trim();

        if (!label) {
            const existingSizes = Array.from(tbody.querySelectorAll('.input-size-label'))
                .map(el => el.value.trim().toUpperCase());
            const urutan = ['S', 'M', 'L', 'XL', 'XXL'];
            label = urutan.find(s => !existingSizes.includes(s)) || 'M';
        }

        daftarBagian.forEach(function(bagian) {
            tambahBarisUkuran(label, bagian, '', 0);
        });

        if (inputLabelUkuran) {
            inputLabelUkuran.value = '';
            inputLabelUkuran.focus();
        }
    });

    btnTambahSatu.addEventListener('click', function() {
        const label = (inputLabelUkuran?.value || '').trim() || 'M';
        tambahBarisUkuran(label, '', '', 0);
    });

    tbody.addEventListener('click', function(e) {
        const btnHapus = e.target.closest('.btn-hapus-ukuran');
        if (!btnHapus) return;

        const tr = btnHapus.closest('tr.row-ukuran');
        if (tr) {
            tr.remove();
            cekBarisKosong();
        }
    });

    form.addEventListener('submit', function() {
        sinkronkanHarga();
        sinkronkanDataUkuran();
    });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>