<?php
// app/controllers/ModelPakaianController.php

require_once __DIR__ . '/../models/ModelPakaian.php';

class ModelPakaianController
{
    private ModelPakaian $model;
    private string $uploadDir;
    private string $uploadUrlPrefix;
    private PDO $db;

    private const ALLOWED_KATEGORI = ['atasan', 'bawahan', 'terusan'];

    /**
     * true  = pesan error menyertakan file & baris (untuk development)
     * false = pesan error singkat (untuk production)
     */
    private const DEBUG = true;

    public function __construct(PDO $db)
    {
        $this->db    = $db;
        $this->model = new ModelPakaian($db);

        $this->uploadDir       = __DIR__ . '/../../public/uploads/model_pakaian';
        $this->uploadUrlPrefix = 'uploads/model_pakaian/';

        if (!is_dir($this->uploadDir)) {
            @mkdir($this->uploadDir, 0775, true);
        }
    }

    /* =====================================================================
     * AJAX: simpan model baru dari wizard pemesanan (Slide 2)
     * Selalu mengembalikan JSON, apa pun yang terjadi.
     * ===================================================================== */
    public function storeAjax(): void
    {
        // Jangan biarkan PHP mencetak warning/notice ke output.
        @ini_set('display_errors', '0');
        @ini_set('html_errors', '0');
        error_reporting(E_ALL);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        ob_start();

        $phpWarnings = [];
        $fotoSampel  = null;
        $selesai     = false;

        // Warning/Notice/Deprecated: dicatat saja, tidak dicetak.
        set_error_handler(function ($severity, $message, $file, $line) use (&$phpWarnings) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            $phpWarnings[] = $message . ' (' . basename($file) . ':' . $line . ')';
            error_log('PHP [storeAjax] ' . $message . ' in ' . $file . ':' . $line);
            return true; // tandai sudah ditangani, tidak dicetak
        });

        // Fatal error (tidak bisa ditangkap try/catch) tetap dijawab JSON.
        register_shutdown_function(function () use (&$selesai) {
            if ($selesai) {
                return;
            }
            $err = error_get_last();
            if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                if (!headers_sent()) {
                    http_response_code(500);
                    header('Content-Type: application/json; charset=utf-8');
                }
                $msg = 'Fatal error di server.';
                if (self::DEBUG) {
                    $msg .= ' ' . $err['message'] . ' (' . basename($err['file']) . ':' . $err['line'] . ')';
                }
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
            }
        });

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                $this->jsonOut(['success' => false, 'message' => 'Metode request tidak diizinkan.'], $selesai);
                return;
            }

            // Request melebihi post_max_size -> $_POST & $_FILES kosong.
            if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                throw new Exception(
                    'Data yang dikirim melebihi batas server (post_max_size = '
                    . ini_get('post_max_size') . '). Perkecil ukuran foto atau naikkan batas di php.ini.'
                );
            }

            $kategori    = $this->normalizeKategori($_POST['kategori'] ?? 'atasan');
            $namaModel   = trim((string) ($_POST['nama_model'] ?? ''));
            $hargaDasar  = $_POST['harga_dasar'] ?? '0';
            $idMember    = $this->normalizeMemberId($_POST['id_member'] ?? null);
            $ukuranDasar = $this->normalizeUkuranDasar($_POST['ukuran_dasar'] ?? $_POST['ukuran'] ?? null);
            $catatan     = trim((string) ($_POST['catatan'] ?? ''));

            if ($namaModel === '') {
                throw new Exception('Nama model wajib diisi.');
            }
            if (!is_numeric($hargaDasar) || (float) $hargaDasar <= 0) {
                throw new Exception('Harga dasar harus lebih dari 0.');
            }
            if ($idMember === null) {
                throw new Exception('Member wajib dipilih terlebih dahulu.');
            }

            $detailSizes = $this->parseDetailUkuran($_POST);

            if (!empty($_FILES['foto_sampel']['name'])) {
                $uploadResult = $this->handleUpload($_FILES['foto_sampel']);
                if (!$uploadResult['success']) {
                    throw new Exception($uploadResult['error']);
                }
                $fotoSampel = $uploadResult['path'];
            }

            $idModelBaru = $this->model->create([
                'id_member'     => $idMember,
                'kategori'      => $kategori,
                'nama_model'    => $namaModel,
                'ukuran_dasar'  => $ukuranDasar,
                'catatan'       => $catatan,
                'detail_ukuran' => $detailSizes,
                'foto_sampel'   => $fotoSampel,
                'harga_dasar'   => (float) $hargaDasar,
            ]);

            if ((int) $idModelBaru <= 0) {
                throw new Exception('Gagal menyimpan model pakaian.');
            }

            $payload = [
                'success' => true,
                'message' => 'Model pakaian dan detail ukuran berhasil disimpan.',
                'data'    => [
                    'id'            => (int) $idModelBaru,
                    'id_member'     => $idMember,
                    'kategori'      => $kategori,
                    'nama_model'    => $namaModel,
                    'ukuran_dasar'  => $ukuranDasar,
                    'harga_dasar'   => (float) $hargaDasar,
                    'catatan'       => $catatan,
                    'foto_sampel'   => $fotoSampel,
                    'detail_ukuran' => $detailSizes,
                ],
            ];
            if (self::DEBUG && !empty($phpWarnings)) {
                $payload['php_warnings'] = $phpWarnings;
            }

            $this->jsonOut($payload, $selesai);
            return;
        } catch (Throwable $e) {
            if ($fotoSampel) {
                $this->deletePhysicalFile($fotoSampel);
            }

            error_log('AJAX simpan model pakaian: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

            $msg = $e->getMessage();
            if (self::DEBUG && !($e instanceof Exception && get_class($e) === 'Exception')) {
                $msg .= ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            }

            http_response_code(400);
            $out = ['success' => false, 'message' => $msg];
            if (self::DEBUG && !empty($phpWarnings)) {
                $out['php_warnings'] = $phpWarnings;
            }
            $this->jsonOut($out, $selesai);
            return;
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Buang semua output liar, lalu kirim JSON bersih.
     */
    private function jsonOut(array $payload, bool &$selesai): void
    {
        $selesai = true;
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /**
     * Menampilkan halaman daftar model pakaian
     */
    public function index(?string $pesan = null, string $tipe = 'success'): void
    {
        $pesan = $pesan ?? (isset($_GET['pesan']) ? (string) $_GET['pesan'] : null);
        $tipe  = isset($_GET['tipe']) ? (string) $_GET['tipe'] : $tipe;

        $models  = $this->model->getAll();
        $members = $this->model->getMemberOptions();

        require_once __DIR__ . '/../views/model_pakaian/index.php';
    }

    /**
     * Menampilkan halaman form tambah model pakaian
     */
    public function create(): void
    {
        $members    = $this->model->getMemberOptions();
        $flashError = isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger'
            ? (string) $_GET['pesan']
            : null;

        require_once __DIR__ . '/../views/model_pakaian/create.php';
    }

    /**
     * Menyimpan data model pakaian baru (POST)
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?action=model_pakaian');
        }

        $kategori    = $this->normalizeKategori($_POST['kategori'] ?? 'atasan');
        $namaModel   = trim($_POST['nama_model'] ?? '');
        $hargaDasar  = $_POST['harga_dasar'] ?? '0';
        $idMember    = $this->normalizeMemberId($_POST['id_member'] ?? null);
        $ukuranDasar = $this->normalizeUkuranDasar($_POST['ukuran_dasar'] ?? $_POST['ukuran'] ?? null);
        $detailSizes = $this->parseDetailUkuran($_POST);
        $catatan     = trim($_POST['catatan'] ?? '');

        if ($namaModel === '') {
            $this->redirect('index.php?action=model_pakaian_create&pesan=' . urlencode('Nama model wajib diisi.') . '&tipe=danger');
        }

        if (!is_numeric($hargaDasar) || (float) $hargaDasar < 0) {
            $this->redirect('index.php?action=model_pakaian_create&pesan=' . urlencode('Harga dasar harus berupa angka valid (>= 0).') . '&tipe=danger');
        }

        $fotoSampel = null;
        if (!empty($_FILES['foto_sampel']['name'])) {
            $uploadResult = $this->handleUpload($_FILES['foto_sampel']);
            if (!$uploadResult['success']) {
                $this->redirect('index.php?action=model_pakaian_create&pesan=' . urlencode($uploadResult['error']) . '&tipe=danger');
            }
            $fotoSampel = $uploadResult['path'];
        }

        try {
            $this->model->create([
                'id_member'     => $idMember,
                'kategori'      => $kategori,
                'nama_model'    => $namaModel,
                'ukuran_dasar'  => $ukuranDasar,
                'catatan'       => $catatan,
                'detail_ukuran' => $detailSizes,
                'foto_sampel'   => $fotoSampel,
                'harga_dasar'   => (float) $hargaDasar,
            ]);

            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('Data model pakaian berhasil ditambahkan.') . '&tipe=success');
        } catch (Throwable $e) {
            if ($fotoSampel) {
                $this->deletePhysicalFile($fotoSampel);
            }
            $this->redirect('index.php?action=model_pakaian_create&pesan=' . urlencode('Gagal menyimpan data model pakaian.') . '&tipe=danger');
        }
    }

    /**
     * Menampilkan halaman update (GET) atau memproses penyimpanan update (POST)
     */
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) {
                $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('ID model pakaian tidak valid.') . '&tipe=danger');
            }

            $modelData = $this->model->findById($id);
            if (!$modelData) {
                $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('Data model pakaian tidak ditemukan.') . '&tipe=danger');
            }

            $members    = $this->model->getMemberOptions();
            $flashError = isset($_GET['pesan']) && ($_GET['tipe'] ?? '') === 'danger'
                ? (string) $_GET['pesan']
                : null;

            require_once __DIR__ . '/../views/model_pakaian/update.php';
            return;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('ID model pakaian tidak valid.') . '&tipe=danger');
        }

        $existing = $this->model->findById($id);
        if (!$existing) {
            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('Data model pakaian tidak ditemukan.') . '&tipe=danger');
        }

        $redirectUpdateError = 'index.php?action=model_pakaian_update&id=' . $id . '&tipe=danger&pesan=';

        $kategori    = $this->normalizeKategori($_POST['kategori'] ?? ($existing['kategori'] ?? 'atasan'));
        $namaModel   = trim($_POST['nama_model'] ?? '');
        $hargaDasar  = $_POST['harga_dasar'] ?? '0';
        $idMember    = $this->normalizeMemberId($_POST['id_member'] ?? null);
        $ukuranDasar = $this->normalizeUkuranDasar($_POST['ukuran_dasar'] ?? $_POST['ukuran'] ?? null);
        $detailSizes = $this->parseDetailUkuran($_POST);
        $catatan     = trim($_POST['catatan'] ?? '');

        if ($namaModel === '') {
            $this->redirect($redirectUpdateError . urlencode('Nama model wajib diisi.'));
        }

        if (!is_numeric($hargaDasar) || (float) $hargaDasar < 0) {
            $this->redirect($redirectUpdateError . urlencode('Harga dasar harus berupa angka valid (>= 0).'));
        }

        $fotoSampel  = $existing['foto_sampel'] ?? null;
        $newUploaded = null;

        if (!empty($_POST['hapus_foto']) && $_POST['hapus_foto'] === '1') {
            if ($fotoSampel) {
                $this->deletePhysicalFile($fotoSampel);
            }
            $fotoSampel = null;
        }

        if (!empty($_FILES['foto_sampel']['name'])) {
            $uploadResult = $this->handleUpload($_FILES['foto_sampel']);
            if (!$uploadResult['success']) {
                $this->redirect($redirectUpdateError . urlencode($uploadResult['error']));
            }
            $newUploaded = $uploadResult['path'];
        }

        try {
            $this->model->update($id, [
                'id_member'     => $idMember,
                'kategori'      => $kategori,
                'nama_model'    => $namaModel,
                'ukuran_dasar'  => $ukuranDasar,
                'catatan'       => $catatan,
                'detail_ukuran' => $detailSizes,
                'foto_sampel'   => $newUploaded ?? $fotoSampel,
                'harga_dasar'   => (float) $hargaDasar,
            ]);

            if ($newUploaded && !empty($existing['foto_sampel'])) {
                $this->deletePhysicalFile($existing['foto_sampel']);
            }

            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('Data model pakaian berhasil diperbarui.') . '&tipe=success');
        } catch (Throwable $e) {
            if ($newUploaded) {
                $this->deletePhysicalFile($newUploaded);
            }
            $this->redirect($redirectUpdateError . urlencode('Gagal memperbarui data model pakaian.'));
        }
    }

    /**
     * Menghapus data model pakaian (GET)
     */
    public function delete(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('ID model pakaian tidak valid.') . '&tipe=danger');
        }

        $existing = $this->model->findById($id);
        if (!$existing) {
            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('Data model pakaian tidak ditemukan.') . '&tipe=danger');
        }

        try {
            $this->model->delete($id);
            if (!empty($existing['foto_sampel'])) {
                $this->deletePhysicalFile($existing['foto_sampel']);
            }

            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('Data model pakaian berhasil dihapus.') . '&tipe=success');
        } catch (Throwable $e) {
            $this->redirect('index.php?action=model_pakaian&pesan=' . urlencode('Gagal menghapus data model pakaian. Pastikan model tidak sedang digunakan pada pesanan.') . '&tipe=danger');
        }
    }

    /**
     * Menyusun baris rincian ukuran dari input form (array) atau JSON.
     */
    private function parseDetailUkuran(array $post): array
    {
        $bagianList = $post['detail_nama_bagian'] ?? null;
        if (is_array($bagianList) && !empty($bagianList)) {
            $sizeList   = $post['detail_size_label'] ?? [];
            $cmList     = $post['detail_ukuran_cm'] ?? [];
            $customList = $post['detail_is_custom'] ?? [];

            $rows = [];
            foreach ($bagianList as $i => $rawBagian) {
                $rows[] = [
                    'size_label'  => $sizeList[$i] ?? 'All Size',
                    'nama_bagian' => $rawBagian,
                    'ukuran_cm'   => $cmList[$i] ?? 0,
                    'is_custom'   => $customList[$i] ?? 0,
                ];
            }
            return $this->normalizeDetailRows($rows);
        }

        $rawDetails = $post['detail_ukuran'] ?? null;
        if (is_string($rawDetails) && trim($rawDetails) !== '') {
            $decoded = json_decode($rawDetails, true);
            if (is_array($decoded)) {
                $rawDetails = $decoded;
            }
        }

        if (is_array($rawDetails) && !empty($rawDetails)) {
            return $this->normalizeDetailRows($rawDetails);
        }

        return [];
    }

    private function normalizeDetailRows(array $rawRows): array
    {
        $result = [];
        foreach ($rawRows as $row) {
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

            $rawCm    = $row['ukuran_cm'] ?? 0;
            $ukuranCm = is_numeric($rawCm) ? round((float) $rawCm, 2) : 0.00;

            $rawCustom = $row['is_custom'] ?? 0;
            $isCustom  = in_array((string) $rawCustom, ['1', 'true', 'on', 'yes'], true) ? 1 : 0;

            $result[] = [
                'size_label'  => $sizeLabel,
                'nama_bagian' => $namaBagian,
                'ukuran_cm'   => $ukuranCm,
                'is_custom'   => $isCustom,
            ];
        }
        return $result;
    }

    private function normalizeKategori($rawKategori): string
    {
        $val = strtolower(trim((string) $rawKategori));
        return in_array($val, self::ALLOWED_KATEGORI, true) ? $val : 'atasan';
    }

    private function normalizeUkuranDasar($rawUkuran): ?string
    {
        if ($rawUkuran === null) {
            return null;
        }
        $val = trim((string) $rawUkuran);
        return $val !== '' ? $val : null;
    }

    private function normalizeMemberId($rawId): ?int
    {
        if ($rawId === null || $rawId === '' || $rawId === '0') {
            return null;
        }
        $id = (int) $rawId;
        return $id > 0 ? $id : null;
    }

    /**
     * Validasi dan simpan file gambar sampel
     */
    private function handleUpload(array $file): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $pesan = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran foto melebihi batas server (upload_max_filesize = ' . ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_PARTIAL                        => 'Foto hanya terunggah sebagian. Coba lagi.',
                UPLOAD_ERR_NO_TMP_DIR                     => 'Folder temporary upload server tidak ditemukan.',
                UPLOAD_ERR_CANT_WRITE                     => 'Server gagal menulis foto ke disk.',
                default                                   => 'Terjadi kesalahan saat mengunggah foto sampel.',
            };
            return ['success' => false, 'error' => $pesan];
        }

        $maxSize = 3 * 1024 * 1024; // 3 MB
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'Ukuran foto sampel maksimal 3 MB.'];
        }

        if (!class_exists('finfo')) {
            return ['success' => false, 'error' => 'Ekstensi PHP fileinfo belum aktif. Aktifkan extension=fileinfo di php.ini.'];
        }

        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowedMimes[$mimeType])) {
            return ['success' => false, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
        }

        if (!is_dir($this->uploadDir) || !is_writable($this->uploadDir)) {
            return ['success' => false, 'error' => 'Folder upload tidak ada atau tidak bisa ditulis: public/uploads/model_pakaian.'];
        }

        $extension  = $allowedMimes[$mimeType];
        $fileName   = 'model_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $targetPath = $this->uploadDir . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => false, 'error' => 'Gagal memindahkan file foto ke folder tujuan.'];
        }

        return [
            'success' => true,
            'path'    => $this->uploadUrlPrefix . $fileName,
        ];
    }

    /**
     * Hapus file foto sampel dari direktori public jika ada
     */
    private function deletePhysicalFile(string $relativePath): void
    {
        $cleanPath = ltrim($relativePath, '/\\');
        $fullPath  = realpath(__DIR__ . '/../../public/' . $cleanPath);
        $baseDir   = realpath($this->uploadDir);

        if ($fullPath && $baseDir && strpos($fullPath, $baseDir) === 0 && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}