<?php
// app/models/PemesananModel.php

class PemesananModel
{
    private PDO $db;

    private const ALLOWED_STATUS   = ['Pending', 'Sedang Diproses', 'Sedang Dijahit', 'Selesai', 'Dibatalkan'];
    private const ALLOWED_KATEGORI = ['atasan', 'bawahan', 'terusan'];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Cari pesanan pelanggan berdasarkan kode_pemesanan (wajib)
     * dan opsional pencocokan no_telepon member agar lebih aman
     */
    public function cariStatusPelanggan(string $kodePemesanan, string $noTelepon = ''): ?array
    {
        $kodeClean = strtoupper(trim($kodePemesanan));
        $telpClean = preg_replace('/[^0-9+]/', '', trim($noTelepon));

        if ($kodeClean === '') {
            return null;
        }

        $sql = "SELECT p.id,
                       p.kode_pemesanan,
                       p.tanggal_pesan,
                       p.tanggal_deadline,
                       p.total_jumlah_item,
                       p.total_harga_keseluruhan,
                       p.jenis_pembayaran,
                       p.status_pemesanan,
                       m.nama_lengkap AS nama_member,
                       m.nama_pic,
                       m.no_telepon
                FROM pemesanan p
                INNER JOIN member m ON p.id_member = m.id
                WHERE UPPER(p.kode_pemesanan) = :kode";

        $params = [':kode' => $kodeClean];

        if ($telpClean !== '') {
            $sql .= " AND REPLACE(REPLACE(REPLACE(TRIM(m.no_telepon), ' ', ''), '-', ''), '+', '') = :telp";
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

        $details     = $this->getDetailsByPemesananId($idPemesanan);
        $pembayarans = $this->getPembayaranByPemesananId($idPemesanan);

        $totalHarga = (float) ($pesanan['total_harga_keseluruhan'] ?? 0);
        $sudahBayar = 0.0;
        foreach ($pembayarans as $pb) {
            $sudahBayar += (float) ($pb['jumlah_bayar'] ?? 0);
        }

        $pesanan['details']           = $details;
        $pesanan['pembayarans']       = $pembayarans;
        $pesanan['total_sudah_bayar'] = $sudahBayar;
        $pesanan['sisa_bayar']        = max(0.0, $totalHarga - $sudahBayar);

        return $pesanan;
    }

    /**
     * Ambil 1 data pemesanan lengkap dengan info member
     */
    public function getById(int $id): ?array
    {
        $sql = "SELECT p.*,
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
     * Ambil daftar detail_pemesanan beserta nama & foto model pakaian
     */
    public function getDetailsByPemesananId(int $idPemesanan): array
    {
        $sql = "SELECT dp.*,
                       mp.nama_model,
                       mp.kategori,
                       mp.ukuran_dasar,
                       mp.foto_sampel,
                       mp.catatan AS catatan_model
                FROM detail_pemesanan dp
                LEFT JOIN model_pakaian mp ON dp.id_model_pakaian = mp.id
                WHERE dp.id_pemesanan = :id_pemesanan
                ORDER BY dp.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_pemesanan' => $idPemesanan]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil riwayat pembayaran (DP / Pelunasan) per pemesanan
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
     * Catat pembayaran baru (DP atau Pelunasan)
     */
    public function tambahPembayaran(int $idPemesanan, array $data): bool
    {
        $pemesanan = $this->getById($idPemesanan);
        if (!$pemesanan) {
            throw new Exception('Data pemesanan tidak ditemukan.');
        }

        $jumlahBayar = (float) ($data['jumlah_bayar'] ?? 0);
        if ($jumlahBayar <= 0) {
            throw new Exception('Jumlah bayar harus lebih dari 0.');
        }

        $sql = "INSERT INTO pembayaran (
                    id_pemesanan,
                    tanggal_pembayaran,
                    jumlah_bayar,
                    jenis_pembayaran,
                    tipe_pembayaran,
                    bukti_pembayaran,
                    keterangan
                ) VALUES (
                    :id_pemesanan,
                    :tanggal_pembayaran,
                    :jumlah_bayar,
                    :jenis_pembayaran,
                    :tipe_pembayaran,
                    :bukti_pembayaran,
                    :keterangan
                )";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id_pemesanan'       => $idPemesanan,
            ':tanggal_pembayaran' => $data['tanggal_pembayaran'] ?: date('Y-m-d'),
            ':jumlah_bayar'       => $jumlahBayar,
            ':jenis_pembayaran'   => trim((string) ($data['jenis_pembayaran'] ?? '')),
            ':tipe_pembayaran'    => $data['tipe_pembayaran'] ?? 'Pelunasan',
            ':bukti_pembayaran'  => $data['bukti_pembayaran'] ?? null,
            ':keterangan'         => !empty($data['keterangan']) ? trim((string) $data['keterangan']) : null,
        ]);
    }

    /**
     * Update status pemesanan
     */
    public function updateStatus(int $idPemesanan, string $status): bool
    {
        if (!in_array($status, self::ALLOWED_STATUS, true)) {
            throw new Exception('Status pemesanan tidak valid.');
        }

        $sql = "UPDATE pemesanan
                SET status_pemesanan = :status
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':status' => $status,
            ':id'     => $idPemesanan,
        ]);
    }

    public function getMembers(): array
    {
        $sql = "SELECT id, nama_lengkap, nama_pic, no_telepon, status
                FROM member
                WHERE status = 'Aktif' OR status IS NULL
                ORDER BY nama_lengkap ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getModelPakaians(): array
    {
        $sql = "SELECT id,
                       nama_model,
                       kategori,
                       id_member,
                       ukuran_dasar,
                       ukuran_dasar AS ukuran,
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

        $detailByModel = $this->getDetailUkuranGrouped(array_column($rows, 'id'));
        foreach ($rows as &$row) {
            $mid = (int) ($row['id'] ?? 0);
            $row['detail_ukuran'] = $detailByModel[$mid] ?? [];
        }
        unset($row);

        return $rows;
    }

    /**
     * Placeholder rincian ukuran per model (disesuaikan setelah struktur tabel rincian ukuran dipastikan)
     */
    private function getDetailUkuranGrouped(array $modelIds): array
    {
        return [];
    }

    /**
     * Generate kode pemesanan acak dan unik, contoh: ORD-20261123-7K9M2X
     */
    public function generateKodePemesanan(string $prefix = 'ORD', int $randomLength = 6): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($chars) - 1;
        $datePart = date('Ymd');

        $checkSql = "SELECT COUNT(*) FROM pemesanan WHERE kode_pemesanan = :kode LIMIT 1";
        $checkStmt = $this->db->prepare($checkSql);

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $randomPart = '';
            for ($i = 0; $i < $randomLength; $i++) {
                $randomPart .= $chars[random_int(0, $maxIndex)];
            }

            $kode = sprintf('%s-%s-%s', $prefix, $datePart, $randomPart);

            $checkStmt->execute([':kode' => $kode]);
            if ((int) $checkStmt->fetchColumn() === 0) {
                return $kode;
            }
        }

        return sprintf('%s-%s-%s', $prefix, $datePart, strtoupper(bin2hex(random_bytes(3))));
    }

    public function isKodeExists(string $kode): bool
    {
        $sql = "SELECT COUNT(*) FROM pemesanan WHERE kode_pemesanan = :kode LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':kode' => trim($kode)]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getAll(): array
    {
        $sql = "SELECT p.*,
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

    public function createMember(array $data): int
    {
        $namaLengkap = trim((string) ($data['nama_lengkap'] ?? ''));
        if ($namaLengkap === '') {
            throw new Exception('Nama member baru wajib diisi.');
        }

        $sql = "INSERT INTO member (nama_lengkap, nama_pic, no_telepon, alamat, status)
                VALUES (:nama_lengkap, :nama_pic, :no_telepon, :alamat, 'Aktif')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nama_lengkap' => $namaLengkap,
            ':nama_pic'     => !empty($data['nama_pic']) ? trim((string) $data['nama_pic']) : null,
            ':no_telepon'   => !empty($data['no_telepon']) ? trim((string) $data['no_telepon']) : null,
            ':alamat'       => !empty($data['alamat']) ? trim((string) $data['alamat']) : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function createModelPakaian(array $data): int
    {
        $namaModel = trim((string) ($data['nama_model'] ?? ''));
        if ($namaModel === '') {
            throw new Exception('Nama model pakaian baru wajib diisi.');
        }

        $kategori = strtolower(trim((string) ($data['kategori'] ?? 'atasan')));
        if (!in_array($kategori, self::ALLOWED_KATEGORI, true)) {
            $kategori = 'atasan';
        }

        $ukuranDasar = trim((string) ($data['ukuran_dasar'] ?? ''));
        $sql = "INSERT INTO model_pakaian (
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
            ':nama_model'   => $namaModel,
            ':ukuran_dasar' => $ukuranDasar !== '' ? $ukuranDasar : null,
            ':catatan'      => !empty($data['catatan']) ? trim((string) $data['catatan']) : null,
            ':foto_sampel'  => $data['foto_sampel'] ?? null,
            ':harga_dasar'  => max(0.0, (float) ($data['harga_dasar'] ?? 0)),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function createWithDetails(
        array $header,
        array $items,
        ?array $pembayaran = null,
        ?array $newMember = null,
        ?array $newModel = null
    ): int {
        $this->db->beginTransaction();

        try {
            $idMember = (int) ($header['id_member'] ?? 0);
            if ($idMember <= 0 && $newMember !== null) {
                $idMember = $this->createMember($newMember);
            }
            if ($idMember <= 0) {
                throw new Exception('Silakan pilih data member terlebih dahulu.');
            }

            $idModelBaru = 0;
            $hasExistingItemModel = false;
            foreach ($items as $itemCheck) {
                if ((int) ($itemCheck['id_model_pakaian'] ?? 0) > 0) {
                    $hasExistingItemModel = true;
                    break;
                }
            }

            if ($newModel !== null && !$hasExistingItemModel) {
                $newModel['id_member'] = (int) ($newModel['id_member'] ?? 0) ?: $idMember;
                $idModelBaru = $this->createModelPakaian($newModel);
            }

            if (empty($items)) {
                throw new Exception('Minimal harus ada 1 item detail pemesanan.');
            }

            $totalJumlahItem = 0;
            $totalHargaKeseluruhan = 0.0;
            $cleanItems = [];

            foreach ($items as $item) {
                $idModel = (int) ($item['id_model_pakaian'] ?? 0);
                if ($idModel <= 0 && $idModelBaru > 0) {
                    $idModel = $idModelBaru;
                }

                $jumlah  = (int) ($item['jumlah'] ?? 0);
                $ukuran  = trim((string) ($item['ukuran'] ?? ''));
                $harga   = (float) ($item['harga_satuan'] ?? 0);
                $catatan = trim((string) ($item['catatan_item'] ?? ''));

                if ($idModel <= 0 || $jumlah <= 0) {
                    continue;
                }

                $subtotal = $jumlah * $harga;
                $totalJumlahItem += $jumlah;
                $totalHargaKeseluruhan += $subtotal;

                $cleanItems[] = [
                    'id_model_pakaian' => $idModel,
                    'jumlah'           => $jumlah,
                    'ukuran'           => $ukuran !== '' ? $ukuran : 'All Size',
                    'harga_satuan'     => $harga,
                    'subtotal_harga'   => $subtotal,
                    'catatan_item'     => $catatan !== '' ? $catatan : null,
                ];
            }

            if (empty($cleanItems)) {
                throw new Exception('Data item pemesanan tidak valid.');
            }

            $statusPemesanan = (string) ($header['status_pemesanan'] ?? 'Pending');
            if (!in_array($statusPemesanan, self::ALLOWED_STATUS, true)) {
                $statusPemesanan = 'Pending';
            }

            $sqlPemesanan = "INSERT INTO pemesanan (
                                id_member,
                                kode_pemesanan,
                                tanggal_pesan,
                                tanggal_deadline,
                                total_jumlah_item,
                                total_harga_keseluruhan,
                                jenis_pembayaran,
                                status_pemesanan
                            ) VALUES (
                                :id_member,
                                :kode_pemesanan,
                                :tanggal_pesan,
                                :tanggal_deadline,
                                :total_jumlah_item,
                                :total_harga_keseluruhan,
                                :jenis_pembayaran,
                                :status_pemesanan
                            )";
            $stmtPemesanan = $this->db->prepare($sqlPemesanan);
            $stmtPemesanan->execute([
                ':id_member'               => $idMember,
                ':kode_pemesanan'          => trim((string) $header['kode_pemesanan']),
                ':tanggal_pesan'           => $header['tanggal_pesan'],
                ':tanggal_deadline'        => $header['tanggal_deadline'],
                ':total_jumlah_item'       => $totalJumlahItem,
                ':total_harga_keseluruhan' => $totalHargaKeseluruhan,
                ':jenis_pembayaran'        => trim((string) $header['jenis_pembayaran']),
                ':status_pemesanan'        => $statusPemesanan,
            ]);

            $idPemesanan = (int) $this->db->lastInsertId();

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
                    ':id_pemesanan'     => $idPemesanan,
                    ':id_model_pakaian' => $row['id_model_pakaian'],
                    ':jumlah'           => $row['jumlah'],
                    ':ukuran'           => $row['ukuran'],
                    ':harga_satuan'     => $row['harga_satuan'],
                    ':subtotal_harga'   => $row['subtotal_harga'],
                    ':catatan_item'     => $row['catatan_item'],
                ]);
            }

            if ($pembayaran !== null && (float) ($pembayaran['jumlah_bayar'] ?? 0) > 0) {
                $sqlBayar = "INSERT INTO pembayaran (
                                 id_pemesanan,
                                 tanggal_pembayaran,
                                 jumlah_bayar,
                                 jenis_pembayaran,
                                 tipe_pembayaran,
                                 bukti_pembayaran,
                                 keterangan
                             ) VALUES (
                                 :id_pemesanan,
                                 :tanggal_pembayaran,
                                 :jumlah_bayar,
                                 :jenis_pembayaran,
                                 :tipe_pembayaran,
                                 :bukti_pembayaran,
                                 :keterangan
                             )";
                $stmtBayar = $this->db->prepare($sqlBayar);
                $stmtBayar->execute([
                    ':id_pemesanan'       => $idPemesanan,
                    ':tanggal_pembayaran' => $pembayaran['tanggal_pembayaran'] ?: date('Y-m-d'),
                    ':jumlah_bayar'       => (float) $pembayaran['jumlah_bayar'],
                    ':jenis_pembayaran'   => trim((string) ($pembayaran['jenis_pembayaran'] ?: $header['jenis_pembayaran'])),
                    ':tipe_pembayaran'    => $pembayaran['tipe_pembayaran'] ?? 'DP',
                    ':bukti_pembayaran'  => $pembayaran['bukti_pembayaran'] ?? null,
                    ':keterangan'         => !empty($pembayaran['keterangan']) ? trim((string) $pembayaran['keterangan']) : null,
                ]);
            }

            $this->db->commit();
            return $idPemesanan;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}