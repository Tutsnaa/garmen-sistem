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

    
public function getAll(): array
{
    $sql = "SELECT
                p.*,
                m.nama_lengkap AS nama_member,
                m.nama_pic,
                m.no_telepon,
                COALESCE(SUM(pb.jumlah_bayar), 0) AS total_sudah_bayar,
                (
                    SELECT pb2.tipe_pembayaran
                    FROM pembayaran pb2
                    WHERE pb2.id_pemesanan = p.id
                    ORDER BY pb2.id DESC
                    LIMIT 1
                ) AS jenis_pembayaran
            FROM pemesanan p
            LEFT JOIN member m ON p.id_member = m.id
            LEFT JOIN pembayaran pb ON p.id = pb.id_pemesanan
            GROUP BY p.id
            ORDER BY p.id DESC";

    $stmt = $this->db->query($sql);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


  public function getDetailsByPemesananId(int $idPemesanan): array
{
    $stmt = $this->db->prepare("
        SELECT
            dp.*,
            mp.nama_model,
            mp.kategori,
            mp.foto_sampel
        FROM detail_pemesanan dp
        LEFT JOIN model_pakaian mp
            ON dp.id_model_pakaian = mp.id
        WHERE dp.id_pemesanan = :id_pemesanan
        ORDER BY dp.id ASC
    ");

    $stmt->execute([
        ':id_pemesanan' => $idPemesanan
    ]);

    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($details)) {
        return [];
    }

    $modelIds = array_unique(array_map(
    'intval',
    array_column($details, 'id_model_pakaian')
));

$ukuranGrouped = $this->getDetailUkuranGrouped($modelIds);

foreach ($details as &$detail) {
    $modelId = (int) $detail['id_model_pakaian'];
    $ukuranDipilih = trim(explode(':', (string) ($detail['ukuran'] ?? ''))[0]);

    $detail['detail_ukuran'] = [];

    foreach ($ukuranGrouped[$modelId] ?? [] as $ukuran) {
        if (strcasecmp(trim($ukuran['size_label']), $ukuranDipilih) === 0) {
            $detail['detail_ukuran'][] = $ukuran;
        }
    }
}

unset($detail);

    return $details;
}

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

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        $modelIds = array_column($rows, 'id');
        $detailByModel = $this->getDetailUkuranGrouped($modelIds);

        foreach ($rows as &$row) {
            $idModel = (int) ($row['id'] ?? 0);
            $detailUkuran = $detailByModel[$idModel] ?? [];

            $row['detail_ukuran'] = $detailUkuran;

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

    private function getDetailUkuranGrouped(array $modelIds): array
    {
        $modelIds = array_values(array_unique(array_filter(
            array_map('intval', $modelIds),
            fn($id) => $id > 0
        )));

        if (empty($modelIds)) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($modelIds), '?'));

        $sql = "SELECT
                    id,
                    id_model,
                    size_label,
                    nama_bagian,
                    ukuran_cm
                FROM detail_ukuran_model
                WHERE id_model IN ($placeholders)
                ORDER BY
                    id_model ASC,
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

        throw new Exception('Gagal membuat kode pemesanan unik.');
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

    public function tambahPembayaran(int $idPemesanan, array $data): bool
    {
        if (!$this->getById($idPemesanan)) {
            throw new Exception('Data pemesanan tidak ditemukan.');
        }

        return $this->insertPembayaran($idPemesanan, $data);
    }

    private function insertPembayaran(int $idPemesanan, array $data): bool
    {
        $jumlahBayarInput = trim((string) ($data['jumlah_bayar'] ?? ''));

        if ($jumlahBayarInput === '' || !is_numeric($jumlahBayarInput)) {
            throw new Exception('Jumlah bayar harus berupa angka yang valid.');
        }

        $jumlahBayar = (float) $jumlahBayarInput;

        if ($jumlahBayar <= 0) {
            throw new Exception('Jumlah bayar harus lebih dari 0.');
        }

        $metode = strtolower(trim(
            (string) ($data['metode_pembayaran'] ?? '')
        ));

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
            ':id_pemesanan' => $idPemesanan,
            ':tanggal_pembayaran' => $tanggal,
            ':jumlah_bayar' => $jumlahBayar,
            ':metode_pembayaran' => $metode,
            ':tipe_pembayaran' => $tipe,
            ':bukti_pembayaran' => $data['bukti_pembayaran'] ?? null,
            ':keterangan' => $keterangan !== '' ? $keterangan : null,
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
    // SIMPAN PEMESANAN + DETAIL + PEMBAYARAN AWAL
    // =====================================================

    
public function createWithDetails(
    array $header,
    array $items,
    ?array $pembayaran = null,
    ?array $newMember = null
): int {
    $this->db->beginTransaction();

    try {
        // MEMBER
        $idMember = (int) ($header['id_member'] ?? 0);

        if ($idMember <= 0 && $newMember !== null) {
            $idMember = $this->createMember($newMember);
        }

        if ($idMember <= 0) {
            throw new Exception('Silakan pilih data member terlebih dahulu.');
        }

        // VALIDASI ITEM
        if (empty($items)) {
            throw new Exception('Minimal harus ada 1 item detail pemesanan.');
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

            if ($harga <= 0) {
                throw new Exception('Harga satuan harus lebih besar dari 0.');
            }

            // PASTIKAN MODEL PAKAIAN TERSEDIA
            $stmtModel = $this->db->prepare(
                "SELECT id FROM model_pakaian WHERE id = :id LIMIT 1"
            );
            $stmtModel->execute([':id' => $idModel]);

            if (!$stmtModel->fetchColumn()) {
                throw new Exception('Model pakaian tidak ditemukan.');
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

        // VALIDASI PEMBAYARAN AWAL
        $jumlahBayar = 0.0;

        if ($pembayaran !== null) {
            $jumlahBayarInput = trim(
                (string) ($pembayaran['jumlah_bayar'] ?? '0')
            );

            if ($jumlahBayarInput === '' || !is_numeric($jumlahBayarInput)) {
                throw new Exception('Jumlah bayar harus berupa angka yang valid.');
            }

            $jumlahBayar = (float) $jumlahBayarInput;

            if ($jumlahBayar < 0) {
                throw new Exception('Jumlah bayar tidak boleh negatif.');
            }

            if ($jumlahBayar > $totalHargaKeseluruhan + 0.001) {
                throw new Exception('Jumlah bayar melebihi total harga pesanan.');
            }

            if ($jumlahBayar > 0) {
                $metode = strtolower(trim(
                    (string) ($pembayaran['metode_pembayaran'] ?? '')
                ));

                if (!in_array($metode, self::ALLOWED_METODE_PEMBAYARAN, true)) {
                    throw new Exception('Metode pembayaran tidak valid.');
                }

                $tipe = (string) ($pembayaran['tipe_pembayaran'] ?? 'DP');

                if (!in_array($tipe, self::ALLOWED_TIPE_PEMBAYARAN, true)) {
                    throw new Exception('Tipe pembayaran tidak valid.');
                }
            }
        }

        // STATUS
        $statusPemesanan = (string) (
            $header['status_pemesanan'] ?? 'Pending'
        );

        if (!in_array($statusPemesanan, self::ALLOWED_STATUS, true)) {
            $statusPemesanan = 'Pending';
        }

        // KODE PEMESANAN
        $kodePemesanan = trim(
            (string) ($header['kode_pemesanan'] ?? '')
        );

        if ($kodePemesanan === '') {
            throw new Exception('Kode pemesanan wajib diisi.');
        }

        if ($this->isKodeExists($kodePemesanan)) {
            throw new Exception('Kode pemesanan sudah digunakan.');
        }

        // SIMPAN HEADER PEMESANAN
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
            ':kode_pemesanan' => $kodePemesanan,
            ':tanggal_pesan' => $header['tanggal_pesan'] ?? date('Y-m-d'),
            ':tanggal_deadline' => $header['tanggal_deadline'] ?? date('Y-m-d'),
            ':total_jumlah_item' => $totalJumlahItem,
            ':total_harga_keseluruhan' => $totalHargaKeseluruhan,
            ':status_pemesanan' => $statusPemesanan,
        ]);

        $idPemesanan = (int) $this->db->lastInsertId();

        if ($idPemesanan <= 0) {
            throw new Exception('Gagal mendapatkan ID pemesanan.');
        }

        // SIMPAN DETAIL PEMESANAN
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

        // SIMPAN PEMBAYARAN AWAL
        if ($jumlahBayar > 0 && $pembayaran !== null) {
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


    // =====================================================
    // MEMBER BARU (UNTUK createWithDetails)
    // =====================================================

    private function createMember(array $data): int
    {
        $namaLengkap = trim((string) ($data['nama_lengkap'] ?? ''));

        if ($namaLengkap === '') {
            throw new Exception('Nama lengkap member wajib diisi.');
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
            ':nama_pic' => $this->nullIfEmpty($data['nama_pic'] ?? null),
            ':no_telepon' => $this->nullIfEmpty($data['no_telepon'] ?? null),
            ':alamat' => $this->nullIfEmpty($data['alamat'] ?? null),
        ]);

        return (int) $this->db->lastInsertId();
    }

    // =====================================================
    // HELPER
    // =====================================================

    private function nullIfEmpty($value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value !== '' ? $value : null;
    }
}