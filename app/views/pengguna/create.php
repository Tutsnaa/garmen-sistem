<?php
// app/views/pengguna/create.php
// Dipanggil di dalam app/views/pengguna/index.php sebagai popup modal
?>
<div class="modal fade" id="modalTambahPengguna" tabindex="-1" aria-labelledby="modalTambahPenggunaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-3 shadow">
            <form action="index.php?action=pengguna_store" method="POST" id="formTambahPengguna" autocomplete="off">
                <div class="modal-header py-3" style="background-color: var(--primary-color, #2b5748); color: #fff;">
                    <h5 class="modal-title fw-bold" id="modalTambahPenggunaLabel">
                        <i class="fa-solid fa-user-plus me-2"></i>Tambah Pengguna Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="create_nama_lengkap" class="form-label fw-semibold mb-1">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="create_nama_lengkap" name="nama_lengkap" class="form-control"
                                maxlength="100" placeholder="Contoh: Budi Santoso" required>
                        </div>

                        <div class="col-md-6">
                            <label for="create_nama_pengguna" class="form-label fw-semibold mb-1">
                                Nama Pengguna <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="create_nama_pengguna" name="nama_pengguna" class="form-control"
                                maxlength="50" placeholder="Contoh: budi_pemilik" required>
                        </div>

                        <div class="col-md-6">
                            <label for="create_email" class="form-label fw-semibold mb-1">
                                Email <span class="text-danger">*</span>
                            </label>
                            <input type="email" id="create_email" name="email" class="form-control" maxlength="100"
                                placeholder="nama@email.com" required>
                        </div>

                        <div class="col-md-6">
                            <label for="create_no_telepon" class="form-label fw-semibold mb-1">
                                No. Telepon <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="create_no_telepon" name="no_telepon" class="form-control"
                                maxlength="20" placeholder="08xxxxxxxxxx" required>
                        </div>

                        <div class="col-md-6">
                            <label for="create_kata_sandi" class="form-label fw-semibold mb-1">
                                Kata Sandi <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="password" id="create_kata_sandi" name="kata_sandi" class="form-control"
                                    minlength="6" placeholder="Minimal 6 karakter" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary" id="btnToggleCreatePassword"
                                    title="Tampilkan / Sembunyikan Kata Sandi">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label for="create_role" class="form-label fw-semibold mb-1">
                                        Role <span class="text-danger">*</span>
                                    </label>
                                    <select id="create_role" name="role" class="form-select" required>
                                        <option value="Pemilik" selected>Pemilik</option>
                                        <option value="Admin">Admin</option>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label for="create_status" class="form-label fw-semibold mb-1">
                                        Status <span class="text-danger">*</span>
                                    </label>
                                    <select id="create_status" name="status" class="form-select" required>
                                        <option value="Aktif" selected>Aktif</option>
                                        <option value="Nonaktif">Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-custom btn-sm px-3">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnToggle = document.getElementById('btnToggleCreatePassword');
    const passInput = document.getElementById('create_kata_sandi');

    if (btnToggle && passInput) {
        btnToggle.addEventListener('click', function() {
            const isPassword = passInput.type === 'password';
            passInput.type = isPassword ? 'text' : 'password';
            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            }
        });
    }
});
</script>