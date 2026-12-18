<?php
// app/views/member/index.php
// Variabel $members, $pesan, dan $tipe diproses di public/index.php (case 'member')
$pageTitle = 'Data Member';
$members   = $members ?? [];
$pesan     = $pesan ?? ($_GET['pesan'] ?? null);
$tipe      = $tipe ?? (($_GET['tipe'] ?? 'success') === 'danger' ? 'danger' : 'success');

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.member-card {
    border: none;
    border-radius: 0.75rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    background-color: #ffffff;
    overflow: hidden;
}

.member-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #495057;
    background-color: #eef3f1 !important;
    white-space: nowrap;
}

.member-table td {
    font-size: 0.88rem;
    vertical-align: middle;
}
</style>

<div class="container my-5">
    <!-- Header Halaman -->
    <div class="p-4 bg-white rounded-4 shadow-sm border-start border-4 mb-4"
        style="border-color: var(--primary-color) !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-users me-2" style="color: var(--primary-color);"></i>Data Member
                </h3>
                <p class="text-muted small mb-0">
                    Kelola data pelanggan atau instansi, PIC, kontak, alamat, dan status keaktifan member.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?action=dashboard" class="btn btn-outline-secondary btn-sm px-3 py-2">
                    <i class="fa-solid fa-house me-1"></i> Dashboard
                </a>
                <?php if (($_SESSION['user']['role'] ?? '') !== 'Pemilik'): ?>
                <button type="button" class="btn btn-custom btn-sm px-3 py-2" data-bs-toggle="modal"
                    data-bs-target="#modalTambah">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Member
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Alert Pesan -->
    <?php if ($pesan !== null): ?>
    <div class="alert alert-<?= htmlspecialchars($tipe); ?> alert-dismissible fade show rounded-3 shadow-sm"
        role="alert">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php endif; ?>

    <!-- Tabel Data Member -->
    <div class="card member-card">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 member-table">
                <thead>
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th>Nama Lengkap</th>
                        <th>Nama PIC</th>
                        <th>No. Telepon</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th>Keterangan</th>
                        <th class="text-center">Status</th>
                        <?php if (($_SESSION['user']['role'] ?? '') !== 'Pemilik'): ?>
                        <th style="width: 12%;" class="text-center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($members) > 0): ?>
                    <?php $no = 1; foreach ($members as $row): ?>
                    <?php $status = $row['status'] ?? 'Nonaktif'; ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_lengkap'] ?? ''); ?></td>
                        <td><?= htmlspecialchars($row['nama_pic'] ?? '-'); ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($row['no_telepon'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['email'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['alamat'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['keterangan'] ?? '-'); ?></td>
                        <td class="text-center">
                            <?php if ($status === 'Aktif'): ?>
                            <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                            <span class="badge bg-secondary"><?= htmlspecialchars($status); ?></span>
                            <?php endif; ?>
                        </td>
                        <?php if (($_SESSION['user']['role'] ?? '') !== 'Pemilik'): ?>
                        <td class="text-center text-nowrap">
                            <button type="button" class="btn btn-warning btn-sm btn-edit-member" data-bs-toggle="modal"
                                data-bs-target="#modalEditMember" data-id="<?= (int) $row['id']; ?>"
                                data-nama_lengkap="<?= htmlspecialchars($row['nama_lengkap'] ?? '', ENT_QUOTES); ?>"
                                data-nama_pic="<?= htmlspecialchars($row['nama_pic'] ?? '', ENT_QUOTES); ?>"
                                data-no_telepon="<?= htmlspecialchars($row['no_telepon'] ?? '', ENT_QUOTES); ?>"
                                data-email="<?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES); ?>"
                                data-alamat="<?= htmlspecialchars($row['alamat'] ?? '', ENT_QUOTES); ?>"
                                data-keterangan="<?= htmlspecialchars($row['keterangan'] ?? '', ENT_QUOTES); ?>"
                                data-status="<?= htmlspecialchars($status, ENT_QUOTES); ?>" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="index.php?action=member_delete&id=<?= (int) $row['id']; ?>"
                                class="btn btn-danger btn-sm" title="Hapus"
                                onclick="return confirm('Yakin ingin menghapus member ini?')">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Belum ada data member.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Popup Form Tambah & Edit Member -->
<?php
if (is_file(__DIR__ . '/create.php')) {
    require_once __DIR__ . '/create.php';
}
if (is_file(__DIR__ . '/update.php')) {
    require_once __DIR__ . '/update.php';
}
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_GET['open_create']) && $_GET['open_create'] === '1'): ?>
    const modalTambahEl = document.getElementById('modalTambah');
    if (modalTambahEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalTambahEl).show();
    }
    <?php endif; ?>

    const modalEditEl = document.getElementById('modalEditMember');
    if (modalEditEl) {
        modalEditEl.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            if (!button) return;

            document.getElementById('edit_id').value = button.getAttribute('data-id') || '';
            document.getElementById('edit_nama_lengkap').value = button.getAttribute(
                'data-nama_lengkap') || '';
            document.getElementById('edit_nama_pic').value = button.getAttribute('data-nama_pic') ||
                '';
            document.getElementById('edit_no_telepon').value = button.getAttribute(
                'data-no_telepon') || '';
            document.getElementById('edit_email').value = button.getAttribute('data-email') || '';
            document.getElementById('edit_alamat').value = button.getAttribute('data-alamat') || '';
            document.getElementById('edit_keterangan').value = button.getAttribute(
                'data-keterangan') || '';
            document.getElementById('edit_status').value = button.getAttribute('data-status') ||
                'Aktif';
        });
    }
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>