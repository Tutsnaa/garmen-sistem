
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
        'Dibatalkan',
    ];

    private const ALLOWED_METODE_PEMBAYARAN = ['qris', 'transfer', 'cash'];
    private const ALLOWED_TIPE_PEMBAYARAN  = ['DP', 'Pelunasan'];

    private const MAX_UPLOAD_SIZE = 3 * 1024 * 1024;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->pemesananModel = new PemesananModel($db);
    }

    // =====================================================
    // CEK STATUS PEMESANAN (PUBLIK)
    // =====================================================

    public function cekStatus(): void
    {
        $kodeInput = strtoupper(trim((string) (
            $_GET['kode'] ?? $_POST['kode_pemesanan'] ?? ''
        )));

        $telpInput = trim((string) (
            $_GET['no_telepon'] ?? $_POST['no_telepon'] ?? ''
        ));

        $hasilPencarian = null;
        $sudahCari = ($kodeInput !== '');
        $errorPencarian = null;

        if ($sudahCari) {
            $hasilPencarian = $this->pemesananModel->cariStatusPelanggan(
                $kodeInput,
                $telpInput
            );

            if (!$hasilPencarian) {
                $errorPencarian = 'Pesanan tidak ditemukan. Periksa kembali kode pemesanan atau no. telepon Anda.';
            }
        }

        require_once __DIR__ . '/../views/pemesanan/cek_status.php';
    }

    // =====================================================
    // DAFTAR PEMESANAN
    // =====================================================

    public function index(): void
    {
        $pemesanans = $this->pemesananModel->getAll();

        [$flashSuccess, $flashError] = $this->pullFlash();

        require_once __DIR__ . '/../views/pemesanan/index.php';
    }

    // =====================================================
    // DETAIL PEMESANAN
    // =====================================================

    public function show(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $this->redirectWithError(
                'index.php?action=pemesanan_index',
                'ID pemesanan tidak valid.'
            );
        }

        $pemesanan = $this->pemesananModel->getById($id);

        if (!$pemesanan) {
            $this->redirectWithError(
                'index.php?action=pemesanan_index',
                'Data pemesanan tidak ditemukan.'
            );
        }

        $details = $this->pemesananModel->getDetailsByPemesananId($id);

        $pembayarans = $this->pemesananModel->getPembayaranByPemesananId($id);

        $totalHarga = (float) ($pemesanan['total_harga_keseluruhan'] ?? 0);
        $sudahBayar = $this->hitungSudahBayar($pembayarans);
        $sisaBayar  = max(0, $totalHarga - $sudahBayar);

        [$flashSuccess, $flashError] = $this->pullFlash();

        require_once __DIR__ . '/../views/pemesanan/show.php';
    }

    // =====================================================
    // INVOICE PEMESANAN
    // =====================================================

    public function invoice(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->redirectWithError(
                'index.php?action=pemesanan_index',
                'ID invoice tidak valid.'
            );
        }

        $pemesanan = $this->pemesananModel->getById($id);

        if (!$pemesanan) {
            $this->redirectWithError(
                'index.php?action=pemesanan_index',
                'Data invoice tidak ditemukan.'
            );
        }

        $details = $this->pemesananModel->getDetailsByPemesananId($id);

        $pembayarans = $this->pemesananModel->getPembayaranByPemesananId($id);

        $totalHarga = (float) (
            $pemesanan['total_harga_keseluruhan'] ?? 0
        );

        $sudahBayar = $this->hitungSudahBayar($pembayarans);

        $sisaBayar = max(0, $totalHarga - $sudahBayar);

        $pageTitle = 'Invoice Pemesanan';

        require_once __DIR__ . '/../views/pemesanan/invoice.php';
    }

    
// =====================================================
// FORM BUAT PEMESANAN
// =====================================================

public function create(): void
{
    // Ambil data master
    $members = $this->pemesananModel->getMembers();

    $modelPakaians = $this->pemesananModel->getModelPakaians();

    // Generate kode pemesanan baru
    $kodeOtomatis = $this->generateKodePemesananUnik();

    // Ambil pilihan member/model jika sebelumnya disimpan
    $selectedMemberId = $_SESSION['new_member_id'] ?? null;
    $selectedModelId  = $_SESSION['new_model_id'] ?? null;

    // Ambil pesan error
    $flashError = $_SESSION['flash_error'] ?? null;

    // Jika halaman dibuka setelah gagal menyimpan,
    // pertahankan draft agar pengguna tidak mengulang pengisian.
    $preserveDraft = !empty($flashError);

    // Bersihkan session sementara
    unset(
        $_SESSION['new_member_id'],
        $_SESSION['new_model_id'],
        $_SESSION['flash_error']
    );

    // Kirim informasi ke halaman create.php
    require_once __DIR__ . '/../views/pemesanan/create.php';
}


    // =====================================================
// GENERATE KODE PEMESANAN UNIK
// =====================================================

private function generateKodePemesananUnik(): string
{
    // Coba maksimal 50 kali untuk mendapatkan kode yang belum digunakan.
    for ($i = 0; $i < 50; $i++) {

        $kode = strtoupper(
            trim($this->pemesananModel->generateKodePemesanan())
        );

        if ($kode !== '' && !$this->pemesananModel->isKodeExists($kode)) {
            return $kode;
        }
    }

    throw new Exception(
        'Gagal membuat kode pemesanan unik. Silakan coba kembali.'
    );
}

// =====================================================
// AJAX: GENERATE KODE PEMESANAN
// =====================================================

public function generateKodeAjax(): void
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
        $kode = $this->generateKodePemesananUnik();

        $this->jsonResponse(
            true,
            'Kode pemesanan berhasil dibuat.',
            [
                'kode_pemesanan' => $kode
            ]
        );

    } catch (Throwable $e) {
        error_log('Generate kode pemesanan: ' . $e->getMessage());

        $this->jsonResponse(
            false,
            $e->getMessage(),
            500
        );
    }
}

    // =====================================================
    // SIMPAN PEMESANAN
    // =====================================================

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?action=pemesanan_create');
        }

        $buktiPath = null;

        try {
            $kodePemesanan = strtoupper(trim(
                (string) ($_POST['kode_pemesanan'] ?? '')
            ));

            $tanggalPesan = trim(
                (string) ($_POST['tanggal_pesan'] ?? '')
            );

            $tanggalDeadline = trim(
                (string) ($_POST['tanggal_deadline'] ?? '')
            );

            $statusPemesanan = trim(
                (string) ($_POST['status_pemesanan'] ?? 'Pending')
            );

            $items = $_POST['items'] ?? [];

            if (!in_array($statusPemesanan, self::ALLOWED_STATUS, true)) {
                $statusPemesanan = 'Pending';
            }

            // ---------- MEMBER ----------
            $idMember = $this->resolveMemberId();

            // ---------- TANGGAL ----------
            if ($tanggalPesan === '' || $tanggalDeadline === '') {
                throw new Exception(
                    'Tanggal pesan dan tanggal deadline wajib diisi.'
                );
            }

            if (
                strtotime($tanggalDeadline) < strtotime($tanggalPesan)
            ) {
                throw new Exception(
                    'Tanggal deadline tidak boleh lebih awal dari tanggal pesan.'
                );
            }

            // ---------- ITEM ----------
            $validItems = $this->validateItems($items);

            $totalJumlah = 0;
            $totalHarga  = 0.0;

            foreach ($validItems as $it) {
                $totalJumlah += $it['jumlah'];
                $totalHarga  += $it['subtotal_harga'];
            }

            // ---------- KODE PEMESANAN ----------
            if ($kodePemesanan === '') {
                $kodePemesanan = $this->pemesananModel->generateKodePemesanan();
            } elseif ($this->pemesananModel->isKodeExists($kodePemesanan)) {
                throw new Exception(
                    'Kode pemesanan "' . $kodePemesanan . '" sudah digunakan.'
                );
            }

            // ---------- PEMBAYARAN AWAL ----------
            $jumlahBayar = (float) ($_POST['jumlah_bayar'] ?? 0);

            if ($jumlahBayar < 0) {
                throw new Exception(
                    'Jumlah bayar tidak boleh negatif.'
                );
            }

            if ($jumlahBayar > $totalHarga + 0.001) {
                throw new Exception(
                    'Jumlah bayar melebihi total harga pesanan.'
                );
            }

            $pembayaranData = null;

            if ($jumlahBayar > 0) {
                $metodePembayaran = $this->normalizeMetodePembayaran(
                    $this->inputMetodePembayaran()
                );

                $tipePembayaran = $this->normalizeTipePembayaran(
                    $_POST['tipe_pembayaran'] ?? '',
                    'DP'
                );

                $buktiPath = $this->handleUploadBukti(
                    $_FILES['bukti_pembayaran'] ?? null
                );

                $pembayaranData = [
                    'tanggal_pembayaran' => $this->normalizeTanggal(
                        $_POST['tanggal_pembayaran'] ?? ''
                    ),

                    'jumlah_bayar' => $jumlahBayar,

                    'metode_pembayaran' => $metodePembayaran,

                    'tipe_pembayaran' => $tipePembayaran,

                    'bukti_pembayaran' => $buktiPath,

                    'keterangan' => $this->nullIfEmpty(
                        $_POST['keterangan_pembayaran'] ?? null
                    ),
                ];
            }

            // ---------- HEADER PEMESANAN ----------
            $headerData = [
                'id_member' => $idMember,

                'kode_pemesanan' => $kodePemesanan,

                'tanggal_pesan' => $tanggalPesan,

                'tanggal_deadline' => $tanggalDeadline,

                'status_pemesanan' => $statusPemesanan,

                'total_jumlah_item' => $totalJumlah,

                'total_harga_keseluruhan' => $totalHarga,
            ];

            // ---------- SIMPAN KE DATABASE ----------
            $this->pemesananModel->createWithDetails(
                $headerData,
                $validItems,
                $pembayaranData
            );

            // ---------- AMBIL ID PEMESANAN ----------
            // ID diambil berdasarkan kode pemesanan yang baru disimpan.
            $stmt = $this->db->prepare("
                SELECT id
                FROM pemesanan
                WHERE kode_pemesanan = :kode_pemesanan
                LIMIT 1
            ");

            $stmt->execute([
                ':kode_pemesanan' => $kodePemesanan,
            ]);

            $idPemesanan = (int) $stmt->fetchColumn();

            if ($idPemesanan <= 0) {
                throw new Exception(
                    'Pemesanan berhasil disimpan, tetapi ID invoice tidak ditemukan.'
                );
            }

            // ---------- PESAN BERHASIL ----------
            $_SESSION['flash_success'] =
                'Pemesanan (' . $kodePemesanan . ') berhasil disimpan!';

            // ---------- ARAHKAN KE INVOICE ----------
            $this->redirect(
                'index.php?action=pemesanan_invoice&id=' . $idPemesanan
            );

        } catch (Throwable $e) {
            $this->deleteUploadedFile($buktiPath);

            error_log('Simpan pemesanan: ' . $e->getMessage());

            $this->redirectWithError(
                'index.php?action=pemesanan_create',
                $e->getMessage()
            );
        }
    }

    // =====================================================
    // PEMBAYARAN TAMBAHAN (DP / PELUNASAN)
    // =====================================================

    public function bayar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?action=pemesanan_index');
        }

        $idPemesanan = (int) ($_POST['id_pemesanan'] ?? 0);

        if ($idPemesanan <= 0) {
            $this->redirectWithError(
                'index.php?action=pemesanan_index',
                'ID pemesanan tidak valid.'
            );
        }

        $buktiPath = null;

        try {
            $pemesanan = $this->pemesananModel->getById($idPemesanan);

            if (!$pemesanan) {
                throw new Exception(
                    'Data pemesanan tidak ditemukan.'
                );
            }

            $jumlahBayar = (float) ($_POST['jumlah_bayar'] ?? 0);

            $metodePembayaran = $this->normalizeMetodePembayaran(
                $this->inputMetodePembayaran()
            );

            $tipePembayaran = $this->normalizeTipePembayaran(
                $_POST['tipe_pembayaran'] ?? '',
                'Pelunasan'
            );

            $tanggalBayar = $this->normalizeTanggal(
                $_POST['tanggal_pembayaran'] ?? ''
            );

            if ($jumlahBayar <= 0) {
                throw new Exception(
                    'Jumlah bayar harus lebih besar dari 0.'
                );
            }

            $totalHarga = (float) (
                $pemesanan['total_harga_keseluruhan'] ?? 0
            );

            $sudahBayar = $this->hitungSudahBayar(
                $this->pemesananModel->getPembayaranByPemesananId(
                    $idPemesanan
                )
            );

            $sisaBayar = max(0, $totalHarga - $sudahBayar);

            if ($jumlahBayar > $sisaBayar + 0.001) {
                throw new Exception(
                    'Jumlah bayar melebihi sisa tagihan (Rp ' .
                    number_format($sisaBayar, 0, ',', '.') . ').'
                );
            }

            $buktiPath = $this->handleUploadBukti(
                $_FILES['bukti_pembayaran'] ?? null
            );

            $this->pemesananModel->tambahPembayaran(
                $idPemesanan,
                [
                    'tanggal_pembayaran' => $tanggalBayar,
                    'jumlah_bayar' => $jumlahBayar,
                    'metode_pembayaran' => $metodePembayaran,
                    'tipe_pembayaran' => $tipePembayaran,
                    'bukti_pembayaran' => $buktiPath,
                    'keterangan' => $this->nullIfEmpty(
                        $_POST['keterangan'] ?? null
                    ),
                ]
            );

            $_SESSION['flash_success'] =
                'Pembayaran (' . $tipePembayaran . ') berhasil dicatat!';

        } catch (Throwable $e) {
            $this->deleteUploadedFile($buktiPath);

            error_log('Bayar pemesanan: ' . $e->getMessage());

            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect(
            'index.php?action=pemesanan_show&id=' . $idPemesanan
        );
    }

    // =====================================================
    // UPDATE STATUS
    // =====================================================

    public function updateStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?action=pemesanan_index');
        }

        $idPemesanan = (int) ($_POST['id_pemesanan'] ?? 0);

        $status = trim(
            (string) ($_POST['status_pemesanan'] ?? 'Pending')
        );

        if ($idPemesanan <= 0) {
            $this->redirectWithError(
                'index.php?action=pemesanan_index',
                'ID pemesanan tidak valid.'
            );
        }

        if (!in_array($status, self::ALLOWED_STATUS, true)) {
            $status = 'Pending';
        }

        try {
            $this->pemesananModel->updateStatus(
                $idPemesanan,
                $status
            );

            $_SESSION['flash_success'] =
                'Status pemesanan berhasil diperbarui menjadi "' .
                $status . '".';

        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect(
            'index.php?action=pemesanan_show&id=' . $idPemesanan
        );
    }

    // =====================================================
    // AJAX: SIMPAN MEMBER BARU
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
            $newMember = $_POST['new_member'] ?? $_POST;

            if (!is_array($newMember)) {
                throw new Exception(
                    'Format data member tidak valid.'
                );
            }

            $data = $this->extractMemberData($newMember);

            if ($data['nama_lengkap'] === '') {
                throw new Exception(
                    'Nama lengkap member wajib diisi.'
                );
            }

            $idMemberBaru = $this->createMemberBaru($data);

            if ($idMemberBaru <= 0) {
                throw new Exception(
                    'Gagal mendapatkan ID member baru.'
                );
            }

            $this->jsonResponse(
                true,
                'Member baru berhasil disimpan.',
                ['id' => $idMemberBaru] + $data
            );

        } catch (Throwable $e) {
            error_log('Simpan member baru: ' . $e->getMessage());

            $this->jsonResponse(
                false,
                $e->getMessage(),
                400
            );
        }
    }

    // =====================================================
    // MEMBER
    // =====================================================

    private function resolveMemberId(): int
    {
        $memberMode = (
            ($_POST['member_mode'] ?? 'existing') === 'new'
        ) ? 'new' : 'existing';

        $idMember = (int) ($_POST['id_member'] ?? 0);

        if ($memberMode === 'new') {
            $idMemberTersimpan = (int) (
                $_POST['new_member_id'] ?? 0
            );

            if ($idMemberTersimpan > 0) {
                if (!$this->memberExists($idMemberTersimpan)) {
                    throw new Exception(
                        'Data member yang dipilih tidak ditemukan.'
                    );
                }

                $idMember = $idMemberTersimpan;

            } else {
                $data = $this->extractMemberData(
                    $_POST['new_member'] ?? $_POST
                );

                if ($data['nama_lengkap'] === '') {
                    throw new Exception(
                        'Nama member baru wajib diisi.'
                    );
                }

                $idMember = $this->createMemberBaru($data);
            }
        }

        if ($idMember <= 0) {
            throw new Exception(
                'Silakan pilih data member terlebih dahulu.'
            );
        }

        return $idMember;
    }

    private function extractMemberData(array $src): array
    {
        return [
            'nama_lengkap' => trim(
                (string) ($src['nama_lengkap'] ?? '')
            ),

            'nama_pic' => trim(
                (string) ($src['nama_pic'] ?? '')
            ),

            'no_telepon' => trim(
                (string) ($src['no_telepon'] ?? '')
            ),

            'alamat' => trim(
                (string) ($src['alamat'] ?? '')
            ),
        ];
    }

    private function memberExists(int $id): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM member WHERE id = :id LIMIT 1'
        );

        $stmt->execute([':id' => $id]);

        return (bool) $stmt->fetchColumn();
    }

    private function createMemberBaru(array $data): int
    {
        $sql = "
            INSERT INTO member (
                nama_lengkap,
                nama_pic,
                no_telepon,
                alamat,
                status
            )
            VALUES (
                :nama_lengkap,
                :nama_pic,
                :no_telepon,
                :alamat,
                'Aktif'
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nama_lengkap' => $data['nama_lengkap'],
            ':nama_pic' => $this->nullIfEmpty(
                $data['nama_pic'] ?? null
            ),
            ':no_telepon' => $this->nullIfEmpty(
                $data['no_telepon'] ?? null
            ),
            ':alamat' => $this->nullIfEmpty(
                $data['alamat'] ?? null
            ),
        ]);

        return (int) $this->db->lastInsertId();
    }

    // =====================================================
    // ITEM PEMESANAN
    // =====================================================

    private function validateItems($items): array
    {
        if (!is_array($items) || empty($items)) {
            throw new Exception(
                'Minimal harus menambahkan 1 model pakaian pada detail pemesanan.'
            );
        }

        $validItems = [];

        foreach ($items as $itemRow) {
            if (!is_array($itemRow)) {
                continue;
            }

            $idModel = (int) (
                $itemRow['id_model_pakaian'] ?? 0
            );

            $jumlah = (int) (
                $itemRow['jumlah'] ?? 0
            );

            $ukuran = trim(
                (string) ($itemRow['ukuran'] ?? '')
            );

            if ($idModel <= 0) {
                throw new Exception(
                    'Model pakaian pada detail pemesanan belum dipilih.'
                );
            }

            if ($jumlah <= 0) {
                throw new Exception(
                    'Jumlah item pemesanan harus lebih dari 0.'
                );
            }

            $harga = $this->getHargaDasarModel($idModel);

            if ($harga <= 0) {
                throw new Exception(
                    'Harga dasar model pakaian masih 0. Perbaiki data model terlebih dahulu.'
                );
            }

            $rincianJson = trim(
                (string) ($itemRow['rincian_ukuran_json'] ?? '')
            );

            if (
                $rincianJson !== '' &&
                json_decode($rincianJson, true) === null
            ) {
                $rincianJson = '{}';
            }

            $validItems[] = [
                'id_model_pakaian' => $idModel,
                'jumlah' => $jumlah,
                'ukuran' => $ukuran !== '' ? $ukuran : 'All Size',
                'rincian_ukuran_json' => $rincianJson !== '' ? $rincianJson : '{}',
                'harga_satuan' => $harga,
                'subtotal_harga' => $harga * $jumlah,
                'catatan_item' => trim(
                    (string) ($itemRow['catatan_item'] ?? '')
                ),
            ];
        }

        if (empty($validItems)) {
            throw new Exception(
                'Data item pemesanan tidak valid.'
            );
        }

        return $validItems;
    }

    private function getHargaDasarModel(int $idModel): float
    {
        $stmt = $this->db->prepare(
            'SELECT harga_dasar FROM model_pakaian WHERE id = :id LIMIT 1'
        );

        $stmt->execute([':id' => $idModel]);

        $harga = $stmt->fetchColumn();

        if ($harga === false) {
            throw new Exception(
                'Model pakaian tidak ditemukan di database.'
            );
        }

        return (float) $harga;
    }

    // =====================================================
    // PEMBAYARAN: NORMALISASI & HITUNG
    // =====================================================

    private function normalizeMetodePembayaran($raw): string
    {
        $val = strtolower(trim((string) $raw));

        $alias = [
            'tunai' => 'cash',
            'transfer bank' => 'transfer',
            'qr' => 'qris',
            'qr code' => 'qris',
        ];

        $val = $alias[$val] ?? $val;

        if ($val === '') {
            throw new Exception(
                'Metode pembayaran wajib dipilih.'
            );
        }

        if (!in_array($val, self::ALLOWED_METODE_PEMBAYARAN, true)) {
            throw new Exception(
                'Metode pembayaran tidak valid. Pilih QRIS, Transfer, atau Cash.'
            );
        }

        return $val;
    }

    private function inputMetodePembayaran(): string
    {
        return (string) (
            $_POST['metode_pembayaran'] ??
            $_POST['jenis_pembayaran'] ??
            ''
        );
    }

    private function normalizeTipePembayaran(
        $raw,
        string $default
    ): string {
        $val = trim((string) $raw);

        return in_array(
            $val,
            self::ALLOWED_TIPE_PEMBAYARAN,
            true
        ) ? $val : $default;
    }

    private function normalizeTanggal($raw): string
    {
        $val = trim((string) $raw);

        $dt = DateTime::createFromFormat('Y-m-d', $val);

        return (
            $dt && $dt->format('Y-m-d') === $val
        ) ? $val : date('Y-m-d');
    }

    private function hitungSudahBayar(array $pembayarans): float
    {
        $total = 0.0;

        foreach ($pembayarans as $pb) {
            $total += (float) (
                $pb['jumlah_bayar'] ?? 0
            );
        }

        return $total;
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

        $error = $file['error'] ?? UPLOAD_ERR_OK;

        if ($error !== UPLOAD_ERR_OK) {
            if (
                $error === UPLOAD_ERR_INI_SIZE ||
                $error === UPLOAD_ERR_FORM_SIZE
            ) {
                throw new Exception(
                    'Ukuran bukti pembayaran melebihi batas server.'
                );
            }

            throw new Exception(
                'Terjadi kesalahan saat mengunggah bukti pembayaran.'
            );
        }

        if (($file['size'] ?? 0) > self::MAX_UPLOAD_SIZE) {
            throw new Exception(
                'Ukuran bukti pembayaran maksimal 3 MB.'
            );
        }

        if (!class_exists('finfo')) {
            throw new Exception(
                'Ekstensi PHP fileinfo belum aktif. Aktifkan extension=fileinfo di php.ini.'
            );
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file(
            $file['tmp_name']
        );

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];

        if (!isset($allowedMimes[$mime])) {
            throw new Exception(
                'Format bukti pembayaran harus JPG, PNG, WEBP, atau PDF.'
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

        $fileName = 'bukti_' .
            date('YmdHis') . '_' .
            bin2hex(random_bytes(4)) . '.' .
            $allowedMimes[$mime];

        if (
            !move_uploaded_file(
                $file['tmp_name'],
                $uploadDir . $fileName
            )
        ) {
            throw new Exception(
                'Gagal menyimpan file bukti pembayaran.'
            );
        }

        return 'uploads/bukti_pembayaran/' . $fileName;
    }

    private function deleteUploadedFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }

        $baseDir = realpath(
            __DIR__ . '/../../public/uploads'
        );

        $fullPath = realpath(
            __DIR__ . '/../../public/' . ltrim($relativePath, '/\\')
        );

        if (
            $baseDir &&
            $fullPath &&
            strpos($fullPath, $baseDir) === 0 &&
            is_file($fullPath)
        ) {
            @unlink($fullPath);
        }
    }

    // =====================================================
    // HELPER UMUM
    // =====================================================

    private function nullIfEmpty($value): ?string
    {
        $val = trim((string) ($value ?? ''));

        return $val !== '' ? $val : null;
    }

    private function pullFlash(): array
    {
        $success = $_SESSION['flash_success'] ?? null;
        $error   = $_SESSION['flash_error'] ?? null;

        unset(
            $_SESSION['flash_success'],
            $_SESSION['flash_error']
        );

        return [$success, $error];
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    private function redirectWithError(
        string $url,
        string $message
    ): void {
        $_SESSION['flash_error'] = $message;

        $this->redirect($url);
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

        header(
            'Cache-Control: no-store, no-cache, must-revalidate'
        );
    }

    private function jsonResponse(
        bool $success,
        string $message,
        $dataOrStatus = [],
        int $statusCode = 200
    ): void {
        $data = [];

        if (is_int($dataOrStatus)) {
            $statusCode = $dataOrStatus;
        } elseif (is_array($dataOrStatus)) {
            $data = $dataOrStatus;
        }

        http_response_code($statusCode);

        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }
}
