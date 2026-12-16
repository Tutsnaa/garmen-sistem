<?php
// =========================================================
// SLIDE 4: INFORMASI PESANAN & PEMBAYARAN
// =========================================================
?>

<div class="card wizard-card slide-panel d-none" data-slide="4">
    <!-- HEADER -->
    <div class="card-header bg-white py-3">
        <span class="fw-bold text-dark">
            Slide 4 — Informasi Pesanan &amp; Pembayaran
        </span>
    </div>

    <div class="card-body p-4 p-md-5">
        <div class="row g-4">
            <!-- INFORMASI PESANAN -->
            <div class="col-lg-6">
                <h6 class="fw-bold text-dark mb-3">
                    Informasi Pesanan
                </h6>

                <div class="row g-3">
                    <!-- KODE PEMESANAN -->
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

                    <!-- STATUS -->
                    <div class="col-md-6">
                        <label for="statusPemesanan" class="form-label fw-semibold">
                            Status Pemesanan
                        </label>
                        <select id="statusPemesanan" name="status_pemesanan" class="form-select">
                            <option value="Pending" selected>Pending</option>
                            <option value="Sedang Diproses">Sedang Diproses</option>
                            <option value="Sedang Dijahit">Sedang Dijahit</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>

                    <!-- TANGGAL PESAN -->
                    <div class="col-md-6">
                        <label for="tanggalPesan" class="form-label fw-semibold">
                            Tanggal Pesan <span class="text-danger">*</span>
                        </label>
                        <input type="date" id="tanggalPesan" name="tanggal_pesan" class="form-control"
                            value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <!-- DEADLINE -->
                    <div class="col-md-6">
                        <label for="tanggalDeadline" class="form-label fw-semibold">
                            Tanggal Deadline <span class="text-danger">*</span>
                        </label>
                        <input type="date" id="tanggalDeadline" name="tanggal_deadline" class="form-control"
                            min="<?= date('Y-m-d'); ?>" required>
                    </div>
                </div>
            </div>

            <!-- PEMBAYARAN -->
            <div class="col-lg-6">
                <h6 class="fw-bold text-dark mb-3">
                    Pembayaran
                </h6>

                <!-- TOTAL KESELURUHAN -->
                <div class="card border-0 mb-4" style="background-color: #f1f5f3;">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small fw-semibold">
                                    TOTAL KESELURUHAN PESANAN
                                </span>
                                <h4 class="fw-bold mb-0 mt-2" style="color: #2b5748;">
                                    Rp <span id="totalHargaSlide4">0</span>
                                </h4>
                            </div>
                            <div class="rounded-circle p-3" style="background-color: #dce9e2;">
                                <i class="fa-solid fa-receipt fa-xl" style="color: #2b5748;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FORM PEMBAYARAN -->
                <div class="row g-3">
                    <!-- TANGGAL PEMBAYARAN -->
                    <div class="col-md-6">
                        <label for="tanggalPembayaran" class="form-label fw-semibold">
                            Tanggal Pembayaran
                        </label>
                        <input type="date" id="tanggalPembayaran" name="tanggal_pembayaran" class="form-control"
                            value="<?= date('Y-m-d'); ?>">
                    </div>

                    <!-- TIPE PEMBAYARAN -->
                    <div class="col-md-6">
                        <label for="tipePembayaran" class="form-label fw-semibold">
                            Tipe Pembayaran
                        </label>
                        <select id="tipePembayaran" name="tipe_pembayaran" class="form-select">
                            <option value="DP" selected>DP</option>
                            <option value="Pelunasan">Pelunasan</option>
                        </select>
                    </div>

                    <!-- METODE PEMBAYARAN -->
                    <div class="col-md-6">
                        <label for="metodePembayaran" class="form-label fw-semibold">
                            Metode Pembayaran
                        </label>
                        <select name="metode_pembayaran" id="metodePembayaran" class="form-select">
                            <option value="">-- Pilih Metode Pembayaran --</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer</option>
                            <option value="cash">Cash / Tunai</option>
                        </select>
                    </div>

                    <!-- JUMLAH BAYAR -->
                    <div class="col-md-6">
                        <label for="jumlahBayarDisplay" class="form-label fw-semibold">
                            Jumlah Bayar
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" id="jumlahBayarDisplay" class="form-control" inputmode="numeric"
                                autocomplete="off" required>
                            <input type="hidden" name="jumlah_bayar" id="jumlahBayar">
                        </div>
                    </div>

                    <!-- BUKTI PEMBAYARAN -->
                    <div class="col-md-6">
                        <label for="buktiPembayaran" class="form-label fw-semibold">
                            Bukti Pembayaran
                        </label>
                        <input type="file" id="buktiPembayaran" name="bukti_pembayaran" class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,.pdf">
                    </div>

                    <!-- KETERANGAN -->
                    <div class="col-md-6">
                        <label for="keteranganPembayaran" class="form-label fw-semibold">
                            Keterangan Pembayaran
                        </label>
                        <input type="text" id="keteranganPembayaran" name="keterangan_pembayaran" class="form-control"
                            placeholder="Opsional...">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between gap-2">
        <button type="button" class="btn btn-outline-secondary px-4 btn-prev-slide" data-prev="3">
            <i class="fa-solid fa-arrow-left me-1"></i>
            Kembali
        </button>
        <button type="submit" class="btn btn-custom px-4">
            <i class="fa-solid fa-check-circle me-1"></i>
            Simpan Pemesanan
        </button>
    </div>
</div>

<!-- ========================================================= -->
<!-- JAVASCRIPT SLIDE 4 -->
<!-- ========================================================= -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // =====================================================
    // ELEMEN
    // =====================================================

    const totalHargaSlide3 = document.getElementById('totalHargaKeseluruhan');
    const totalHargaSlide4 = document.getElementById('totalHargaSlide4');

    const inputKode = document.getElementById('kodePemesanan');
    const btnAcakKode = document.getElementById('btnAcakKode');

    const jumlahBayarDisplay = document.getElementById('jumlahBayarDisplay');
    const jumlahBayarHidden = document.getElementById('jumlahBayar');

    const tanggalPesan = document.getElementById('tanggalPesan');
    const tanggalDeadline = document.getElementById('tanggalDeadline');

    // =====================================================
    // FORMAT RUPIAH
    // =====================================================

    function formatRupiah(nilai) {
        return new Intl.NumberFormat('id-ID').format(
            Number(nilai)
        );
    }

    // =====================================================
    // SINKRONISASI TOTAL PESANAN
    // =====================================================

    function sinkronisasiTotal() {
        if (!totalHargaSlide3 || !totalHargaSlide4) {
            return;
        }

        const total = Number(totalHargaSlide3.value) || 0;
        totalHargaSlide4.textContent = formatRupiah(total);
    }

    sinkronisasiTotal();

    if (totalHargaSlide3) {
        totalHargaSlide3.addEventListener('input', sinkronisasiTotal);
        totalHargaSlide3.addEventListener('change', sinkronisasiTotal);

        // Memantau perubahan nilai yang dilakukan JavaScript.
        setInterval(sinkronisasiTotal, 300);
    }

    document.addEventListener('wizard:slide-changed', function(event) {
        const nomorSlide =
            event.detail?.slide || event.detail?.nomorSlide;

        if (Number(nomorSlide) === 4) {
            sinkronisasiTotal();
        }
    });

    // =====================================================
    // VALIDASI TANGGAL PESAN DAN DEADLINE
    // =====================================================

    function validasiTanggalDeadline() {
        if (!tanggalPesan || !tanggalDeadline) {
            return;
        }

        // Deadline minimal sama dengan tanggal pesan.
        tanggalDeadline.min = tanggalPesan.value;

        // Kosongkan deadline jika lebih awal dari tanggal pesan.
        if (
            tanggalDeadline.value &&
            tanggalDeadline.value < tanggalPesan.value
        ) {
            tanggalDeadline.value = '';
        }

        tanggalDeadline.setCustomValidity('');
    }

    if (tanggalPesan && tanggalDeadline) {
        tanggalPesan.addEventListener('change', function() {
            validasiTanggalDeadline();
        });

        tanggalDeadline.addEventListener('change', function() {
            if (
                tanggalDeadline.value &&
                tanggalDeadline.value < tanggalPesan.value
            ) {
                tanggalDeadline.setCustomValidity(
                    'Tanggal deadline tidak boleh lebih awal dari tanggal pesan.'
                );

                tanggalDeadline.reportValidity();
                tanggalDeadline.value = '';
            } else {
                tanggalDeadline.setCustomValidity('');
            }
        });

        validasiTanggalDeadline();
    }

    // =====================================================
    // SINKRONISASI JUMLAH PEMBAYARAN
    // =====================================================

    function sinkronisasiJumlahBayar() {
        if (!jumlahBayarDisplay || !jumlahBayarHidden) {
            return;
        }

        // Ambil angka saja.
        const angka = jumlahBayarDisplay.value.replace(/\D/g, '');

        // Simpan angka murni untuk dikirim ke PHP.
        jumlahBayarHidden.value = angka || '0';

        // Format tampilan dengan pemisah ribuan.
        jumlahBayarDisplay.value = formatRupiah(angka || 0);
    }

    if (jumlahBayarDisplay && jumlahBayarHidden) {
        jumlahBayarDisplay.addEventListener(
            'input',
            sinkronisasiJumlahBayar
        );

        jumlahBayarDisplay.addEventListener(
            'change',
            sinkronisasiJumlahBayar
        );

        sinkronisasiJumlahBayar();
    }

    // Pastikan nilai terakhir tersinkronisasi sebelum form dikirim.
    const formPemesanan = jumlahBayarDisplay?.closest('form');

    if (formPemesanan) {
        formPemesanan.addEventListener('submit', function(event) {
            sinkronisasiJumlahBayar();

            // Validasi tanggal sebelum form dikirim.
            if (tanggalPesan && tanggalDeadline) {
                validasiTanggalDeadline();

                if (
                    !tanggalDeadline.value ||
                    tanggalDeadline.value < tanggalPesan.value
                ) {
                    event.preventDefault();

                    tanggalDeadline.setCustomValidity(
                        'Tanggal deadline tidak boleh lebih awal dari tanggal pesan.'
                    );

                    tanggalDeadline.reportValidity();
                    tanggalDeadline.focus();
                }
            }
        });
    }

    // =====================================================
    // ACAK KODE PEMESANAN
    // =====================================================

    async function acakKodePemesanan() {
        if (!inputKode || !btnAcakKode) {
            return;
        }

        const kodeLama = inputKode.value;

        btnAcakKode.disabled = true;

        const iconLama = btnAcakKode.innerHTML;

        btnAcakKode.innerHTML = `
            <span class="spinner-border spinner-border-sm"></span>
        `;

        try {
            const response = await fetch(
                'index.php?action=pemesanan_generate_kode', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Gagal membuat kode pemesanan.'
                );
            }

            const kodeBaru = result.data?.kode_pemesanan;

            if (!kodeBaru) {
                throw new Error(
                    'Server tidak mengembalikan kode pemesanan.'
                );
            }

            inputKode.value = kodeBaru;

            inputKode.dispatchEvent(
                new Event('input', {
                    bubbles: true
                })
            );

            inputKode.dispatchEvent(
                new Event('change', {
                    bubbles: true
                })
            );

            inputKode.classList.add('is-valid');

            setTimeout(function() {
                inputKode.classList.remove('is-valid');
            }, 1500);

        } catch (error) {
            console.error('Acak kode:', error);

            alert(
                error.message || 'Terjadi kesalahan saat mengacak kode.'
            );

            inputKode.value = kodeLama;

        } finally {
            btnAcakKode.disabled = false;
            btnAcakKode.innerHTML = iconLama;
        }
    }

    if (btnAcakKode) {
        btnAcakKode.addEventListener('click', acakKodePemesanan);
    }
});
</script>