<?php
// app/views/model_pakaian/index.php
// Variabel $models, $members, $pesan, dan $tipe diproses di ModelPakaianController::index()
$pageTitle = 'Data Model Pakaian';
$models    = $models ?? [];
$members   = $members ?? [];
$pesan     = $pesan ?? ($_GET['pesan'] ?? null);
$tipe      = $tipe ?? (($_GET['tipe'] ?? 'success') === 'danger' ? 'danger' : 'success');

// Ambil detail ukuran per model jika belum terlampir di tiap baris $models
$detailByModel = [];
if (isset($this) && isset($this->model) && method_exists($this->model, 'getDetailUkuranByModelId')) {
    foreach ($models as $mRow) {
        $mId = (int) ($mRow['id'] ?? 0);
        if ($mId > 0) {
            if (!empty($mRow['detail_ukuran']) && is_array($mRow['detail_ukuran'])) {
                $detailByModel[$mId] = $mRow['detail_ukuran'];
            } else {
                $detailByModel[$mId] = $this->model->getDetailUkuranByModelId($mId);
            }
        }
    }
}

$kategoriLabelMap = [
    'atasan'  => 'Atasan',
    'bawahan' => 'Bawahan',
    'terusan' => 'Terusan',
];

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.model-card {
    border: none;
    border-radius: 0.75rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    background-color: #ffffff;
    overflow: hidden;
}

.model-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #495057;
    background-color: #eef3f1 !important;
    white-space: nowrap;
}

.model-table td {
    font-size: 0.88rem;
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
                    <i class="fa-solid fa-shirt me-2" style="color: var(--primary-color, #2b5748);"></i>Data Model
                    Pakaian
                </h3>
                <p class="text-muted small mb-0">
                    Kelola katalog model pakaian, kategori, ukuran dasar, rincian ukuran multi-size, dan foto sampel.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?action=dashboard" class="btn btn-outline-secondary btn-sm px-3 py-2">
                    <i class="fa-solid fa-house me-1"></i> Dashboard
                </a>
                <?php if (($_SESSION['user']['role'] ?? '') !== 'Pemilik'): ?>
                <a href="index.php?action=model_pakaian_create" class="btn btn-custom btn-sm px-3 py-2">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Model
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Alert Pesan -->
    <?php if ($pesan !== null): ?>
    <div class="alert alert-<?= htmlspecialchars($tipe); ?> alert-dismissible fade show rounded-3 shadow-sm"
        role="alert">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <!-- Tabel Model Pakaian -->
    <div class="card model-card">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 model-table">
                <thead>
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th style="width: 8%;" class="text-center">Foto</th>
                        <th>Nama Model</th>
                        <th>Kategori</th>
                        <th>Member</th>
                        <th>Ukuran Dasar</th>
                        <th class="text-end">Harga Dasar</th>
                        <th>Catatan</th>
                        <th style="width: 12%;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($models) > 0): ?>
                    <?php $no = 1; foreach ($models as $row): ?>
                    <?php
                        $rowId      = (int) ($row['id'] ?? 0);
                        $fotoUrl    = !empty($row['foto_sampel']) ? htmlspecialchars($row['foto_sampel'], ENT_QUOTES) : '';
                        $katRaw     = strtolower((string) ($row['kategori'] ?? 'atasan'));
                        $katText    = $kategoriLabelMap[$katRaw] ?? ucfirst($katRaw);
                        $ukuranDas  = trim((string) ($row['ukuran_dasar'] ?? ''));
                        $jmlDetail  = (int) ($row['jumlah_detail_ukuran'] ?? 0);
                        $jmlSize    = (int) ($row['jumlah_ukuran'] ?? 0);
                        $detailRows = $detailByModel[$rowId] ?? [];
                        $detailJson = htmlspecialchars(json_encode($detailRows, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="text-center">
                            <?php if (!empty($row['foto_sampel'])): ?>
                            <img src="<?= $fotoUrl; ?>"
                                alt="<?= htmlspecialchars($row['nama_model'] ?? '', ENT_QUOTES); ?>"
                                class="rounded border" style="width: 48px; height: 48px; object-fit: cover;">
                            <?php else: ?>
                            <span class="badge bg-secondary">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_model'] ?? ''); ?></td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <?= htmlspecialchars($katText); ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['nama_member'] ?? '-'); ?></td>
                        <td>
                            <div><?= htmlspecialchars($ukuranDas !== '' ? $ukuranDas : '-'); ?></div>
                            <?php if ($jmlDetail > 0): ?>
                            <small class="text-muted">
                                <?= $jmlSize > 0 ? $jmlSize . ' size · ' : ''; ?><?= $jmlDetail; ?> baris ukuran
                            </small>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap fw-semibold">
                            Rp <?= number_format((float) ($row['harga_dasar'] ?? 0), 0, ',', '.'); ?>
                        </td>
                        <td><?= htmlspecialchars($row['catatan'] ?? '-'); ?></td>
                       
                        <td class="text-center text-nowrap">
                            <a href="index.php?action=model_pakaian_show&id=<?= $rowId; ?>"
                                class="btn btn-sm btn-outline-secondary" title="Lihat Detail">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                             <?php if (($_SESSION['user']['role'] ?? '') !== 'Pemilik'): ?>
                            <a href="index.php?action=model_pakaian_update&id=<?= $rowId; ?>"
                                class="btn btn-warning btn-sm" title="Update">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <a href="index.php?action=model_pakaian_delete&id=<?= $rowId; ?>"
                                class="btn btn-danger btn-sm" title="Hapus"
                                onclick="return confirm('Yakin ingin menghapus model pakaian ini?')">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                        
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Belum ada data model pakaian.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('modalEditModel');
    if (!modalEl) {
        console.error('Elemen modalEditModel tidak ditemukan.');
        return;
    }

    const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);

    function isiFormDariTombol(btn) {
        if (!btn) return;

        const elId = document.getElementById('edit_id');
        const elNama = document.getElementById('edit_nama_model');
        const elKategori = document.getElementById('edit_kategori');
        const elUkuranDasar = document.getElementById('edit_ukuran_dasar');
        const elMember = document.getElementById('edit_id_member');
        const elHarga = document.getElementById('edit_harga_dasar');
        const elCatatan = document.getElementById('edit_catatan');

        if (elId) elId.value = btn.getAttribute('data-id') || '';
        if (elNama) elNama.value = btn.getAttribute('data-nama') || '';
        if (elKategori) elKategori.value = btn.getAttribute('data-kategori') || 'atasan';
        if (elUkuranDasar) elUkuranDasar.value = btn.getAttribute('data-ukuran-dasar') || '';
        if (elMember) elMember.value = btn.getAttribute('data-member') || '';
        if (elHarga) elHarga.value = btn.getAttribute('data-harga') || '0.00';
        if (elCatatan) elCatatan.value = btn.getAttribute('data-catatan') || '';

        let parsedDetail = [];
        const rawDetail = btn.getAttribute('data-detail-ukuran');
        if (rawDetail) {
            try {
                const tmp = JSON.parse(rawDetail);
                if (Array.isArray(tmp)) {
                    parsedDetail = tmp;
                }
            } catch (err) {
                console.warn('Gagal parse data-detail-ukuran:', err);
                parsedDetail = [];
            }
        }

        if (typeof window.renderDetailUkuranEdit === 'function') {
            window.renderDetailUkuranEdit(parsedDetail);
        }

        const fileInput = document.getElementById('edit_foto_sampel');
        const previewImg = document.getElementById('edit_foto_preview');
        const noFotoText = document.getElementById('edit_no_foto');
        const hapusWrapper = document.getElementById('edit_hapus_foto_wrapper');
        const hapusCheckbox = document.getElementById('edit_hapus_foto');

        if (fileInput) fileInput.value = '';
        if (hapusCheckbox) hapusCheckbox.checked = false;

        const fotoUrl = btn.getAttribute('data-foto') || '';
        if (fotoUrl && previewImg && noFotoText && hapusWrapper) {
            previewImg.src = fotoUrl;
            previewImg.classList.remove('d-none');
            noFotoText.classList.add('d-none');
            hapusWrapper.classList.remove('d-none');
        } else if (previewImg && noFotoText && hapusWrapper) {
            previewImg.src = '';
            previewImg.classList.add('d-none');
            noFotoText.classList.remove('d-none');
            hapusWrapper.classList.add('d-none');
        }
    }

    document.querySelectorAll('.btn-edit-model').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            isiFormDariTombol(this);
            bsModal.show();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>