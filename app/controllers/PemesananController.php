<?php
// app/controllers/PemesananController.php

require_once __DIR__ . '/../models/PemesananModel.php';

class PemesananController
{
    private PDO $db;
    private PemesananModel $pemesananModel;

    private const ALLOWED_STATUS = [
        'Pending',
        'Sedang Diproses',
        'Sedang Dijahit',
        'Selesai',
        'Dibatalkan'
    ];

    private const ALLOWED_KATEGORI = [
        'atasan',
        'bawahan',
        'terusan'
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->pemesananModel = new PemesananModel($db);
    }

    // =====================================================
    // CEK STATUS PEMESANAN
    // =====================================================

    public function cekStatus(): void
    {
        $kodeInput = strtoupper(trim(
            (string) ($_GET['kode'] ?? $_POST['kode_pemesanan'] ?? '')
        ));

        $telpInput = trim(
            (string) ($_GET['no_telepon'] ?? $_POST['no_telepon'] ?? '')
        );

        $hasilPencarian = null;
        $sudahCari = ($kodeInput !== '');
        $errorPencarian = null;

        if ($sudahCari) {
            $hasilPencarian = $this->pemesananModel
                ->cariStatusPelanggan($kodeInput, $telpInput);

            if (!$hasilPencarian) {
                $errorPencarian =
                    'Pesanan tidak ditemukan. Periksa kembali kode pemesanan atau no. telepon Anda.';
            }
        }

        require_once __DIR__ . '/../views/pemesanan/cek_status.php';
    }

    // =====================================================
    // DETAIL PEMESANAN
    // =====================================================

    public function show(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $_SESSION['flash_error'] = 'ID pemesanan tidak valid.';
            header('Location: index.php?action=pemesanan_index');
            exit;
        }

        $pemesanan = $this->pemesananModel->getById($id);

        if (!$pemesanan) {
            $_SESSION['flash_error'] = 'Data pemesanan tidak ditemukan.';
            header('Location: index.php?action=pemesanan_index');
            exit;
        }

        $details = $this->pemesananModel->getDetailsByPemesananId($id);
        $pembayarans = $this->pemesananModel->getPembayaranByPemesananId($id);

        $totalHarga = (float) ($pemesanan['total_harga_keseluruhan'] ?? 0);

        $sudahBayar = 0;

        foreach ($pembayarans as $pb) {
            $sudahBayar += (float) ($pb['jumlah_bayar'] ?? 0);
        }

        $sisaBayar = max(0, $totalHarga - $sudahBayar);

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;

        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require_once __DIR__ . '/../views/pemesanan/show.php';
    }

    // =====================================================
    // PEMBAYARAN
    // =====================================================

    public function bayar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=pemesanan_index');
            exit;
        }

        $idPemesanan = (int) ($_POST['id_pemesanan'] ?? 0);

        if ($idPemesanan <= 0) {
            $_SESSION['flash_error'] = 'ID pemesanan tidak valid.';
            header('Location: index.php?action=pemesanan_index');
            exit;
        }

        try {
            $jumlahBayar = (float) ($_POST['jumlah_bayar'] ?? 0);
            $jenisPembayaran = trim(
                (string) ($_POST['jenis_pembayaran'] ?? '')
            );

            $tipePembayaran = in_array(
                $_POST['tipe_pembayaran'] ?? '',
                ['DP', 'Pelunasan'],
                true
            ) ? $_POST['tipe_pembayaran'] : 'Pelunasan';

            $tanggalBayar = trim(
                (string) ($_POST['tanggal_pembayaran'] ?? date('Y-m-d'))
            );

            if ($jumlahBayar <= 0) {
                throw new Exception('Jumlah bayar harus lebih besar dari 0.');
            }

            if ($jenisPembayaran === '') {
                throw new Exception('Jenis pembayaran wajib diisi.');
            }

            $buktiPath = $this->handleUploadBukti(
                $_FILES['bukti_pembayaran'] ?? null
            );

            $this->pemesananModel->tambahPembayaran($idPemesanan, [
                'tanggal_pembayaran' => $tanggalBayar ?: date('Y-m-d'),
                'jumlah_bayar' => $jumlahBayar,
                'jenis_pembayaran' => $jenisPembayaran,
                'tipe_pembayaran' => $tipePembayaran,
                'bukti_pembayaran' => $buktiPath,
                'keterangan' => $_POST['keterangan'] ?? null
            ]);

            $_SESSION['flash_success'] =
                'Pembayaran (' . $tipePembayaran . ') berhasil dicatat!';

        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: index.php?action=pemesanan_show&id=' . $idPemesanan);
        exit;
    }

    // =====================================================
    // UPDATE STATUS
    // =====================================================

    public function updateStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=pemesanan_index');
            exit;
        }

        $idPemesanan = (int) ($_POST['id_pemesanan'] ?? 0);

        $status = trim(
            (string) ($_POST['status_pemesanan'] ?? 'Pending')
        );

        if ($idPemesanan <= 0) {
            $_SESSION['flash_error'] = 'ID pemesanan tidak valid.';
            header('Location: index.php?action=pemesanan_index');
            exit;
        }

        if (!in_array($status, self::ALLOWED_STATUS, true)) {
            $status = 'Pending';
        }

        try {
            $this->pemesananModel->updateStatus($idPemesanan, $status);

            $_SESSION['flash_success'] =
                'Status pemesanan berhasil diperbarui menjadi "' . $status . '".';

        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: index.php?action=pemesanan_show&id=' . $idPemesanan);
        exit;
    }

    // =====================================================
    // DAFTAR PEMESANAN
    // =====================================================

    public function index(): void
    {
        $pemesanans = $this->pemesananModel->getAll();

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;

        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require_once __DIR__ . '/../views/pemesanan/index.php';
    }

    // =====================================================
    // FORM BUAT PEMESANAN
    // =====================================================

    public function create(): void
    {
        $members = $this->pemesananModel->getMembers();

        $modelPakaians = $this->pemesananModel->getModelPakaians();

        $kodeOtomatis = $this->pemesananModel->generateKodePemesanan();

        $selectedMemberId = $_SESSION['new_member_id'] ?? null;
        $selectedModelId = $_SESSION['new_model_id'] ?? null;

        $flashError = $_SESSION['flash_error'] ?? null;

        unset(
            $_SESSION['new_member_id'],
            $_SESSION['new_model_id'],
            $_SESSION['flash_error']
        );

        require_once __DIR__ . '/../views/pemesanan/create.php';
    }

    // =====================================================
    // AJAX SIMPAN MEMBER BARU
    // =====================================================

    public function simpanMemberBaru(): void
    {
        $this->prepareJsonResponse();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(
                false,
                'Metode request tidak diizinkan.',
                405
            );
        }

        try {
            // Mendukung:
            // new_member[nama_lengkap]
            // nama_lengkap

            $newMember = $_POST['new_member'] ?? $_POST;

            if (!is_array($newMember)) {
                throw new Exception('Format data member tidak valid.');
            }

            $namaLengkap = trim(
                (string) ($newMember['nama_lengkap'] ?? '')
            );

            $namaPic = trim(
                (string) ($newMember['nama_pic'] ?? '')
            );

            $noTelepon = trim(
                (string) ($newMember['no_telepon'] ?? '')
            );

            $alamat = trim(
                (string) ($newMember['alamat'] ?? '')
            );

            if ($namaLengkap === '') {
                throw new Exception('Nama lengkap member wajib diisi.');
            }

            // Simpan member ke database.
            $idMemberBaru = $this->createMemberBaru([
                'nama_lengkap' => $namaLengkap,
                'nama_pic' => $namaPic,
                'no_telepon' => $noTelepon,
                'alamat' => $alamat
            ]);

            if ($idMemberBaru <= 0) {
                throw new Exception('Gagal mendapatkan ID member baru.');
            }

            // Verifikasi data sudah tersimpan.
            $stmt = $this->db->prepare(
                "SELECT id FROM member WHERE id = :id LIMIT 1"
            );

            $stmt->execute([
                ':id' => $idMemberBaru
            ]);

            if (!$stmt->fetchColumn()) {
                throw new Exception(
                    'Data member tidak ditemukan setelah penyimpanan.'
                );
            }

            $this->jsonResponse(true, 'Member baru berhasil disimpan.', [
                'id' => $idMemberBaru,
                'nama_lengkap' => $namaLengkap,
                'nama_pic' => $namaPic,
                'no_telepon' => $noTelepon,
                'alamat' => $alamat
            ]);

        } catch (Throwable $e) {
            error_log('Simpan member baru: ' . $e->getMessage());

            $this->jsonResponse(false, $e->getMessage(), 400);
        }
    }

    // =====================================================
    // AJAX SIMPAN MODEL PAKAIAN BARU
    // =====================================================

    public function simpanModelBaru(): void
    {
        $this->prepareJsonResponse();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(
                false,
                'Metode request tidak diizinkan.',
                405
            );
        }

        $fotoSampelUrl = null;

        try {
            $namaModel = trim(
                (string) ($_POST['nama_model'] ?? '')
            );

            if ($namaModel === '') {
                throw new Exception('Nama model pakaian wajib diisi.');
            }

            $kategori = $this->normalizeKategori(
                $_POST['kategori'] ?? 'atasan'
            );

            $idMember = (int) ($_POST['id_member'] ?? 0);

            $hargaDasar = max(
                0,
                (float) ($_POST['harga_dasar'] ?? 0)
            );

            $ukuranDasar = trim(
                (string) ($_POST['ukuran_dasar'] ?? $_POST['ukuran'] ?? '')
            );

            $catatan = trim(
                (string) ($_POST['catatan'] ?? '')
            );

            $fotoSampelUrl = $this->handleUploadFotoSampel(
                $_FILES['foto_sampel'] ?? null
            );

            $idModelBaru = $this->createModelPakaianBaru([
                'id_member' => $idMember > 0 ? $idMember : null,
                'kategori' => $kategori,
                'nama_model' => $namaModel,
                'ukuran_dasar' => $ukuranDasar !== '' ? $ukuranDasar : null,
                'catatan' => $catatan,
                'foto_sampel' => $fotoSampelUrl,
                'harga_dasar' => $hargaDasar
            ]);

            $this->jsonResponse(true, 'Model pakaian baru berhasil disimpan.', [
                'id' => $idModelBaru,
                'id_member' => $idMember > 0 ? $idMember : null,
                'kategori' => $kategori,
                'nama_model' => $namaModel,
                'ukuran_dasar' => $ukuranDasar,
                'harga_dasar' => $hargaDasar,
                'catatan' => $catatan
            ]);

        } catch (Throwable $e) {
            if ($fotoSampelUrl) {
                $fullSampel = __DIR__ . '/../../public/' .
                    ltrim($fotoSampelUrl, '/');

                if (is_file($fullSampel)) {
                    @unlink($fullSampel);
                }
            }

            error_log('Simpan model baru: ' . $e->getMessage());

            $this->jsonResponse(false, $e->getMessage(), 400);
        }
    }

    // =====================================================
    // SIMPAN PEMESANAN
    // =====================================================

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=pemesanan_create');
            exit;
        }

        $buktiPath = null;

        try {
            $memberMode = (
                ($_POST['member_mode'] ?? 'existing') === 'new'
            ) ? 'new' : 'existing';

            $idMember = (int) ($_POST['id_member'] ?? 0);

            $kodePemesanan = strtoupper(
                trim((string) ($_POST['kode_pemesanan'] ?? ''))
            );

            $tanggalPesan = trim(
                (string) ($_POST['tanggal_pesan'] ?? '')
            );

            $tanggalDeadline = trim(
                (string) ($_POST['tanggal_deadline'] ?? '')
            );

            $jenisPembayaran = trim(
                (string) ($_POST['jenis_pembayaran'] ?? '')
            );

            $statusPemesanan = trim(
                (string) ($_POST['status_pemesanan'] ?? 'Pending')
            );

            $items = $_POST['items'] ?? [];

            if (!in_array($statusPemesanan, self::ALLOWED_STATUS, true)) {
                $statusPemesanan = 'Pending';
            }

            // -------------------------------------------------
            // MEMBER BARU
            // -------------------------------------------------

            if ($memberMode === 'new') {
                $idMemberTersimpan = (int) (
                    $_POST['new_member_id'] ?? 0
                );

                if ($idMemberTersimpan > 0) {
                    // Gunakan member yang telah disimpan melalui AJAX.
                    $stmtMember = $this->db->prepare(
                        "SELECT id FROM member WHERE id = :id LIMIT 1"
                    );

                    $stmtMember->execute([
                        ':id' => $idMemberTersimpan
                    ]);

                    $memberDitemukan = $stmtMember->fetchColumn();

                    if (!$memberDitemukan) {
                        throw new Exception(
                            'Data member yang dipilih tidak ditemukan.'
                        );
                    }

                    $idMember = $idMemberTersimpan;

                } else {
                    // Fallback jika AJAX belum pernah menyimpan member.
                    $newMember = $_POST['new_member'] ?? $_POST;

                    $namaBaru = trim(
                        (string) ($newMember['nama_lengkap'] ?? '')
                    );

                    if ($namaBaru === '') {
                        throw new Exception(
                            'Nama member baru wajib diisi.'
                        );
                    }

                    $idMember = $this->createMemberBaru([
                        'nama_lengkap' => $namaBaru,
                        'nama_pic' => trim(
                            (string) ($newMember['nama_pic'] ?? '')
                        ),
                        'no_telepon' => trim(
                            (string) ($newMember['no_telepon'] ?? '')
                        ),
                        'alamat' => trim(
                            (string) ($newMember['alamat'] ?? '')
                        )
                    ]);
                }
            }

            if ($idMember <= 0) {
                throw new Exception(
                    'Silakan pilih data member terlebih dahulu.'
                );
            }

            // -------------------------------------------------
            // VALIDASI PEMESANAN
            // -------------------------------------------------

            if ($tanggalPesan === '' || $tanggalDeadline === '') {
                throw new Exception(
                    'Tanggal pesan dan tanggal deadline wajib diisi.'
                );
            }

            if (strtotime($tanggalDeadline) < strtotime($tanggalPesan)) {
                throw new Exception(
                    'Tanggal deadline tidak boleh lebih awal dari tanggal pesan.'
                );
            }

            if ($jenisPembayaran === '') {
                throw new Exception('Jenis pembayaran wajib diisi.');
            }

            if (!is_array($items) || empty($items)) {
                throw new Exception(
                    'Minimal harus menambahkan 1 model pakaian pada detail pemesanan.'
                );
            }

            // -------------------------------------------------
            // VALIDASI DETAIL ITEM
            // -------------------------------------------------

            $validItems = [];

            foreach ($items as $itemRow) {
                $idMp = (int) (
                    $itemRow['id_model_pakaian'] ?? 0
                );

                $jumlah = (int) (
                    $itemRow['jumlah'] ?? 0
                );

                $harga = max(
                    0,
                    (float) ($itemRow['harga_satuan'] ?? 0)
                );

                $ukuran = trim(
                    (string) ($itemRow['ukuran'] ?? '')
                );

                if ($idMp <= 0) {
                    throw new Exception(
                        'Model pakaian pada detail pemesanan belum dipilih.'
                    );
                }

                if ($jumlah <= 0) {
                    throw new Exception(
                        'Jumlah item pemesanan harus lebih dari 0.'
                    );
                }

                $validItems[] = [
                    'id_model_pakaian' => $idMp,
                    'jumlah' => $jumlah,
                    'ukuran' => $ukuran !== '' ? $ukuran : 'All Size',
                    'harga_satuan' => $harga,
                    'catatan_item' => trim(
                        (string) ($itemRow['catatan_item'] ?? '')
                    )
                ];
            }

            if (empty($validItems)) {
                throw new Exception(
                    'Data item pemesanan tidak valid.'
                );
            }

            // -------------------------------------------------
            // KODE PEMESANAN
            // -------------------------------------------------

            if ($kodePemesanan === '') {
                $kodePemesanan =
                    $this->pemesananModel->generateKodePemesanan();

            } elseif ($this->pemesananModel->isKodeExists($kodePemesanan)) {
                throw new Exception(
                    'Kode pemesanan "' . $kodePemesanan . '" sudah digunakan.'
                );
            }

            // -------------------------------------------------
            // PEMBAYARAN AWAL
            // -------------------------------------------------

            $buktiPath = $this->handleUploadBukti(
                $_FILES['bukti_pembayaran'] ?? null
            );

            $jumlahBayar = (float) (
                $_POST['jumlah_bayar'] ?? 0
            );

            if ($jumlahBayar < 0) {
                throw new Exception(
                    'Jumlah bayar tidak boleh negatif.'
                );
            }

            $tipeBayar = in_array(
                $_POST['tipe_pembayaran'] ?? '',
                ['DP', 'Pelunasan'],
                true
            ) ? $_POST['tipe_pembayaran'] : 'DP';

            $pembayaranData = null;

            if ($jumlahBayar > 0) {
                $pembayaranData = [
                    'tanggal_pembayaran' =>
                        !empty($_POST['tanggal_pembayaran'])
                            ? $_POST['tanggal_pembayaran']
                            : date('Y-m-d'),

                    'jumlah_bayar' => $jumlahBayar,
                    'jenis_pembayaran' => $jenisPembayaran,
                    'tipe_pembayaran' => $tipeBayar,
                    'bukti_pembayaran' => $buktiPath,
                    'keterangan' =>
                        $_POST['keterangan_pembayaran'] ?? null
                ];
            }

            // -------------------------------------------------
            // SIMPAN HEADER DAN DETAIL PEMESANAN
            // -------------------------------------------------

            $headerData = [
                'id_member' => $idMember,
                'kode_pemesanan' => $kodePemesanan,
                'tanggal_pesan' => $tanggalPesan,
                'tanggal_deadline' => $tanggalDeadline,
                'jenis_pembayaran' => $jenisPembayaran,
                'status_pemesanan' => $statusPemesanan
            ];

            $this->pemesananModel->createWithDetails(
                $headerData,
                $validItems,
                $pembayaranData
            );

            $_SESSION['flash_success'] =
                'Pemesanan (' . $kodePemesanan . ') berhasil disimpan!';

            header('Location: index.php?action=pemesanan_index');
            exit;

        } catch (Throwable $e) {
            if ($buktiPath) {
                $fullFile = __DIR__ . '/../../public/' .
                    ltrim($buktiPath, '/');

                if (is_file($fullFile)) {
                    @unlink($fullFile);
                }
            }

            error_log('Simpan pemesanan: ' . $e->getMessage());

            $_SESSION['flash_error'] = $e->getMessage();

            header('Location: index.php?action=pemesanan_create');
            exit;
        }
    }

    // =====================================================
    // INSERT MEMBER BARU
    // =====================================================

    private function createMemberBaru(array $data): int
    {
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
            ':nama_lengkap' => $data['nama_lengkap'],
            ':nama_pic' => ($data['nama_pic'] ?? '') !== ''
                ? $data['nama_pic']
                : null,
            ':no_telepon' => ($data['no_telepon'] ?? '') !== ''
                ? $data['no_telepon']
                : null,
            ':alamat' => ($data['alamat'] ?? '') !== ''
                ? $data['alamat']
                : null
        ]);

        return (int) $this->db->lastInsertId();
    }

    // =====================================================
    // INSERT MODEL PAKAIAN BARU
    // =====================================================

    private function createModelPakaianBaru(array $data): int
    {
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
            ':id_member' => $data['id_member'] ?: null,
            ':kategori' => $data['kategori'],
            ':nama_model' => $data['nama_model'],
            ':ukuran_dasar' => $data['ukuran_dasar'],
            ':catatan' => ($data['catatan'] ?? '') !== ''
                ? $data['catatan']
                : null,
            ':foto_sampel' => $data['foto_sampel'],
            ':harga_dasar' => $data['harga_dasar']
        ]);

        return (int) $this->db->lastInsertId();
    }

    // =====================================================
    // HELPER RESPONS JSON
    // =====================================================

    private function prepareJsonResponse(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    private function jsonResponse(
        bool $success,
        string $message,
        array $data = [],
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);

        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }

    // =====================================================
    // NORMALISASI KATEGORI
    // =====================================================

    private function normalizeKategori($raw): string
    {
        $val = strtolower(trim((string) $raw));

        return in_array($val, self::ALLOWED_KATEGORI, true)
            ? $val
            : 'atasan';
    }

    // =====================================================
    // UPLOAD FOTO SAMPEL
    // =====================================================

    private function handleUploadFotoSampel(?array $file): ?string
    {
        if (
            empty($file) ||
            empty($file['name']) ||
            ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new Exception(
                'Terjadi kesalahan saat mengunggah foto sampel.'
            );
        }

        $maxSize = 3 * 1024 * 1024;

        if (($file['size'] ?? 0) > $maxSize) {
            throw new Exception(
                'Ukuran foto sampel maksimal 3 MB.'
            );
        }

        $ext = strtolower(
            pathinfo((string) $file['name'], PATHINFO_EXTENSION)
        );

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowedExt, true)) {
            throw new Exception(
                'Format foto sampel harus JPG, JPEG, PNG, atau WEBP.'
            );
        }

        $uploadDir = __DIR__ . '/../../public/uploads/model_pakaian/';

        if (
            !is_dir($uploadDir) &&
            !mkdir($uploadDir, 0775, true) &&
            !is_dir($uploadDir)
        ) {
            throw new Exception(
                'Gagal membuat folder upload foto sampel.'
            );
        }

        $fileName = 'model_' . date('YmdHis') . '_' .
            bin2hex(random_bytes(4)) . '.' . $ext;

        $targetPath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new Exception(
                'Gagal menyimpan file foto sampel.'
            );
        }

        return 'uploads/model_pakaian/' . $fileName;
    }

    // =====================================================
    // UPLOAD BUKTI PEMBAYARAN
    // =====================================================

    private function handleUploadBukti(?array $file): ?string
    {
        if (
            empty($file) ||
            empty($file['name']) ||
            ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new Exception(
                'Terjadi kesalahan saat mengunggah bukti pembayaran.'
            );
        }

        $maxSize = 3 * 1024 * 1024;

        if (($file['size'] ?? 0) > $maxSize) {
            throw new Exception(
                'Ukuran bukti pembayaran maksimal 3 MB.'
            );
        }

        $ext = strtolower(
            pathinfo((string) $file['name'], PATHINFO_EXTENSION)
        );

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        if (!in_array($ext, $allowedExt, true)) {
            throw new Exception(
                'Format bukti pembayaran harus JPG, JPEG, PNG, WEBP, atau PDF.'
            );
        }

        $uploadDir = __DIR__ . '/../../public/uploads/bukti_pembayaran/';

        if (
            !is_dir($uploadDir) &&
            !mkdir($uploadDir, 0775, true) &&
            !is_dir($uploadDir)
        ) {
            throw new Exception(
                'Gagal membuat folder upload bukti pembayaran.'
            );
        }

        $fileName = 'bukti_' . date('YmdHis') . '_' .
            bin2hex(random_bytes(4)) . '.' . $ext;

        $targetPath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new Exception(
                'Gagal menyimpan file bukti pembayaran.'
            );
        }

        return 'uploads/bukti_pembayaran/' . $fileName;
    }
}