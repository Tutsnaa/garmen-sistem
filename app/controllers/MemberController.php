<?php
// app/controllers/MemberController.php

require_once __DIR__ . '/../models/MemberModel.php';

class MemberController
{
    private MemberModel $memberModel;

    public function __construct(PDO $pdo)
    {
        $this->memberModel = new MemberModel($pdo);
    }

    // Menampilkan seluruh member
    public function index(): array
    {
        return $this->memberModel->getAll();
    }

    // Mengambil detail member berdasarkan ID
    public function edit(int $id): ?array
    {
        return $this->memberModel->findById($id);
    }

    // Menambahkan member baru
    public function store(array $post): array
    {
        $error = $this->validate($post);

        if ($error !== null) {
            return [
                'success' => false,
                'message' => $error
            ];
        }

        $data = $this->sanitizePayload($post);
        $memberId = $this->memberModel->create($data);

        if (!$memberId) {
            return [
                'success' => false,
                'message' => 'Gagal menambahkan data member.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Member berhasil ditambahkan.',
            'id'      => $memberId
        ];
    }

    // Memperbarui member
    public function update(int $id, array $post): array
    {
        if (!$this->memberModel->findById($id)) {
            return [
                'success' => false,
                'message' => 'Data member tidak ditemukan.'
            ];
        }

        $error = $this->validate($post);

        if ($error !== null) {
            return [
                'success' => false,
                'message' => $error
            ];
        }

        $updated = $this->memberModel->update(
            $id,
            $this->sanitizePayload($post)
        );

        return [
            'success' => (bool) $updated,
            'message' => $updated
                ? 'Data member berhasil diperbarui.'
                : 'Gagal memperbarui data member.'
        ];
    }

    // Menghapus member
    public function destroy(int $id): array
    {
        if (!$this->memberModel->findById($id)) {
            return [
                'success' => false,
                'message' => 'Data member tidak ditemukan.'
            ];
        }

        $deleted = $this->memberModel->delete($id);

        return [
            'success' => (bool) $deleted,
            'message' => $deleted
                ? 'Member berhasil dihapus.'
                : 'Gagal menghapus data member.'
        ];
    }

    // Validasi data member
    private function validate(array $post): ?string
    {
        $namaLengkap = trim($post['nama_lengkap'] ?? '');
        $noTelepon   = trim($post['no_telepon'] ?? '');
        $alamat      = trim($post['alamat'] ?? '');
        $email       = trim($post['email'] ?? '');
        $status      = $post['status'] ?? 'Aktif';

        if ($namaLengkap === '' || mb_strlen($namaLengkap) > 100) {
            return 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        }

        if ($noTelepon === '' || mb_strlen($noTelepon) > 20) {
            return 'Nomor telepon wajib diisi (maksimal 20 karakter).';
        }

        if ($alamat === '') {
            return 'Alamat wajib diisi.';
        }

        if ($email !== '' && (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 100
        )) {
            return 'Format email tidak valid.';
        }

        if (!in_array($status, ['Aktif', 'Nonaktif'], true)) {
            return 'Status member tidak valid.';
        }

        return null;
    }

    // Membersihkan data sebelum disimpan
    private function sanitizePayload(array $post): array
    {
        return [
            'nama_lengkap' => trim($post['nama_lengkap']),
            'nama_pic'     => trim($post['nama_pic'] ?? '') ?: null,
            'no_telepon'   => trim($post['no_telepon']),
            'alamat'       => trim($post['alamat']),
            'email'        => trim($post['email'] ?? '') ?: null,
            'keterangan'   => trim($post['keterangan'] ?? '') ?: null,
            'status'       => $post['status'] ?? 'Aktif'
        ];
    }
}