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
                 <input type="number" name="items[0][jumlah]" id="itemJumlah" class="form-control text-end fw-bold"
                     min="1" value="1">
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
                     <input type="text" id="totalHargaKeseluruhanDisplay" class="form-control fw-bold bg-light text-end"
                         value="0" readonly>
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
             Lanjut ke Pesanan &amp; Bayar
             <i class="fa-solid fa-arrow-right ms-1"></i>
         </button>
     </div>
 </div>


 <script>
document.addEventListener('DOMContentLoaded', function() {
    // =========================================================
    // ELEMEN SLIDE 3
    // =========================================================
    const selectedModelId = document.getElementById('selectedModelId');
    const modelMode = document.getElementById('modelMode');
    const badgeModel = document.getElementById('badgeModelTerpilih');
    const sectionSizeQty = document.getElementById('sectionSizeQty');
    const gridSizeQty = document.getElementById('gridSizeQty');

    const itemUkuran = document.getElementById('itemUkuran');
    const itemRincianJson = document.getElementById('itemRincianJson');
    const itemJumlah = document.getElementById('itemJumlah');
    const itemHargaDisplay = document.getElementById('itemHargaDisplay');
    const itemHarga = document.getElementById('itemHarga');
    const itemSubtotalDisplay = document.getElementById('itemSubtotalDisplay');
    const itemSubtotal = document.getElementById('itemSubtotal');
    const itemCatatan = document.getElementById('itemCatatan');

    const totalJumlahItem = document.getElementById('totalJumlahItem');
    const totalHargaDisplay = document.getElementById('totalHargaKeseluruhanDisplay');
    const totalHarga = document.getElementById('totalHargaKeseluruhan');

    const btnLanjut = document.querySelector('.slide-panel[data-slide="3"] .btn-next-slide');

    if (!selectedModelId || !itemUkuran || !itemHarga) {
        console.error('Elemen utama Slide 3 tidak ditemukan.');
        return;
    }

    let modelAktif = null;

    // =========================================================
    // FORMAT RUPIAH
    // =========================================================
    function formatRupiah(angka) {
        return new Intl.NumberFormat('id-ID').format(
            Math.max(0, Number(angka) || 0)
        );
    }

    function angkaBersih(nilai) {
        return Number(String(nilai ?? '').replace(/[^\d]/g, '')) || 0;
    }

    // =========================================================
    // AMBIL DATA MODEL DARI SLIDE 2
    // =========================================================
    function ambilDataModel() {
        const idModel = selectedModelId.value;

        if (!idModel) return null;

        // Model yang dipilih dari daftar model lama
        const barisModel = document.querySelector(
            `.model-row-selectable[data-model-id="${CSS.escape(idModel)}"]`
        );

        if (barisModel) {
            let detail = [];

            try {
                detail = JSON.parse(barisModel.dataset.detail || '[]');
            } catch (error) {
                console.error('Gagal membaca detail ukuran model:', error);
            }

            return {
                id: idModel,
                nama: barisModel.dataset.nama || '',
                kategori: barisModel.dataset.kategori || '',
                harga: angkaBersih(barisModel.dataset.harga),
                ukuran: barisModel.dataset.ukuran || '',
                detail: Array.isArray(detail) ? detail : []
            };
        }

        // Model baru yang disimpan melalui AJAX di Slide 2
        if (window.dataModelBaru) {
            return window.dataModelBaru;
        }

        return null;
    }

    // =========================================================
    // BANGUN INPUT JUMLAH PER UKURAN
    // =========================================================
    function tampilkanDaftarUkuran(detailUkuran) {
        gridSizeQty.innerHTML = '';

        const daftarSize = [
            ...new Set(
                detailUkuran
                .map(item => String(item.size_label || '').trim())
                .filter(Boolean)
            )
        ];

        if (!daftarSize.length) {
            sectionSizeQty.classList.add('d-none');
            return;
        }

        sectionSizeQty.classList.remove('d-none');

        daftarSize.forEach((size, index) => {
            const kolom = document.createElement('div');
            kolom.className = 'col-6 col-md-3';

            kolom.innerHTML = `
                <label class="form-label fw-semibold">${escapeHtml(size)}</label>
                <input
                    type="number"
                    class="form-control text-end input-jumlah-size"
                    min="0"
                    value="0"
                    data-size="${escapeHtml(size)}"
                >
            `;

            gridSizeQty.appendChild(kolom);
        });

        gridSizeQty.querySelectorAll('.input-jumlah-size').forEach(input => {
            input.addEventListener('input', hitungTotal);
        });
    }

    // =========================================================
    // ESCAPE HTML
    // =========================================================
    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    // =========================================================
    // HITUNG JUMLAH DAN TOTAL
    // =========================================================
    function hitungTotal() {
        let jumlah = 0;
        const rincian = {};

        const inputSize = gridSizeQty.querySelectorAll('.input-jumlah-size');

        if (inputSize.length) {
            inputSize.forEach(input => {
                const size = input.dataset.size;
                const qty = Math.max(0, parseInt(input.value, 10) || 0);

                rincian[size] = qty;
                jumlah += qty;
            });

            itemUkuran.value = Object.entries(rincian)
                .filter(([, qty]) => qty > 0)
                .map(([size, qty]) => `${size}: ${qty}`)
                .join(', ');

            itemRincianJson.value = JSON.stringify(rincian);
            itemJumlah.value = jumlah;
        } else {
            jumlah = Math.max(1, parseInt(itemJumlah.value, 10) || 1);
            itemJumlah.value = jumlah;
            itemRincianJson.value = JSON.stringify({});
        }

        const harga = angkaBersih(itemHarga.value);
        const subtotal = jumlah * harga;

        itemSubtotal.value = subtotal;
        itemSubtotalDisplay.value = formatRupiah(subtotal);

        totalJumlahItem.value = jumlah;
        totalHarga.value = subtotal;
        totalHargaDisplay.value = formatRupiah(subtotal);
    }

    // =========================================================
    // ISI DATA MODEL KE SLIDE 3
    // =========================================================
    function isiDataModel() {
        const model = ambilDataModel();

        if (!model) {
            badgeModel.textContent = 'Model: Belum dipilih';
            sectionSizeQty.classList.add('d-none');
            gridSizeQty.innerHTML = '';
            itemHarga.value = 0;
            itemHargaDisplay.value = '0';
            return;
        }

        modelAktif = model;

        badgeModel.textContent = `Model: ${model.nama || '-'}`;

        itemHarga.value = Number(model.harga) || 0;
        itemHargaDisplay.value = formatRupiah(model.harga);

        tampilkanDaftarUkuran(model.detail || []);

        // Jika model tidak memiliki ukuran bertingkat
        if (!model.detail || !model.detail.length) {
            itemUkuran.value = model.ukuran || '';
            itemJumlah.value = 1;
        }

        hitungTotal();
    }

    // =========================================================
    // EVENT INPUT
    // =========================================================
    itemJumlah.addEventListener('input', function() {
        if (!gridSizeQty.querySelector('.input-jumlah-size')) {
            hitungTotal();
        }
    });

    itemHargaDisplay.addEventListener('input', function() {
        const harga = angkaBersih(this.value);

        itemHarga.value = harga;
        this.value = formatRupiah(harga);

        hitungTotal();
    });

    // =========================================================
    // VALIDASI SEBELUM LANJUT KE SLIDE 4
    // =========================================================

    btnLanjut?.addEventListener('click', function(event) {
        event.preventDefault();

        const model = ambilDataModel();

        if (!model || !selectedModelId.value) {
            alert('Silakan pilih model pakaian terlebih dahulu.');
            return;
        }

        const harga = Number(itemHarga.value) || 0;
        const jumlah = Number(itemJumlah.value) || 0;
        const inputSize = gridSizeQty.querySelectorAll('.input-jumlah-size');

        if (harga <= 0) {
            alert('Harga satuan harus lebih dari 0.');
            itemHargaDisplay.focus();
            return;
        }

        if (inputSize.length > 0) {
            let totalSize = 0;

            inputSize.forEach(input => {
                totalSize += Math.max(0, Number(input.value) || 0);
            });

            if (totalSize < 1) {
                alert('Isi jumlah minimal satu ukuran.');
                inputSize[0].focus();
                return;
            }

            itemJumlah.value = totalSize;
        } else if (jumlah < 1) {
            alert('Jumlah item minimal 1 pcs.');
            itemJumlah.focus();
            return;
        }

        hitungTotal();

        // Pastikan fungsi navigasi tersedia
        if (typeof window.showSlide === 'function') {
            window.showSlide(4);
        } else {
            alert('Fungsi navigasi slide tidak ditemukan.');
        }
    });

    // =========================================================
    // SINKRONISASI SAAT MASUK SLIDE 3
    // =========================================================
    document.addEventListener('wizard:slide-changed', function(event) {
        const nomorSlide = event.detail?.slide || event.detail?.nomorSlide;

        if (Number(nomorSlide) === 3) {
            isiDataModel();
        }
    });

    // Saat model berubah di Slide 2
    document.addEventListener('model:changed', isiDataModel);

    // Inisialisasi
    isiDataModel();
});
 </script>