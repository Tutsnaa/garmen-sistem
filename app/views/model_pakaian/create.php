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
        style="border-color: var(--primary-color) !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-shirt me-2" style="color: var(--primary-color);"></i>Tambah Model Pakaian
                </h3>
                <p class="text-muted small mb-0">
                    Lengkapi informasi model pakaian, harga dasar, serta rincian ukuran bila diperlukan.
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
                            placeholder="Contoh: Kemeja Kerja Lengan Panjang" required>
                    </div>

                    <div class="col-md-6">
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

                    <div class="col-md-6">
                        <label for="hargaDasar" class="form-label fw-semibold">
                            Harga Dasar <span class="text-danger">*</span>
                        </label>
                        <input type="number" id="hargaDasar" name="harga_dasar" class="form-control" step="0.01" min="0"
                            value="0.00" required>
                    </div>

                    <div class="col-md-6">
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

                <!-- Tabel Detail Ukuran (Awalnya Kosong) -->
                <div class="pt-3 border-top">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold text-dark mb-1">
                                <i class="fa-solid fa-ruler me-1" style="color: var(--primary-color);"></i>Detail Ukuran
                            </h6>
                            <p class="text-muted small mb-0">
                                Klik <strong>Tambah Ukuran</strong> untuk menambahkan ukuran dan rincian dimensinya.
                            </p>
                        </div>
                        <button type="button" class="btn btn-custom btn-sm px-3 py-2" id="btnTambahUkuran">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Ukuran
                        </button>
                    </div>

                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                            id="tabelDetailUkuran">
                            <thead>
                                <tr>
                                    <th style="width: 16%;">Ukuran</th>
                                    <th>Lebar Dada (cm)</th>
                                    <th>Panjang Baju (cm)</th>
                                    <th>Panjang Lengan (cm)</th>
                                    <th>Keterangan</th>
                                    <th style="width: 8%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyUkuran">
                                <tr id="rowKosongUkuran">
                                    <td colspan="6" class="text-center py-4 text-muted small">
                                        Belum ada baris ukuran. Klik <strong>Tambah Ukuran</strong> untuk mengisi.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Ringkasan daftar ukuran untuk kompatibilitas field `ukuran` -->
                <input type="hidden" name="ukuran" id="ukuranRingkas" value="">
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
    const btnTambah = document.getElementById('btnTambahUkuran');
    const tbody = document.getElementById('tbodyUkuran');
    const rowKosong = document.getElementById('rowKosongUkuran');
    const ukuranRingkas = document.getElementById('ukuranRingkas');
    const detailUkuranJson = document.getElementById('detailUkuranJson');

    if (!form || !btnTambah || !tbody) return;

    function cekBarisKosong() {
        const adaBarisInput = tbody.querySelectorAll('tr.row-ukuran').length > 0;
        if (rowKosong) {
            rowKosong.style.display = adaBarisInput ? 'none' : '';
        }
    }

    function tambahBarisUkuran() {
        cekBarisKosong();
        if (rowKosong) {
            rowKosong.style.display = 'none';
        }

        const tr = document.createElement('tr');
        tr.className = 'row-ukuran';
        tr.innerHTML = `
            <td>
                <input type="text" name="detail_ukuran_nama[]" class="form-control form-control-sm text-center fw-semibold input-nama-ukuran"
                    placeholder="S / M / L / XL" required>
            </td>
            <td>
                <input type="number" step="0.5" min="0" name="detail_lebar_dada[]" class="form-control form-control-sm text-end input-ld"
                    placeholder="0">
            </td>
            <td>
                <input type="number" step="0.5" min="0" name="detail_panjang_baju[]" class="form-control form-control-sm text-end input-pb"
                    placeholder="0">
            </td>
            <td>
                <input type="number" step="0.5" min="0" name="detail_panjang_lengan[]" class="form-control form-control-sm text-end input-pl"
                    placeholder="0">
            </td>
            <td>
                <input type="text" name="detail_keterangan_ukuran[]" class="form-control form-control-sm input-ket"
                    placeholder="Opsional...">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-ukuran" title="Hapus baris">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    }

    function sinkronkanDataUkuran() {
        const rows = tbody.querySelectorAll('tr.row-ukuran');
        const listNama = [];
        const listDetail = [];

        rows.forEach(function(row) {
            const nama = (row.querySelector('.input-nama-ukuran')?.value || '').trim();
            if (!nama) return;

            const ld = (row.querySelector('.input-ld')?.value || '').trim();
            const pb = (row.querySelector('.input-pb')?.value || '').trim();
            const pl = (row.querySelector('.input-pl')?.value || '').trim();
            const ket = (row.querySelector('.input-ket')?.value || '').trim();

            listNama.push(nama);
            listDetail.push({
                ukuran: nama,
                lebar_dada: ld !== '' ? parseFloat(ld) : null,
                panjang_baju: pb !== '' ? parseFloat(pb) : null,
                panjang_lengan: pl !== '' ? parseFloat(pl) : null,
                keterangan: ket
            });
        });

        ukuranRingkas.value = listNama.join(', ');
        detailUkuranJson.value = JSON.stringify(listDetail);
    }

    btnTambah.addEventListener('click', function() {
        tambahBarisUkuran();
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
        sinkronkanDataUkuran();
    });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>