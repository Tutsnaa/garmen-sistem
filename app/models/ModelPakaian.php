
<?php
// app/models/ModelPakaian.php

class ModelPakaian
{
    private PDO $db;

    private string $table = 'model_pakaian';
    private string $detailTable = 'detail_ukuran_model';
    private string $memberTable = 'member';

    private const ALLOWED_KATEGORI = [
        'atasan',
        'bawahan',
        'terusan'
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /* =========================================================
     * GET ALL
     * Mengambil seluruh model pakaian beserta detail ukurannya.
     * ========================================================= */

    public function getAll(): array
    {
        $sql = "SELECT
                    mp.id,
                    mp.id_member,
                    mp.kategori,
                    mp.nama_model,
                    mp.catatan,
                    mp.foto_sampel,
                    mp.harga_dasar,
                    mp.created_at,
                    mp.updated_at,

                    m.nama_lengkap AS nama_member,
                    m.nama_pic,

                    COUNT(DISTINCT du.id) AS jumlah_detail_ukuran,
                    COUNT(DISTINCT du.size_label) AS jumlah_ukuran,
                    COUNT(
                        DISTINCT CASE
                            WHEN du.is_custom = 1
                            THEN du.size_label
                            ELSE NULL
                        END
                    ) AS jumlah_ukuran_custom

                FROM {$this->table} mp

                LEFT JOIN {$this->memberTable} m
                    ON mp.id_member = m.id

                LEFT JOIN {$this->detailTable} du
                    ON du.id_model = mp.id

                GROUP BY
                    mp.id,
                    mp.id_member,
                    mp.kategori,
                    mp.nama_model,
                    mp.catatan,
                    mp.foto_sampel,
                    mp.harga_dasar,
                    mp.created_at,
                    mp.updated_at,
                    m.nama_lengkap,
                    m.nama_pic

                ORDER BY mp.id DESC";

        $stmt = $this->db->query($sql);

        $models = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ambil detail ukuran masing-masing model.
        foreach ($models as &$model) {
            $idModel = (int) $model['id'];

            $details = $this->getDetailUkuranByModelId($idModel);

            $model['detail_ukuran'] = $details;

            $model['detail_ukuran_grouped'] =
                $this->groupDetailUkuranBySize($details);
        }

        unset($model);

        return $models;
    }

    /* =========================================================
     * FIND BY ID
     * ========================================================= */

    public function findById(int $id): ?array
    {
        $sql = "SELECT *
                FROM {$this->table}
                WHERE id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $details = $this->getDetailUkuranByModelId($id);

        $row['detail_ukuran'] = $details;

        $row['detail_ukuran_grouped'] =
            $this->groupDetailUkuranBySize($details);

        return $row;
    }

    /* =========================================================
     * GET DETAIL UKURAN
     * ========================================================= */

    public function getDetailUkuranByModelId(int $idModel): array
    {
        $sql = "SELECT
                    id,
                    id_model,
                    size_label,
                    nama_bagian,
                    ukuran_cm,
                    is_custom
                FROM {$this->detailTable}
                WHERE id_model = :id_model
                ORDER BY
                    is_custom ASC,
                    id ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_model' => $idModel
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* =========================================================
     * GROUP DETAIL UKURAN
     *
     * Contoh:
     * S:
     *   Lingkar Dada = 90
     *   Lebar Bahu = 38
     *
     * M:
     *   Lingkar Dada = 94
     *   Lebar Bahu = 40
     * ========================================================= */

    public function groupDetailUkuranBySize(array $details): array
    {
        $grouped = [];

        foreach ($details as $row) {
            $size = trim(
                (string) ($row['size_label'] ?? 'All Size')
            );

            if ($size === '') {
                $size = 'All Size';
            }

            $grouped[$size][] = $row;
        }

        return $grouped;
    }

    /* =========================================================
     * CREATE
     * Simpan model pakaian dan detail ukuran.
     * ========================================================= */

    public function create(array $data): int
    {
        $kategori = $this->normalizeKategori(
            $data['kategori'] ?? 'atasan'
        );

        $namaModel = trim(
            (string) ($data['nama_model'] ?? '')
        );

        if ($namaModel === '') {
            throw new InvalidArgumentException(
                'Nama model pakaian wajib diisi.'
            );
        }

        $detailUkuran = $data['detail_ukuran'] ?? [];

        if (!is_array($detailUkuran) || empty($detailUkuran)) {
            throw new InvalidArgumentException(
                'Detail ukuran model wajib diisi.'
            );
        }

        $this->db->beginTransaction();

        try {
            $sql = "INSERT INTO {$this->table} (
                        id_member,
                        kategori,
                        nama_model,
                        catatan,
                        foto_sampel,
                        harga_dasar
                    ) VALUES (
                        :id_member,
                        :kategori,
                        :nama_model,
                        :catatan,
                        :foto_sampel,
                        :harga_dasar
                    )";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':id_member' => !empty($data['id_member'])
                    ? (int) $data['id_member']
                    : null,

                ':kategori' => $kategori,

                ':nama_model' => $namaModel,

                ':catatan' => isset($data['catatan']) &&
                    trim((string) $data['catatan']) !== ''
                        ? trim((string) $data['catatan'])
                        : null,

                ':foto_sampel' => $data['foto_sampel'] ?? null,

                ':harga_dasar' => isset($data['harga_dasar']) &&
                    $data['harga_dasar'] !== ''
                        ? (float) $data['harga_dasar']
                        : 0.00
            ]);

            $modelId = (int) $this->db->lastInsertId();

            if ($modelId <= 0) {
                throw new RuntimeException(
                    'Gagal mendapatkan ID model pakaian.'
                );
            }

            // Simpan detail ukuran.
            $this->insertDetailUkuran(
                $modelId,
                $detailUkuran
            );

            $this->db->commit();

            return $modelId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /* =========================================================
     * UPDATE
     * Update model pakaian dan sinkronkan detail ukuran.
     * ========================================================= */

    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID model pakaian tidak valid.'
            );
        }

        $kategori = $this->normalizeKategori(
            $data['kategori'] ?? 'atasan'
        );

        $namaModel = trim(
            (string) ($data['nama_model'] ?? '')
        );

        if ($namaModel === '') {
            throw new InvalidArgumentException(
                'Nama model pakaian wajib diisi.'
            );
        }

        $this->db->beginTransaction();

        try {
            $sql = "UPDATE {$this->table} SET
                        id_member = :id_member,
                        kategori = :kategori,
                        nama_model = :nama_model,
                        catatan = :catatan,
                        foto_sampel = :foto_sampel,
                        harga_dasar = :harga_dasar,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id";

            $stmt = $this->db->prepare($sql);

            $updated = $stmt->execute([
                ':id' => $id,

                ':id_member' => !empty($data['id_member'])
                    ? (int) $data['id_member']
                    : null,

                ':kategori' => $kategori,

                ':nama_model' => $namaModel,

                ':catatan' => isset($data['catatan']) &&
                    trim((string) $data['catatan']) !== ''
                        ? trim((string) $data['catatan'])
                        : null,

                ':foto_sampel' => $data['foto_sampel'] ?? null,

                ':harga_dasar' => isset($data['harga_dasar']) &&
                    $data['harga_dasar'] !== ''
                        ? (float) $data['harga_dasar']
                        : 0.00
            ]);

            // Hanya sinkronkan detail jika key dikirim.
            // Jika tidak dikirim, detail lama tetap dipertahankan.
            if (array_key_exists('detail_ukuran', $data)) {

                $detailUkuran = $data['detail_ukuran'];

                if (!is_array($detailUkuran) || empty($detailUkuran)) {
                    throw new InvalidArgumentException(
                        'Detail ukuran model wajib diisi.'
                    );
                }

                $delStmt = $this->db->prepare(
                    "DELETE FROM {$this->detailTable}
                     WHERE id_model = :id_model"
                );

                $delStmt->execute([
                    ':id_model' => $id
                ]);

                $this->insertDetailUkuran(
                    $id,
                    $detailUkuran
                );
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

    /* =========================================================
     * DELETE
     * ========================================================= */

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID model pakaian tidak valid.'
            );
        }

        $this->db->beginTransaction();

        try {
            // Hapus detail ukuran terlebih dahulu.
            $delDetail = $this->db->prepare(
                "DELETE FROM {$this->detailTable}
                 WHERE id_model = :id_model"
            );

            $delDetail->execute([
                ':id_model' => $id
            ]);

            // Hapus model pakaian.
            $sql = "DELETE FROM {$this->table}
                    WHERE id = :id";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':id' => $id
            ]);

            $deleted = $stmt->rowCount() > 0;

            $this->db->commit();

            return $deleted;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /* =========================================================
     * GET MEMBER OPTIONS
     * ========================================================= */

    public function getMemberOptions(): array
    {
        $sql = "SELECT
                    id,
                    nama_lengkap,
                    nama_pic,
                    status
                FROM {$this->memberTable}
                ORDER BY nama_lengkap ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* =========================================================
     * INSERT DETAIL UKURAN
     * ========================================================= */

    private function insertDetailUkuran(
        int $idModel,
        array $rows
    ): void {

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

        $jumlahTersimpan = 0;

        foreach ($rows as $row) {

            if (!is_array($row)) {
                continue;
            }

            $namaBagian = trim(
                (string) ($row['nama_bagian'] ?? '')
            );

            if ($namaBagian === '') {
                continue;
            }

            $sizeLabel = trim(
                (string) ($row['size_label'] ?? 'All Size')
            );

            if ($sizeLabel === '') {
                $sizeLabel = 'All Size';
            }

            $rawCm = $row['ukuran_cm'] ?? 0;

            if (!is_numeric($rawCm)) {
                throw new InvalidArgumentException(
                    'Nilai ukuran untuk ' . $namaBagian . ' tidak valid.'
                );
            }

            $ukuranCm = round(
                (float) $rawCm,
                2
            );

            if ($ukuranCm < 0 || $ukuranCm > 999.99) {
                throw new InvalidArgumentException(
                    'Nilai ukuran untuk ' . $namaBagian . ' harus antara 0 sampai 999.99 cm.'
                );
            }

            $rawCustom = $row['is_custom'] ?? 0;

            $isCustom = in_array(
                strtolower(trim((string) $rawCustom)),
                ['1', 'true', 'on', 'yes'],
                true
            ) ? 1 : 0;

            $stmt->execute([
                ':id_model' => $idModel,
                ':size_label' => $sizeLabel,
                ':nama_bagian' => $namaBagian,
                ':ukuran_cm' => $ukuranCm,
                ':is_custom' => $isCustom
            ]);

            $jumlahTersimpan++;
        }

        if ($jumlahTersimpan === 0) {
            throw new InvalidArgumentException(
                'Tidak ada detail ukuran valid yang dapat disimpan.'
            );
        }
    }

    /* =========================================================
     * NORMALIZE KATEGORI
     * ========================================================= */

    private function normalizeKategori($kategori): string
    {
        $val = strtolower(
            trim((string) $kategori)
        );

        return in_array(
            $val,
            self::ALLOWED_KATEGORI,
            true
        ) ? $val : 'atasan';
    }
}
