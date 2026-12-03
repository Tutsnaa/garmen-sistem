<?php
// app/views/pemesanan/create.php
// Variabel yang diharapkan dari controller:
// $members (array), $modelPakaians (array), $kodeOtomatis (string), $flashError (?string)
$pageTitle     = 'Buat Pemesanan Baru';
$members       = $members ?? [];
$modelPakaians = $modelPakaians ?? [];
$kodeOtomatis  = $kodeOtomatis ?? 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
$flashError    = $flashError ?? (isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger' ? (string) $_GET['pesan'] : null);

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.wizard-card {
    border: none;
    border-radius: 0.75rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    background-color: #ffffff;
    overflow: hidden;
}

.step-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.85rem;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 600;
    border: 1px solid #dee2e6;
    background-color: #f8faf9;
    color: #495057;
    cursor: pointer;
    transition: all 0.15s ease;
}

.step-pill.active {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
    color: #ffffff;
}

.step-pill.done {
    border-color: var(--primary-color);
    color: var(--primary-color);
    background-color: #eef5f2;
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

.size-qty-box {
    background-color: #f8faf9;
    border: 1px solid #dfe7e4;
    border-radius: 0.6rem;
    padding: 0.6rem 0.75rem;
}
</style>

<div class="container my-5">
    <!-- Header Halaman -->
    <div class="p-4 bg-white rounded-4 shadow-sm border-start border-4 mb-4"
        style="border-color: var(--primary-color) !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-file-invoice me-2" style="color: var(--primary-color);"></i>Buat Pemesanan
                    Baru
                </h3>
                <p class="text-muted small mb-0">
                    Isi data secara bertahap per slide dari data member, model pakaian, rincian ukuran, hingga
                    pembayaran.
                </p>
            </div>
            <a href="index.php?action=pemesanan_index" class="btn btn-outline-secondary btn-sm px-3 py-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>

        <!-- Indikator Slide -->
        <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top" id="stepNav">
            <button type="button" class="step-pill active" data-step="1">
                <span>1</span> Data Member
            </button>
            <button type="button" class="step-pill" data-step="2">
                <span>2</span> Model Pakaian
            </button>
            <button type="button" class="step-pill" data-step="3">
                <span>3</span> Ukuran &amp; Item
            </button>
            <button type="button" class="step-pill" data-step="4">
                <span>4</span> Pesanan &amp; Bayar
            </button>
        </div>
    </div>

    <!-- Alert Error -->
    <?php if (!empty($flashError)): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($flashError); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <div id="wizardAlert" class="alert alert-warning d-none rounded-3 shadow-sm" role="alert"></div>

    <form action="index.php?action=pemesanan_store" method="POST" enctype="multipart/form-data" id="formPemesanan">
        <!-- ========================================================= -->
        <!-- SLIDE 1: DATA MEMBER                                      -->
        <!-- ========================================================= -->
        <div class="card wizard-card slide-panel" data-slide="1">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold text-dark">Slide 1 — Data Member</span>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-custom active" id="btnModeMemberAda">Pilih Member</button>
                    <button type="button" class="btn btn-outline-secondary" id="btnModeMemberBaru">Member Baru</button>
                </div>
            </div>

            <div class="card-body p-4 p-md-5">
                <input type="hidden" name="member_mode" id="memberMode" value="existing">

                <!-- Mode Pilih Member Terdaftar -->
                <div id="panelMemberAda">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="cariMember" class="form-label fw-semibold">Cari Member (Nama / PIC / No.
                                Telepon)</label>
                            <input type="text" id="cariMember" class="form-control"
                                placeholder="Ketik nama member, PIC, atau no. HP...">
                        </div>
                        <div class="col-md-6">
                            <label for="selectMember" class="form-label fw-semibold">
                                Pilih Member <span class="text-danger">*</span>
                            </label>
                            <select name="id_member" id="selectMember" class="form-select">
                                <option value="">-- Pilih Member --</option>
                                <?php foreach ($members as $m): ?>
                                <option value="<?= (int) $m['id']; ?>"
                                    data-nama="<?= htmlspecialchars($m['nama_lengkap'] ?? '', ENT_QUOTES); ?>"
                                    data-search="<?= htmlspecialchars(strtolower(($m['nama_lengkap'] ?? '') . ' ' . ($m['nama_pic'] ?? '') . ' ' . ($m['no_telepon'] ?? '')), ENT_QUOTES); ?>">
                                    <?= htmlspecialchars($m['nama_lengkap'] ?? ''); ?>
                                    <?= !empty($m['nama_pic']) ? ' (PIC: ' . htmlspecialchars($m['nama_pic']) . ')' : ''; ?>
                                    <?= !empty($m['no_telepon']) ? ' - ' . htmlspecialchars($m['no_telepon']) : ''; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="memberKosongAlert" class="form-text text-danger d-none mt-1">
                                Member tidak ditemukan. Coba gunakan mode <strong>Member Baru</strong> di kanan atas.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mode Input Member Baru -->
                <div id="panelMemberBaru" class="d-none">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="newMemberNama" class="form-label fw-semibold">
                                Nama Lengkap / Instansi <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="newMemberNama" name="new_member[nama_lengkap]" class="form-control"
                                placeholder="Contoh: CV Maju Jaya">
                        </div>
                        <div class="col-md-6">
                            <label for="newMemberPic" class="form-label fw-semibold">Nama PIC</label>
                            <input type="text" id="newMemberPic" name="new_member[nama_pic]" class="form-control"
                                placeholder="Nama penanggung jawab">
                        </div>
                        <div class="col-md-6">
                            <label for="newMemberTelp" class="form-label fw-semibold">No. Telepon / WhatsApp</label>
                            <input type="text" id="newMemberTelp" name="new_member[no_telepon]" class="form-control"
                                placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label for="newMemberAlamat" class="form-label fw-semibold">Alamat</label>
                            <input type="text" id="newMemberAlamat" name="new_member[alamat]" class="form-control"
                                placeholder="Alamat pengiriman / instansi">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-custom px-4 btn-next-slide" data-next="2">
                    Lanjut ke Model Pakaian <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- SLIDE 2: MODEL PAKAIAN (PILIH MODEL ATAU TAMBAH MODEL BARU)  -->
        <!-- ========================================================= -->
        <div class="card wizard-card slide-panel d-none" data-slide="2">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold text-dark">Slide 2 — Model Pakaian</span>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-custom active" id="btnModeModelAda">Pilih Model Ada</button>
                    <button type="button" class="btn btn-outline-secondary" id="btnModeModelBaru">Tambah Model
                        Baru</button>
                </div>
            </div>

            <div class="card-body p-4 p-md-5">
                <input type="hidden" name="model_mode" id="modelMode" value="existing">

                <!-- Ringkasan Member Terpilih dari Slide 1 -->
                <div class="p-3 rounded-3 border mb-4" style="background-color: #f4f7f6;">
                    <div class="small text-muted">Member dari tahap sebelumnya:</div>
                    <div class="fw-bold text-dark" id="ringkasanMemberSlide2">-</div>
                </div>

                <!-- Mode Pilih Model Pakaian yang Sudah Ada -->
                <div id="panelModelAda">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label for="cariModel" class="form-label fw-semibold">Cari Model Pakaian</label>
                            <input type="text" id="cariModel" class="form-control"
                                placeholder="Ketik nama model pakaian...">
                        </div>
                        <div class="col-md-6">
                            <label for="selectModelSlide" class="form-label fw-semibold">
                                Pilih Model Pakaian <span class="text-danger">*</span>
                            </label>
                            <select name="items[0][id_model_pakaian]" id="selectModelSlide" class="form-select">
                                <option value="" data-harga="0" data-ukuran="" data-detail="[]" data-nama="">
                                    -- Pilih Model Pakaian --
                                </option>
                                <?php foreach ($modelPakaians as $mp): ?>
                                <?php
                                    $detailRaw = $mp['detail_ukuran'] ?? '[]';
                                    if (is_array($detailRaw)) {
                                        $detailRaw = json_encode($detailRaw, JSON_UNESCAPED_UNICODE);
                                    }
                                ?>
                                <option value="<?= (int) $mp['id']; ?>"
                                    data-nama="<?= htmlspecialchars($mp['nama_model'] ?? '', ENT_QUOTES); ?>"
                                    data-harga="<?= htmlspecialchars((string) ($mp['harga_dasar'] ?? 0), ENT_QUOTES); ?>"
                                    data-ukuran="<?= htmlspecialchars((string) ($mp['ukuran'] ?? ''), ENT_QUOTES); ?>"
                                    data-detail="<?= htmlspecialchars((string) $detailRaw, ENT_QUOTES); ?>"
                                    data-search="<?= htmlspecialchars(strtolower(($mp['nama_model'] ?? '') . ' ' . ($mp['ukuran'] ?? '')), ENT_QUOTES); ?>">
                                    <?= htmlspecialchars($mp['nama_model'] ?? ''); ?>
                                    <?= !empty($mp['ukuran']) ? ' [' . htmlspecialchars($mp['ukuran']) . ']' : ''; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Mode Tambah Model Baru -->
                <div id="panelModelBaru" class="d-none">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="newNamaModel" class="form-label fw-semibold">
                                Nama Model <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="newNamaModel" name="new_model[nama_model]" class="form-control"
                                maxlength="100" placeholder="Contoh: Kemeja Kerja Lengan Panjang">
                        </div>

                        <!-- Member otomatis sinkron dari Slide 1 -->
                        <div class="col-md-6">
                            <label for="newModelMember" class="form-label fw-semibold">
                                Member <span class="badge bg-secondary fw-normal ms-1">Otomatis dari Slide 1</span>
                            </label>
                            <select id="newModelMember" name="new_model[id_member]" class="form-select">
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
                            <label for="newHargaDasarDisplay" class="form-label fw-semibold">
                                Harga Dasar <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" id="newHargaDasarDisplay" class="form-control text-end"
                                    inputmode="numeric" value="0" autocomplete="off">
                            </div>
                            <input type="hidden" id="newHargaDasar" name="new_model[harga_dasar]" value="0.00">
                        </div>

                        <div class="col-md-6">
                            <label for="newFotoSampel" class="form-label fw-semibold">Foto Sampel</label>
                            <input type="file" id="newFotoSampel" name="new_model_foto_sampel" class="form-control"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <div class="form-text">Format JPG, PNG, atau WEBP (maks. 3 MB).</div>
                        </div>

                        <div class="col-12">
                            <label for="newCatatanModel" class="form-label fw-semibold">Catatan</label>
                            <textarea id="newCatatanModel" name="new_model[catatan]" class="form-control" rows="2"
                                placeholder="Catatan bahan, bordir, atau detail model..."></textarea>
                        </div>
                    </div>

                    <!-- Tabel Detail Ukuran (Awalnya Kosong, Muncul Saat Klik Tambah Ukuran) -->
                    <div class="pt-3 border-top">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold text-dark mb-1">
                                    <i class="fa-solid fa-ruler me-1" style="color: var(--primary-color);"></i>Detail
                                    Ukuran
                                </h6>
                                <p class="text-muted small mb-0">
                                    Klik <strong>Tambah Ukuran</strong> untuk menambahkan ukuran dan rincian dimensinya.
                                </p>
                            </div>
                            <button type="button" class="btn btn-custom btn-sm px-3 py-2" id="btnTambahUkuranModel">
                                <i class="fa-solid fa-plus me-1"></i> Tambah Ukuran
                            </button>
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                                id="tabelDetailUkuranModel">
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
                                <tbody id="tbodyUkuranModel">
                                    <tr id="rowKosongUkuranModel">
                                        <td colspan="6" class="text-center py-4 text-muted small">
                                            Belum ada baris ukuran. Klik <strong>Tambah Ukuran</strong> untuk mengisi.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <input type="hidden" name="new_model[ukuran]" id="newModelUkuranRingkas" value="">
                    <input type="hidden" name="new_model[detail_ukuran_json]" id="newModelDetailJson" value="[]">
                </div>
            </div>

            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between gap-2">
                <button type="button" class="btn btn-outline-secondary px-4 btn-prev-slide" data-prev="1">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                </button>
                <button type="button" class="btn btn-custom px-4 btn-next-slide" data-next="3">
                    Lanjut ke Ukuran &amp; Item <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- SLIDE 3: RINCIAN UKURAN & JUMLAH ITEM                      -->
        <!-- ========================================================= -->
        <div class="card wizard-card slide-panel d-none" data-slide="3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">Slide 3 — Rincian Ukuran &amp; Jumlah Item</span>
                <span class="badge bg-light text-dark border" id="badgeModelTerpilih">Model: -</span>
            </div>

            <div class="card-body p-4 p-md-5">
                <!-- Input jumlah per ukuran (muncul jika model memiliki daftar ukuran) -->
                <div class="mb-4 d-none" id="sectionSizeQty">
                    <label class="form-label fw-semibold mb-2">Jumlah per Ukuran (pcs)</label>
                    <div class="size-qty-box">
                        <div class="row g-2" id="gridSizeQty"></div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="itemUkuran" class="form-label fw-semibold">
                            Ringkasan Ukuran <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="items[0][ukuran]" id="itemUkuran" class="form-control" maxlength="120"
                            placeholder="Contoh: S: 2, M: 4 atau Custom">
                        <input type="hidden" name="items[0][rincian_ukuran_json]" id="itemRincianJson" value="{}">
                    </div>

                    <div class="col-md-2">
                        <label for="itemJumlah" class="form-label fw-semibold">
                            Jumlah (pcs) <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="items[0][jumlah]" id="itemJumlah"
                            class="form-control text-end fw-bold" min="1" value="1">
                    </div>

                    <div class="col-md-3">
                        <label for="itemHargaDisplay" class="form-label fw-semibold">
                            Harga Satuan <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" id="itemHargaDisplay" class="form-control text-end" inputmode="numeric"
                                value="0" autocomplete="off">
                        </div>
                        <input type="hidden" name="items[0][harga_satuan]" id="itemHarga" value="0.00">
                    </div>

                    <div class="col-md-3">
                        <label for="itemSubtotalDisplay" class="form-label fw-semibold">Subtotal</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">Rp</span>
                            <input type="text" id="itemSubtotalDisplay" class="form-control bg-light text-end fw-bold"
                                value="0" readonly>
                        </div>
                        <input type="hidden" name="items[0][subtotal_harga]" id="itemSubtotal" value="0.00">
                    </div>

                    <div class="col-12">
                        <label for="itemCatatan" class="form-label fw-semibold">Catatan Item</label>
                        <input type="text" name="items[0][catatan_item]" id="itemCatatan" class="form-control"
                            placeholder="Catatan warna bahan, bordir, lengan panjang/pendek...">
                    </div>
                </div>

                <div class="row justify-content-end g-3 mt-4 pt-3 border-top">
                    <div class="col-md-3">
                        <label for="totalJumlahItem" class="form-label small fw-semibold mb-1">Total Jumlah Item</label>
                        <input type="number" name="total_jumlah_item" id="totalJumlahItem"
                            class="form-control fw-bold bg-light text-end" value="1" readonly>
                    </div>
                    <div class="col-md-4">
                        <label for="totalHargaKeseluruhanDisplay" class="form-label small fw-semibold mb-1">Total Harga
                            Keseluruhan</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">Rp</span>
                            <input type="text" id="totalHargaKeseluruhanDisplay"
                                class="form-control fw-bold bg-light text-end" value="0" readonly>
                        </div>
                        <input type="hidden" name="total_harga_keseluruhan" id="totalHargaKeseluruhan" value="0.00">
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between gap-2">
                <button type="button" class="btn btn-outline-secondary px-4 btn-prev-slide" data-prev="2">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                </button>
                <button type="button" class="btn btn-custom px-4 btn-next-slide" data-next="4">
                    Lanjut ke Pesanan &amp; Bayar <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- SLIDE 4: INFORMASI PESANAN & PEMBAYARAN                   -->
        <!-- ========================================================= -->
        <div class="card wizard-card slide-panel d-none" data-slide="4">
            <div class="card-header bg-white py-3">
                <span class="fw-bold text-dark">Slide 4 — Informasi Pesanan &amp; Pembayaran</span>
            </div>

            <div class="card-body p-4 p-md-5">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h6 class="fw-bold text-dark mb-3">Informasi Pesanan</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="kodePemesanan" class="form-label fw-semibold">
                                    Kode Pemesanan <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="text" name="kode_pemesanan" id="kodePemesanan" class="form-control"
                                        maxlength="50" value="<?= htmlspecialchars($kodeOtomatis, ENT_QUOTES); ?>"
                                        autocomplete="off" required>
                                    <button type="button" class="btn btn-outline-secondary" id="btnAcakKode"
                                        title="Acak Kode Baru">
                                        <i class="fa-solid fa-shuffle"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="statusPemesanan" class="form-label fw-semibold">Status Pemesanan</label>
                                <select id="statusPemesanan" name="status_pemesanan" class="form-select">
                                    <option value="Pending" selected>Pending</option>
                                    <option value="Sedang Dijahit">Sedang Dijahit</option>
                                    <option value="Selesai">Selesai</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="tanggalPesan" class="form-label fw-semibold">
                                    Tanggal Pesan <span class="text-danger">*</span>
                                </label>
                                <input type="date" id="tanggalPesan" name="tanggal_pesan" class="form-control"
                                    value="<?= date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="tanggalDeadline" class="form-label fw-semibold">
                                    Tanggal Deadline <span class="text-danger">*</span>
                                </label>
                                <input type="date" id="tanggalDeadline" name="tanggal_deadline" class="form-control"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <h6 class="fw-bold text-dark mb-3">Pembayaran</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="tanggalPembayaran" class="form-label fw-semibold">Tanggal Pembayaran</label>
                                <input type="date" id="tanggalPembayaran" name="tanggal_pembayaran" class="form-control"
                                    value="<?= date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="tipePembayaran" class="form-label fw-semibold">Tipe Pembayaran</label>
                                <select id="tipePembayaran" name="tipe_pembayaran" class="form-select">
                                    <option value="DP" selected>DP</option>
                                    <option value="Pelunasan">Pelunasan</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="jenisPembayaran" class="form-label fw-semibold">
                                    Jenis Pembayaran <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="jenis_pembayaran" id="jenisPembayaran" class="form-control"
                                    maxlength="50" placeholder="Contoh: Transfer BCA, Tunai, QRIS" required>
                            </div>
                            <div class="col-md-6">
                                <label for="jumlahBayarDisplay" class="form-label fw-semibold">Jumlah Bayar</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" id="jumlahBayarDisplay" class="form-control text-end"
                                        inputmode="numeric" value="0" autocomplete="off">
                                </div>
                                <input type="hidden" name="jumlah_bayar" id="jumlahBayar" value="0.00">
                            </div>
                            <div class="col-md-6">
                                <label for="buktiPembayaran" class="form-label fw-semibold">Bukti Pembayaran</label>
                                <input type="file" id="buktiPembayaran" name="bukti_pembayaran" class="form-control"
                                    accept=".jpg,.jpeg,.png,.webp,.pdf">
                            </div>
                            <div class="col-md-6">
                                <label for="keteranganPembayaran" class="form-label fw-semibold">Keterangan
                                    Pembayaran</label>
                                <input type="text" id="keteranganPembayaran" name="keterangan_pembayaran"
                                    class="form-control" placeholder="Opsional...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between gap-2">
                <button type="button" class="btn btn-outline-secondary px-4 btn-prev-slide" data-prev="3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                </button>
                <button type="submit" class="btn btn-custom px-4">
                    <i class="fa-solid fa-check-circle me-1"></i> Simpan Pemesanan
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formPemesanan');
    const slides = document.querySelectorAll('.slide-panel');
    const stepPills = document.querySelectorAll('#stepNav .step-pill');
    const wizardAlert = document.getElementById('wizardAlert');

    // Member controls
    const memberMode = document.getElementById('memberMode');
    const btnModeMemberAda = document.getElementById('btnModeMemberAda');
    const btnModeMemberBaru = document.getElementById('btnModeMemberBaru');
    const panelMemberAda = document.getElementById('panelMemberAda');
    const panelMemberBaru = document.getElementById('panelMemberBaru');
    const cariMember = document.getElementById('cariMember');
    const selectMember = document.getElementById('selectMember');
    const memberKosongAlert = document.getElementById('memberKosongAlert');
    const newMemberNama = document.getElementById('newMemberNama');
    const ringkasanMemberSlide2 = document.getElementById('ringkasanMemberSlide2');
    const newModelMember = document.getElementById('newModelMember');

    // Model controls
    const modelMode = document.getElementById('modelMode');
    const btnModeModelAda = document.getElementById('btnModeModelAda');
    const btnModeModelBaru = document.getElementById('btnModeModelBaru');
    const panelModelAda = document.getElementById('panelModelAda');
    const panelModelBaru = document.getElementById('panelModelBaru');
    const cariModel = document.getElementById('cariModel');
    const selectModelSlide = document.getElementById('selectModelSlide');
    const newNamaModel = document.getElementById('newNamaModel');
    const newHargaDasar = document.getElementById('newHargaDasar');
    const newHargaDasarDisplay = document.getElementById('newHargaDasarDisplay');
    const btnTambahUkuranModel = document.getElementById('btnTambahUkuranModel');
    const tbodyUkuranModel = document.getElementById('tbodyUkuranModel');
    const rowKosongUkuranModel = document.getElementById('rowKosongUkuranModel');
    const newModelUkuranRingkas = document.getElementById('newModelUkuranRingkas');
    const newModelDetailJson = document.getElementById('newModelDetailJson');

    // Slide 3 Item & Size controls
    const badgeModelTerpilih = document.getElementById('badgeModelTerpilih');
    const sectionSizeQty = document.getElementById('sectionSizeQty');
    const gridSizeQty = document.getElementById('gridSizeQty');
    const itemUkuran = document.getElementById('itemUkuran');
    const itemRincianJson = document.getElementById('itemRincianJson');
    const itemJumlah = document.getElementById('itemJumlah');
    const itemHarga = document.getElementById('itemHarga');
    const itemHargaDisplay = document.getElementById('itemHargaDisplay');
    const itemSubtotal = document.getElementById('itemSubtotal');
    const itemSubtotalDisplay = document.getElementById('itemSubtotalDisplay');
    const totalJumlahItem = document.getElementById('totalJumlahItem');
    const totalHargaKeseluruhan = document.getElementById('totalHargaKeseluruhan');
    const totalHargaKeseluruhanDisplay = document.getElementById('totalHargaKeseluruhanDisplay');

    // Slide 4 Pembayaran controls
    const jumlahBayar = document.getElementById('jumlahBayar');
    const jumlahBayarDisplay = document.getElementById('jumlahBayarDisplay');

    // Kode acak
    const kodeInput = document.getElementById('kodePemesanan');
    const btnAcakKode = document.getElementById('btnAcakKode');

    let currentStep = 1;

    function parseRupiah(val) {
        const cleaned = String(val || '').replace(/[^0-9]/g, '');
        return cleaned ? parseInt(cleaned, 10) : 0;
    }

    function formatRupiah(num) {
        const n = Math.max(0, Math.round(Number(num) || 0));
        return n.toLocaleString('id-ID');
    }

    function bindRupiahInput(displayEl, hiddenEl, onChangeCallback = null) {
        if (!displayEl || !hiddenEl) return;
        displayEl.addEventListener('input', function() {
            const angka = parseRupiah(this.value);
            hiddenEl.value = angka.toFixed(2);
            this.value = formatRupiah(angka);
            if (typeof onChangeCallback === 'function') {
                onChangeCallback(angka);
            }
        });
    }

    function setRupiahPair(displayEl, hiddenEl, angka) {
        const cleanNum = Math.max(0, Math.round(Number(angka) || 0));
        if (hiddenEl) hiddenEl.value = cleanNum.toFixed(2);
        if (displayEl) displayEl.value = formatRupiah(cleanNum);
    }

    bindRupiahInput(newHargaDasarDisplay, newHargaDasar);
    bindRupiahInput(itemHargaDisplay, itemHarga, function() {
        hitungTotalSlide3();
    });
    bindRupiahInput(jumlahBayarDisplay, jumlahBayar);

    function showAlert(msg) {
        if (!wizardAlert) return;
        wizardAlert.textContent = msg;
        wizardAlert.classList.remove('d-none');
    }

    function hideAlert() {
        if (!wizardAlert) return;
        wizardAlert.classList.add('d-none');
    }

    function sinkronkanMemberKeSlide2() {
        if (memberMode.value === 'new') {
            const namaBaru = (newMemberNama.value || '').trim();
            ringkasanMemberSlide2.textContent = namaBaru ?
                `Member Baru: ${namaBaru}` :
                'Member Baru (belum diisi)';
            if (newModelMember) newModelMember.value = '';
        } else {
            const opt = selectMember.selectedOptions[0];
            const idVal = selectMember.value || '';
            const label = idVal ? opt.textContent.trim() : 'Belum dipilih';
            ringkasanMemberSlide2.textContent = label;
            if (newModelMember) newModelMember.value = idVal;
        }
    }

    function goToStep(stepNum) {
        currentStep = stepNum;
        hideAlert();

        slides.forEach(s => {
            s.classList.toggle('d-none', parseInt(s.getAttribute('data-slide'), 10) !== stepNum);
        });

        stepPills.forEach(pill => {
            const pStep = parseInt(pill.getAttribute('data-step'), 10);
            pill.classList.toggle('active', pStep === stepNum);
            pill.classList.toggle('done', pStep < stepNum);
        });

        if (stepNum === 2) {
            sinkronkanMemberKeSlide2();
        } else if (stepNum === 3) {
            terapkanModelKeSlide3();
        }
    }

    function validateStep(stepNum) {
        if (stepNum === 1) {
            if (memberMode.value === 'new') {
                if (!(newMemberNama.value || '').trim()) {
                    showAlert('Nama member baru wajib diisi sebelum lanjut.');
                    newMemberNama.focus();
                    return false;
                }
            } else if (!selectMember.value) {
                showAlert('Silakan pilih member terlebih dahulu.');
                selectMember.focus();
                return false;
            }
        }

        if (stepNum === 2) {
            if (modelMode.value === 'new') {
                sinkronkanUkuranModelBaru();
                if (!(newNamaModel.value || '').trim()) {
                    showAlert('Nama model pakaian wajib diisi.');
                    newNamaModel.focus();
                    return false;
                }
            } else if (!selectModelSlide.value) {
                showAlert('Silakan pilih model pakaian terlebih dahulu.');
                selectModelSlide.focus();
                return false;
            }
        }

        if (stepNum === 3) {
            sinkronkanUkuranSlide3();
            const qty = parseInt(itemJumlah.value || '0', 10) || 0;
            const sz = (itemUkuran.value || '').trim();
            if (qty <= 0 || sz === '') {
                showAlert('Pastikan ukuran dan jumlah item (lebih dari 0) sudah terisi.');
                return false;
            }
        }

        return true;
    }

    document.querySelectorAll('.btn-next-slide').forEach(btn => {
        btn.addEventListener('click', function() {
            const next = parseInt(this.getAttribute('data-next'), 10);
            if (validateStep(currentStep)) {
                goToStep(next);
            }
        });
    });

    document.querySelectorAll('.btn-prev-slide').forEach(btn => {
        btn.addEventListener('click', function() {
            const prev = parseInt(this.getAttribute('data-prev'), 10);
            goToStep(prev);
        });
    });

    stepPills.forEach(pill => {
        pill.addEventListener('click', function() {
            const target = parseInt(this.getAttribute('data-step'), 10);
            if (target <= currentStep) {
                goToStep(target);
            } else if (validateStep(currentStep)) {
                goToStep(target);
            }
        });
    });

    // Toggle Member Ada / Baru
    btnModeMemberAda.addEventListener('click', function() {
        memberMode.value = 'existing';
        btnModeMemberAda.classList.add('btn-custom', 'active');
        btnModeMemberAda.classList.remove('btn-outline-secondary');
        btnModeMemberBaru.classList.remove('btn-custom', 'active');
        btnModeMemberBaru.classList.add('btn-outline-secondary');
        panelMemberAda.classList.remove('d-none');
        panelMemberBaru.classList.add('d-none');
        selectMember.required = true;
        newMemberNama.required = false;
    });

    btnModeMemberBaru.addEventListener('click', function() {
        memberMode.value = 'new';
        btnModeMemberBaru.classList.add('btn-custom', 'active');
        btnModeMemberBaru.classList.remove('btn-outline-secondary');
        btnModeMemberAda.classList.remove('btn-custom', 'active');
        btnModeMemberAda.classList.add('btn-outline-secondary');
        panelMemberBaru.classList.remove('d-none');
        panelMemberAda.classList.add('d-none');
        selectMember.required = false;
        newMemberNama.required = true;
    });

    // Cari Member
    cariMember.addEventListener('input', function() {
        const kw = this.value.toLowerCase().trim();
        let visible = 0;
        Array.from(selectMember.options).forEach((opt, idx) => {
            if (idx === 0) return;
            const hay = opt.getAttribute('data-search') || '';
            const match = !kw || hay.includes(kw);
            opt.hidden = !match;
            if (match) visible++;
        });
        memberKosongAlert.classList.toggle('d-none', visible > 0);
    });

    // Toggle Model Ada / Baru
    btnModeModelAda.addEventListener('click', function() {
        modelMode.value = 'existing';
        btnModeModelAda.classList.add('btn-custom', 'active');
        btnModeModelAda.classList.remove('btn-outline-secondary');
        btnModeModelBaru.classList.remove('btn-custom', 'active');
        btnModeModelBaru.classList.add('btn-outline-secondary');
        panelModelAda.classList.remove('d-none');
        panelModelBaru.classList.add('d-none');
    });

    btnModeModelBaru.addEventListener('click', function() {
        modelMode.value = 'new';
        sinkronkanMemberKeSlide2();
        btnModeModelBaru.classList.add('btn-custom', 'active');
        btnModeModelBaru.classList.remove('btn-outline-secondary');
        btnModeModelAda.classList.remove('btn-custom', 'active');
        btnModeModelAda.classList.add('btn-outline-secondary');
        panelModelBaru.classList.remove('d-none');
        panelModelAda.classList.add('d-none');
    });

    // Cari Model
    cariModel.addEventListener('input', function() {
        const kw = this.value.toLowerCase().trim();
        Array.from(selectModelSlide.options).forEach((opt, idx) => {
            if (idx === 0) return;
            const hay = opt.getAttribute('data-search') || '';
            opt.hidden = !kw || hay.includes(kw);
        });
    });

    // Tabel Detail Ukuran pada Mode Tambah Model Baru (kosong di awal)
    function cekKosongUkuranModel() {
        const ada = tbodyUkuranModel.querySelectorAll('tr.row-ukuran-model').length > 0;
        if (rowKosongUkuranModel) rowKosongUkuranModel.style.display = ada ? 'none' : '';
    }

    function tambahBarisUkuranModel() {
        cekKosongUkuranModel();
        if (rowKosongUkuranModel) rowKosongUkuranModel.style.display = 'none';

        const tr = document.createElement('tr');
        tr.className = 'row-ukuran-model';
        tr.innerHTML = `
            <td>
                <input type="text" name="new_model_ukuran_nama[]" class="form-control form-control-sm text-center fw-semibold inp-sz-nama"
                    placeholder="S / M / L / XL">
            </td>
            <td>
                <input type="number" step="0.5" min="0" name="new_model_lebar_dada[]" class="form-control form-control-sm text-end inp-sz-ld"
                    placeholder="0">
            </td>
            <td>
                <input type="number" step="0.5" min="0" name="new_model_panjang_baju[]" class="form-control form-control-sm text-end inp-sz-pb"
                    placeholder="0">
            </td>
            <td>
                <input type="number" step="0.5" min="0" name="new_model_panjang_lengan[]" class="form-control form-control-sm text-end inp-sz-pl"
                    placeholder="0">
            </td>
            <td>
                <input type="text" name="new_model_keterangan[]" class="form-control form-control-sm inp-sz-ket"
                    placeholder="Opsional...">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-sz-model" title="Hapus baris">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        tbodyUkuranModel.appendChild(tr);
    }

    function sinkronkanUkuranModelBaru() {
        const rows = tbodyUkuranModel.querySelectorAll('tr.row-ukuran-model');
        const listNama = [];
        const listDetail = [];

        rows.forEach(row => {
            const nama = (row.querySelector('.inp-sz-nama')?.value || '').trim();
            if (!nama) return;
            const ld = (row.querySelector('.inp-sz-ld')?.value || '').trim();
            const pb = (row.querySelector('.inp-sz-pb')?.value || '').trim();
            const pl = (row.querySelector('.inp-sz-pl')?.value || '').trim();
            const ket = (row.querySelector('.inp-sz-ket')?.value || '').trim();

            listNama.push(nama);
            listDetail.push({
                ukuran: nama,
                lebar_dada: ld !== '' ? parseFloat(ld) : null,
                panjang_baju: pb !== '' ? parseFloat(pb) : null,
                panjang_lengan: pl !== '' ? parseFloat(pl) : null,
                keterangan: ket
            });
        });

        newModelUkuranRingkas.value = listNama.join(', ');
        newModelDetailJson.value = JSON.stringify(listDetail);
    }

    btnTambahUkuranModel.addEventListener('click', tambahBarisUkuranModel);
    tbodyUkuranModel.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-hapus-sz-model');
        if (!btn) return;
        btn.closest('tr.row-ukuran-model')?.remove();
        cekKosongUkuranModel();
    });

    function parseDetailMap(rawDetail) {
        const map = {};
        if (!rawDetail) return map;
        try {
            const parsed = JSON.parse(rawDetail);
            if (Array.isArray(parsed)) {
                parsed.forEach(item => {
                    if (!item || !item.ukuran) return;
                    const dims = [];
                    if (item.lebar_dada != null && item.lebar_dada !== '') dims.push(
                        `LD ${item.lebar_dada}`);
                    if (item.panjang_baju != null && item.panjang_baju !== '') dims.push(
                        `PB ${item.panjang_baju}`);
                    if (item.panjang_lengan != null && item.panjang_lengan !== '') dims.push(
                        `PL ${item.panjang_lengan}`);
                    map[String(item.ukuran).trim()] = dims.length ? `${dims.join('×')} cm` : '';
                });
            }
        } catch (e) {}
        return map;
    }

    function renderGridUkuranSlide3(rawUkuran, rawDetailJson) {
        gridSizeQty.innerHTML = '';
        const cleaned = (rawUkuran || '').trim();
        const sizes = cleaned ? cleaned.split(',').map(s => s.trim()).filter(Boolean) : [];

        if (sizes.length === 0 || cleaned.toLowerCase() === 'custom') {
            sectionSizeQty.classList.add('d-none');
            itemJumlah.readOnly = false;
            itemUkuran.readOnly = false;
            return;
        }

        const detailMap = parseDetailMap(rawDetailJson);
        sectionSizeQty.classList.remove('d-none');
        itemJumlah.readOnly = true;
        itemUkuran.readOnly = true;

        sizes.forEach((sz, idx) => {
            const col = document.createElement('div');
            col.className = 'col-6 col-sm-4 col-md-2';
            const dimText = detailMap[sz] ?
                `<div class="text-muted" style="font-size:0.7rem;">${escapeHtml(detailMap[sz])}</div>` :
                '';
            col.innerHTML = `
                <div class="p-2 bg-white border rounded-2 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <label class="form-label small fw-bold mb-0 d-block">Size ${escapeHtml(sz)}</label>
                        ${dimText}
                    </div>
                    <input type="number" min="0" value="${idx === 0 ? 1 : 0}"
                        data-size="${escapeAttr(sz)}"
                        class="form-control form-control-sm text-end mt-2 inp-qty-per-size">
                </div>
            `;
            gridSizeQty.appendChild(col);
        });

        sinkronkanUkuranSlide3();
    }

    function sinkronkanUkuranSlide3() {
        const inputs = gridSizeQty.querySelectorAll('.inp-qty-per-size');
        if (inputs.length === 0) {
            hitungTotalSlide3();
            return;
        }

        let totalQty = 0;
        const mapSize = {};
        const ringkasan = [];

        inputs.forEach(inp => {
            const sz = inp.getAttribute('data-size') || '';
            const qty = Math.max(0, parseInt(inp.value || '0', 10) || 0);
            totalQty += qty;
            if (qty > 0 && sz) {
                mapSize[sz] = qty;
                ringkasan.push(`${sz}: ${qty}`);
            }
        });

        itemJumlah.value = totalQty;
        itemUkuran.value = ringkasan.join(', ');
        itemRincianJson.value = JSON.stringify(mapSize);
        hitungTotalSlide3();
    }

    function terapkanModelKeSlide3() {
        if (modelMode.value === 'new') {
            sinkronkanUkuranModelBaru();
            const nama = (newNamaModel.value || '').trim();
            const harga = parseFloat(newHargaDasar.value || '0') || 0;
            const ukuran = newModelUkuranRingkas.value || '';
            const detail = newModelDetailJson.value || '[]';

            badgeModelTerpilih.textContent = `Model Baru: ${nama}`;
            setRupiahPair(itemHargaDisplay, itemHarga, harga);
            renderGridUkuranSlide3(ukuran, detail);
        } else {
            const opt = selectModelSlide.selectedOptions[0];
            if (!opt) return;
            const nama = opt.getAttribute('data-nama') || opt.textContent.trim();
            const harga = parseFloat(opt.getAttribute('data-harga') || '0') || 0;
            const ukuran = opt.getAttribute('data-ukuran') || '';
            const detail = opt.getAttribute('data-detail') || '[]';

            badgeModelTerpilih.textContent = `Model: ${nama}`;
            setRupiahPair(itemHargaDisplay, itemHarga, harga);
            renderGridUkuranSlide3(ukuran, detail);
        }
        hitungTotalSlide3();
    }

    function hitungTotalSlide3() {
        const qty = Math.max(0, parseInt(itemJumlah.value || '0', 10) || 0);
        const harga = Math.max(0, parseFloat(itemHarga.value || '0') || 0);
        const subtotal = qty * harga;

        setRupiahPair(itemSubtotalDisplay, itemSubtotal, subtotal);
        totalJumlahItem.value = qty;
        setRupiahPair(totalHargaKeseluruhanDisplay, totalHargaKeseluruhan, subtotal);
    }

    gridSizeQty.addEventListener('input', function(e) {
        if (e.target.classList.contains('inp-qty-per-size')) {
            sinkronkanUkuranSlide3();
        }
    });

    itemJumlah.addEventListener('input', hitungTotalSlide3);

    // Acak kode pemesanan
    if (btnAcakKode && kodeInput) {
        btnAcakKode.addEventListener('click', function() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            const now = new Date();
            const ymd = now.getFullYear().toString() +
                String(now.getMonth() + 1).padStart(2, '0') +
                String(now.getDate()).padStart(2, '0');
            let rand = '';
            for (let i = 0; i < 6; i++) {
                rand += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            kodeInput.value = `ORD-${ymd}-${rand}`;
            kodeInput.focus();
        });
    }

    form.addEventListener('submit', function(e) {
        sinkronkanUkuranModelBaru();
        sinkronkanUkuranSlide3();
        const qty = parseInt(totalJumlahItem.value || '0', 10) || 0;
        if (qty <= 0) {
            e.preventDefault();
            showAlert('Total jumlah item harus lebih dari 0.');
            goToStep(3);
        }
    });

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function escapeAttr(str) {
        return escapeHtml(str);
    }

    setRupiahPair(newHargaDasarDisplay, newHargaDasar, 0);
    setRupiahPair(itemHargaDisplay, itemHarga, 0);
    setRupiahPair(jumlahBayarDisplay, jumlahBayar, 0);
    hitungTotalSlide3();
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>