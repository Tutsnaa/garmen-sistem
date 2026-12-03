<?php
// app/views/pengguna/index.php
$pageTitle    = 'Data Pengguna';
$penggunaList = $penggunaList ?? [];
$pesan        = $pesan ?? ($_GET['pesan'] ?? null);
$tipe         = $tipe ?? (($_GET['tipe'] ?? 'success') === 'danger' ? 'danger' : 'success');

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/navbar.php';
?>

<style>
.pengguna-card {
    border: none;
    border-radius: 0.75rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    background-color: #ffffff;
    overflow: hidden;
}

.pengguna-table th {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #495057;
    background-color: #eef3f1 !important;
    white-space: nowrap;
}

.pengguna-table td {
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
                    <i class="fa-solid fa-user-gear me-2" style="color: var(--primary-color);"></i>Data Pengguna
                </h3>
                <p class="text-muted small mb-0">
                    Kelola akun pengguna sistem, hak akses role (`Admin` / `Pegawai`), kontak, dan status aktif.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?action=dashboard" class="btn btn-outline-secondary btn-sm px-3 py-2">
                    <i class="fa-solid fa-house me-1"></i> Dashboard
                </a>
                <button type="button" class="btn btn-custom btn-sm px-3 py-2" data-bs-toggle="modal"
                    data-bs-target="#modalTambahPengguna">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Pengguna
                </button>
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

    <!-- Tabel Data Pengguna -->
    <div class="card pengguna-card">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 pengguna-table">
                <thead>
                    <tr>
                        <th style="width: 5%;" class="text-center">No</th>
                        <th>Nama Lengkap</th>
                        <th>Nama Pengguna</th>
                        <th>Email</th>
                        <th>No. Telepon</th>
                        <th class="text-center">Role</th>
                        <th class="text-center">Status</th>
                        <th style="width: 12%;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($penggunaList) > 0): ?>
                    <?php $no = 1; foreach ($penggunaList as $row): ?>
                    <?php
                        $role   = $row['role'] ?? 'Pegawai';
                        $status = $row['status'] ?? 'Nonaktif';
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_lengkap'] ?? ''); ?></td>
                        <td><?= htmlspecialchars($row['nama_pengguna'] ?? ''); ?></td>
                        <td><?= htmlspecialchars($row['email'] ?? '-'); ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($row['no_telepon'] ?? '-'); ?></td>
                        <td class="text-center">
                            <span class="badge <?= $role === 'Admin' ? 'bg-primary' : 'bg-info text-dark'; ?>">
                                <?= htmlspecialchars($role); ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <?php if ($status === 'Aktif'): ?>
                            <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                            <span class="badge bg-secondary"><?= htmlspecialchars($status); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-nowrap">
                            <button type="button" class="btn btn-warning btn-sm btn-edit-pengguna"
                                data-id="<?= (int) $row['id']; ?>"
                                data-nama-lengkap="<?= htmlspecialchars($row['nama_lengkap'] ?? '', ENT_QUOTES); ?>"
                                data-nama-pengguna="<?= htmlspecialchars($row['nama_pengguna'] ?? '', ENT_QUOTES); ?>"
                                data-email="<?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES); ?>"
                                data-no-telepon="<?= htmlspecialchars($row['no_telepon'] ?? '', ENT_QUOTES); ?>"
                                data-role="<?= htmlspecialchars($role, ENT_QUOTES); ?>"
                                data-status="<?= htmlspecialchars($status, ENT_QUOTES); ?>" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="index.php?action=pengguna_delete&id=<?= (int) $row['id']; ?>"
                                class="btn btn-danger btn-sm" title="Hapus"
                                onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="fa-regular fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
                            Belum ada data pengguna.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Popup Form Tambah & Edit Pengguna -->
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
    const editModalEl = document.getElementById('modalEditPengguna');
    const editFormEl = document.getElementById('formEditPengguna');

    document.querySelectorAll('.btn-edit-pengguna').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;

            if (editFormEl && id) {
                editFormEl.action = 'index.php?action=pengguna_update&id=' + encodeURIComponent(
                    id);
            }

            const editIdInp = document.getElementById('edit_id');
            if (editIdInp) editIdInp.value = id || '';

            document.getElementById('edit_nama_lengkap').value = this.dataset.namaLengkap || '';
            document.getElementById('edit_nama_pengguna').value = this.dataset.namaPengguna ||
                '';
            document.getElementById('edit_email').value = this.dataset.email || '';
            document.getElementById('edit_no_telepon').value = this.dataset.noTelepon || '';
            document.getElementById('edit_role').value = this.dataset.role || 'Pegawai';
            document.getElementById('edit_status').value = this.dataset.status || 'Aktif';
            const sandiInp = document.getElementById('edit_kata_sandi');
            if (sandiInp) sandiInp.value = '';

            if (editModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(editModalEl).show();
            }
        });
    });

    <?php if (isset($_GET['open_create']) && $_GET['open_create'] === '1'): ?>
    const createModalEl = document.getElementById('modalTambahPengguna');
    if (createModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(createModalEl).show();
    }
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>