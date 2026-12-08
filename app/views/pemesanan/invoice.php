
<?php
// app/views/pemesanan/invoice.php

$pemesanan   = $pemesanan ?? [];
$details     = $details ?? [];
$pembayarans = $pembayarans ?? [];

function invoiceEsc($value): string
{
    return htmlspecialchars((string)($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

function invoiceRupiah($nilai): string
{
    return 'Rp ' . number_format((float)$nilai, 0, ',', '.');
}

function invoiceTanggal($tanggal): string
{
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime($tanggal);
    return $timestamp ? date('d/m/Y', $timestamp) : '-';
}

function invoiceMetode($metode): string
{
    return match (strtolower((string)$metode)) {
        'qris'     => 'QRIS',
        'transfer' => 'Transfer',
        'cash'     => 'Tunai',
        default    => '-',
    };
}

// IDENTITAS PESANAN
$idPemesanan     = (int)($pemesanan['id'] ?? 0);
$kodePemesanan   = $pemesanan['kode_pemesanan'] ?? '-';
$namaMember      = $pemesanan['nama_member'] ?? $pemesanan['nama_lengkap'] ?? '-';
$tanggalPesanan  = $pemesanan['tanggal_pesan'] ?? $pemesanan['created_at'] ?? null;
$tanggalDeadline = $pemesanan['tanggal_deadline'] ?? null;
$statusPesanan   = $pemesanan['status_pemesanan'] ?? 'Pending';

// PATH QR CODE
$qrCodePath = 'uploads/qrcode/qrcode.png';

// TOTAL PESANAN
$totalPesanan = (float)($pemesanan['total_harga_keseluruhan'] ?? 0);

if ($totalPesanan <= 0) {
    foreach ($details as $detail) {
        $totalPesanan += (float)($detail['subtotal_harga'] ?? 0);
    }
}

// JUMLAH ITEM
$jumlahItem = 0;

foreach ($details as $detail) {
    $jumlahItem += (int)($detail['jumlah'] ?? 0);
}

// PERHITUNGAN PEMBAYARAN
$totalDP = 0;
$totalPelunasan = 0;
$totalDibayar = 0;

$metodeDP = [];
$metodePelunasan = [];

foreach ($pembayarans as $pembayaran) {
    $jumlah = (float)($pembayaran['jumlah_bayar'] ?? 0);
    $tipe = $pembayaran['tipe_pembayaran'] ?? '';
    $metode = $pembayaran['metode_pembayaran'] ?? '';

    $totalDibayar += $jumlah;
    $namaMetode = invoiceMetode($metode);

    if ($tipe === 'DP') {
        $totalDP += $jumlah;

        if ($namaMetode !== '-') {
            $metodeDP[$namaMetode] = true;
        }
    } elseif ($tipe === 'Pelunasan') {
        $totalPelunasan += $jumlah;

        if ($namaMetode !== '-') {
            $metodePelunasan[$namaMetode] = true;
        }
    }
}

$sisaPembayaran = max(0, $totalPesanan - $totalDibayar);
$statusPembayaran = $sisaPembayaran <= 0 ? 'LUNAS' : 'BELUM LUNAS';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= invoiceEsc($kodePemesanan); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2b5748;
        }
        body {
            background: #f4f6f5;
            font-family: Arial, sans-serif;
            color: #333;
            font-size: 13px;
        }
        .invoice-container {
            max-width: 850px;
            margin: 25px auto;
            padding: 0 12px;
        }
        .invoice {
            background: #fff;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            overflow: hidden;
        }
        .invoice-header {
            padding: 20px 25px;
            background: var(--primary);
            color: #fff;
        }
        .invoice-header h4 {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 4px;
        }
        .invoice-header small {
            font-size: 11px;
            opacity: .9;
        }
        .invoice-body {
            padding: 22px 25px;
        }
        .section-title {
            font-size: 12px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .info-table td {
            padding: 3px 0;
            vertical-align: top;
        }
        .info-table td:first-child {
            width: 115px;
            color: #777;
        }
        .table-invoice {
            font-size: 12px;
            margin-bottom: 0;
        }
        .table-invoice th {
            background: #f1f4f2;
            color: #333;
            font-weight: 600;
            white-space: nowrap;
        }
        .table-invoice th,
        .table-invoice td {
            padding: 8px;
            vertical-align: middle;
        }
        .payment-summary {
            width: 330px;
            max-width: 100%;
            margin-left: auto;
        }
        .payment-summary td {
            padding: 5px 0;
        }
        .payment-summary .total-row {
            border-top: 1px solid #ddd;
            font-weight: 700;
            font-size: 14px;
        }
        .invoice-qrcode {
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px dashed #ddd;
            text-align: center;
        }
        .invoice-qrcode img {
            display: block;
            width: 110px;
            height: 110px;
            object-fit: contain;
            margin: 0 auto;
        }
        .invoice-qrcode .qr-caption {
            font-size: 11px;
            color: #777;
            margin-top: 4px;
        }
        .invoice-footer {
            border-top: 1px solid #eee;
            padding: 13px 25px;
            text-align: center;
            color: #777;
            font-size: 11px;
        }
        .text-primary-custom {
            color: var(--primary);
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 12px;
        }
        @media print {
            @page {
                size: A4;
                margin: 10mm;
            }
            body {
                background: #fff;
                font-size: 12px;
            }
            .invoice-container {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
            .invoice {
                border: none;
                border-radius: 0;
            }
            .toolbar {
                display: none !important;
            }
            .invoice-header {
                background: var(--primary) !important;
                color: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .table-invoice th {
                background: #f1f4f2 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .invoice-body {
                padding: 18px 0;
            }
            .invoice-qrcode {
                break-inside: avoid;
            }
        }
        @media (max-width: 576px) {
            .invoice-header,
            .invoice-body {
                padding: 16px;
            }
            .invoice-header h4 {
                font-size: 17px;
            }
            .table-invoice {
                font-size: 11px;
            }
            .table-invoice th,
            .table-invoice td {
                padding: 6px;
            }
        }
    </style>
</head>
<body>
<div class="invoice-container">
    <div class="toolbar">
        <a href="index.php?action=pemesanan_show&id=<?= $idPemesanan; ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali
        </a>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-success">
            <i class="fa-solid fa-print me-1"></i> Cetak Invoice
        </button>
    </div>
    <div class="invoice">
        <!-- HEADER INVOICE -->
        <div class="invoice-header d-flex justify-content-between align-items-center">
            <div>
                <h4>SISTEM PEMESANAN GARMEN</h4>
                <small>INVOICE PEMESANAN</small>
            </div>
            <div class="text-end">
                <div class="fw-bold">INVOICE</div>
                <div><?= invoiceEsc($kodePemesanan); ?></div>
            </div>
        </div>
        <div class="invoice-body">
            <!-- INFORMASI PELANGGAN DAN PESANAN -->
            <div class="row mb-4">
                <div class="col-sm-6 mb-3 mb-sm-0">
                    <div class="section-title">Ditagihkan Kepada</div>
                    <div class="fw-bold"><?= invoiceEsc($namaMember); ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="section-title">Informasi Pesanan</div>
                    <table class="info-table w-100">
                        <tr>
                            <td>Nomor Invoice</td>
                            <td>: <?= invoiceEsc($kodePemesanan); ?></td>
                        </tr>
                        <tr>
                            <td>Tanggal Pesanan</td>
                            <td>: <?= invoiceTanggal($tanggalPesanan); ?></td>
                        </tr>
                        <tr>
                            <td>Deadline</td>
                            <td>: <?= invoiceTanggal($tanggalDeadline); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            <!-- RINCIAN PESANAN -->
            <div class="section-title">Rincian Pesanan</div>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-invoice">
                    <thead>
                        <tr>
                            <th width="35">No.</th>
                            <th>Nama Model</th>
                            <th>Ukuran</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($details)): ?>
                            <?php foreach ($details as $index => $detail): ?>
                                <tr>
                                    <td class="text-center"><?= $index + 1; ?></td>
                                    <td><?= invoiceEsc($detail['nama_model'] ?? '-'); ?></td>
                                    <td><?= invoiceEsc($detail['ukuran'] ?? '-'); ?></td>
                                    <td class="text-center"><?= (int)($detail['jumlah'] ?? 0); ?></td>
                                    <td class="text-end"><?= invoiceRupiah($detail['harga_satuan'] ?? 0); ?></td>
                                    <td class="text-end"><?= invoiceRupiah($detail['subtotal_harga'] ?? 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">Tidak ada rincian pesanan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <!-- RINGKASAN PEMBAYARAN -->
            <div class="row">
                <div class="col-sm-6 mb-3 mb-sm-0">
                    <div class="section-title">Jumlah Pesanan</div>
                    <div><?= $jumlahItem; ?> item</div>
                </div>
                <div class="col-sm-6">
                    <table class="payment-summary w-100">
                        <tr>
                            <td>Total Pesanan</td>
                            <td class="text-end"><?= invoiceRupiah($totalPesanan); ?></td>
                        </tr>
                        <?php if ($totalDP > 0): ?>
                            <tr>
                                <td>DP <small class="text-muted">(<?= invoiceEsc(implode(', ', array_keys($metodeDP))); ?>)</small></td>
                                <td class="text-end"><?= invoiceRupiah($totalDP); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ($totalPelunasan > 0): ?>
                            <tr>
                                <td>Pelunasan <small class="text-muted">(<?= invoiceEsc(implode(', ', array_keys($metodePelunasan))); ?>)</small></td>
                                <td class="text-end"><?= invoiceRupiah($totalPelunasan); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td>Total Dibayar</td>
                            <td class="text-end text-success"><?= invoiceRupiah($totalDibayar); ?></td>
                        </tr>
                        <tr class="total-row">
                            <td>Sisa Pembayaran</td>
                            <td class="text-end text-primary-custom"><?= invoiceRupiah($sisaPembayaran); ?></td>
                        </tr>
                        <tr>
                            <td>Status Pembayaran</td>
                            <td class="text-end">
                                <strong class="<?= $sisaPembayaran <= 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?= $statusPembayaran; ?>
                                </strong>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            <!-- QR CODE -->
            <div class="invoice-qrcode">
                <img src="<?= invoiceEsc($qrCodePath); ?>" alt="QR Code Invoice">
                <div class="fw-bold mt-1">QR Code</div>
                <div class="qr-caption">Scan QR Code untuk informasi lebih lanjut.</div>
            </div>
        </div>
        <!-- FOOTER -->
        <div class="invoice-footer">
            Terima kasih telah melakukan pemesanan.
        </div>
    </div>
</div>
</body>
</html>
