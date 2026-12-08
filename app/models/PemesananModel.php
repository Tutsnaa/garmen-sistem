
<?php
// app/models/PemesananModel.php

class PemesananModel
{
    private PDO $db;

    private const ALLOWED_STATUS = [
        'Pending',
        'Sedang Diproses',
        'Sedang Dijahit',
        'Selesai',
        'Dibatalkan'
    ];

    private const ALLOWED_METODE_PEMBAYARAN = ['qris', 'transfer', 'cash'];
    private const ALLOWED_TIPE_PEMBAYARAN = ['DP', 'Pelunasan'];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // =====================================================
    // CEK STATUS (PUBLIK)
    // =====================================================

    public function cariStatusPelanggan(string $kodePemesanan, string $noTelepon = ''): ?array
    {
        $kodeClean = strtoupper(trim($kodePemesanan));
        $telpClean = preg_replace('/[^0-9+]/', '', trim($noTelepon));

        if ($kodeClean === '') {
            return null;
        }

        $sql = "SELECT
                    p.id,
                    p.kode_pemesanan,
                    p.tanggal_pesan,
                    p.tanggal_deadline,
                    p.total_jumlah_item,
                    p.total_harga_keseluruhan,
                    p.status_pemesanan,
                    m.nama_lengkap AS nama_member,
                    m.nama_pic,
                    m.no_telepon
                FROM pemesanan p
                INNER JOIN member m ON p.id_member = m.id
                WHERE UPPER(p.kode_pemesanan) = :kode";

        $params = [':kode' => $kodeClean];

        if ($telpClean !== '') {
            $sql .= " AND REPLACE(
                            REPLACE(
                                REPLACE(TRIM(m.no_telepon), ' ', ''),
                                '-',
                                ''
                            ),
                            '+',
                            ''
                        ) = :telp";

            $params[':telp'] = ltrim($telpClean, '+');
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pesanan) {
            return null;
        }

        $idPemesanan = (int) $pesanan['id'];

        $details = $this->getDetailsByPemesananId($idPemesanan);
        $pembayarans = $this->getPembayaranByPemesananId($idPemesanan);

        $totalHarga = (float) ($pesanan['total_harga_keseluruhan'] ?? 0);
        $sudahBayar = 0.0;

        foreach ($pembayarans as $pb) {
            $sudahBayar += (float) ($pb['jumlah_bayar'] ?? 0);
        }

        $pesanan['details'] = $details;
        $pesanan['pembayarans'] = $pembayarans;
        $pesanan['total_sudah_bayar'] = $sudahBayar;
        $pesanan['sisa_bayar'] = max(0.0, $totalHarga - $sudahBayar);

        return $pesanan;
    }

    // =====================================================
    // BACA DATA
    // =====================================================

    /**
     * Ambil 1 data pemesanan lengkap dengan info member.
     */
    public function getById(int $id): ?array
    {
        $sql = "SELECT
                    p.*,
                    m.nama_lengkap AS nama_member,
                    m.nama_pic,
                    m.no_telepon,
                    m.email,
                    m.alamat
                FROM pemesanan p
                LEFT JOIN member m ON p.id_member = m.id
                WHERE p.id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Daftar pemesanan beserta total yang sudah dibayar.
     */
    public function getAll(): array
    {
        $sql = "SELECT
                    p.*,
                    m.nama_lengkap AS nama_member,
                    m.nama_pic,
                    m.no_telepon,
                    COALESCE(SUM(pb.jumlah_bayar), 0) AS total_sudah_bayar
                FROM pemesanan p
                LEFT JOIN member m ON p.id_member = m.id
                LEFT JOIN pembayaran pb ON p.id = pb.id_pemesanan
                GROUP BY p.id
                ORDER BY p.id DESC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Detail item pemesanan beserta nama dan foto model pakaian.
     *
     * Tidak menggunakan ukuran_dasar karena kolom tersebut
     * sudah tidak digunakan pada tabel model_pakaian.
     *
     * Ukuran yang dipilih saat pemesanan tetap diambil dari dp.ukuran.
     */
    public function getDetailsByPemesananId(int $idPemesanan): array
    {
        $sql = "SELECT
                    dp.*,
                    mp.nama_model,
                    mp.kategori,
                    mp.foto_sampel,
                    mp.catatan AS catatan_model
                FROM detail_pemesanan dp
                LEFT JOIN model_pakaian mp
                    ON dp.id_model_pakaian = mp.id
                WHERE dp.id_pemesanan = :id_pemesanan
                ORDER BY dp.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_pemesanan' => $idPemesanan]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Riwayat pembayaran per pemesanan.
     */
    public function getPembayaranByPemesananId(int $idPemesanan): array
    {
        $sql = "SELECT *
                FROM pembayaran
                WHERE id_pemesanan = :id_pemesanan
                ORDER BY tanggal_pembayaran ASC, id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_pemesanan' => $idPemesanan]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil daftar member aktif.
     */
    public function getMembers(): array
    {
        $sql = "SELECT
                    id,
                    nama_lengkap,
                    nama_pic,
                    no_telepon,
                    status
                FROM member
                WHERE status = 'Aktif' OR status IS NULL
                ORDER BY nama_lengkap ASC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil semua model pakaian beserta rincian ukurannya.
     *
     * Sumber ukuran:
     * tabel detail_ukuran_model
     *
     * Struktur detail_ukuran:
     * [
     *     [
     *         id,
     *         id_model,
     *         size_label,
     *         nama_bagian,
     *         ukuran_cm,
     *         is_custom
     *     ]
     * ]
     */
    public function getModelPakaians(): array
    {
        $sql = "SELECT
                    id,
                    nama_model,
                    kategori,
                    id_member,
                    harga_dasar,
                    catatan,
                    foto_sampel
                FROM model_pakaian
                ORDER BY nama_model ASC";

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        // Ambil semua rincian ukuran berdasarkan ID model.
        $modelIds = array_column($rows, 'id');

        $detailByModel = $this->getDetailUkuranGrouped($modelIds);

        foreach ($rows as &$row) {
            $idModel = (int) ($row['id'] ?? 0);

            $detailUkuran = $detailByModel[$idModel] ?? [];

            $row['detail_ukuran'] = $detailUkuran;

            /*
             * Kompatibilitas untuk bagian tampilan lama
             * yang mungkin masih membaca key "ukuran".
             *
             * Nilainya berasal dari size_label pada detail_ukuran_model,
             * bukan dari kolom ukuran_dasar.
             */
            $daftarUkuran = [];

            foreach ($detailUkuran as $detail) {
                $label = trim((string) ($detail['size_label'] ?? ''));

                if ($label !== '' && !in_array($label, $daftarUkuran, true)) {
                    $daftarUkuran[] = $label;
                }
            }

            $row['ukuran'] = implode(', ', $daftarUkuran);
        }

        unset($row);

        return $rows;
    }

    /**
     * Ambil rincian ukuran untuk beberapa model sekaligus.
     *
     * Hasil:
     * [
     *     id_model => [
     *         [detail ukuran],
     *         [detail ukuran]
     *     ]
     * ]
     */
    private function getDetailUkuranGrouped(array $modelIds): array
    {
        $modelIds = array_values(array_unique(array_filter(
            array_map('intval', $modelIds),
            fn($id) => $id > 0
        )));

        if (empty($modelIds)) {
            return [];
        }

        // Buat placeholder PDO sesuai jumlah ID model.
        $placeholders = implode(
            ', ',
            array_fill(0, count($modelIds), '?')
        );

        $sql = "SELECT
                    id,
                    id_model,
                    size_label,
                    nama_bagian,
                    ukuran_cm,
                    is_custom
                FROM detail_ukuran_model
                WHERE id_model IN ($placeholders)
                ORDER BY
                    id_model ASC,
                    is_custom ASC,
                    size_label ASC,
                    id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($modelIds);

        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];

        foreach ($details as $detail) {
            $idModel = (int) $detail['id_model'];

            if (!isset($grouped[$idModel])) {
                $grouped[$idModel] = [];
            }

            $grouped[$idModel][] = $detail;
        }

        return $grouped;
    }

    // =====================================================
    // KODE PEMESANAN
    // =====================================================

    /**
     * Generate kode pemesanan acak dan unik.
     * Contoh: ORD-20261123-7K9M2X
     */
    public function generateKodePemesanan(
        string $prefix = 'ORD',
        int $randomLength = 6
    ): string {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($chars) - 1;
        $datePart = date('Ymd');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $randomPart = '';

            for ($i = 0; $i < $randomLength; $i++) {
                $randomPart .= $chars[random_int(0, $maxIndex)];
            }

            $kode = sprintf('%s-%s-%s', $prefix, $datePart, $randomPart);

            if (!$this->isKodeExists($kode)) {
                return $kode;
            }
        }

        return sprintf(
            '%s-%s-%s',
            $prefix,
            $datePart,
            strtoupper(bin2hex(random_bytes(3)))
        );
    }

    public function isKodeExists(string $kode): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM pemesanan
             WHERE kode_pemesanan = :kode"
        );

        $stmt->execute([':kode' => trim($kode)]);

        return (int) $stmt->fetchColumn() > 0;
    }

    // =====================================================
    // PEMBAYARAN
    // =====================================================

    /**
     * Catat pembayaran baru (DP atau Pelunasan).
     */
    public function tambahPembayaran(int $idPemesanan, array $data): bool
    {
        if (!$this->getById($idPemesanan)) {
            throw new Exception('Data pemesanan tidak ditemukan.');
        }

        return $this->insertPembayaran($idPemesanan, $data);
    }

    /**
     * Insert satu baris ke tabel pembayaran.
     */
    private function insertPembayaran(int $idPemesanan, array $data): bool
    {
        $jumlahBayar = (float) ($data['jumlah_bayar'] ?? 0);

        if ($jumlahBayar <= 0) {
            throw new Exception('Jumlah bayar harus lebih dari 0.');
        }

        $metode = strtolower(trim((string) ($data['metode_pembayaran'] ?? '')));

        if (!in_array($metode, self::ALLOWED_METODE_PEMBAYARAN, true)) {
            throw new Exception(
                'Metode pembayaran tidak valid. Pilih QRIS, Transfer, atau Cash.'
            );
        }

        $tipe = (string) ($data['tipe_pembayaran'] ?? 'Pelunasan');

        if (!in_array($tipe, self::ALLOWED_TIPE_PEMBAYARAN, true)) {
            throw new Exception(
                'Tipe pembayaran tidak valid. Pilih DP atau Pelunasan.'
            );
        }

        $tanggal = trim((string) ($data['tanggal_pembayaran'] ?? ''));

        if ($tanggal === '') {
            $tanggal = date('Y-m-d');
        }

        $keterangan = trim((string) ($data['keterangan'] ?? ''));

        $sql = "INSERT INTO pembayaran (
                    id_pemesanan,
                    tanggal_pembayaran,
                    jumlah_bayar,
                    metode_pembayaran,
                    tipe_pembayaran,
                    bukti_pembayaran,
                    keterangan
                ) VALUES (
                    :id_pemesanan,
                    :tanggal_pembayaran,
                    :jumlah_bayar,
                    :metode_pembayaran,
                    :tipe_pembayaran,
                    :bukti_pembayaran,
                    :keterangan
                )";

        return $this->db->prepare($sql)->execute([
            ':id_pemesanan'       => $idPemesanan,
            ':tanggal_pembayaran' => $tanggal,
            ':jumlah_bayar'       => $jumlahBayar,
            ':metode_pembayaran'  => $metode,
            ':tipe_pembayaran'    => $tipe,
            ':bukti_pembayaran'   => $data['bukti_pembayaran'] ?? null,
            ':keterangan'         => $keterangan !== '' ? $keterangan : null,
        ]);
    }

    // =====================================================
    // STATUS
    // =====================================================

    public function updateStatus(int $idPemesanan, string $status): bool
    {
        if (!in_array($status, self::ALLOWED_STATUS, true)) {
            throw new Exception('Status pemesanan tidak valid.');
        }

        $stmt = $this->db->prepare(
            "UPDATE pemesanan
             SET status_pemesanan = :status
             WHERE id = :id"
        );

        return $stmt->execute([
            ':status' => $status,
            ':id' => $idPemesanan,
        ]);
    }

    // =====================================================
    // MEMBER
    // =====================================================

    public function createMember(array $data): int
    {
        $namaLengkap = trim((string) ($data['nama_lengkap'] ?? ''));

        if ($namaLengkap === '') {
            throw new Exception('Nama member baru wajib diisi.');
        }

        $sql = "INSERT INTO member (
                    nama_lengkap,
                    nama_pic,
                    no_telepon,
                    alamat,
                    status
                ) VALUES (
                    :nama_lengkap,
                    :nama_pic,
                    :no_telepon,
                    :alamat,
                    'Aktif'
                )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nama_lengkap' => $namaLengkap,
            ':nama_pic' => !empty($data['nama_pic'])
                ? trim((string) $data['nama_pic'])
                : null,
            ':no_telepon' => !empty($data['no_telepon'])
                ? trim((string) $data['no_telepon'])
                : null,
            ':alamat' => !empty($data['alamat'])
                ? trim((string) $data['alamat'])
                : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    // =====================================================
    // SIMPAN PEMESANAN + DETAIL + PEMBAYARAN AWAL
    // =====================================================

    /**
     * Model pakaian baru dibuat melalui ModelPakaianController::storeAjax().
     * Fungsi ini hanya menyimpan header, detail pemesanan, dan pembayaran.
     */
    public function createWithDetails(
        array $header,
        array $items,
        ?array $pembayaran = null,
        ?array $newMember = null
    ): int {
        $this->db->beginTransaction();

        try {
            // ---------- Member ----------
            $idMember = (int) ($header['id_member'] ?? 0);

            if ($idMember <= 0 && $newMember !== null) {
                $idMember = $this->createMember($newMember);
            }

            if ($idMember <= 0) {
                throw new Exception(
                    'Silakan pilih data member terlebih dahulu.'
                );
            }

            // ---------- Item ----------
            if (empty($items)) {
                throw new Exception(
                    'Minimal harus ada 1 item detail pemesanan.'
                );
            }

            $totalJumlahItem = 0;
            $totalHargaKeseluruhan = 0.0;
            $cleanItems = [];

            foreach ($items as $item) {
                $idModel = (int) ($item['id_model_pakaian'] ?? 0);
                $jumlah = (int) ($item['jumlah'] ?? 0);
                $harga = (float) ($item['harga_satuan'] ?? 0);
                $ukuran = trim((string) ($item['ukuran'] ?? ''));
                $catatan = trim((string) ($item['catatan_item'] ?? ''));

                if ($idModel <= 0 || $jumlah <= 0) {
                    continue;
                }

                if ($harga < 0) {
                    throw new Exception('Harga satuan tidak boleh negatif.');
                }

                $subtotal = $jumlah * $harga;

                $totalJumlahItem += $jumlah;
                $totalHargaKeseluruhan += $subtotal;

                $cleanItems[] = [
                    'id_model_pakaian' => $idModel,
                    'jumlah' => $jumlah,
                    'ukuran' => $ukuran !== '' ? $ukuran : 'All Size',
                    'harga_satuan' => $harga,
                    'subtotal_harga' => $subtotal,
                    'catatan_item' => $catatan !== '' ? $catatan : null,
                ];
            }

            if (empty($cleanItems)) {
                throw new Exception('Data item pemesanan tidak valid.');
            }

            // ---------- Status ----------
            $statusPemesanan = (string) (
                $header['status_pemesanan'] ?? 'Pending'
            );

            if (!in_array($statusPemesanan, self::ALLOWED_STATUS, true)) {
                $statusPemesanan = 'Pending';
            }

            // ---------- Header pemesanan ----------
            $sqlPemesanan = "INSERT INTO pemesanan (
                                id_member,
                                kode_pemesanan,
                                tanggal_pesan,
                                tanggal_deadline,
                                total_jumlah_item,
                                total_harga_keseluruhan,
                                status_pemesanan
                            ) VALUES (
                                :id_member,
                                :kode_pemesanan,
                                :tanggal_pesan,
                                :tanggal_deadline,
                                :total_jumlah_item,
                                :total_harga_keseluruhan,
                                :status_pemesanan
                            )";

            $this->db->prepare($sqlPemesanan)->execute([
                ':id_member' => $idMember,
                ':kode_pemesanan' => trim(
                    (string) ($header['kode_pemesanan'] ?? '')
                ),
                ':tanggal_pesan' => $header['tanggal_pesan'] ?? date('Y-m-d'),
                ':tanggal_deadline' => $header['tanggal_deadline'] ?? date('Y-m-d'),
                ':total_jumlah_item' => $totalJumlahItem,
                ':total_harga_keseluruhan' => $totalHargaKeseluruhan,
                ':status_pemesanan' => $statusPemesanan,
            ]);

            $idPemesanan = (int) $this->db->lastInsertId();

            // ---------- Detail pemesanan ----------
            $sqlDetail = "INSERT INTO detail_pemesanan (
                              id_pemesanan,
                              id_model_pakaian,
                              jumlah,
                              ukuran,
                              harga_satuan,
                              subtotal_harga,
                              catatan_item
                          ) VALUES (
                              :id_pemesanan,
                              :id_model_pakaian,
                              :jumlah,
                              :ukuran,
                              :harga_satuan,
                              :subtotal_harga,
                              :catatan_item
                          )";

            $stmtDetail = $this->db->prepare($sqlDetail);

            foreach ($cleanItems as $row) {
                $stmtDetail->execute([
                    ':id_pemesanan' => $idPemesanan,
                    ':id_model_pakaian' => $row['id_model_pakaian'],
                    ':jumlah' => $row['jumlah'],
                    ':ukuran' => $row['ukuran'],
                    ':harga_satuan' => $row['harga_satuan'],
                    ':subtotal_harga' => $row['subtotal_harga'],
                    ':catatan_item' => $row['catatan_item'],
                ]);
            }

            // ---------- Pembayaran awal (opsional) ----------
            if (
                $pembayaran !== null &&
                (float) ($pembayaran['jumlah_bayar'] ?? 0) > 0
            ) {
                if (
                    (float) $pembayaran['jumlah_bayar'] >
                    $totalHargaKeseluruhan + 0.001
                ) {
                    throw new Exception(
                        'Jumlah bayar melebihi total harga pesanan.'
                    );
                }

                if (empty($pembayaran['metode_pembayaran'])) {
                    throw new Exception(
                        'Metode pembayaran wajib dipilih.'
                    );
                }

                $this->insertPembayaran($idPemesanan, $pembayaran);
            }

            $this->db->commit();

            return $idPemesanan;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
