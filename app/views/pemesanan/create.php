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
    background-color: var(--primary-color, #2b5748);
    border-color: var(--primary-color, #2b5748);
    color: #ffffff;
}

.step-pill.done {
    border-color: var(--primary-color, #2b5748);
    color: var(--primary-color, #2b5748);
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

.member-search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1050;
    max-height: 240px;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid #ced4da;
    border-radius: 0.5rem;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.12);
    margin-top: 0.25rem;
}

.member-search-item {
    display: block;
    width: 100%;
    text-align: left;
    background: transparent;
    border: 0;
    border-bottom: 1px solid #f1f3f5;
    padding: 0.55rem 0.75rem;
    font-size: 0.875rem;
    color: #212529;
    cursor: pointer;
}

.member-search-item:last-child {
    border-bottom: 0;
}

.member-search-item:hover,
.member-search-item:focus {
    background-color: #eef5f2;
    color: var(--primary-color, #2b5748);
}

.model-row-selectable {
    cursor: pointer;
    transition: background-color 0.12s ease;
}

.model-row-selectable.selected-model-row {
    background-color: #eef5f2 !important;
}
</style>

<div class="container my-5">
    <!-- Header Halaman -->
    <div class="p-4 bg-white rounded-4 shadow-sm border-start border-4 mb-4"
        style="border-color: var(--primary-color, #2b5748) !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-file-invoice me-2" style="color: var(--primary-color, #2b5748);"></i>Buat
                    Pemesanan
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
                        <div class="col-md-6 position-relative">
                            <label for="cariMember" class="form-label fw-semibold">Cari Member (Nama / PIC / No.
                                Telepon)</label>
                            <input type="text" id="cariMember" class="form-control" autocomplete="off"
                                placeholder="Ketik nama member, PIC, atau no. HP...">
                            <div id="hasilCariMember" class="member-search-results d-none"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="selectMember" class="form-label fw-semibold">
                                Pilih Member <span class="text-danger">*</span>
                            </label>
                            <select name="id_member" id="selectMember" class="form-select">
                                <option value="">-- Pilih Member --</option>
                                <?php foreach ($members as $m): ?>
                                <?php
                                    $namaLengkap = (string) ($m['nama_lengkap'] ?? '');
                                    $namaPic     = (string) ($m['nama_pic'] ?? '');
                                    $noTelepon   = (string) ($m['no_telepon'] ?? '');
                                    $labelTampil = $namaLengkap
                                        . ($namaPic !== '' ? ' (PIC: ' . $namaPic . ')' : '')
                                        . ($noTelepon !== '' ? ' - ' . $noTelepon : '');
                                ?>
                                <option value="<?= (int) $m['id']; ?>"
                                    data-nama="<?= htmlspecialchars($namaLengkap, ENT_QUOTES); ?>"
                                    data-label="<?= htmlspecialchars($labelTampil, ENT_QUOTES); ?>"
                                    data-search="<?= htmlspecialchars(strtolower($namaLengkap . ' ' . $namaPic . ' ' . $noTelepon), ENT_QUOTES); ?>">
                                    <?= htmlspecialchars($labelTampil); ?>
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
                <input type="hidden" name="items[0][id_model_pakaian]" id="selectedModelId" value="">

                <!-- Ringkasan Member Terpilih dari Slide 1 -->
                <div class="p-3 rounded-3 border mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2"
                    style="background-color: #f4f7f6;">
                    <div>
                        <div class="small text-muted">Member dari tahap sebelumnya:</div>
                        <div class="fw-bold text-dark" id="ringkasanMemberSlide2">-</div>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Model terpilih:</div>
                        <div class="fw-bold" style="color: var(--primary-color, #2b5748);"
                            id="ringkasanModelTerpilihSlide2">
                            Belum dipilih</div>
                    </div>
                </div>

                <!-- Mode Daftar Tabel Model Pakaian Milik Member -->
                <div id="panelModelAda">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold text-dark mb-1">
                                <i class="fa-solid fa-shirt me-1"
                                    style="color: var(--primary-color, #2b5748);"></i>Daftar Model
                                Pakaian Member
                            </h6>
                            <p class="text-muted small mb-0">
                                Pilih model pakaian yang pernah dibuat oleh member ini untuk dipesan kembali.
                            </p>
                        </div>
                        <div style="min-width: 250px;">
                            <input type="text" id="cariModel" class="form-control form-control-sm"
                                placeholder="Filter nama model, kategori, atau ukuran...">
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                            id="tabelModelMember">
                            <thead>
                                <tr>
                                    <th style="width: 6%;" class="text-center">No</th>
                                    <th>Nama Model</th>
                                    <th>Kategori</th>
                                    <th>Ukuran Tersedia</th>
                                    <th class="text-end">Harga Dasar</th>
                                    <th>Catatan</th>
                                    <th style="width: 14%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyModelMember">
                                <?php foreach ($modelPakaians as $mp): ?>
                                <?php
                                    $detailRaw = $mp['detail_ukuran'] ?? '[]';
                                    if (is_array($detailRaw)) {
                                        $detailRaw = json_encode($detailRaw, JSON_UNESCAPED_UNICODE);
                                    }
                                    $modelMemberId = (string) ($mp['id_member'] ?? $mp['member_id'] ?? '');
                                    $hargaDasarVal = (float) ($mp['harga_dasar'] ?? 0);
                                    $kategoriVal   = strtolower((string) ($mp['kategori'] ?? 'atasan'));
                                    $ukuranVal     = (string) ($mp['ukuran_dasar'] ?? $mp['ukuran'] ?? '');
                                    $catatanVal    = (string) ($mp['catatan'] ?? '');
                                ?>
                                <tr class="model-row-selectable" data-model-id="<?= (int) $mp['id']; ?>"
                                    data-member-id="<?= htmlspecialchars($modelMemberId, ENT_QUOTES); ?>"
                                    data-kategori="<?= htmlspecialchars($kategoriVal, ENT_QUOTES); ?>"
                                    data-nama="<?= htmlspecialchars($mp['nama_model'] ?? '', ENT_QUOTES); ?>"
                                    data-harga="<?= htmlspecialchars((string) $hargaDasarVal, ENT_QUOTES); ?>"
                                    data-ukuran="<?= htmlspecialchars($ukuranVal, ENT_QUOTES); ?>"
                                    data-detail="<?= htmlspecialchars((string) $detailRaw, ENT_QUOTES); ?>"
                                    data-search="<?= htmlspecialchars(strtolower(($mp['nama_model'] ?? '') . ' ' . $kategoriVal . ' ' . $ukuranVal . ' ' . $catatanVal), ENT_QUOTES); ?>">
                                    <td class="text-center row-num"></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($mp['nama_model'] ?? '-'); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border text-capitalize">
                                            <?= htmlspecialchars($kategoriVal); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($ukuranVal !== ''): ?>
                                        <span
                                            class="badge bg-light text-dark border"><?= htmlspecialchars($ukuranVal); ?></span>
                                        <?php else: ?>
                                        <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-semibold">Rp
                                        <?= number_format($hargaDasarVal, 0, ',', '.'); ?></td>
                                    <td class="small text-muted">
                                        <?= htmlspecialchars($catatanVal !== '' ? $catatanVal : '-'); ?></td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-success px-3 btn-pilih-model">
                                            Pilih
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>

                                <tr id="rowKosongModelMember" class="d-none">
                                    <td colspan="7" class="text-center py-4 text-muted small">
                                        Belum ada riwayat model pakaian untuk member ini. Klik <strong>Tambah Model
                                            Baru</strong> di kanan atas untuk membuat model baru.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mode Tambah Model Baru -->
                <div id="panelModelBaru" class="d-none">
                    <div class="row g-3 mb-4">
                        <div class="col-md-5">
                            <label for="newNamaModel" class="form-label fw-semibold">
                                Nama Model <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="newNamaModel" name="new_model[nama_model]" class="form-control"
                                maxlength="100" placeholder="Contoh: Kemeja Kerja Lengan Panjang">
                        </div>

                        <div class="col-md-3">
                            <label for="newKategoriModel" class="form-label fw-semibold">
                                Kategori <span class="text-danger">*</span>
                            </label>
                            <select id="newKategoriModel" name="new_model[kategori]" class="form-select">
                                <option value="atasan" selected>Atasan (Baju/Kemeja)</option>
                                <option value="bawahan">Bawahan (Celana/Rok)</option>
                                <option value="terusan">Terusan (Gamis/Dress)</option>
                            </select>
                        </div>

                        <!-- Member otomatis sinkron dari Slide 1 -->
                        <div class="col-md-4">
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
                            <input type="hidden" id="newHargaDasar" name="new_model[harga_dasar]" value="0">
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

                    <!-- Tabel Detail Ukuran Multi-Size -->
                    <div class="pt-3 border-top">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold text-dark mb-1">
                                    <i class="fa-solid fa-ruler me-1"
                                        style="color: var(--primary-color, #2b5748);"></i>Rincian
                                    Ukuran per Size
                                </h6>
                                <p class="text-muted small mb-0">
                                    Klik <strong>Blok Ukuran</strong> untuk membuat bagian sesuai kategori atau
                                    <strong>1 Baris</strong> untuk menambah manual.
                                </p>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="text" id="inputNewModelSizeLabel" class="form-control form-control-sm"
                                    style="width: 120px;" placeholder="Size (S/M/L)">
                                <button type="button" class="btn btn-custom btn-sm px-3 py-2"
                                    id="btnTambahBlokUkuranModel">
                                    <i class="fa-solid fa-layer-group me-1"></i> Blok Ukuran
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2"
                                    id="btnTambahUkuranModel">
                                    <i class="fa-solid fa-plus me-1"></i> 1 Baris
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                                id="tabelDetailUkuranModel">
                                <thead>
                                    <tr>
                                        <th style="width: 16%;">Ukuran</th>
                                        <th style="width: 32%;">Nama Bagian</th>
                                        <th style="width: 20%;">Ukuran (cm)</th>
                                        <th style="width: 22%;">Jenis Ukuran</th>
                                        <th style="width: 10%;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyUkuranModel">
                                    <tr id="rowKosongUkuranModel">
                                        <td colspan="5" class="text-center py-4 text-muted small">
                                            Belum ada rincian ukuran. Klik <strong>Blok Ukuran</strong> atau <strong>1
                                                Baris</strong> untuk mengisi.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <input type="hidden" name="new_model[ukuran_dasar]" id="newModelUkuranDasar" value="">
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
                        <input type="hidden" name="items[0][harga_satuan]" id="itemHarga" value="0">
                    </div>

                    <div class="col-md-3">
                        <label for="itemSubtotalDisplay" class="form-label fw-semibold">Subtotal</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">Rp</span>
                            <input type="text" id="itemSubtotalDisplay" class="form-control bg-light text-end fw-bold"
                                value="0" readonly>
                        </div>
                        <input type="hidden" name="items[0][subtotal_harga]" id="itemSubtotal" value="0">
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
                        <input type="hidden" name="total_harga_keseluruhan" id="totalHargaKeseluruhan" value="0">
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
                                    <option value="Sedang Diproses">Sedang Diproses</option>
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
                                <input type="hidden" name="jumlah_bayar" id="jumlahBayar" value="0">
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
    const hasilCariMember = document.getElementById('hasilCariMember');
    const selectMember = document.getElementById('selectMember');
    const memberKosongAlert = document.getElementById('memberKosongAlert');
    const newMemberNama = document.getElementById('newMemberNama');
    const ringkasanMemberSlide2 = document.getElementById('ringkasanMemberSlide2');
    const ringkasanModelTerpilihSlide2 = document.getElementById('ringkasanModelTerpilihSlide2');
    const newModelMember = document.getElementById('newModelMember');

    // Model controls
    const modelMode = document.getElementById('modelMode');
    const selectedModelId = document.getElementById('selectedModelId');
    const btnModeModelAda = document.getElementById('btnModeModelAda');
    const btnModeModelBaru = document.getElementById('btnModeModelBaru');
    const panelModelAda = document.getElementById('panelModelAda');
    const panelModelBaru = document.getElementById('panelModelBaru');
    const cariModel = document.getElementById('cariModel');
    const tbodyModelMember = document.getElementById('tbodyModelMember');
    const rowKosongModelMember = document.getElementById('rowKosongModelMember');
    const newNamaModel = document.getElementById('newNamaModel');
    const newKategoriModel = document.getElementById('newKategoriModel');
    const newHargaDasar = document.getElementById('newHargaDasar');
    const newHargaDasarDisplay = document.getElementById('newHargaDasarDisplay');
    const inputNewModelSizeLabel = document.getElementById('inputNewModelSizeLabel');
    const btnTambahBlokUkuranModel = document.getElementById('btnTambahBlokUkuranModel');
    const btnTambahUkuranModel = document.getElementById('btnTambahUkuranModel');
    const tbodyUkuranModel = document.getElementById('tbodyUkuranModel');
    const rowKosongUkuranModel = document.getElementById('rowKosongUkuranModel');
    const newModelUkuranDasar = document.getElementById('newModelUkuranDasar');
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
    let lastFilteredMemberId = null;
    let lastAppliedModelKey = '';
    let isSavingNewModel = false;

    const templateBagian = {
        atasan: ['Lingkar Dada', 'Lebar Bahu', 'Panjang Baju', 'Panjang Lengan'],
        bawahan: ['Lingkar Pinggang', 'Lingkar Pinggul', 'Lingkar Paha', 'Panjang Celana'],
        terusan: ['Lingkar Dada', 'Lebar Bahu', 'Lingkar Pinggang', 'Panjang Baju', 'Panjang Lengan']
    };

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
            hiddenEl.value = String(angka);
            this.value = formatRupiah(angka);
            if (typeof onChangeCallback === 'function') {
                onChangeCallback(angka);
            }
        });
    }

    function setRupiahPair(displayEl, hiddenEl, angka) {
        const cleanNum = Math.max(0, Math.round(Number(angka) || 0));
        if (hiddenEl) hiddenEl.value = String(cleanNum);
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
            filterModelTableBySelectedMember();
        } else if (stepNum === 3) {
            terapkanModelKeSlide3();
            if ((parseInt(itemJumlah.value || '0', 10) || 0) <= 0) {
                itemJumlah.value = '1';
                hitungTotalSlide3();
            }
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
            } else if (!selectedModelId.value) {
                showAlert(
                    'Silakan klik tombol Pilih pada salah satu model pakaian di tabel atau beralih ke mode Tambah Model Baru.'
                );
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

    const modelTableRows = tbodyModelMember ?
        Array.from(tbodyModelMember.querySelectorAll('tr.model-row-selectable')) : [];

    function tambahBarisModelKeTabel(modelObj) {
        if (!tbodyModelMember || !modelObj || !modelObj.id) return;

        const existingRow = modelTableRows.find(
            r => String(r.getAttribute('data-model-id') || '') === String(modelObj.id)
        );
        if (existingRow) {
            selectModelRow(existingRow);
            return;
        }

        const tr = document.createElement('tr');
        tr.className = 'model-row-selectable';
        tr.setAttribute('data-model-id', String(modelObj.id));
        tr.setAttribute('data-member-id', modelObj.id_member ? String(modelObj.id_member) : '');
        tr.setAttribute('data-kategori', String(modelObj.kategori || 'atasan'));
        tr.setAttribute('data-nama', String(modelObj.nama_model || '-'));
        tr.setAttribute('data-harga', String(modelObj.harga_dasar || 0));
        tr.setAttribute('data-ukuran', String(modelObj.ukuran_dasar || ''));
        tr.setAttribute('data-detail', '[]');
        tr.setAttribute(
            'data-search',
            `${modelObj.nama_model || ''} ${modelObj.kategori || ''} ${modelObj.ukuran_dasar || ''} ${modelObj.catatan || ''}`
            .toLowerCase()
        );

        tr.innerHTML = `
            <td class="text-center row-num"></td>
            <td class="fw-semibold text-dark">${escapeHtml(modelObj.nama_model || '-')}</td>
            <td><span class="badge bg-light text-dark border text-capitalize">${escapeHtml(modelObj.kategori || 'atasan')}</span></td>
            <td>${modelObj.ukuran_dasar ? `<span class="badge bg-light text-dark border">${escapeHtml(modelObj.ukuran_dasar)}</span>` : '<span class="text-muted small">-</span>'}</td>
            <td class="text-end fw-semibold">Rp ${formatRupiah(modelObj.harga_dasar || 0)}</td>
            <td class="small text-muted">${escapeHtml(modelObj.catatan || '-')}</td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-success px-3 btn-pilih-model">Pilih</button></td>
        `;

        tr.addEventListener('click', function() {
            selectModelRow(this);
        });

        tbodyModelMember.prepend(tr);
        modelTableRows.unshift(tr);
        filterModelTableBySelectedMember();
        selectModelRow(tr);
    }

    async function simpanModelBaruKeServer(btnNextEl) {
        sinkronkanUkuranModelBaru();

        const namaModel = (newNamaModel.value || '').trim();
        if (!namaModel) {
            showAlert('Nama model pakaian wajib diisi.');
            newNamaModel.focus();
            return false;
        }

        const fd = new FormData();
        fd.append('nama_model', namaModel);
        fd.append('kategori', newKategoriModel?.value || 'atasan');
        fd.append('id_member', newModelMember?.value || getActiveMemberId() || '');
        fd.append('harga_dasar', String(parseRupiah(newHargaDasar.value || newHargaDasarDisplay.value ||
            '0')));
        fd.append('ukuran_dasar', (newModelUkuranRingkas.value || '').trim());
        fd.append('catatan', (document.getElementById('newCatatanModel')?.value || '').trim());

        const fotoInput = document.getElementById('newFotoSampel');
        if (fotoInput && fotoInput.files && fotoInput.files[0]) {
            fd.append('foto_sampel', fotoInput.files[0]);
        }

        const originalBtnHtml = btnNextEl ? btnNextEl.innerHTML : '';
        if (btnNextEl) {
            btnNextEl.disabled = true;
            btnNextEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan Model...';
        }

        try {
            const resp = await fetch('index.php?action=pemesanan_simpan_model_baru', {
                method: 'POST',
                body: fd
            });
            const json = await resp.json();

            if (!resp.ok || !json.success || !json.data?.id) {
                throw new Error(json.message || 'Gagal menyimpan model pakaian baru.');
            }

            const savedModel = json.data;
            tambahBarisModelKeTabel(savedModel);

            // Alihkan ke mode model yang sudah ada dengan ID model baru terpilih
            modelMode.value = 'existing';
            btnModeModelAda.classList.add('btn-custom', 'active');
            btnModeModelAda.classList.remove('btn-outline-secondary');
            btnModeModelBaru.classList.remove('btn-custom', 'active');
            btnModeModelBaru.classList.add('btn-outline-secondary');
            panelModelAda.classList.remove('d-none');
            panelModelBaru.classList.add('d-none');

            return true;
        } catch (err) {
            showAlert(err.message || 'Terjadi kesalahan saat menyimpan model baru.');
            return false;
        } finally {
            if (btnNextEl) {
                btnNextEl.disabled = false;
                btnNextEl.innerHTML = originalBtnHtml;
            }
        }
    }

    document.querySelectorAll('.btn-next-slide').forEach(btn => {
        btn.addEventListener('click', async function() {
            if (isSavingNewModel) return;
            const next = parseInt(this.getAttribute('data-next'), 10);

            if (!validateStep(currentStep)) {
                return;
            }

            if (currentStep === 2 && modelMode.value === 'new') {
                isSavingNewModel = true;
                const ok = await simpanModelBaruKeServer(this);
                isSavingNewModel = false;
                if (!ok) return;
            }

            goToStep(next);
        });
    });

    document.querySelectorAll('.btn-prev-slide').forEach(btn => {
        btn.addEventListener('click', function() {
            const prev = parseInt(this.getAttribute('data-prev'), 10);
            goToStep(prev);
        });
    });

    stepPills.forEach(pill => {
        pill.addEventListener('click', async function() {
            if (isSavingNewModel) return;
            const target = parseInt(this.getAttribute('data-step'), 10);

            if (target <= currentStep) {
                goToStep(target);
                return;
            }

            if (!validateStep(currentStep)) {
                return;
            }

            if (currentStep === 2 && modelMode.value === 'new') {
                isSavingNewModel = true;
                const ok = await simpanModelBaruKeServer(null);
                isSavingNewModel = false;
                if (!ok) return;
            }

            goToStep(target);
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
        if (hasilCariMember) hasilCariMember.classList.add('d-none');
        sinkronkanMemberKeSlide2();
        filterModelTableBySelectedMember();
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
        if (hasilCariMember) hasilCariMember.classList.add('d-none');
        sinkronkanMemberKeSlide2();
        filterModelTableBySelectedMember();
    });

    selectMember.addEventListener('change', function() {
        sinkronkanMemberKeSlide2();
        filterModelTableBySelectedMember();
    });

    // Pencarian Member Mendekati (Multi-kata + Toleransi Typo + List Klik)
    if (cariMember && selectMember && hasilCariMember) {
        const memberData = Array.from(selectMember.options)
            .slice(1)
            .map(opt => ({
                value: opt.value,
                label: (opt.getAttribute('data-label') || opt.textContent || '').trim(),
                nama: (opt.getAttribute('data-nama') || opt.textContent || '').trim(),
                searchText: (opt.getAttribute('data-search') || opt.textContent || '')
                    .toLowerCase()
                    .replace(/[^a-z0-9\s]+/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim()
            }));

        function levenshtein(a, b) {
            const m = a.length;
            const n = b.length;
            const dp = Array.from({
                length: m + 1
            }, () => new Array(n + 1).fill(0));
            for (let i = 0; i <= m; i++) dp[i][0] = i;
            for (let j = 0; j <= n; j++) dp[0][j] = j;
            for (let i = 1; i <= m; i++) {
                for (let j = 1; j <= n; j++) {
                    const cost = a[i - 1] === b[j - 1] ? 0 : 1;
                    dp[i][j] = Math.min(
                        dp[i - 1][j] + 1,
                        dp[i][j - 1] + 1,
                        dp[i - 1][j - 1] + cost
                    );
                }
            }
            return dp[m][n];
        }

        function maxAllowedDist(tokenLen) {
            if (tokenLen <= 2) return 0;
            if (tokenLen <= 5) return 1;
            if (tokenLen <= 8) return 2;
            return 3;
        }

        function skorKecocokan(item, rawQuery) {
            const query = rawQuery.toLowerCase().replace(/[^a-z0-9\s]+/g, ' ').replace(/\s+/g, ' ').trim();
            if (!query) return 0;
            if (item.searchText.includes(query)) return 100;

            const tokens = query.split(' ').filter(Boolean);
            const words = item.searchText.split(' ').filter(Boolean);
            let totalScore = 0;

            for (const token of tokens) {
                if (item.searchText.includes(token)) {
                    totalScore += 45;
                    continue;
                }

                let bestWordScore = 0;
                const maxDist = maxAllowedDist(token.length);

                for (const word of words) {
                    if (token.length >= 2 && word.startsWith(token.slice(0, token.length - 1))) {
                        bestWordScore = Math.max(bestWordScore, 22);
                    }

                    const targets = [word];
                    if (word.length > token.length) {
                        targets.push(word.slice(0, token.length));
                        targets.push(word.slice(0, token.length + 1));
                    }

                    for (const tgt of targets) {
                        if (!tgt) continue;
                        const dist = levenshtein(token, tgt);
                        if (dist > 0 && dist <= maxDist) {
                            bestWordScore = Math.max(bestWordScore, 30 - dist * 8);
                        }
                    }
                }

                if (bestWordScore === 0 && tokens.length === 1 && token.length >= 3) {
                    let minAnyDist = Infinity;
                    for (const word of words) {
                        const dist = levenshtein(token, word.slice(0, Math.max(token.length, word.length)));
                        if (dist < minAnyDist) minAnyDist = dist;
                    }
                    if (minAnyDist <= Math.max(2, Math.floor(token.length / 2))) {
                        bestWordScore = 10;
                    }
                }

                if (bestWordScore === 0) return 0;
                totalScore += bestWordScore;
            }

            return totalScore;
        }

        function renderHasilCariMember(queryText) {
            const cleanQuery = queryText.trim();
            hasilCariMember.innerHTML = '';

            if (!cleanQuery) {
                hasilCariMember.classList.add('d-none');
                if (memberKosongAlert) memberKosongAlert.classList.add('d-none');
                return;
            }

            const ranked = memberData
                .map(item => ({
                    ...item,
                    score: skorKecocokan(item, cleanQuery)
                }))
                .filter(item => item.score > 0)
                .sort((a, b) => b.score - a.score)
                .slice(0, 8);

            if (memberKosongAlert) {
                memberKosongAlert.classList.toggle('d-none', ranked.length > 0);
            }

            if (!ranked.length) {
                hasilCariMember.classList.add('d-none');
                return;
            }

            ranked.forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'member-search-item';
                btn.textContent = item.label;
                btn.addEventListener('click', function() {
                    selectMember.value = item.value;
                    cariMember.value = item.nama;
                    hasilCariMember.classList.add('d-none');
                    if (memberKosongAlert) memberKosongAlert.classList.add('d-none');
                    sinkronkanMemberKeSlide2();
                    filterModelTableBySelectedMember();
                });
                hasilCariMember.appendChild(btn);
            });

            hasilCariMember.classList.remove('d-none');
        }

        cariMember.addEventListener('input', function() {
            renderHasilCariMember(this.value);
        });

        cariMember.addEventListener('focus', function() {
            if (this.value.trim()) {
                renderHasilCariMember(this.value);
            }
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('#panelMemberAda')) {
                hasilCariMember.classList.add('d-none');
            }
        });
    }

    function getActiveMemberId() {
        if (memberMode.value !== 'existing') return '';
        return String(selectMember.value || '').trim();
    }

    function clearSelectedModelRow() {
        selectedModelId.value = '';
        ringkasanModelTerpilihSlide2.textContent = 'Belum dipilih';
        modelTableRows.forEach(row => {
            row.classList.remove('selected-model-row');
            const btn = row.querySelector('.btn-pilih-model');
            if (btn) {
                btn.classList.remove('btn-custom', 'text-white');
                btn.classList.add('btn-outline-success');
                btn.innerHTML = 'Pilih';
            }
        });
    }

    function selectModelRow(row) {
        if (!row) return;
        const mId = row.getAttribute('data-model-id') || '';
        const mNama = row.getAttribute('data-nama') || '-';

        modelTableRows.forEach(r => {
            const isSame = r === row;
            r.classList.toggle('selected-model-row', isSame);
            const btn = r.querySelector('.btn-pilih-model');
            if (btn) {
                btn.classList.toggle('btn-custom', isSame);
                btn.classList.toggle('text-white', isSame);
                btn.classList.toggle('btn-outline-success', !isSame);
                btn.innerHTML = isSame ? '<i class="fa-solid fa-check me-1"></i>Terpilih' : 'Pilih';
            }
        });

        selectedModelId.value = mId;
        ringkasanModelTerpilihSlide2.textContent = mNama;
        hideAlert();
    }

    modelTableRows.forEach(row => {
        row.addEventListener('click', function() {
            selectModelRow(this);
        });
    });

    function filterModelTableBySelectedMember() {
        if (!tbodyModelMember) return;
        const activeMemberId = getActiveMemberId();
        const kw = (cariModel.value || '').toLowerCase().trim();

        if (lastFilteredMemberId !== activeMemberId && !selectedModelId.value) {
            clearSelectedModelRow();
        }
        lastFilteredMemberId = activeMemberId;

        let memberModelCount = 0;
        let visibleCount = 0;

        modelTableRows.forEach(row => {
            const rowMemberId = String(row.getAttribute('data-member-id') || '').trim();
            const isSelectedRow = selectedModelId.value && String(row.getAttribute('data-model-id') ||
                '') === String(selectedModelId.value);
            const belongsToMember = isSelectedRow || (activeMemberId !== '' && rowMemberId ===
                activeMemberId);
            if (belongsToMember) memberModelCount++;

            const hay = row.getAttribute('data-search') || '';
            const matchKw = !kw || hay.includes(kw);
            const show = belongsToMember && matchKw;

            row.classList.toggle('d-none', !show);
            if (show) {
                visibleCount++;
                const numCell = row.querySelector('.row-num');
                if (numCell) numCell.textContent = String(visibleCount);
            }
        });

        if (rowKosongModelMember) {
            const td = rowKosongModelMember.querySelector('td');
            if (!activeMemberId && memberModelCount === 0) {
                rowKosongModelMember.classList.remove('d-none');
                if (td) {
                    td.innerHTML =
                        'Member baru belum memiliki riwayat model pakaian. Silakan klik <strong>Tambah Model Baru</strong> di kanan atas.';
                }
            } else if (memberModelCount === 0) {
                rowKosongModelMember.classList.remove('d-none');
                if (td) {
                    td.innerHTML =
                        'Belum ada riwayat model pakaian untuk member ini. Klik <strong>Tambah Model Baru</strong> di kanan atas untuk membuat model baru.';
                }
            } else if (visibleCount === 0) {
                rowKosongModelMember.classList.remove('d-none');
                if (td) {
                    td.textContent = 'Model pakaian tidak ditemukan untuk kata kunci tersebut.';
                }
            } else {
                rowKosongModelMember.classList.add('d-none');
            }
        }
    }

    // Toggle Model Ada / Baru
    btnModeModelAda.addEventListener('click', function() {
        modelMode.value = 'existing';
        btnModeModelAda.classList.add('btn-custom', 'active');
        btnModeModelAda.classList.remove('btn-outline-secondary');
        btnModeModelBaru.classList.remove('btn-custom', 'active');
        btnModeModelBaru.classList.add('btn-outline-secondary');
        panelModelAda.classList.remove('d-none');
        panelModelBaru.classList.add('d-none');
        sinkronkanMemberKeSlide2();
        filterModelTableBySelectedMember();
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
        const namaBaru = (newNamaModel.value || '').trim();
        ringkasanModelTerpilihSlide2.textContent = namaBaru ? `${namaBaru} (Model Baru)` :
            'Input Model Baru';
    });

    cariModel.addEventListener('input', filterModelTableBySelectedMember);

    // Tabel Rincian Ukuran pada Mode Tambah Model Baru
    function cekKosongUkuranModel() {
        const ada = tbodyUkuranModel.querySelectorAll('tr.row-ukuran-model').length > 0;
        if (rowKosongUkuranModel) rowKosongUkuranModel.style.display = ada ? 'none' : '';
    }

    function tambahBarisUkuranModel(sizeLabel = 'M', namaBagian = '', ukuranCm = '', isCustom = 0) {
        if (rowKosongUkuranModel) rowKosongUkuranModel.style.display = 'none';

        const customVal = Number(isCustom) === 1 ? '1' : '0';
        const tr = document.createElement('tr');
        tr.className = 'row-ukuran-model';
        tr.innerHTML = `
            <td>
                <input type="text" name="new_model_size_label[]"
                    class="form-control form-control-sm text-center fw-semibold inp-sz-label"
                    maxlength="20" placeholder="S / M / L / XL" value="${escapeAttr(sizeLabel)}">
            </td>
            <td>
                <input type="text" name="new_model_nama_bagian[]"
                    class="form-control form-control-sm inp-sz-bagian"
                    maxlength="50" placeholder="Contoh: Lingkar Dada" value="${escapeAttr(namaBagian)}">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="new_model_ukuran_cm[]"
                    class="form-control form-control-sm text-end inp-sz-cm"
                    placeholder="0.00" value="${escapeAttr(ukuranCm)}">
            </td>
            <td>
                <select name="new_model_is_custom[]" class="form-select form-select-sm sel-sz-custom">
                    <option value="0" ${customVal === '0' ? 'selected' : ''}>0 - Standar / Bawaan</option>
                    <option value="1" ${customVal === '1' ? 'selected' : ''}>1 - Diubah / Custom</option>
                </select>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-sz-model" title="Hapus baris">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        tbodyUkuranModel.appendChild(tr);
        cekKosongUkuranModel();
    }

    function sinkronkanUkuranModelBaru() {
        const rows = tbodyUkuranModel.querySelectorAll('tr.row-ukuran-model');
        const listDetail = [];
        const uniqueSizes = [];

        rows.forEach(row => {
            const namaBagian = (row.querySelector('.inp-sz-bagian')?.value || '').trim();
            if (!namaBagian) return;

            let sizeLabel = (row.querySelector('.inp-sz-label')?.value || '').trim();
            if (!sizeLabel) sizeLabel = 'All Size';

            const rawCm = (row.querySelector('.inp-sz-cm')?.value || '').trim();
            const ukuranCm = rawCm !== '' && !Number.isNaN(parseFloat(rawCm)) ? parseFloat(rawCm) :
            0.00;
            const isCustom = row.querySelector('.sel-sz-custom')?.value === '1' ? 1 : 0;

            listDetail.push({
                size_label: sizeLabel,
                nama_bagian: namaBagian,
                ukuran_cm: ukuranCm,
                is_custom: isCustom
            });

            if (!uniqueSizes.includes(sizeLabel)) {
                uniqueSizes.push(sizeLabel);
            }
        });

        const ringkas = uniqueSizes.join(', ');
        if (newModelDetailJson) newModelDetailJson.value = JSON.stringify(listDetail);
        if (newModelUkuranRingkas) newModelUkuranRingkas.value = ringkas;
        if (newModelUkuranDasar) {
            newModelUkuranDasar.value = uniqueSizes.length > 1 ? 'Multi Size' : (uniqueSizes[0] || '');
        }
    }

    if (btnTambahBlokUkuranModel) {
        btnTambahBlokUkuranModel.addEventListener('click', function() {
            const kat = newKategoriModel?.value || 'atasan';
            const daftarBagian = templateBagian[kat] || templateBagian.atasan;
            let label = (inputNewModelSizeLabel?.value || '').trim();

            if (!label) {
                const existingSizes = Array.from(tbodyUkuranModel.querySelectorAll('.inp-sz-label'))
                    .map(el => el.value.trim().toUpperCase());
                const urutan = ['S', 'M', 'L', 'XL', 'XXL'];
                label = urutan.find(s => !existingSizes.includes(s)) || 'M';
            }

            daftarBagian.forEach(bagian => {
                tambahBarisUkuranModel(label, bagian, '', 0);
            });

            if (inputNewModelSizeLabel) {
                inputNewModelSizeLabel.value = '';
                inputNewModelSizeLabel.focus();
            }
            sinkronkanUkuranModelBaru();
        });
    }

    if (btnTambahUkuranModel) {
        btnTambahUkuranModel.addEventListener('click', function() {
            const label = (inputNewModelSizeLabel?.value || '').trim() || 'M';
            tambahBarisUkuranModel(label, '', '', 0);
            sinkronkanUkuranModelBaru();
        });
    }

    if (tbodyUkuranModel) {
        tbodyUkuranModel.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-hapus-sz-model');
            if (!btn) return;
            const tr = btn.closest('tr.row-ukuran-model');
            if (tr) {
                tr.remove();
                cekKosongUkuranModel();
                sinkronkanUkuranModelBaru();
            }
        });

        tbodyUkuranModel.addEventListener('input', sinkronkanUkuranModelBaru);
        tbodyUkuranModel.addEventListener('change', sinkronkanUkuranModelBaru);
    }

    function ekstrakDaftarUkuran(ukuranDasarRaw, detailRaw) {
        const sizes = [];
        const addSize = (s) => {
            const clean = String(s || '').trim();
            if (!clean) return;
            if (!sizes.some(existing => existing.toLowerCase() === clean.toLowerCase())) {
                sizes.push(clean);
            }
        };

        if (detailRaw) {
            try {
                const parsed = typeof detailRaw === 'string' ? JSON.parse(detailRaw) : detailRaw;
                if (Array.isArray(parsed)) {
                    parsed.forEach(item => {
                        if (typeof item === 'string') {
                            addSize(item);
                        } else if (item && typeof item === 'object') {
                            addSize(item.size_label || item.ukuran || item.size || '');
                        }
                    });
                } else if (parsed && typeof parsed === 'object') {
                    Object.keys(parsed).forEach(k => addSize(k));
                }
            } catch (err) {
                // abaikan json invalid
            }
        }

        if (!sizes.length && ukuranDasarRaw) {
            const lower = String(ukuranDasarRaw).trim().toLowerCase();
            if (lower !== 'multi size' && lower !== 'custom') {
                String(ukuranDasarRaw).split(/[,/|;]+/).forEach(part => addSize(part));
            }
        }

        return sizes;
    }

    function renderGridUkuran(sizes) {
        gridSizeQty.innerHTML = '';
        if (!sizes.length) {
            sectionSizeQty.classList.add('d-none');
            return;
        }

        sectionSizeQty.classList.remove('d-none');
        sizes.forEach((sz, idx) => {
            const col = document.createElement('div');
            col.className = 'col-6 col-sm-4 col-md-3';
            col.innerHTML = `
                <label class="form-label small fw-semibold mb-1">${escapeHtml(sz)}</label>
                <input type="number" min="0" value="${idx === 0 ? 1 : 0}"
                    class="form-control form-control-sm text-end qty-per-size"
                    data-size="${escapeAttr(sz)}">
            `;
            gridSizeQty.appendChild(col);
        });

        gridSizeQty.querySelectorAll('.qty-per-size').forEach(inp => {
            inp.addEventListener('input', function() {
                sinkronkanUkuranSlide3();
                hitungTotalSlide3();
            });
        });

        sinkronkanUkuranSlide3();
    }

    function sinkronkanUkuranSlide3() {
        const inputs = gridSizeQty ? Array.from(gridSizeQty.querySelectorAll('.qty-per-size')) : [];
        if (!inputs.length) {
            itemRincianJson.value = JSON.stringify({
                [itemUkuran.value.trim() || 'Ukuran']: parseInt(itemJumlah.value || '0', 10) || 0
            });
            return;
        }

        const rincian = {};
        const ringkasArr = [];
        let totalQty = 0;

        inputs.forEach(inp => {
            const sz = inp.getAttribute('data-size') || '';
            const q = Math.max(0, parseInt(inp.value || '0', 10) || 0);
            if (sz) {
                rincian[sz] = q;
                if (q > 0) {
                    ringkasArr.push(`${sz}: ${q}`);
                    totalQty += q;
                }
            }
        });

        itemRincianJson.value = JSON.stringify(rincian);
        if (ringkasArr.length > 0) {
            itemUkuran.value = ringkasArr.join(', ');
            itemJumlah.value = String(totalQty);
        }
    }

    function hitungTotalSlide3() {
        const qty = Math.max(0, parseInt(itemJumlah.value || '0', 10) || 0);
        const harga = parseRupiah(itemHarga.value || itemHargaDisplay.value || '0');
        const subtotal = qty * harga;

        if (itemSubtotal) itemSubtotal.value = String(subtotal);
        if (itemSubtotalDisplay) itemSubtotalDisplay.value = formatRupiah(subtotal);

        if (totalJumlahItem) totalJumlahItem.value = String(qty);
        if (totalHargaKeseluruhan) totalHargaKeseluruhan.value = String(subtotal);
        if (totalHargaKeseluruhanDisplay) totalHargaKeseluruhanDisplay.value = formatRupiah(subtotal);
    }

    function terapkanModelKeSlide3() {
        const mId = selectedModelId.value;
        const row = modelTableRows.find(r => (r.getAttribute('data-model-id') || '') === mId);
        if (!row) return;

        const namaModel = row.getAttribute('data-nama') || '-';
        const hargaDasar = parseRupiah(row.getAttribute('data-harga') || '0');
        const ukuranDasar = row.getAttribute('data-ukuran') || '';
        const detailJson = row.getAttribute('data-detail') || '[]';
        const modelKey = `existing:${mId}:${hargaDasar}:${ukuranDasar}:${detailJson}`;

        badgeModelTerpilih.textContent = `Model: ${namaModel}`;
        if (lastAppliedModelKey !== modelKey) {
            lastAppliedModelKey = modelKey;
            setRupiahPair(itemHargaDisplay, itemHarga, hargaDasar);
            const sizes = ekstrakDaftarUkuran(ukuranDasar, detailJson);
            if (sizes.length) {
                renderGridUkuran(sizes);
            } else {
                sectionSizeQty.classList.add('d-none');
                gridSizeQty.innerHTML = '';
                itemUkuran.value = ukuranDasar || 'All Size';
            }
        }
        hitungTotalSlide3();
    }

    itemJumlah.addEventListener('input', hitungTotalSlide3);

    if (btnAcakKode && kodeInput) {
        btnAcakKode.addEventListener('click', function() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            const now = new Date();
            const y = now.getFullYear();
            const m = String(now.getMonth() + 1).padStart(2, '0');
            const d = String(now.getDate()).padStart(2, '0');
            let rnd = '';
            for (let i = 0; i < 6; i++) {
                rnd += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            kodeInput.value = `ORD-${y}${m}${d}-${rnd}`;
        });
    }

    form.addEventListener('submit', function(e) {
        sinkronkanUkuranModelBaru();
        sinkronkanUkuranSlide3();
        if (!selectedModelId.value) {
            e.preventDefault();
            showAlert('Model pakaian belum terpilih.');
            goToStep(2);
            return;
        }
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
    filterModelTableBySelectedMember();
    hitungTotalSlide3();
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>