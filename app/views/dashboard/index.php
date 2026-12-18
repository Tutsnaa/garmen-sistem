<?php
// app/views/dashboard/index.php
$pageTitle = 'Dashboard';
$user = $_SESSION['user'] ?? [
    'nama_lengkap' => 'Pengguna',
    'role'         => 'Pemilik',
    'username'     => 'guest',
];

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<div class="container my-5">
    <!-- Banner Sambutan -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="p-4 p-md-5 bg-white rounded-4 shadow-sm border-start border-4"
                style="border-color: var(--primary-color) !important;">
                <h2 class="fw-bold text-dark mb-2">Selamat Datang di Panel Utama</h2>
                <p class="text-muted mb-0">
                    Sistem Informasi Pengelolaan Pesanan Garmen &amp; Tailoring. Pilih menu di bawah untuk mengelola
                    data operasional toko.
                </p>
            </div>
        </div>
    </div>

    <!-- Menu Modul -->
    <div class="row g-4">
        <!-- Modul Pemesanan -->
        <div class="col-md-6 col-lg-3">
            <div class="card card-stat p-4 bg-white h-100 d-flex flex-column">
                <div class="d-flex align-items-center mb-3">
                    <div class="brand-icon-box p-3 rounded-3 fs-4 me-3">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </div>
                    <div>
                        <div class="text-muted mb-1 small text-uppercase fw-bold">Modul</div>
                        <h5 class="fw-bold text-dark mb-0">Pemesanan</h5>
                    </div>
                </div>
                <p class="text-muted small mb-4">
                    Kelola pesanan pakaian baru, detail item jahitan, pembayaran DP atau pelunasan, dan status produksi.
                </p>
                <a href="index.php?action=pemesanan_index" class="btn btn-custom btn-sm w-100 mt-auto">
                    Kelola Pemesanan <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <!-- Cek Status Pesanan -->
        <div class="col-md-6 col-lg-3">
            <div class="card card-stat p-4 bg-white h-100 d-flex flex-column">
                <div class="d-flex align-items-center mb-3">
                    <div class="brand-icon-box p-3 rounded-3 fs-4 me-3">
                        <i class="fa-solid fa-magnifying-glass-chart"></i>
                    </div>
                    <div>
                        <div class="text-muted mb-1 small text-uppercase fw-bold">Pelanggan</div>
                        <h5 class="fw-bold text-dark mb-0">Cek Status</h5>
                    </div>
                </div>
                <p class="text-muted small mb-4">
                    Lacak progres jahitan, estimasi deadline, dan sisa pembayaran pesanan menggunakan kode pemesanan.
                </p>
                <a href="index.php?action=cek_status" class="btn btn-custom btn-sm w-100 mt-auto" target="_blank"
                    rel="noopener noreferrer">
                    Buka Halaman Cek <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                </a>
            </div>
        </div>

        <!-- Modul Member -->
        <div class="col-md-6 col-lg-3">
            <div class="card card-stat p-4 bg-white h-100 d-flex flex-column">
                <div class="d-flex align-items-center mb-3">
                    <div class="brand-icon-box p-3 rounded-3 fs-4 me-3">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <div class="text-muted mb-1 small text-uppercase fw-bold">Modul</div>
                        <h5 class="fw-bold text-dark mb-0">Data Member</h5>
                    </div>
                </div>
                <p class="text-muted small mb-4">
                    Daftar pelanggan, PIC, kontak, alamat, dan status keaktifan member.
                </p>
                <a href="index.php?action=member" class="btn btn-custom btn-sm w-100 mt-auto">
                    Kelola Member <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <!-- Modul Model Pakaian -->
        <div class="col-md-6 col-lg-3">
            <div class="card card-stat p-4 bg-white h-100 d-flex flex-column">
                <div class="d-flex align-items-center mb-3">
                    <div class="brand-icon-box p-3 rounded-3 fs-4 me-3">
                        <i class="fa-solid fa-shirt"></i>
                    </div>
                    <div>
                        <div class="text-muted mb-1 small text-uppercase fw-bold">Modul</div>
                        <h5 class="fw-bold text-dark mb-0">Model Pakaian</h5>
                    </div>
                </div>
                <p class="text-muted small mb-4">
                    Katalog jenis pakaian, referensi model, dan estimasi harga dasar jahitan.
                </p>
                <a href="index.php?action=model_pakaian" class="btn btn-custom btn-sm w-100 mt-auto">
                    Kelola Model <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <!-- Modul Pengguna (Khusus Admin) -->
        <?php if (($user['role'] ?? '') === 'Pemilik'): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card card-stat p-4 bg-white h-100 d-flex flex-column">
                <div class="d-flex align-items-center mb-3">
                    <div class="brand-icon-box p-3 rounded-3 fs-4 me-3">
                        <i class="fa-solid fa-user-gear"></i>
                    </div>
                    <div>
                        <div class="text-muted mb-1 small text-uppercase fw-bold">Modul</div>
                        <h5 class="fw-bold text-dark mb-0">Pengguna</h5>
                    </div>
                </div>
                <p class="text-muted small mb-4">
                    Kelola akun admin dan pemilik, hak akses role, serta status akun.
                </p>
                <a href="index.php?action=pengguna" class="btn btn-custom btn-sm w-100 mt-auto">
                    Kelola Pengguna <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>