<?php
// app/views/model_pakaian/update.php
// Variabel yang diharapkan dari controller:
// $modelData (array), $members (array), $flashError (?string)
$pageTitle    = 'Update Model Pakaian';
$modelData    = $modelData ?? [];
$members      = $members ?? [];
$detailUkuran = $modelData['detail_ukuran'] ?? [];
$flashError   = $flashError ?? (isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger' ? (string) $_GET['pesan'] : null);

$idVal          = (int) ($modelData['id'] ?? 0);
$namaModelVal   = (string) ($modelData['nama_model'] ?? '');
$kategoriVal    = strtolower((string) ($modelData['kategori'] ?? 'atasan'));
$ukuranDasarVal = (string) ($modelData['ukuran_dasar'] ?? '');
$idMemberVal    = (string) ($modelData['id_member'] ?? '');
$hargaRawVal    = (int) round((float) ($modelData['harga_dasar'] ?? 0));
$hargaDisplay   = number_format($hargaRawVal, 0, ',', '.');
$catatanVal     = (string) ($modelData['catatan'] ?? '');
$fotoSampelVal  = (string) ($modelData['foto_sampel'] ?? '');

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
                    <i class="fa-solid fa-pen-to-square me-2" style="color: var(--primary-color, #2b5748);"></i>Update
                    Model Pakaian
                </h3>
                <p class="text-muted small mb-0">
                    Perbarui informasi model, kategori, ukuran dasar, serta rincian ukuran per size (S, M, L, XL, dll.).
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

    <!-- Form Update Model Pakaian -->
    <div class="card form-card">
        <form id="formUpdateModel" action="index.php?action=model_pakaian_update" method="POST"
            enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $idVal; ?>">
            <input type="hidden" name="detail_ukuran_json" id="updateDetailUkuranJson" value="[]">

            <div class="card-body p-4 p-md-5">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="updateNamaModel" class="form-label fw-semibold">
                            Nama Model <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="updateNamaModel" name="nama_model" class="form-control" maxlength="100"
                            placeholder="Contoh: Kemeja Seragam atau Celana Chino"
                            value="<?= htmlspecialchars($namaModelVal); ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label for="updateKategori" class="form-label fw-semibold">
                            Kategori <span class="text-danger">*</span>
                        </label>
                        <select id="updateKategori" name="kategori" class="form-select" required>
                            <option value="atasan" <?= $kategoriVal === 'atasan' ? 'selected' : ''; ?>>Atasan
                                (Baju/Kemeja)</option>
                            <option value="bawahan" <?= $kategoriVal === 'bawahan' ? 'selected' : ''; ?>>Bawahan
                                (Celana/Rok)</option>
                            <option value="terusan" <?= $kategoriVal === 'terusan' ? 'selected' : ''; ?>>Terusan
                                (Gamis/Dress)</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="updateUkuranDasar" class="form-label fw-semibold">Ukuran Dasar</label>
                        <select id="updateUkuranDasar" name="ukuran_dasar" class="form-select">
                            <?php
                            $opsiUkuran = ['', 'S', 'M', 'L', 'XL', 'XXL', 'Multi Size', 'Custom'];
                            foreach ($opsiUkuran as $opt):
                                $labelOpt = $opt === '' ? '-- Pilih / Kosongkan --' : $opt;
                            ?>
                            <option value="<?= htmlspecialchars($opt); ?>"
                                <?= $ukuranDasarVal === $opt ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($labelOpt); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="updateIdMember" class="form-label fw-semibold">Member</label>
                        <select id="updateIdMember" name="id_member" class="form-select">
                            <option value="">-- Pilih Member (Opsional) --</option>
                            <?php foreach ($members as $m): ?>
                            <?php $mId = (string) ($m['id'] ?? ''); ?>
                            <option value="<?= (int) ($m['id'] ?? 0); ?>"
                                <?= $idMemberVal === $mId ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($m['nama_lengkap'] ?? ''); ?>
                                <?= !empty($m['nama_pic']) ? ' - ' . htmlspecialchars($m['nama_pic']) : ''; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="updateHargaDasarDisplay" class="form-label fw-semibold">
                            Harga Dasar <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text fw-semibold">Rp</span>
                            <input type="text" id="updateHargaDasarDisplay" class="form-control text-end fw-semibold"
                                inputmode="numeric" placeholder="0"
                                value="<?= htmlspecialchars($hargaDisplay, ENT_QUOTES); ?>" required>
                        </div>
                        <input type="hidden" id="updateHargaDasar" name="harga_dasar" value="<?= $hargaRawVal; ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="updateFotoSampel" class="form-label fw-semibold">Foto Sampel</label>
                        <input type="file" id="updateFotoSampel" name="foto_sampel" class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text">Format JPG, PNG, atau WEBP (maks. 3 MB).</div>

                        <?php if ($fotoSampelVal !== ''): ?>
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <img src="<?= htmlspecialchars($fotoSampelVal, ENT_QUOTES); ?>" alt="Foto Sampel"
                                class="rounded border" style="width: 48px; height: 48px; object-fit: cover;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" id="updateHapusFoto"
                                    name="hapus_foto">
                                <label class="form-check-label small text-danger" for="updateHapusFoto">
                                    Hapus foto sampel saat ini
                                </label>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label for="updateCatatan" class="form-label fw-semibold">Catatan</label>
                        <textarea id="updateCatatan" name="catatan" class="form-control" rows="2"
                            placeholder="Catatan bahan, bordir, atau detail model..."><?= htmlspecialchars($catatanVal); ?></textarea>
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
                                Ubah, tambah, atau hapus baris bagian ukuran untuk model pakaian ini.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text" id="inputUpdateLabelUkuran" class="form-control form-control-sm"
                                style="width: 135px;" placeholder="Size (S/M/L/XL)">
                            <button type="button" class="btn btn-custom btn-sm px-3 py-2" id="btnUpdateTambahBlok">
                                <i class="fa-solid fa-layer-group me-1"></i> Tambah Blok Ukuran
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2"
                                id="btnUpdateTambahUkuran">
                                <i class="fa-solid fa-plus me-1"></i> 1 Baris
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                            id="tabelUpdateDetailUkuran">
                            <thead>
                                <tr>
                                    <th style="width: 16%;">Ukuran</th>
                                    <th style="width: 32%;">Nama Bagian</th>
                                    <th style="width: 20%;">Ukuran (cm)</th>
                                    <th style="width: 22%;">Jenis Ukuran</th>
                                    <th style="width: 10%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="updateTbodyUkuran">
                                <tr id="updateRowKosongUkuran"
                                    style="<?= !empty($detailUkuran) ? 'display:none;' : ''; ?>">
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        Belum ada rincian ukuran. Klik <strong>Tambah Blok Ukuran</strong> atau
                                        <strong>1
                                            Baris</strong> untuk mengisi.
                                    </td>
                                </tr>
                                <?php foreach ($detailUkuran as $item): ?>
                                <?php
                                    $itemSize   = (string) ($item['size_label'] ?? 'All Size');
                                    $itemBagian = (string) ($item['nama_bagian'] ?? '');
                                    $itemCm     = number_format((float) ($item['ukuran_cm'] ?? 0), 2, '.', '');
                                    $itemCustom = !empty($item['is_custom']) ? 1 : 0;
                                ?>
                                <tr class="row-ukuran-update">
                                    <td>
                                        <input type="text" name="detail_size_label[]"
                                            class="form-control form-control-sm text-center fw-semibold input-update-size"
                                            maxlength="20" placeholder="S / M / L / XL"
                                            value="<?= htmlspecialchars($itemSize, ENT_QUOTES); ?>" required>
                                    </td>
                                    <td>
                                        <input type="text" name="detail_nama_bagian[]"
                                            class="form-control form-control-sm input-update-bagian" maxlength="50"
                                            placeholder="Contoh: Lingkar Dada"
                                            value="<?= htmlspecialchars($itemBagian, ENT_QUOTES); ?>" required>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="detail_ukuran_cm[]"
                                            class="form-control form-control-sm text-end input-update-cm"
                                            placeholder="0.00" value="<?= htmlspecialchars($itemCm, ENT_QUOTES); ?>"
                                            required>
                                    </td>
                                    <td>
                                        <select name="detail_is_custom[]"
                                            class="form-select form-select-sm select-update-custom">
                                            <option value="0" <?= $itemCustom === 0 ? 'selected' : ''; ?>>0 - Standar /
                                                Bawaan</option>
                                            <option value="1" <?= $itemCustom === 1 ? 'selected' : ''; ?>>1 - Diubah /
                                                Custom</option>
                                        </select>
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-hapus-ukuran-update"
                                            title="Hapus baris">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-end gap-2">
                <a href="index.php?action=model_pakaian" class="btn btn-secondary btn-sm px-3 py-2">Batal</a>
                <button type="submit" class="btn btn-custom btn-sm px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const formUpdate = document.getElementById('formUpdateModel');
    const hargaDisplay = document.getElementById('updateHargaDasarDisplay');
    const hargaHidden = document.getElementById('updateHargaDasar');
    const updateKategori = document.getElementById('updateKategori');
    const inputUpdateLabel = document.getElementById('inputUpdateLabelUkuran');
    const btnUpdateTambahBlok = document.getElementById('btnUpdateTambahBlok');
    const btnUpdateTambah = document.getElementById('btnUpdateTambahUkuran');
    const updateTbody = document.getElementById('updateTbodyUkuran');
    const updateRowKosong = document.getElementById('updateRowKosongUkuran');
    const updateDetailJson = document.getElementById('updateDetailUkuranJson');

    if (!formUpdate || !btnUpdateTambah || !updateTbody) return;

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

    function cekBarisKosongUpdate() {
        const adaBaris = updateTbody.querySelectorAll('tr.row-ukuran-update').length > 0;
        if (updateRowKosong) {
            updateRowKosong.style.display = adaBaris ? 'none' : '';
        }
    }

    function tambahBarisUpdate(sizeLabel = 'M', namaBagian = '', ukuranCm = '', isCustom = 0) {
        if (updateRowKosong) {
            updateRowKosong.style.display = 'none';
        }

        const customVal = Number(isCustom) === 1 ? '1' : '0';
        const tr = document.createElement('tr');
        tr.className = 'row-ukuran-update';
        tr.innerHTML = `
            <td>
                <input type="text" name="detail_size_label[]"
                    class="form-control form-control-sm text-center fw-semibold input-update-size"
                    maxlength="20" placeholder="S / M / L / XL" value="${escapeAttr(sizeLabel)}" required>
            </td>
            <td>
                <input type="text" name="detail_nama_bagian[]"
                    class="form-control form-control-sm input-update-bagian"
                    maxlength="50" placeholder="Contoh: Lingkar Dada" value="${escapeAttr(namaBagian)}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="detail_ukuran_cm[]"
                    class="form-control form-control-sm text-end input-update-cm"
                    placeholder="0.00" value="${escapeAttr(ukuranCm)}" required>
            </td>
            <td>
                <select name="detail_is_custom[]" class="form-select form-select-sm select-update-custom">
                    <option value="0" ${customVal === '0' ? 'selected' : ''}>0 - Standar / Bawaan</option>
                    <option value="1" ${customVal === '1' ? 'selected' : ''}>1 - Diubah / Custom</option>
                </select>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-ukuran-update"
                    title="Hapus baris">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        updateTbody.appendChild(tr);
        cekBarisKosongUpdate();
    }

    function sinkronkanDetailUpdate() {
        const rows = updateTbody.querySelectorAll('tr.row-ukuran-update');
        const listDetail = [];

        rows.forEach(function(row) {
            const namaBagian = (row.querySelector('.input-update-bagian')?.value || '').trim();
            if (!namaBagian) return;

            let sizeLabel = (row.querySelector('.input-update-size')?.value || '').trim();
            if (!sizeLabel) sizeLabel = 'All Size';

            const rawCm = (row.querySelector('.input-update-cm')?.value || '').trim();
            const ukuranCm = rawCm !== '' && !Number.isNaN(parseFloat(rawCm)) ? parseFloat(rawCm) :
            0.00;
            const isCustom = row.querySelector('.select-update-custom')?.value === '1' ? 1 : 0;

            listDetail.push({
                size_label: sizeLabel,
                nama_bagian: namaBagian,
                ukuran_cm: ukuranCm,
                is_custom: isCustom
            });
        });

        if (updateDetailJson) {
            updateDetailJson.value = JSON.stringify(listDetail);
        }
    }

    if (btnUpdateTambahBlok) {
        btnUpdateTambahBlok.addEventListener('click', function() {
            const kat = updateKategori?.value || 'atasan';
            const daftarBagian = templateBagian[kat] || templateBagian.atasan;
            let label = (inputUpdateLabel?.value || '').trim();

            if (!label) {
                const existingSizes = Array.from(updateTbody.querySelectorAll('.input-update-size'))
                    .map(el => el.value.trim().toUpperCase());
                const urutan = ['S', 'M', 'L', 'XL', 'XXL'];
                label = urutan.find(s => !existingSizes.includes(s)) || 'M';
            }

            daftarBagian.forEach(function(bagian) {
                tambahBarisUpdate(label, bagian, '', 0);
            });

            if (inputUpdateLabel) {
                inputUpdateLabel.value = '';
                inputUpdateLabel.focus();
            }
        });
    }

    btnUpdateTambah.addEventListener('click', function() {
        const label = (inputUpdateLabel?.value || '').trim() || 'M';
        tambahBarisUpdate(label, '', '', 0);
    });

    updateTbody.addEventListener('click', function(e) {
        const btnHapus = e.target.closest('.btn-hapus-ukuran-update');
        if (!btnHapus) return;

        const tr = btnHapus.closest('tr.row-ukuran-update');
        if (tr) {
            tr.remove();
            cekBarisKosongUpdate();
        }
    });

    formUpdate.addEventListener('submit', function() {
        sinkronkanHarga();
        sinkronkanDetailUpdate();
    });

    sinkronkanDetailUpdate();
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>