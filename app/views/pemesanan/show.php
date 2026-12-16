<?php
// app/views/pemesanan/show.php

$pemesanan   = $pemesanan ?? [];
$details     = $details ?? [];
$pembayarans = $pembayarans ?? [];

$totalHarga  = (float)($pemesanan['total_harga_keseluruhan'] ?? 0);
$sudahBayar  = (float)($sudahBayar ?? 0);
$sisaBayar   = (float)($sisaBayar ?? max(0, $totalHarga - $sudahBayar));

$status      = $pemesanan['status_pemesanan'] ?? 'Pending';
$kodePesanan = $pemesanan['kode_pemesanan'] ?? '';
$idPemesanan = (int)($pemesanan['id'] ?? 0);

$pageTitle = 'Detail Pemesanan' . ($kodePesanan !== '' ? ' ' . $kodePesanan : '');

$badgeClass = match ($status) {
    'Selesai'        => 'bg-success',
    'Sedang Dijahit' => 'bg-primary',
    'Dibatalkan'     => 'bg-danger',
    default          => 'bg-warning text-dark',
};

function showMetodePembayaran($metode): string
{
    return match (strtolower((string)$metode)) {
        'qris'     => 'QRIS',
        'transfer' => 'Transfer',
        'cash'     => 'Cash / Tunai',
        default    => '-',
    };
}

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.detail-card {
    border: none;
    border-radius: .75rem;
    box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075);
    background: #fff;
    overflow: hidden;
}

.custom-table th {
    font-size: .78rem;
    text-transform: uppercase;
    letter-spacing: .03em;
    color: #495057;
    background: #eef3f1 !important;
    white-space: nowrap;
}

.custom-table td {
    font-size: .88rem;
    vertical-align: middle;
}
</style>

<div class="container my-5">

    <!-- HEADER HALAMAN -->
    <div class="p-4 bg-white rounded-4 shadow-sm border-start border-4 mb-4"
        style="border-color:var(--primary-color)!important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-file-lines me-2" style="color:var(--primary-color);"></i>
                    Detail Pemesanan
                    <?php if ($kodePesanan !== ''): ?>
                    <span class="text-muted fw-semibold"><?= htmlspecialchars($kodePesanan); ?></span>
                    <?php endif; ?>
                </h3>
                <p class="text-muted small mb-0">
                    Informasi pesanan, rincian item jahitan, status pengerjaan, dan riwayat pembayaran.
                </p>
            </div>
            <a href="index.php?action=pemesanan_index" class="btn btn-outline-secondary btn-sm px-3 py-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>
    </div>

    <!-- PESAN SUKSES / ERROR -->
    <?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-check me-1"></i>
        <?= htmlspecialchars($flashSuccess); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        <?= htmlspecialchars($flashError); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- INFORMASI PESANAN DAN RINGKASAN TAGIHAN -->
    <div class="row g-4 mb-4">

        <!-- INFORMASI PESANAN -->
        <div class="col-lg-6">
            <div class="card detail-card h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark">Informasi Pesanan &amp; Member</span>
                    <span class="badge <?= $badgeClass; ?>"><?= htmlspecialchars($status); ?></span>
                </div>

                <div class="card-body">
                    <table class="table table-sm table-borderless mb-3">
                        <tr>
                            <td class="text-muted" style="width:35%;">Member</td>
                            <td class="fw-semibold"><?= htmlspecialchars($pemesanan['nama_member'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">PIC / No. Telepon</td>
                            <td>
                                <?= htmlspecialchars($pemesanan['nama_pic'] ?? '-'); ?>
                                <?= !empty($pemesanan['no_telepon']) ? ' &bull; ' . htmlspecialchars($pemesanan['no_telepon']) : ''; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal Pesan</td>
                            <td>
                                <?= !empty($pemesanan['tanggal_pesan'])
                                    ? date('d/m/Y', strtotime($pemesanan['tanggal_pesan']))
                                    : '-'; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal Deadline</td>
                            <td>
                                <?= !empty($pemesanan['tanggal_deadline'])
                                    ? date('d/m/Y', strtotime($pemesanan['tanggal_deadline']))
                                    : '-'; ?>
                            </td>
                        </tr>
                    </table>

                    <!-- UPDATE STATUS -->
                    <form action="index.php?action=pemesanan_update_status" method="POST"
                        class="d-flex flex-wrap gap-2 align-items-center pt-3 border-top">
                        <input type="hidden" name="id_pemesanan" value="<?= $idPemesanan; ?>">

                        <select name="status_pemesanan" class="form-select form-select-sm" style="max-width:220px;">
                            <?php foreach (['Pending', 'Sedang Diproses', 'Sedang Dijahit', 'Selesai', 'Dibatalkan'] as $st): ?>
                            <option value="<?= htmlspecialchars($st); ?>" <?= $status === $st ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($st); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="btn btn-custom btn-sm px-3">
                            <i class="fa-solid fa-rotate me-1"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- RINGKASAN TAGIHAN -->
        <div class="col-lg-6">
            <div class="card detail-card h-100">
                <div class="card-header bg-white py-3">
                    <span class="fw-bold text-dark">Ringkasan Tagihan &amp; Pembayaran</span>
                </div>

                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="row g-3 text-center">
                        <div class="col-4">
                            <div class="p-3 rounded-3" style="background:var(--primary-soft);">
                                <div class="small text-muted">Total Tagihan</div>
                                <div class="fw-bold mt-1">
                                    Rp <?= number_format($totalHarga, 0, ',', '.'); ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-4">
                            <div class="p-3 rounded-3" style="background:var(--primary-soft);">
                                <div class="small text-muted">Sudah Dibayar</div>
                                <div class="fw-bold text-success mt-1">
                                    Rp <?= number_format($sudahBayar, 0, ',', '.'); ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-4">
                            <div class="p-3 rounded-3" style="background:var(--primary-soft);">
                                <div class="small text-muted">Sisa Bayar</div>
                                <div class="fw-bold <?= $sisaBayar > 0 ? 'text-danger' : 'text-success'; ?> mt-1">
                                    Rp <?= number_format($sisaBayar, 0, ',', '.'); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small text-muted">
                            Total Item:
                            <strong><?= (int)($pemesanan['total_jumlah_item'] ?? 0); ?> pcs</strong>
                        </span>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="index.php?action=pemesanan_invoice&id=<?= $idPemesanan; ?>" target="_blank"
                                class="btn btn-sm btn-outline-success px-3">
                                <i class="fa-solid fa-file-invoice me-1"></i> Cetak Invoice
                            </a>

                            <?php if ($sisaBayar > 0): ?>
                            <button type="button" class="btn btn-sm btn-custom px-3" data-bs-toggle="modal"
                                data-bs-target="#modalBayar">
                                <i class="fa-solid fa-money-bill-wave me-1"></i> Bayar Pelunasan
                            </button>
                            <?php else: ?>
                            <span class="badge bg-success d-flex align-items-center">
                                <i class="fa-solid fa-check me-1"></i> Lunas
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- DETAIL ITEM PEMESANAN -->
    <div class="card detail-card mb-4">
        <div class="card-header bg-white py-3">
            <span class="fw-bold text-dark">Detail Item Pemesanan</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0 custom-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:5%;">#</th>
                            <th>Model Pakaian</th>
                            <th>Ukuran</th>
                            <th>Detail Ukuran</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Subtotal</th>
                            <th>Catatan Item</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($details)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Tidak ada detail item.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($details as $idx => $d): ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1; ?></td>
                            <td>
                                <div class="fw-semibold">
                                    <?= htmlspecialchars($d['nama_model'] ?? '-'); ?>
                                </div>
                                <small class="text-muted">
                                    <?= htmlspecialchars(ucfirst($d['kategori'] ?? '-')); ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-primary">
                                    <?= htmlspecialchars($d['ukuran'] ?? '-'); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($d['detail_ukuran'])): ?>
                                <div class="d-flex flex-column gap-1">
                                    <?php foreach ($d['detail_ukuran'] as $uk): ?>
                                    <div class="d-flex justify-content-between gap-3">
                                        <span class="text-muted">
                                            <?= htmlspecialchars($uk['nama_bagian'] ?? '-'); ?>
                                        </span>
                                        <strong>
                                            <?= number_format((float)($uk['ukuran_cm'] ?? 0), 2, ',', '.'); ?> cm
                                        </strong>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <span class="text-muted">Tidak ada rincian ukuran.</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?= (int)($d['jumlah'] ?? 0); ?>
                            </td>
                            <td class="text-end">
                                Rp <?= number_format((float)($d['harga_satuan'] ?? 0), 2, ',', '.'); ?>
                            </td>
                            <td class="text-end fw-semibold">
                                Rp <?= number_format((float)($d['subtotal_harga'] ?? 0), 2, ',', '.'); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($d['catatan_item'] ?? '-'); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <!-- RIWAYAT PEMBAYARAN -->
    <div class="card detail-card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark">Riwayat Pembayaran (DP &amp; Pelunasan)</span>

            <?php if ($sisaBayar > 0): ?>
            <button type="button" class="btn btn-sm btn-custom px-3" data-bs-toggle="modal"
                data-bs-target="#modalBayar">
                <i class="fa-solid fa-plus me-1"></i> Tambah Pembayaran
            </button>
            <?php endif; ?>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0 custom-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:5%;">#</th>
                            <th>Tanggal</th>
                            <th>Tipe</th>
                            <th>Metode Pembayaran</th>
                            <th class="text-end">Jumlah Bayar</th>
                            <th>Bukti</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pembayarans)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Belum ada transaksi pembayaran tercatat.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($pembayarans as $pIdx => $pb): ?>
                        <?php $tipe = $pb['tipe_pembayaran'] ?? 'DP'; ?>
                        <tr>
                            <td class="text-center"><?= $pIdx + 1; ?></td>
                            <td>
                                <?= !empty($pb['tanggal_pembayaran'])
                                            ? date('d/m/Y', strtotime($pb['tanggal_pembayaran']))
                                            : '-'; ?>
                            </td>
                            <td>
                                <span class="badge <?= $tipe === 'Pelunasan' ? 'bg-success' : 'bg-info text-dark'; ?>">
                                    <?= htmlspecialchars($tipe); ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars(showMetodePembayaran($pb['metode_pembayaran'] ?? '')); ?></td>
                            <td class="text-end fw-semibold text-success">
                                Rp <?= number_format((float)($pb['jumlah_bayar'] ?? 0), 2, ',', '.'); ?>
                            </td>
                            <td>
                                <?php if (!empty($pb['bukti_pembayaran'])): ?>
                                <a href="<?= htmlspecialchars($pb['bukti_pembayaran']); ?>" target="_blank"
                                    rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                                    <i class="fa-solid fa-file-image me-1"></i> Lihat
                                </a>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($pb['keterangan'] ?? '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PEMBAYARAN -->
<div class="modal fade" id="modalBayar" tabindex="-1" aria-labelledby="modalBayarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-3 shadow">
            <form action="index.php?action=pemesanan_bayar" method="POST" enctype="multipart/form-data">

                <div class="modal-header py-3" style="background:var(--primary-color);color:#fff;">
                    <h5 class="modal-title fw-bold" id="modalBayarLabel">
                        <i class="fa-solid fa-money-bill-wave me-2"></i>
                        Catat Pembayaran / Pelunasan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4">
                    <input type="hidden" name="id_pemesanan" value="<?= $idPemesanan; ?>">

                    <!-- INFORMASI TAGIHAN -->
                    <div class="card border-0 mb-3" style="background:#f1f5f3;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Total Tagihan</span>
                                <strong>Rp <?= number_format($totalHarga, 0, ',', '.'); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Sudah Dibayar</span>
                                <strong class="text-success">
                                    Rp <?= number_format($sudahBayar, 0, ',', '.'); ?>
                                </strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <span class="fw-semibold">Sisa Tagihan</span>
                                <strong class="text-danger">
                                    Rp <?= number_format($sisaBayar, 0, ',', '.'); ?>
                                </strong>
                            </div>
                        </div>
                    </div>

                    <!-- TIPE PEMBAYARAN -->
                    <div class="mb-3">
                        <label for="tipePembayaranModal" class="form-label fw-semibold">
                            Tipe Pembayaran <span class="text-danger">*</span>
                        </label>
                        <select name="tipe_pembayaran" id="tipePembayaranModal" class="form-select" required>
                            <option value="DP">DP</option>
                            <option value="Pelunasan" selected>Pelunasan</option>
                        </select>
                    </div>

                    <!-- TANGGAL DAN METODE -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="tanggalPembayaranModal" class="form-label fw-semibold">
                                Tanggal Pembayaran <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="tanggal_pembayaran" id="tanggalPembayaranModal"
                                class="form-control" value="<?= date('Y-m-d'); ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="metodePembayaranModal" class="form-label fw-semibold">
                                Metode Pembayaran <span class="text-danger">*</span>
                            </label>
                            <select name="metode_pembayaran" id="metodePembayaranModal" class="form-select" required>
                                <option value="">-- Pilih Metode --</option>
                                <option value="qris">QRIS</option>
                                <option value="transfer">Transfer</option>
                                <option value="cash">Cash / Tunai</option>
                            </select>
                        </div>
                    </div>

                    <!-- JUMLAH BAYAR -->
                    <div class="mb-3">
                        <label for="jumlahBayarModal" class="form-label fw-semibold">
                            Jumlah Bayar <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" name="jumlah_bayar" id="jumlahBayarModal" class="form-control"
                                step="0.01" min="0.01"
                                max="<?= htmlspecialchars(number_format($sisaBayar, 2, '.', ''), ENT_QUOTES); ?>"
                                value="<?= htmlspecialchars(number_format($sisaBayar, 2, '.', ''), ENT_QUOTES); ?>"
                                required>
                        </div>
                        <div class="form-text">
                            Maksimal pembayaran sebesar sisa tagihan.
                        </div>
                    </div>

                    <!-- BUKTI PEMBAYARAN -->
                    <div class="mb-3">
                        <label for="buktiPembayaranModal" class="form-label fw-semibold">
                            Bukti Pembayaran
                        </label>
                        <input type="file" name="bukti_pembayaran" id="buktiPembayaranModal" class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,.pdf">
                        <div class="form-text">Format JPG, JPEG, PNG, WEBP, atau PDF.</div>
                    </div>

                    <!-- KETERANGAN -->
                    <div>
                        <label for="keteranganPembayaranModal" class="form-label fw-semibold">
                            Keterangan
                        </label>
                        <textarea name="keterangan" id="keteranganPembayaranModal" class="form-control" rows="2"
                            placeholder="Keterangan pembayaran (opsional)"></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-custom btn-sm px-3">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const formPembayaran = document.querySelector('#modalBayar form');
    const jumlahBayar = document.getElementById('jumlahBayarModal');
    const sisaTagihan = <?= json_encode(round($sisaBayar, 2)); ?>;

    if (!formPembayaran || !jumlahBayar) return;

    formPembayaran.addEventListener('submit', function(event) {
        const jumlah = Number(jumlahBayar.value);

        if (!Number.isFinite(jumlah) || jumlah <= 0) {
            event.preventDefault();
            alert('Jumlah pembayaran harus lebih besar dari 0.');
            jumlahBayar.focus();
            return;
        }

        if (jumlah > sisaTagihan + 0.001) {
            event.preventDefault();
            alert('Jumlah pembayaran tidak boleh melebihi sisa tagihan.');
            jumlahBayar.focus();
        }
    });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>