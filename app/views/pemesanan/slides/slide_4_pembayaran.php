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

                        <input type="date" id="tanggalDeadline" name="tanggal_deadline" class="form-control" required>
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

                    <!-- JENIS PEMBAYARAN -->
                    <div class="col-md-6">
                        <label for="jenisPembayaran" class="form-label fw-semibold">
                            Jenis Pembayaran <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="jenis_pembayaran" id="jenisPembayaran" class="form-control"
                            maxlength="50" placeholder="Contoh: Transfer BCA, Tunai, QRIS" required>
                    </div>

                    <!-- JUMLAH BAYAR -->
                    <div class="col-md-6">
                        <label for="jumlahBayarDisplay" class="form-label fw-semibold">
                            Jumlah Bayar
                        </label>

                        <div class="input-group">
                            <span class="input-group-text">Rp</span>

                            <input type="text" id="jumlahBayarDisplay" class="form-control text-end" inputmode="numeric"
                                value="0" autocomplete="off">
                        </div>

                        <input type="hidden" name="jumlah_bayar" id="jumlahBayar" value="0">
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
<!-- JAVASCRIPT SLIDE 4                                       -->
<!-- ========================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    // =====================================================
    // ELEMEN TOTAL SLIDE 3 DAN SLIDE 4
    // =====================================================
    const totalHargaSlide3 = document.getElementById('totalHargaKeseluruhan');
    const totalHargaSlide4 = document.getElementById('totalHargaSlide4');

    // =====================================================
    // FORMAT RUPIAH
    // =====================================================
    function formatRupiah(nilai) {
        return new Intl.NumberFormat('id-ID').format(
            Number(nilai) || 0
        );
    }

    // =====================================================
    // SINKRONISASI TOTAL KESELURUHAN
    // =====================================================
    function sinkronisasiTotal() {

        if (!totalHargaSlide3 || !totalHargaSlide4) {
            console.warn('Elemen total Slide 3 atau Slide 4 tidak ditemukan.');
            return;
        }

        const total = Number(totalHargaSlide3.value) || 0;

        totalHargaSlide4.textContent = formatRupiah(total);
    }

    // =====================================================
    // SAAT HALAMAN DIMUAT
    // =====================================================
    sinkronisasiTotal();

    // =====================================================
    // SAAT TOTAL SLIDE 3 BERUBAH
    // =====================================================
    if (totalHargaSlide3) {

        const observer = new MutationObserver(sinkronisasiTotal);

        observer.observe(totalHargaSlide3, {
            attributes: true,
            attributeFilter: ['value']
        });

        // Perubahan properti value melalui JavaScript
        const inputAsli = totalHargaSlide3;

        setInterval(function() {
            sinkronisasiTotal();
        }, 300);
    }

    // =====================================================
    // SAAT MASUK SLIDE 4
    // =====================================================
    document.addEventListener('wizard:slide-changed', function(event) {

        const nomorSlide = event.detail?.slide || event.detail?.nomorSlide;

        if (Number(nomorSlide) === 4) {
            sinkronisasiTotal();
        }

    });

});
</script>