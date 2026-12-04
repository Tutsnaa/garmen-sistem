<?php
// app/models/ModelPakaian.php

class ModelPakaian
{
    private PDO $db;
    private string $table = 'model_pakaian';
    private string $detailTable = 'detail_ukuran_model';
    private string $memberTable = 'member'; // sesuaikan jika nama tabel di DB berbeda

    private const ALLOWED_KATEGORI = ['atasan', 'bawahan', 'terusan'];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Ambil semua data model pakaian beserta informasi member dan ringkasan ukuran
     */
    public function getAll(): array
    {
        $sql = "SELECT
                    mp.id,
                    mp.id_member,
                    mp.kategori,
                    mp.nama_model,
                    mp.ukuran_dasar,
                    mp.catatan,
                    mp.foto_sampel,
                    mp.harga_dasar,
                    mp.created_at,
                    mp.updated_at,
                    m.nama_lengkap AS nama_member,
                    m.nama_pic,
                    COUNT(du.id) AS jumlah_detail_ukuran,
                    COUNT(DISTINCT du.size_label) AS jumlah_ukuran,
                    SUM(CASE WHEN du.is_custom = 1 THEN 1 ELSE 0 END) AS jumlah_custom
                FROM {$this->table} mp
                LEFT JOIN {$this->memberTable} m ON mp.id_member = m.id
                LEFT JOIN {$this->detailTable} du ON du.id_model = mp.id
                GROUP BY
                    mp.id,
                    mp.id_member,
                    mp.kategori,
                    mp.nama_model,
                    mp.ukuran_dasar,
                    mp.catatan,
                    mp.foto_sampel,
                    mp.harga_dasar,
                    mp.created_at,
                    mp.updated_at,
                    m.nama_lengkap,
                    m.nama_pic
                ORDER BY mp.id DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil satu data model pakaian berdasarkan ID beserta rincian ukuran
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $details = $this->getDetailUkuranByModelId($id);
        $row['detail_ukuran'] = $details;
        $row['detail_ukuran_grouped'] = $this->groupDetailUkuranBySize($details);

        return $row;
    }

    /**
     * Ambil daftar baris rincian ukuran untuk satu model pakaian
     */
    public function getDetailUkuranByModelId(int $idModel): array
    {
        $sql = "SELECT id, id_model, size_label, nama_bagian, ukuran_cm, is_custom
                FROM {$this->detailTable}
                WHERE id_model = :id_model
                ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_model' => $idModel]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Kelompokkan baris detail ukuran berdasarkan label ukuran (S, M, L, XL, dll.)
     */
    public function groupDetailUkuranBySize(array $details): array
    {
        $grouped = [];
        foreach ($details as $row) {
            $size = trim((string) ($row['size_label'] ?? 'All Size'));
            if ($size === '') {
                $size = 'All Size';
            }
            $grouped[$size][] = $row;
        }
        return $grouped;
    }

    /**
     * Tambah data model pakaian baru beserta rincian ukurannya
     */
    public function create(array $data): int
    {
        $kategori = $this->normalizeKategori($data['kategori'] ?? 'atasan');
        $ukuranDasar = isset($data['ukuran_dasar']) && trim((string) $data['ukuran_dasar']) !== ''
            ? trim((string) $data['ukuran_dasar'])
            : null;

        $this->db->beginTransaction();

        try {
            $sql = "INSERT INTO {$this->table} (
                        id_member,
                        kategori,
                        nama_model,
                        ukuran_dasar,
                        catatan,
                        foto_sampel,
                        harga_dasar
                    ) VALUES (
                        :id_member,
                        :kategori,
                        :nama_model,
                        :ukuran_dasar,
                        :catatan,
                        :foto_sampel,
                        :harga_dasar
                    )";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_member'    => !empty($data['id_member']) ? (int) $data['id_member'] : null,
                ':kategori'     => $kategori,
                ':nama_model'   => trim((string) $data['nama_model']),
                ':ukuran_dasar' => $ukuranDasar,
                ':catatan'      => isset($data['catatan']) && trim((string) $data['catatan']) !== ''
                    ? trim((string) $data['catatan'])
                    : null,
                ':foto_sampel'  => $data['foto_sampel'] ?? null,
                ':harga_dasar'  => isset($data['harga_dasar']) && $data['harga_dasar'] !== ''
                    ? (float) $data['harga_dasar']
                    : 0.00,
            ]);

            $modelId = (int) $this->db->lastInsertId();

            if (!empty($data['detail_ukuran']) && is_array($data['detail_ukuran'])) {
                $this->insertDetailUkuran($modelId, $data['detail_ukuran']);
            }

            $this->db->commit();
            return $modelId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update data model pakaian berdasarkan ID dan sinkronkan baris detail_ukuran_model
     */
    public function update(int $id, array $data): bool
    {
        $kategori = $this->normalizeKategori($data['kategori'] ?? 'atasan');
        $ukuranDasar = isset($data['ukuran_dasar']) && trim((string) $data['ukuran_dasar']) !== ''
            ? trim((string) $data['ukuran_dasar'])
            : null;

        $this->db->beginTransaction();

        try {
            $sql = "UPDATE {$this->table} SET
                        id_member    = :id_member,
                        kategori     = :kategori,
                        nama_model   = :nama_model,
                        ukuran_dasar = :ukuran_dasar,
                        catatan      = :catatan,
                        foto_sampel  = :foto_sampel,
                        harga_dasar  = :harga_dasar,
                        updated_at   = CURRENT_TIMESTAMP
                    WHERE id = :id";

            $stmt = $this->db->prepare($sql);
            $updated = $stmt->execute([
                ':id'           => $id,
                ':id_member'    => !empty($data['id_member']) ? (int) $data['id_member'] : null,
                ':kategori'     => $kategori,
                ':nama_model'   => trim((string) $data['nama_model']),
                ':ukuran_dasar' => $ukuranDasar,
                ':catatan'      => isset($data['catatan']) && trim((string) $data['catatan']) !== ''
                    ? trim((string) $data['catatan'])
                    : null,
                ':foto_sampel'  => $data['foto_sampel'] ?? null,
                ':harga_dasar'  => isset($data['harga_dasar']) && $data['harga_dasar'] !== ''
                    ? (float) $data['harga_dasar']
                    : 0.00,
            ]);

            if ($updated) {
                $delStmt = $this->db->prepare("DELETE FROM {$this->detailTable} WHERE id_model = :id_model");
                $delStmt->execute([':id_model' => $id]);

                if (!empty($data['detail_ukuran']) && is_array($data['detail_ukuran'])) {
                    $this->insertDetailUkuran($id, $data['detail_ukuran']);
                }
            }

            $this->db->commit();
            return $updated;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Hapus data model pakaian berdasarkan ID beserta detail ukurannya
     */
    public function delete(int $id): bool
    {
        $this->db->beginTransaction();

        try {
            $delDetail = $this->db->prepare("DELETE FROM {$this->detailTable} WHERE id_model = :id_model");
            $delDetail->execute([':id_model' => $id]);

            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $deleted = $stmt->execute([':id' => $id]);

            $this->db->commit();
            return $deleted;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ambil daftar member untuk dropdown pilihan id_member di form
     */
    public function getMemberOptions(): array
    {
        $sql = "SELECT id, nama_lengkap, nama_pic, status
                FROM {$this->memberTable}
                ORDER BY nama_lengkap ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Insert baris rincian ukuran ke detail_ukuran_model
     */
    private function insertDetailUkuran(int $idModel, array $rows): void
    {
        $sql = "INSERT INTO {$this->detailTable} (
                    id_model,
                    size_label,
                    nama_bagian,
                    ukuran_cm,
                    is_custom
                ) VALUES (
                    :id_model,
                    :size_label,
                    :nama_bagian,
                    :ukuran_cm,
                    :is_custom
                )";

        $stmt = $this->db->prepare($sql);

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $namaBagian = trim((string) ($row['nama_bagian'] ?? ''));
            if ($namaBagian === '') {
                continue;
            }

            $sizeLabel = trim((string) ($row['size_label'] ?? 'All Size'));
            if ($sizeLabel === '') {
                $sizeLabel = 'All Size';
            }

            $ukuranCm = isset($row['ukuran_cm']) && is_numeric($row['ukuran_cm'])
                ? round((float) $row['ukuran_cm'], 2)
                : 0.00;

            $isCustom = !empty($row['is_custom']) ? 1 : 0;

            $stmt->execute([
                ':id_model'    => $idModel,
                ':size_label'  => $sizeLabel,
                ':nama_bagian' => $namaBagian,
                ':ukuran_cm'   => $ukuranCm,
                ':is_custom'   => $isCustom,
            ]);
        }
    }

    private function normalizeKategori($kategori): string
    {
        $val = strtolower(trim((string) $kategori));
        return in_array($val, self::ALLOWED_KATEGORI, true) ? $val : 'atasan';
    }
}