<?php
// app/views/layout/navbar.php
$user = $_SESSION['user'] ?? [
    'nama_lengkap' => 'Pengguna',
    'role'         => 'Pegawai',
    'username'     => 'guest',
];
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php?action=dashboard">
            <i class="fa-solid fa-scissors me-2"></i> Garmen Sistem
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center gap-2">
                <li class="nav-item me-lg-2 text-white-50 small">
                    <span class="text-white fw-semibold"><?= htmlspecialchars($user['nama_lengkap']); ?></span>
                    <span class="badge bg-light text-dark ms-1"><?= htmlspecialchars($user['role']); ?></span>
                </li>
                <li class="nav-item">
                    <a href="index.php?action=logout" class="btn btn-danger btn-sm px-3">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Keluar
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>