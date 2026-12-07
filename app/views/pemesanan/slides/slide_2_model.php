<?php
// app/views/pemesanan/slides/slide_2_model.php
$modelPakaians = $modelPakaians ?? [];
$members = $members ?? [];
?>
<!-- ========================================================= -->
<!-- SLIDE 2: MODEL PAKAIAN -->
<!-- ========================================================= -->
<div class="card wizard-card slide-panel d-none" data-slide="2">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold text-dark">Slide 2 — Model Pakaian</span>
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-custom active" id="btnModeModelAda">Pilih Model Ada</button>
            <button type="button" class="btn btn-outline-secondary" id="btnModeModelBaru">Tambah Model Baru</button>
        </div>
    </div>
    <div class="card-body p-4 p-md-5">
        <input type="hidden" name="model_mode" id="modelMode" value="existing">
        <input type="hidden" name="items[0][id_model_pakaian]" id="selectedModelId" value="">
        <div class="p-3 rounded-3 border mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2"
            style="background-color:#f4f7f6;">
            <div>
                <div class="small text-muted">Member dari tahap sebelumnya:</div>
                <div class="fw-bold text-dark" id="ringkasanMemberSlide2">-</div>
            </div>
            <div class="text-end">
                <div class="small text-muted">Model terpilih:</div>
                <div class="fw-bold" style="color:var(--primary-color,#2b5748);" id="ringkasanModelTerpilihSlide2">Belum
                    dipilih</div>
            </div>
        </div>

        <!-- MODE PILIH MODEL LAMA -->
        <div id="panelModelAda">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-shirt me-1"
                            style="color:var(--primary-color,#2b5748);"></i>Daftar Model Pakaian Member</h6>
                    <p class="text-muted small mb-0">Pilih model pakaian yang pernah dibuat oleh member ini untuk
                        dipesan kembali.</p>
                </div>
                <div style="min-width:250px;">
                    <input type="text" id="cariModel" class="form-control form-control-sm"
                        placeholder="Filter nama model, kategori, atau ukuran...">
                </div>
            </div>
            <div class="table-responsive border rounded-3">
                <table class="table table-hover table-bordered align-middle mb-0 ukuran-table" id="tabelModelMember">
                    <thead>
                        <tr>
                            <th style="width:6%;" class="text-center">No</th>
                            <th>Nama Model</th>
                            <th>Kategori</th>
                            <th>Ukuran Tersedia</th>
                            <th class="text-end">Harga Dasar</th>
                            <th>Catatan</th>
                            <th style="width:14%;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyModelMember">
                        <?php foreach ($modelPakaians as $mp): ?>
                        <?php
                            $detailRaw = $mp['detail_ukuran'] ?? '[]';
                            if (is_array($detailRaw)) {
                                $detailRaw = json_encode($detailRaw, JSON_UNESCAPED_UNICODE);
                            }
                            $modelMemberId = (string)($mp['id_member'] ?? $mp['member_id'] ?? '');
                            $hargaDasarVal = (float)($mp['harga_dasar'] ?? 0);
                            $kategoriVal = strtolower((string)($mp['kategori'] ?? 'atasan'));
                            $ukuranVal = (string)($mp['ukuran_dasar'] ?? $mp['ukuran'] ?? '');
                            $catatanVal = (string)($mp['catatan'] ?? '');
                            ?>
                        <tr class="model-row-selectable" data-model-id="<?= (int)$mp['id']; ?>"
                            data-member-id="<?= htmlspecialchars($modelMemberId, ENT_QUOTES); ?>"
                            data-kategori="<?= htmlspecialchars($kategoriVal, ENT_QUOTES); ?>"
                            data-nama="<?= htmlspecialchars($mp['nama_model'] ?? '', ENT_QUOTES); ?>"
                            data-harga="<?= htmlspecialchars((string)$hargaDasarVal, ENT_QUOTES); ?>"
                            data-ukuran="<?= htmlspecialchars($ukuranVal, ENT_QUOTES); ?>"
                            data-detail="<?= htmlspecialchars((string)$detailRaw, ENT_QUOTES); ?>"
                            data-search="<?= htmlspecialchars(strtolower(($mp['nama_model'] ?? '') . ' ' . $kategoriVal . ' ' . $ukuranVal . ' ' . $catatanVal), ENT_QUOTES); ?>">
                            <td class="text-center row-num"></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($mp['nama_model'] ?? '-'); ?></td>
                            <td><span
                                    class="badge bg-light text-dark border text-capitalize"><?= htmlspecialchars($kategoriVal); ?></span>
                            </td>
                            <td>
                                <?php if ($ukuranVal !== ''): ?>
                                <span
                                    class="badge bg-light text-dark border"><?= htmlspecialchars($ukuranVal); ?></span>
                                <?php else: ?>
                                <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-semibold">Rp <?= number_format($hargaDasarVal, 0, ',', '.'); ?></td>
                            <td class="small text-muted">
                                <?= htmlspecialchars($catatanVal !== '' ? $catatanVal : '-'); ?></td>
                            <td class="text-center">
                                <button type="button"
                                    class="btn btn-sm btn-outline-success px-3 btn-pilih-model">Pilih</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr id="rowKosongModelMember" class="d-none">
                            <td colspan="7" class="text-center py-4 text-muted small">Silakan pilih member terlebih
                                dahulu pada Slide 1.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODE TAMBAH MODEL BARU -->
        <div id="panelModelBaru" class="d-none">
            <div class="row g-3 mb-4">
                <div class="col-md-5">
                    <label for="newNamaModel" class="form-label fw-semibold">Nama Model <span
                            class="text-danger">*</span></label>
                    <input type="text" id="newNamaModel" name="new_model[nama_model]" class="form-control"
                        maxlength="100" placeholder="Contoh: Kemeja Kerja Lengan Panjang">
                </div>
                <div class="col-md-3">
                    <label for="newKategoriModel" class="form-label fw-semibold">Kategori <span
                            class="text-danger">*</span></label>
                    <select id="newKategoriModel" name="new_model[kategori]" class="form-select">
                        <option value="atasan" selected>Atasan (Baju/Kemeja)</option>
                        <option value="bawahan">Bawahan (Celana/Rok)</option>
                        <option value="terusan">Terusan (Gamis/Dress)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="newModelMember" class="form-label fw-semibold">Member <span
                            class="badge bg-secondary fw-normal ms-1">Otomatis dari Slide 1</span></label>
                    <select id="newModelMember" name="new_model[id_member]" class="form-select">
                        <option value="">-- Pilih Member (Opsional) --</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?= (int)$m['id']; ?>">
                            <?= htmlspecialchars($m['nama_lengkap'] ?? ''); ?>
                            <?= !empty($m['nama_pic']) ? ' - ' . htmlspecialchars($m['nama_pic']) : ''; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="newHargaDasarDisplay" class="form-label fw-semibold">Harga Dasar <span
                            class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="text" id="newHargaDasarDisplay" class="form-control text-end" inputmode="numeric"
                            value="0" autocomplete="off">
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

            <!-- DETAIL UKURAN -->
            <div class="pt-3 border-top">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-ruler me-1"
                                style="color:var(--primary-color,#2b5748);"></i>Rincian Ukuran per Size</h6>
                        <p class="text-muted small mb-0">Klik <strong>Blok Ukuran</strong> untuk membuat bagian sesuai
                            kategori atau <strong>1 Baris</strong> untuk menambah manual.</p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <input type="text" id="inputNewModelSizeLabel" class="form-control form-control-sm"
                            style="width:120px;" placeholder="Size (S/M/L)">
                        <button type="button" class="btn btn-custom btn-sm px-3 py-2" id="btnTambahBlokUkuranModel"><i
                                class="fa-solid fa-layer-group me-1"></i> Blok Ukuran</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2"
                            id="btnTambahUkuranModel"><i class="fa-solid fa-plus me-1"></i> 1 Baris</button>
                    </div>
                </div>
                <div class="table-responsive border rounded-3">
                    <table class="table table-hover table-bordered align-middle mb-0 ukuran-table"
                        id="tabelDetailUkuranModel">
                        <thead>
                            <tr>
                                <th style="width:16%;">Ukuran</th>
                                <th style="width:32%;">Nama Bagian</th>
                                <th style="width:20%;">Ukuran (cm)</th>
                                <th style="width:22%;">Jenis Ukuran</th>
                                <th style="width:10%;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyUkuranModel">
                            <tr id="rowKosongUkuranModel">
                                <td colspan="5" class="text-center py-4 text-muted small">Belum ada rincian ukuran. Klik
                                    <strong>Blok Ukuran</strong> atau <strong>1 Baris</strong> untuk mengisi.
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
        <button type="button" class="btn btn-outline-secondary px-4 btn-prev-slide" data-prev="1"><i
                class="fa-solid fa-arrow-left me-1"></i> Kembali</button>
        <button type="button" class="btn btn-custom px-4 btn-next-slide" data-next="3">Lanjut ke Ukuran &amp; Item <i
                class="fa-solid fa-arrow-right ms-1"></i></button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ELEMENT SLIDE 2
    const selectMember = document.getElementById('selectMember');
    const memberMode = document.getElementById('memberMode');
    const newMemberId = document.getElementById('newMemberId');
    const tbodyModel = document.getElementById('tbodyModelMember');
    const cariModel = document.getElementById('cariModel');
    const rowKosongModel = document.getElementById('rowKosongModelMember');
    const ringkasanMember = document.getElementById('ringkasanMemberSlide2');
    const ringkasanModel = document.getElementById('ringkasanModelTerpilihSlide2');
    const selectedModelId = document.getElementById('selectedModelId');
    const newModelMember = document.getElementById('newModelMember');
    const btnModeAda = document.getElementById('btnModeModelAda');
    const btnModeBaru = document.getElementById('btnModeModelBaru');
    const panelModelAda = document.getElementById('panelModelAda');
    const panelModelBaru = document.getElementById('panelModelBaru');
    const modelModeInput = document.getElementById('modelMode');
    let modelTerpilih = null;


    // ==========================================
    // SIMPAN MODEL BARU DAN LANJUT KE SLIDE 3
    // ==========================================
    const btnLanjutSlide2 = document.querySelector('[data-slide="2"] .btn-next-slide');

    btnLanjutSlide2?.addEventListener('click', async function() {
        const mode = modelModeInput?.value || 'existing';

        if (mode === 'existing') {
            if (!selectedModelId?.value) {
                alert('Silakan pilih model pakaian terlebih dahulu.');
                return;
            }

            if (typeof window.showSlide === 'function') {
                window.showSlide(3);
            } else {
                alert('Fungsi navigasi showSlide() belum tersedia.');
            }
            return;
        }

        const namaModel = document.getElementById('newNamaModel');
        const kategoriModel = document.getElementById('newKategoriModel');
        const hargaModel = document.getElementById('newHargaDasar');
        const fotoModel = document.getElementById('newFotoSampel');
        const catatanModel = document.getElementById('newCatatanModel');

        if (!namaModel?.value.trim()) {
            alert('Nama model pakaian wajib diisi.');
            namaModel?.focus();
            return;
        }

        if (!kategoriModel?.value) {
            alert('Silakan pilih kategori model pakaian.');
            kategoriModel?.focus();
            return;
        }

        sinkronkanHarga();

        if (!hargaModel?.value || Number(hargaModel.value) <= 0) {
            alert('Harga dasar harus lebih dari 0.');
            hargaDisplay?.focus();
            return;
        }

        sinkronMemberModelBaru();
        sinkronkanDataUkuran();

        const idMember = getMemberAktif();

        if (!idMember) {
            alert('Silakan pilih atau simpan member terlebih dahulu pada Slide 1.');
            return;
        }

        const barisUkuran = tbodyUkuran?.querySelectorAll('tr.row-ukuran') || [];

        for (const row of barisUkuran) {
            const namaBagian = row.querySelector('.input-nama-bagian');
            const ukuranCm = row.querySelector('.input-ukuran-cm');
            const sizeLabel = row.querySelector('.input-size-label');

            if (!sizeLabel?.value.trim()) {
                alert('Label ukuran wajib diisi.');
                sizeLabel?.focus();
                return;
            }

            if (!namaBagian?.value.trim()) {
                alert('Nama bagian ukuran wajib diisi.');
                namaBagian?.focus();
                return;
            }

            if (ukuranCm?.value === '' || !Number.isFinite(Number(ukuranCm.value)) || Number(
                    ukuranCm.value) < 0) {
                alert('Ukuran dalam cm wajib diisi dengan angka yang valid.');
                ukuranCm?.focus();
                return;
            }
        }

        // Siapkan data untuk ModelPakaianController::storeAjax().
        const formData = new FormData();
        formData.append('id_member', idMember);
        formData.append('nama_model', namaModel.value.trim());
        formData.append('kategori', kategoriModel.value);
        formData.append('harga_dasar', hargaModel.value);
        formData.append('ukuran_dasar', ukuranDasarHidden?.value || '');
        formData.append('ukuran', ukuranRingkasHidden?.value || '');
        formData.append('catatan', catatanModel?.value.trim() || '');
        formData.append('detail_ukuran', detailUkuranJson?.value || '[]');

        if (fotoModel?.files?.length) {
            formData.append('foto_sampel', fotoModel.files[0]);
        }

        const teksTombol = btnLanjutSlide2.innerHTML;
        btnLanjutSlide2.disabled = true;
        btnLanjutSlide2.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

        try {
            const response = await fetch('index.php?action=model_pakaian_store_ajax', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Gagal menyimpan model pakaian.');
            }

            const idModelBaru = Number(result.data?.id || 0);

            if (idModelBaru <= 0) {
                throw new Error('Model tersimpan, tetapi ID model tidak diterima dari server.');
            }

            // Masukkan ID model baru ke detail pemesanan.
            selectedModelId.value = idModelBaru;

            // Perbarui ringkasan model.
            if (ringkasanModel) {
                ringkasanModel.textContent = result.data.nama_model || namaModel.value.trim();
            }

            // Cegah penyimpanan ulang jika tombol diklik lagi.
            modelModeInput.value = 'existing';

            alert(result.message || 'Model pakaian berhasil disimpan.');

            if (typeof window.showSlide === 'function') {
                window.showSlide(3);
            } else {
                alert('Model berhasil disimpan, tetapi fungsi navigasi Slide 3 tidak tersedia.');
            }

        } catch (error) {
            console.error('Simpan model pakaian:', error);
            alert(error.message || 'Terjadi kesalahan saat menyimpan model pakaian.');
        } finally {
            btnLanjutSlide2.disabled = false;
            btnLanjutSlide2.innerHTML = teksTombol;
        }
    });

    function getMemberAktif() {
        if (memberMode?.value === 'new') return newMemberId?.value || '';
        return selectMember?.value || '';
    }

    function getNamaMember() {
        if (memberMode?.value === 'new') {
            return document.getElementById('newMemberNama')?.value.trim() || 'Member Baru';
        }
        if (selectMember && selectMember.selectedIndex > 0) {
            return selectMember.options[selectMember.selectedIndex].text.trim();
        }
        return '-';
    }

    function filterModelMember() {
        if (!tbodyModel) return;
        const memberId = String(getMemberAktif());
        const keyword = cariModel?.value.trim().toLowerCase() || '';
        const rows = Array.from(tbodyModel.querySelectorAll('.model-row-selectable'));
        let jumlahTampil = 0;

        rows.forEach(function(row) {
            const cocokMember = memberId !== '' && String(row.dataset.memberId || '') === memberId;
            const cocokPencarian = keyword === '' || String(row.dataset.search || '').includes(keyword);
            const tampil = cocokMember && cocokPencarian;
            row.classList.toggle('d-none', !tampil);
            if (tampil) {
                jumlahTampil++;
                const nomor = row.querySelector('.row-num');
                if (nomor) nomor.textContent = jumlahTampil;
            }
        });

        if (rowKosongModel) {
            rowKosongModel.classList.toggle('d-none', jumlahTampil > 0);
            const pesan = rowKosongModel.querySelector('td');
            if (pesan) {
                if (!memberId) pesan.textContent = 'Silakan pilih member terlebih dahulu pada Slide 1.';
                else if (keyword && jumlahTampil === 0) pesan.textContent =
                    'Model tidak ditemukan berdasarkan pencarian.';
                else pesan.innerHTML =
                    'Member ini belum memiliki riwayat model pakaian. Klik <strong>Tambah Model Baru</strong> untuk membuat model baru.';
            }
        }

        if (ringkasanMember) ringkasanMember.textContent = getNamaMember();

        if (modelTerpilih && String(modelTerpilih.dataset.memberId) !== memberId) {
            modelTerpilih = null;
            if (selectedModelId) selectedModelId.value = '';
            if (ringkasanModel) ringkasanModel.textContent = 'Belum dipilih';
            rows.forEach(function(row) {
                row.classList.remove('table-success');
                const btn = row.querySelector('.btn-pilih-model');
                if (btn) {
                    btn.classList.remove('active');
                    btn.textContent = 'Pilih';
                }
            });
        }
    }

    cariModel?.addEventListener('input', filterModelMember);

    tbodyModel?.addEventListener('click', function(event) {
        const tombol = event.target.closest('.btn-pilih-model');
        if (!tombol) return;
        const row = tombol.closest('.model-row-selectable');
        if (!row || row.classList.contains('d-none')) return;

        const memberId = String(getMemberAktif());
        if (!memberId || String(row.dataset.memberId) !== memberId) {
            alert('Model ini bukan milik member yang dipilih.');
            return;
        }

        tbodyModel.querySelectorAll('.model-row-selectable').forEach(function(item) {
            item.classList.remove('table-success');
            const btn = item.querySelector('.btn-pilih-model');
            if (btn) {
                btn.classList.remove('active');
                btn.textContent = 'Pilih';
            }
        });

        row.classList.add('table-success');
        tombol.classList.add('active');
        tombol.textContent = 'Dipilih';
        modelTerpilih = row;
        if (selectedModelId) selectedModelId.value = row.dataset.modelId || '';
        if (ringkasanModel) ringkasanModel.textContent = row.dataset.nama || 'Model terpilih';
    });

    function sinkronMemberModelBaru() {
        if (newModelMember) newModelMember.value = getMemberAktif();
    }

    function toggleModeModel(mode) {
        const isExisting = mode === 'existing';
        if (modelModeInput) modelModeInput.value = mode;
        panelModelAda?.classList.toggle('d-none', !isExisting);
        panelModelBaru?.classList.toggle('d-none', isExisting);
        btnModeAda?.classList.toggle('btn-custom', isExisting);
        btnModeAda?.classList.toggle('active', isExisting);
        btnModeAda?.classList.toggle('btn-outline-secondary', !isExisting);
        btnModeBaru?.classList.toggle('btn-custom', !isExisting);
        btnModeBaru?.classList.toggle('active', !isExisting);
        btnModeBaru?.classList.toggle('btn-outline-secondary', isExisting);
        if (!isExisting) sinkronMemberModelBaru();
    }

    btnModeAda?.addEventListener('click', () => toggleModeModel('existing'));
    btnModeBaru?.addEventListener('click', () => toggleModeModel('new'));
    selectMember?.addEventListener('change', function() {
        filterModelMember();
        sinkronMemberModelBaru();
    });
    document.addEventListener('member:changed', function() {
        filterModelMember();
        sinkronMemberModelBaru();
    });
    document.addEventListener('wizard:slide-changed', function(event) {
        if (event.detail?.slide === 2) {
            filterModelMember();
            sinkronMemberModelBaru();
        }
    });

    // ==========================================
    // PENGELOLAAN UKURAN MODEL BARU
    // ==========================================
    const hargaDisplay = document.getElementById('newHargaDasarDisplay');
    const hargaHidden = document.getElementById('newHargaDasar');
    const kategoriSelect = document.getElementById('newKategoriModel');
    const inputLabelUkuran = document.getElementById('inputNewModelSizeLabel');
    const btnTambahBlok = document.getElementById('btnTambahBlokUkuranModel');
    const btnTambahSatu = document.getElementById('btnTambahUkuranModel');
    const tbodyUkuran = document.getElementById('tbodyUkuranModel');
    const rowKosongUkuran = document.getElementById('rowKosongUkuranModel');
    const detailUkuranJson = document.getElementById('newModelDetailJson');
    const ukuranDasarHidden = document.getElementById('newModelUkuranDasar');
    const ukuranRingkasHidden = document.getElementById('newModelUkuranRingkas');

    const templateBagian = {
        atasan: ['Lingkar Dada', 'Lebar Bahu', 'Panjang Baju', 'Panjang Lengan'],
        bawahan: ['Lingkar Pinggang', 'Lingkar Pinggul', 'Lingkar Paha', 'Panjang Celana'],
        terusan: ['Lingkar Dada', 'Lebar Bahu', 'Lingkar Pinggang', 'Panjang Baju', 'Panjang Lengan']
    };

    function formatRupiahInput(rawVal) {
        const digitsOnly = String(rawVal ?? '').replace(/\D/g, '');
        if (!digitsOnly) return '0';
        return parseInt(digitsOnly, 10).toLocaleString('id-ID');
    }

    function sinkronkanHarga() {
        if (!hargaDisplay || !hargaHidden) return;
        const digitsOnly = String(hargaDisplay.value ?? '').replace(/\D/g, '');
        const numericVal = digitsOnly ? parseInt(digitsOnly, 10) : 0;
        hargaDisplay.value = formatRupiahInput(numericVal);
        hargaHidden.value = String(numericVal);
    }

    hargaDisplay?.addEventListener('input', sinkronkanHarga);
    hargaDisplay?.addEventListener('blur', sinkronkanHarga);
    sinkronkanHarga();

    function escapeAttr(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function cekBarisKosongUkuran() {
        if (!tbodyUkuran) return;
        const adaBaris = tbodyUkuran.querySelectorAll('tr.row-ukuran').length > 0;
        if (rowKosongUkuran) rowKosongUkuran.style.display = adaBaris ? 'none' : '';
    }

    function tambahBarisUkuran(sizeLabel = 'M', namaBagian = '', ukuranCm = '', isCustom = 0) {
        if (!tbodyUkuran) return;
        if (rowKosongUkuran) rowKosongUkuran.style.display = 'none';
        const customVal = Number(isCustom) === 1 ? '1' : '0';
        const tr = document.createElement('tr');
        tr.className = 'row-ukuran';
        tr.innerHTML = `
            <td>
                <input type="text" name="new_model[detail_size_label][]" class="form-control form-control-sm text-center fw-semibold input-size-label" maxlength="20" placeholder="S / M / L / XL" value="${escapeAttr(sizeLabel)}" required>
            </td>
            <td>
                <input type="text" name="new_model[detail_nama_bagian][]" class="form-control form-control-sm input-nama-bagian" maxlength="50" placeholder="Contoh: Lingkar Dada" value="${escapeAttr(namaBagian)}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="new_model[detail_ukuran_cm][]" class="form-control form-control-sm text-end input-ukuran-cm" placeholder="0.00" value="${escapeAttr(ukuranCm)}" required>
            </td>
            <td>
                <select name="new_model[detail_is_custom][]" class="form-select form-select-sm select-is-custom">
                    <option value="0" ${customVal === '0' ? 'selected' : ''}>0 - Standar / Bawaan</option>
                    <option value="1" ${customVal === '1' ? 'selected' : ''}>1 - Diubah / Custom</option>
                </select>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-ukuran" title="Hapus baris"><i class="fa-solid fa-trash"></i></button>
            </td>
        `;
        tbodyUkuran.appendChild(tr);
        cekBarisKosongUkuran();
        sinkronkanDataUkuran();
    }

    function sinkronkanDataUkuran() {
        if (!tbodyUkuran) return;
        const rows = tbodyUkuran.querySelectorAll('tr.row-ukuran');
        const listDetail = [];
        const daftarSize = [];

        rows.forEach(function(row) {
            const namaBagian = (row.querySelector('.input-nama-bagian')?.value || '').trim();
            if (!namaBagian) return;
            let sizeLabel = (row.querySelector('.input-size-label')?.value || '').trim();
            if (!sizeLabel) sizeLabel = 'All Size';
            const rawCm = (row.querySelector('.input-ukuran-cm')?.value || '').trim();
            const ukuranCm = rawCm !== '' && !Number.isNaN(parseFloat(rawCm)) ? parseFloat(rawCm) :
                0.00;
            const isCustom = row.querySelector('.select-is-custom')?.value === '1' ? 1 : 0;

            listDetail.push({
                size_label: sizeLabel,
                nama_bagian: namaBagian,
                ukuran_cm: ukuranCm,
                is_custom: isCustom
            });

            if (!daftarSize.includes(sizeLabel)) daftarSize.push(sizeLabel);
        });

        if (detailUkuranJson) detailUkuranJson.value = JSON.stringify(listDetail);
        if (ukuranRingkasHidden) ukuranRingkasHidden.value = daftarSize.join(', ');
        if (ukuranDasarHidden) ukuranDasarHidden.value = daftarSize.length === 1 ? daftarSize[0] : (daftarSize
            .length > 1 ? 'Multi Size' : '');
    }

    btnTambahBlok?.addEventListener('click', function() {
        const kat = kategoriSelect?.value || 'atasan';
        const daftarBagian = templateBagian[kat] || templateBagian.atasan;
        let label = (inputLabelUkuran?.value || '').trim();

        if (!label) {
            const existingSizes = Array.from(tbodyUkuran.querySelectorAll('.input-size-label'))
                .map(el => el.value.trim().toUpperCase());
            const urutan = ['S', 'M', 'L', 'XL', 'XXL'];
            label = urutan.find(size => !existingSizes.includes(size)) || 'M';
        }

        daftarBagian.forEach(function(bagian) {
            tambahBarisUkuran(label, bagian, '', 0);
        });

        if (inputLabelUkuran) {
            inputLabelUkuran.value = '';
            inputLabelUkuran.focus();
        }
    });

    btnTambahSatu?.addEventListener('click', function() {
        const label = (inputLabelUkuran?.value || '').trim() || 'M';
        tambahBarisUkuran(label, '', '', 0);
        if (inputLabelUkuran) inputLabelUkuran.value = '';
    });

    tbodyUkuran?.addEventListener('click', function(event) {
        const btnHapus = event.target.closest('.btn-hapus-ukuran');
        if (!btnHapus) return;
        const tr = btnHapus.closest('tr.row-ukuran');
        if (tr) {
            tr.remove();
            cekBarisKosongUkuran();
            sinkronkanDataUkuran();
        }
    });

    tbodyUkuran?.addEventListener('input', function(event) {
        if (event.target.closest('tr.row-ukuran')) sinkronkanDataUkuran();
    });

    tbodyUkuran?.addEventListener('change', function(event) {
        if (event.target.closest('tr.row-ukuran')) sinkronkanDataUkuran();
    });

    document.getElementById('formPemesanan')?.addEventListener('submit', function() {
        sinkronkanHarga();
        sinkronkanDataUkuran();
    });

    // INISIALISASI
    filterModelMember();
    sinkronMemberModelBaru();
    cekBarisKosongUkuran();
    sinkronkanDataUkuran();
});
</script>