
<?php
// app/views/model_pakaian/show.php

$pageTitle = 'Detail Model Pakaian';

$modelData = $modelData ?? [];

function showEsc($value): string
{
    return htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

$fotoSampel = trim((string) ($modelData['foto_sampel'] ?? ''));
$namaModel = $modelData['nama_model'] ?? '-';
$kategori = $modelData['kategori'] ?? '-';
$hargaDasar = (float) ($modelData['harga_dasar'] ?? 0);
$catatan = trim((string) ($modelData['catatan'] ?? ''));

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.detail-card {
    border: 0;
    border-radius: 14px;
    box-shadow: 0 2px 12px rgba(0,0,0,.06);
}
.detail-label {
    color: #6c757d;
    font-size: .85rem;
    margin-bottom: 5px;
}
.detail-value {
    font-weight: 600;
    color: #212529;
}
.foto-model {
    width: 100%;
    max-height: 420px;
    object-fit: contain;
    border-radius: 12px;
    background: #f8f9fa;
}
.ukuran-table th {
    background: #eef3f1;
    color: #495057;
    font-size: .8rem;
    white-space: nowrap;
}
.ukuran-table td {
    vertical-align: middle;
}
</style>

<div class="container my-5">
    <!-- HEADER -->
    <div class="p-4 bg-white rounded-4 shadow-sm border-start border-4 mb-4"
        style="border-color:var(--primary-color,#2b5748)!important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-shirt me-2"
                        style="color:var(--primary-color,#2b5748);"></i>
                    Detail Model Pakaian
                </h3>
                <p class="text-muted small mb-0">
                    Informasi lengkap model pakaian dan rincian ukurannya.
                </p>
            </div>
            <div class="d-flex gap-2">
                 <?php if (($_SESSION['user']['role'] ?? '') !== 'Pemilik'): ?>
                <a href="index.php?action=model_pakaian_update&id=<?= (int) $modelData['id']; ?>"
                    class="btn btn-warning btn-sm px-3 py-2">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Ubah
                </a>
                <?php endif; ?>
                <a href="index.php?action=model_pakaian"
                    class="btn btn-outline-secondary btn-sm px-3 py-2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    <!-- INFORMASI MODEL -->
    <div class="card detail-card mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Informasi Model</h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <!-- FOTO -->
                <div class="col-lg-5">
                    <?php if ($fotoSampel !== ''): ?>
                        <img src="<?= showEsc($fotoSampel); ?>"
                            alt="Foto <?= showEsc($namaModel); ?>"
                            class="foto-model">
                    <?php else: ?>
                        <div class="bg-light rounded-3 d-flex flex-column justify-content-center align-items-center text-muted"
                            style="height:300px;">
                            <i class="fa-solid fa-image fa-3x mb-3"></i>
                            <span>Foto sampel belum tersedia</span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- DATA -->
                <div class="col-lg-7">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="detail-label">Nama Model</div>
                            <div class="detail-value"><?= showEsc($namaModel); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Kategori</div>
                            <div class="detail-value">
                                <?= showEsc(ucwords($kategori)); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Member</div>
                            <div class="detail-value">
                                <?= showEsc($modelData['nama_member'] ?? '-'); ?>
                            </div>
                            <?php if (!empty($modelData['nama_pic'])): ?>
                                <small class="text-muted">
                                    PIC: <?= showEsc($modelData['nama_pic']); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-label">Harga Dasar</div>
                            <div class="detail-value text-success fs-5">
                                Rp <?= number_format($hargaDasar, 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="detail-label">Catatan</div>
                            <div class="detail-value fw-normal">
                                <?= $catatan !== '' ? nl2br(showEsc($catatan)) : '<span class="text-muted">Tidak ada catatan.</span>'; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RINCIAN UKURAN -->
<div class="card detail-card">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">
            <i class="fa-solid fa-ruler-combined me-2"></i>
            Rincian Ukuran
        </h5>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($detailUkuran)): ?>
            <div class="table-responsive">
                <table class="table table-bordered ukuran-table mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" width="60">No.</th>
                            <th>Ukuran</th>
                            <th>Bagian Pengukuran</th>
                            <th class="text-center">Ukuran (cm)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detailUkuran as $i => $detail): ?>
                            <tr>
                                <td class="text-center">
                                    <?= $i + 1; ?>
                                </td>
                                <td>
                                    <?= showEsc($detail['size_label'] ?? 'All Size'); ?>
                                </td>
                                <td>
                                    <?= showEsc($detail['nama_bagian'] ?? '-'); ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format((float) ($detail['ukuran_cm'] ?? 0), 2, ',', '.'); ?> cm
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-5">
                <i class="fa-solid fa-ruler fa-2x mb-3"></i>
                <p class="mb-0">Rincian ukuran belum tersedia.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
