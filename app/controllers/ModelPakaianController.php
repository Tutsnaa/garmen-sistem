<?php
// app/controllers/ModelPakaianController.php

require_once __DIR__ . '/../models/ModelPakaian.php';

class ModelPakaianController
{
    private ModelPakaian $model;
    private string $uploadDir;
    private string $uploadUrlPrefix;
    private PDO $db;

    private const ALLOWED_KATEGORI = [
        'atasan',
        'bawahan',
        'terusan'
    ];

    /**
     * true  = pesan error menyertakan file & baris
     * false = pesan error singkat
     */
    private const DEBUG = true;

    public function __construct(PDO $db)
    {
        $this->db    = $db;
        $this->model = new ModelPakaian($db);

        $this->uploadDir = __DIR__ . '/../../public/uploads/model_pakaian';
        $this->uploadUrlPrefix = 'uploads/model_pakaian/';

        if (!is_dir($this->uploadDir)) {
            @mkdir($this->uploadDir, 0775, true);
        }
    }

    /* =========================================================
     * AJAX: SIMPAN MODEL BARU DARI WIZARD PEMESANAN
     * ========================================================= */

    public function storeAjax(): void
    {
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

        set_error_handler(
            function ($severity, $message, $file, $line) use (&$phpWarnings) {
                if (!(error_reporting() & $severity)) {
                    return false;
                }

                $phpWarnings[] = $message .
                    ' (' . basename($file) . ':' . $line . ')';

                error_log(
                    'PHP [storeAjax] ' .
                    $message .
                    ' in ' .
                    $file .
                    ':' .
                    $line
                );

                return true;
            }
        );

        register_shutdown_function(function () use (&$selesai) {
            if ($selesai) {
                return;
            }

            $err = error_get_last();

            if (
                $err &&
                in_array(
                    $err['type'],
                    [
                        E_ERROR,
                        E_PARSE,
                        E_CORE_ERROR,
                        E_COMPILE_ERROR
                    ],
                    true
                )
            ) {
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }

                if (!headers_sent()) {
                    http_response_code(500);
                    header('Content-Type: application/json; charset=utf-8');
                }

                $msg = 'Fatal error di server.';

                if (self::DEBUG) {
                    $msg .= ' ' .
                        $err['message'] .
                        ' (' .
                        basename($err['file']) .
                        ':' .
                        $err['line'] .
                        ')';
                }

                echo json_encode(
                    [
                        'success' => false,
                        'message' => $msg
                    ],
                    JSON_UNESCAPED_UNICODE
                );
            }
        });

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);

                $this->jsonOut(
                    [
                        'success' => false,
                        'message' => 'Metode request tidak diizinkan.'
                    ],
                    $selesai
                );

                return;
            }

            // Periksa batas post_max_size.
            if (
                empty($_POST) &&
                empty($_FILES) &&
                (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
            ) {
                throw new Exception(
                    'Data yang dikirim melebihi batas server (post_max_size = ' .
                    ini_get('post_max_size') .
                    '). Perkecil ukuran foto atau naikkan batas di php.ini.'
                );
            }

            // Ambil data model.
            $kategori = $this->normalizeKategori(
                $_POST['kategori'] ?? 'atasan'
            );

            $namaModel = trim(
                (string) ($_POST['nama_model'] ?? '')
            );

            $hargaDasar = $_POST['harga_dasar'] ?? '0';

            $idMember = $this->normalizeMemberId(
                $_POST['id_member'] ?? null
            );

            $catatan = trim(
                (string) ($_POST['catatan'] ?? '')
            );

            // Validasi nama model.
            if ($namaModel === '') {
                throw new Exception('Nama model wajib diisi.');
            }

            // Validasi harga.
            if (
                !is_numeric($hargaDasar) ||
                (float) $hargaDasar <= 0
            ) {
                throw new Exception(
                    'Harga dasar harus lebih dari 0.'
                );
            }

            // Validasi member.
            if ($idMember === null) {
                throw new Exception(
                    'Member wajib dipilih terlebih dahulu.'
                );
            }

            // Ambil detail ukuran.
            $detailSizes = $this->parseDetailUkuran($_POST);

            if (empty($detailSizes)) {
                throw new Exception(
                    'Detail ukuran model wajib diisi.'
                );
            }

            // Upload foto jika tersedia.
            if (!empty($_FILES['foto_sampel']['name'])) {
                $uploadResult = $this->handleUpload(
                    $_FILES['foto_sampel']
                );

                if (!$uploadResult['success']) {
                    throw new Exception($uploadResult['error']);
                }

                $fotoSampel = $uploadResult['path'];
            }

            // Simpan model beserta detail ukuran.
            $idModelBaru = $this->model->create([
                'id_member'     => $idMember,
                'kategori'      => $kategori,
                'nama_model'    => $namaModel,
                'catatan'       => $catatan,
                'detail_ukuran' => $detailSizes,
                'foto_sampel'   => $fotoSampel,
                'harga_dasar'   => (float) $hargaDasar
            ]);

            if ((int) $idModelBaru <= 0) {
                throw new Exception(
                    'Gagal menyimpan model pakaian.'
                );
            }

            // Respons JSON.
            $payload = [
                'success' => true,
                'message' => 'Model pakaian dan detail ukuran berhasil disimpan.',
                'data' => [
                    'id'            => (int) $idModelBaru,
                    'id_member'     => $idMember,
                    'kategori'      => $kategori,
                    'nama_model'    => $namaModel,
                    'harga_dasar'   => (float) $hargaDasar,
                    'catatan'       => $catatan,
                    'foto_sampel'   => $fotoSampel,
                    'detail_ukuran' => $detailSizes
                ]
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

            error_log(
                'AJAX simpan model pakaian: ' .
                $e->getMessage() .
                ' @ ' .
                $e->getFile() .
                ':' .
                $e->getLine()
            );

            $msg = $e->getMessage();

            if (self::DEBUG) {
                $msg .= ' (' .
                    basename($e->getFile()) .
                    ':' .
                    $e->getLine() .
                    ')';
            }

            http_response_code(400);

            $out = [
                'success' => false,
                'message' => $msg
            ];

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
     * Mengirim respons JSON bersih.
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

        echo json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE
        );

        exit;
    }

    /* =========================================================
     * INDEX
     * ========================================================= */

    public function index(
        ?string $pesan = null,
        string $tipe = 'success'
    ): void {
        $pesan = $pesan ??
            (isset($_GET['pesan']) ? (string) $_GET['pesan'] : null);

        $tipe = isset($_GET['tipe'])
            ? (string) $_GET['tipe']
            : $tipe;

        $models  = $this->model->getAll();
        $members = $this->model->getMemberOptions();

        require_once __DIR__ . '/../views/model_pakaian/index.php';
    }

    /* =========================================================
 * SHOW: DETAIL MODEL PAKAIAN
 * ========================================================= */
public function show(): void
{
    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        $this->redirect(
            'index.php?action=model_pakaian&pesan=' .
            urlencode('ID model pakaian tidak valid.') .
            '&tipe=danger'
        );
        return;
    }

    $modelData = $this->model->findById($id);

    if (!$modelData) {
        $this->redirect(
            'index.php?action=model_pakaian&pesan=' .
            urlencode('Data model pakaian tidak ditemukan.') .
            '&tipe=danger'
        );
        return;
    }

    // Ambil rincian ukuran model pakaian
    $detailUkuran = $this->model->getDetailUkuranByModelId($id);

    require_once __DIR__ . '/../views/model_pakaian/show.php';
}

    /* =========================================================
     * CREATE
     * ========================================================= */

    public function create(): void
    {
        $members = $this->model->getMemberOptions();

        $flashError = isset($_GET['pesan']) &&
            ($_GET['tipe'] ?? '') === 'danger'
                ? (string) $_GET['pesan']
                : null;

        require_once __DIR__ . '/../views/model_pakaian/create.php';
    }

    /* =========================================================
     * STORE
     * ========================================================= */

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(
                'index.php?action=model_pakaian'
            );
        }

        $kategori = $this->normalizeKategori(
            $_POST['kategori'] ?? 'atasan'
        );

        $namaModel = trim(
            $_POST['nama_model'] ?? ''
        );

        $hargaDasar = $_POST['harga_dasar'] ?? '0';

        $idMember = $this->normalizeMemberId(
            $_POST['id_member'] ?? null
        );

        $detailSizes = $this->parseDetailUkuran($_POST);

        $catatan = trim(
            $_POST['catatan'] ?? ''
        );

        if ($namaModel === '') {
            $this->redirect(
                'index.php?action=model_pakaian_create&pesan=' .
                urlencode('Nama model wajib diisi.') .
                '&tipe=danger'
            );
        }

        if ($idMember === null) {
            $this->redirect(
                'index.php?action=model_pakaian_create&pesan=' .
                urlencode('Member wajib dipilih.') .
                '&tipe=danger'
            );
        }

        if (
            !is_numeric($hargaDasar) ||
            (float) $hargaDasar < 0
        ) {
            $this->redirect(
                'index.php?action=model_pakaian_create&pesan=' .
                urlencode('Harga dasar harus berupa angka valid (>= 0).') .
                '&tipe=danger'
            );
        }

        if (empty($detailSizes)) {
            $this->redirect(
                'index.php?action=model_pakaian_create&pesan=' .
                urlencode('Detail ukuran model wajib diisi.') .
                '&tipe=danger'
            );
        }

        $fotoSampel = null;

        if (!empty($_FILES['foto_sampel']['name'])) {
            $uploadResult = $this->handleUpload(
                $_FILES['foto_sampel']
            );

            if (!$uploadResult['success']) {
                $this->redirect(
                    'index.php?action=model_pakaian_create&pesan=' .
                    urlencode($uploadResult['error']) .
                    '&tipe=danger'
                );
            }

            $fotoSampel = $uploadResult['path'];
        }

        try {
            $this->model->create([
                'id_member'     => $idMember,
                'kategori'      => $kategori,
                'nama_model'    => $namaModel,
                'catatan'       => $catatan,
                'detail_ukuran' => $detailSizes,
                'foto_sampel'   => $fotoSampel,
                'harga_dasar'   => (float) $hargaDasar
            ]);

            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode('Data model pakaian berhasil ditambahkan.') .
                '&tipe=success'
            );

        } catch (Throwable $e) {

            if ($fotoSampel) {
                $this->deletePhysicalFile($fotoSampel);
            }

            error_log(
                'Simpan model pakaian: ' .
                $e->getMessage()
            );

            $this->redirect(
                'index.php?action=model_pakaian_create&pesan=' .
                urlencode(
                    self::DEBUG
                        ? $e->getMessage()
                        : 'Gagal menyimpan data model pakaian.'
                ) .
                '&tipe=danger'
            );
        }
    }

    /* =========================================================
     * UPDATE
     * ========================================================= */

    public function update(): void
    {
        // Menampilkan halaman edit.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

            $id = (int) ($_GET['id'] ?? 0);

            if ($id <= 0) {
                $this->redirect(
                    'index.php?action=model_pakaian&pesan=' .
                    urlencode('ID model pakaian tidak valid.') .
                    '&tipe=danger'
                );
            }

            $modelData = $this->model->findById($id);

            if (!$modelData) {
                $this->redirect(
                    'index.php?action=model_pakaian&pesan=' .
                    urlencode('Data model pakaian tidak ditemukan.') .
                    '&tipe=danger'
                );
            }

            $members = $this->model->getMemberOptions();

            $flashError = isset($_GET['pesan']) &&
                ($_GET['tipe'] ?? '') === 'danger'
                    ? (string) $_GET['pesan']
                    : null;

            require_once __DIR__ . '/../views/model_pakaian/update.php';
            return;
        }

        // Memproses update.
        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode('ID model pakaian tidak valid.') .
                '&tipe=danger'
            );
        }

        $existing = $this->model->findById($id);

        if (!$existing) {
            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode('Data model pakaian tidak ditemukan.') .
                '&tipe=danger'
            );
        }

        $redirectUpdateError =
            'index.php?action=model_pakaian_update&id=' .
            $id .
            '&tipe=danger&pesan=';

        $kategori = $this->normalizeKategori(
            $_POST['kategori'] ?? ($existing['kategori'] ?? 'atasan')
        );

        $namaModel = trim(
            $_POST['nama_model'] ?? ''
        );

        $hargaDasar = $_POST['harga_dasar'] ?? '0';

        $idMember = $this->normalizeMemberId(
            $_POST['id_member'] ?? null
        );

        $detailSizes = $this->parseDetailUkuran($_POST);

        $catatan = trim(
            $_POST['catatan'] ?? ''
        );

        if ($namaModel === '') {
            $this->redirect(
                $redirectUpdateError .
                urlencode('Nama model wajib diisi.')
            );
        }

        if ($idMember === null) {
            $this->redirect(
                $redirectUpdateError .
                urlencode('Member wajib dipilih.')
            );
        }

        if (
            !is_numeric($hargaDasar) ||
            (float) $hargaDasar < 0
        ) {
            $this->redirect(
                $redirectUpdateError .
                urlencode('Harga dasar harus berupa angka valid (>= 0).')
            );
        }

        if (empty($detailSizes)) {
            $this->redirect(
                $redirectUpdateError .
                urlencode('Detail ukuran model wajib diisi.')
            );
        }

        $fotoSampel = $existing['foto_sampel'] ?? null;
        $newUploaded = null;
        $hapusFoto = (
            !empty($_POST['hapus_foto']) &&
            $_POST['hapus_foto'] === '1'
        );

        // Upload foto baru jika ada.
        if (!empty($_FILES['foto_sampel']['name'])) {

            $uploadResult = $this->handleUpload(
                $_FILES['foto_sampel']
            );

            if (!$uploadResult['success']) {
                $this->redirect(
                    $redirectUpdateError .
                    urlencode($uploadResult['error'])
                );
            }

            $newUploaded = $uploadResult['path'];
        }

        // Tentukan foto yang akan disimpan.
        if ($newUploaded !== null) {
            $fotoSampel = $newUploaded;
        } elseif ($hapusFoto) {
            $fotoSampel = null;
        }

        try {
            $this->model->update($id, [
                'id_member'     => $idMember,
                'kategori'      => $kategori,
                'nama_model'    => $namaModel,
                'catatan'       => $catatan,
                'detail_ukuran' => $detailSizes,
                'foto_sampel'   => $fotoSampel,
                'harga_dasar'   => (float) $hargaDasar
            ]);

            // Hapus foto lama setelah update berhasil.
            if (
                ($newUploaded !== null || $hapusFoto) &&
                !empty($existing['foto_sampel'])
            ) {
                $this->deletePhysicalFile(
                    $existing['foto_sampel']
                );
            }

            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode('Data model pakaian berhasil diperbarui.') .
                '&tipe=success'
            );

        } catch (Throwable $e) {

            if ($newUploaded) {
                $this->deletePhysicalFile($newUploaded);
            }

            error_log(
                'Update model pakaian: ' .
                $e->getMessage()
            );

            $this->redirect(
                $redirectUpdateError .
                urlencode(
                    self::DEBUG
                        ? $e->getMessage()
                        : 'Gagal memperbarui data model pakaian.'
                )
            );
        }
    }

    /* =========================================================
     * DELETE
     * ========================================================= */

    public function delete(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id <= 0) {
            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode('ID model pakaian tidak valid.') .
                '&tipe=danger'
            );
        }

        $existing = $this->model->findById($id);

        if (!$existing) {
            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode('Data model pakaian tidak ditemukan.') .
                '&tipe=danger'
            );
        }

        try {
            $this->model->delete($id);

            if (!empty($existing['foto_sampel'])) {
                $this->deletePhysicalFile(
                    $existing['foto_sampel']
                );
            }

            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode('Data model pakaian berhasil dihapus.') .
                '&tipe=success'
            );

        } catch (Throwable $e) {

            error_log(
                'Hapus model pakaian: ' .
                $e->getMessage()
            );

            $this->redirect(
                'index.php?action=model_pakaian&pesan=' .
                urlencode(
                    'Gagal menghapus data model pakaian. Pastikan model tidak sedang digunakan pada pesanan.'
                ) .
                '&tipe=danger'
            );
        }
    }

    /* =========================================================
     * PARSE DETAIL UKURAN
     * ========================================================= */

    /**
     * Membaca detail ukuran dari:
     * 1. Input array form.
     * 2. Input JSON.
     */
    private function parseDetailUkuran(array $post): array
    {
        $bagianList = $post['detail_nama_bagian'] ?? null;

        // Format input array.
        if (is_array($bagianList) && !empty($bagianList)) {

            $sizeList = $post['detail_size_label'] ?? [];
            $cmList = $post['detail_ukuran_cm'] ?? [];
            $customList = $post['detail_is_custom'] ?? [];

            $rows = [];

            foreach ($bagianList as $i => $rawBagian) {
                $rows[] = [
                    'size_label' => $sizeList[$i] ?? 'All Size',
                    'nama_bagian' => $rawBagian,
                    'ukuran_cm' => $cmList[$i] ?? 0,
                    'is_custom' => $customList[$i] ?? 0
                ];
            }

            return $this->normalizeDetailRows($rows);
        }

        // Format JSON.
        $rawDetails = $post['detail_ukuran'] ?? null;

        if (
            is_string($rawDetails) &&
            trim($rawDetails) !== ''
        ) {
            $decoded = json_decode($rawDetails, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $rawDetails = $decoded;
            }
        }

        if (is_array($rawDetails) && !empty($rawDetails)) {
            return $this->normalizeDetailRows($rawDetails);
        }

        return [];
    }

    /**
     * Normalisasi data sebelum disimpan.
     */
    private function normalizeDetailRows(array $rawRows): array
    {
        $result = [];

        foreach ($rawRows as $row) {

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

            $ukuranCm = is_numeric($rawCm)
                ? round((float) $rawCm, 2)
                : 0.00;

            $rawCustom = $row['is_custom'] ?? 0;

            $isCustom = in_array(
                strtolower(trim((string) $rawCustom)),
                ['1', 'true', 'on', 'yes'],
                true
            ) ? 1 : 0;

            $result[] = [
                'size_label' => $sizeLabel,
                'nama_bagian' => $namaBagian,
                'ukuran_cm' => $ukuranCm,
                'is_custom' => $isCustom
            ];
        }

        return $result;
    }

    /* =========================================================
     * NORMALISASI DATA
     * ========================================================= */

    private function normalizeKategori($rawKategori): string
    {
        $val = strtolower(
            trim((string) $rawKategori)
        );

        return in_array(
            $val,
            self::ALLOWED_KATEGORI,
            true
        ) ? $val : 'atasan';
    }

    private function normalizeMemberId($rawId): ?int
    {
        if (
            $rawId === null ||
            $rawId === '' ||
            $rawId === '0'
        ) {
            return null;
        }

        $id = (int) $rawId;

        return $id > 0 ? $id : null;
    }

    /* =========================================================
     * UPLOAD FOTO
     * ========================================================= */

    private function handleUpload(array $file): array
    {
        if (
            !isset($file['error']) ||
            $file['error'] !== UPLOAD_ERR_OK
        ) {
            $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;

            $pesan = match ($errorCode) {
                UPLOAD_ERR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE =>
                    'Ukuran foto melebihi batas server (upload_max_filesize = ' .
                    ini_get('upload_max_filesize') .
                    ').',

                UPLOAD_ERR_PARTIAL =>
                    'Foto hanya terunggah sebagian. Coba lagi.',

                UPLOAD_ERR_NO_TMP_DIR =>
                    'Folder temporary upload server tidak ditemukan.',

                UPLOAD_ERR_CANT_WRITE =>
                    'Server gagal menulis foto ke disk.',

                UPLOAD_ERR_NO_FILE =>
                    'Tidak ada foto yang dipilih.',

                default =>
                    'Terjadi kesalahan saat mengunggah foto sampel.'
            };

            return [
                'success' => false,
                'error' => $pesan
            ];
        }

        // Batas maksimal 3 MB.
        $maxSize = 3 * 1024 * 1024;

        if (($file['size'] ?? 0) > $maxSize) {
            return [
                'success' => false,
                'error' => 'Ukuran foto sampel maksimal 3 MB.'
            ];
        }

        if (!class_exists('finfo')) {
            return [
                'success' => false,
                'error' => 'Ekstensi PHP fileinfo belum aktif. Aktifkan extension=fileinfo di php.ini.'
            ];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mimeType = $finfo->file(
            $file['tmp_name']
        );

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedMimes[$mimeType])) {
            return [
                'success' => false,
                'error' => 'Format foto harus JPG, PNG, atau WEBP.'
            ];
        }

        if (
            !is_dir($this->uploadDir) ||
            !is_writable($this->uploadDir)
        ) {
            return [
                'success' => false,
                'error' => 'Folder upload tidak ada atau tidak bisa ditulis: public/uploads/model_pakaian.'
            ];
        }

        $extension = $allowedMimes[$mimeType];

        $fileName = 'model_' .
            date('Ymd_His') .
            '_' .
            bin2hex(random_bytes(4)) .
            '.' .
            $extension;

        $targetPath = $this->uploadDir .
            DIRECTORY_SEPARATOR .
            $fileName;

        if (
            !move_uploaded_file(
                $file['tmp_name'],
                $targetPath
            )
        ) {
            return [
                'success' => false,
                'error' => 'Gagal memindahkan file foto ke folder tujuan.'
            ];
        }

        return [
            'success' => true,
            'path' => $this->uploadUrlPrefix . $fileName
        ];
    }

    /* =========================================================
     * HAPUS FILE FOTO
     * ========================================================= */

    private function deletePhysicalFile(string $relativePath): void
    {
        $cleanPath = ltrim(
            $relativePath,
            '/\\'
        );

        $fullPath = realpath(
            __DIR__ . '/../../public/' . $cleanPath
        );

        $baseDir = realpath(
            $this->uploadDir
        );

        if (
            $fullPath &&
            $baseDir &&
            strpos($fullPath, $baseDir . DIRECTORY_SEPARATOR) === 0 &&
            is_file($fullPath)
        ) {
            @unlink($fullPath);
        }
    }

    /* =========================================================
     * REDIRECT
     * ========================================================= */

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}