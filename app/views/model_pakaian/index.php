<?php
// app/views/model_pakaian/index.php
// Variabel $models, $members, $pesan, dan $tipe diproses di ModelPakaianController::index()
$pageTitle = 'Data Model Pakaian';
$models    = $models ?? [];
$members   = $members ?? [];
$pesan     = $pesan ?? ($_GET['pesan'] ?? null);
$tipe      = $tipe ?? (($_GET['tipe'] ?? 'success') === 'danger' ? 'danger' : 'success');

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
        style="border-color: var(--primary-color) !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-shirt me-2" style="color: var(--primary-color);"></i>Data Model Pakaian
                </h3>
                <p class="text-muted small mb-0">
                    Kelola katalog model pakaian, ukuran, harga dasar, dan foto sampel.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?action=dashboard" class="btn btn-outline-secondary btn-sm px-3 py-2">
                    <i class="fa-solid fa-house me-1"></i> Dashboard
                </a>
                <a href="index.php?action=model_pakaian_create" class="btn btn-custom btn-sm px-3 py-2">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Model
                </a>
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
                        <th>Member</th>
                        <th>Ukuran</th>
                        <th class="text-end">Harga Dasar</th>
                        <th>Catatan</th>
                        <th style="width: 12%;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($models) > 0): ?>
                    <?php $no = 1; foreach ($models as $row): ?>
                    <?php $fotoUrl = !empty($row['foto_sampel']) ? htmlspecialchars($row['foto_sampel'], ENT_QUOTES) : ''; ?>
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
                        <td><?= htmlspecialchars($row['nama_member'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['ukuran'] ?? '-'); ?></td>
                        <td class="text-end text-nowrap fw-semibold">
                            Rp <?= number_format((float) ($row['harga_dasar'] ?? 0), 0, ',', '.'); ?>
                        </td>
                        <td><?= htmlspecialchars($row['catatan'] ?? '-'); ?></td>
                        <td class="text-center text-nowrap">
                            <a href="index.php?action=model_pakaian_edit&id=<?= (int) $row['id']; ?>"
                                class="btn btn-warning btn-sm" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <a href="index.php?action=model_pakaian_delete&id=<?= (int) $row['id']; ?>"
                                class="btn btn-danger btn-sm" title="Hapus"
                                onclick="return confirm('Yakin ingin menghapus model pakaian ini?')">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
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

<?php require_once __DIR__ . '/../layout/footer.php'; ?>