
<?php
// app/views/layout/navbar.php
$user = $_SESSION['user'] ?? [
    'nama_lengkap' => 'Pengguna',
    'role'         => 'Pegawai',
    'username'     => 'guest',
];
?>
<style>
    .navbar-custom .navbar-brand {
        font-size: 1rem;
        white-space: nowrap;
    }
    .navbar-custom .navbar-nav {
        gap: 2px !important;
    }
    .navbar-custom .nav-link {
        font-size: .82rem;
        padding: .45rem .5rem !important;
        white-space: nowrap;
    }
    .navbar-custom .nav-link i {
        font-size: .78rem;
    }
    .navbar-user {
        font-size: .75rem;
        white-space: nowrap;
    }
    .navbar-user .badge {
        font-size: .65rem;
    }
    .navbar-custom .btn-logout {
        font-size: .78rem;
        padding: .35rem .65rem;
        white-space: nowrap;
    }
    @media (max-width: 991.98px) {
        .navbar-custom .navbar-nav {
            align-items: stretch !important;
            padding-top: 10px;
        }
        .navbar-custom .nav-link {
            padding: .55rem .25rem !important;
        }
        .navbar-user {
            padding: 8px 4px;
        }
        .navbar-user.border-start {
            border: 0 !important;
            padding-left: 4px !important;
        }
        .navbar-custom .btn-logout {
            margin: 5px 0 10px;
        }
    }
</style>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm sticky-top py-2">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php?action=dashboard">
            <i class="fa-solid fa-scissors me-1"></i> Garmen Sistem
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a href="index.php?action=dashboard" class="nav-link">
                        <i class="fa-solid fa-house me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?action=pemesanan_index" class="nav-link">
                        <i class="fa-solid fa-clipboard-list me-1"></i>Pemesanan
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?action=cek_status" class="nav-link" target="_blank" rel="noopener noreferrer">
                        <i class="fa-solid fa-magnifying-glass-chart me-1"></i>Cek Status
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?action=member" class="nav-link">
                        <i class="fa-solid fa-users me-1"></i>Member
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?action=model_pakaian" class="nav-link">
                        <i class="fa-solid fa-shirt me-1"></i>Model
                    </a>
                </li>
                <?php if (($user['role'] ?? '') === 'Admin'): ?>
                    <li class="nav-item">
                        <a href="index.php?action=pengguna" class="nav-link">
                            <i class="fa-solid fa-user-gear me-1"></i>Pengguna
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item navbar-user border-start border-secondary ps-lg-2 ms-lg-2">
                    <span class="text-white fw-semibold">
                        <?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <span class="badge bg-light text-dark">
                        <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </li>
                <li class="nav-item ms-lg-2">
                    <a href="index.php?action=logout" class="btn btn-danger btn-logout">
                        <i class="fa-solid fa-right-from-bracket me-1"></i>Keluar
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
