<?php
// app/views/pemesanan/index.php
// Variabel yang diharapkan dari PemesananController::index():
// $pemesanans (array), $flashSuccess (?string), $flashError (?string)
$pageTitle  = 'Daftar Pemesanan';
$pemesanans = $pemesanans ?? [];

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.pemesanan-card {
    border: none;
    border-radius: 0.75rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    background-color: #ffffff;
    overflow: hidden;
}

.pemesanan-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #495057;
    background-color: #eef3f1 !important;
    white-space: nowrap;
}

.pemesanan-table td {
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
                    <i class="fa-solid fa-clipboard-list me-2" style="color: var(--primary-color);"></i>Daftar Pemesanan
                </h3>
                <p class="text-muted small mb-0">
                    Kelola data pesanan jahitan, pembayaran DP atau pelunasan, serta status pengerjaan.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?action=dashboard" class="btn btn-outline-secondary btn-sm px-3 py-2">
                    <i class="fa-solid fa-house me-1"></i> Dashboard
                </a>
                <?php if (($_SESSION['user']['role'] ?? '') !== 'Pemilik'): ?>
                <a href="index.php?action=pemesanan_create" class="btn btn-custom btn-sm px-3 py-2">
                    <i class="fa-solid fa-plus me-1"></i> Buat Pemesanan Baru
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Alert Flash Message -->
    <?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-check me-1"></i> <?= htmlspecialchars($flashSuccess); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($flashError); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <!-- Tabel Daftar Pemesanan -->
    <div class="card pemesanan-card">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 pemesanan-table">
                <thead>
                    <tr>
                        <th style="width: 4%;" class="text-center">#</th>
                        <th>Kode Pemesanan</th>
                        <th>Member</th>
                        <th>Tgl. Pesan</th>
                        <th>Deadline</th>
                        <th class="text-end">Total Item</th>
                        <th class="text-end">Total Harga</th>
                        <th class="text-end">Sudah Bayar</th>
                        <th class="text-end">Sisa Bayar</th>
                        <th>Pembayaran</th>
                        <th class="text-center">Status</th>
                        <th style="width: 8%;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pemesanans)): ?>
                    <tr>
                        <td colspan="12" class="text-center py-5 text-muted">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Belum ada data pemesanan. Klik <strong>Buat Pemesanan Baru</strong> untuk memulai.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($pemesanans as $index => $row): ?>
                    <?php
                            $totalHarga = (float) ($row['total_harga_keseluruhan'] ?? 0);
                            $sudahBayar = (float) ($row['total_sudah_bayar'] ?? 0);
                            $sisaBayar  = max(0, $totalHarga - $sudahBayar);
                            $status     = $row['status_pemesanan'] ?? 'Pending';

                            $badgeClass = match ($status) {
                                'Selesai'        => 'bg-success',
                                'Sedang Dijahit' => 'bg-primary',
                                default         => 'bg-warning text-dark',
                            };
                            ?>
                    <tr>
                        <td class="text-center"><?= $index + 1; ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['kode_pemesanan'] ?? ''); ?></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($row['nama_member'] ?? '-'); ?></div>
                            <?php if (!empty($row['nama_pic']) || !empty($row['no_telepon'])): ?>
                            <small class="text-muted">
                                <?= htmlspecialchars($row['nama_pic'] ?? ''); ?>
                                <?= (!empty($row['nama_pic']) && !empty($row['no_telepon'])) ? ' &bull; ' : ''; ?>
                                <?= htmlspecialchars($row['no_telepon'] ?? ''); ?>
                            </small>
                            <?php endif; ?>
                        </td>
                        <td><?= !empty($row['tanggal_pesan']) ? htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_pesan']))) : '-'; ?>
                        </td>
                        <td><?= !empty($row['tanggal_deadline']) ? htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_deadline']))) : '-'; ?>
                        </td>
                        <td class="text-end"><?= (int) ($row['total_jumlah_item'] ?? 0); ?></td>
                        <td class="text-end fw-semibold">Rp <?= number_format($totalHarga, 2, ',', '.'); ?></td>
                        <td class="text-end text-success">Rp <?= number_format($sudahBayar, 2, ',', '.'); ?></td>
                        <td class="text-end <?= $sisaBayar > 0 ? 'text-danger fw-semibold' : 'text-muted'; ?>">
                            Rp <?= number_format($sisaBayar, 2, ',', '.'); ?>
                        </td>
                        <td><?= htmlspecialchars($row['jenis_pembayaran'] ?? '-'); ?></td>
                        <td class="text-center">
                            <span class="badge <?= $badgeClass; ?>"><?= htmlspecialchars($status); ?></span>
                        </td>
                        <td class="text-center">
                            <a href="index.php?action=pemesanan_show&id=<?= (int) $row['id']; ?>"
                                class="btn btn-sm btn-outline-secondary" title="Detail &amp; Pembayaran">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>