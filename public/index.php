<?php
session_start();

// 1. Import Konfigurasi Database & Controller
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/MemberController.php';
require_once __DIR__ . '/../app/controllers/PenggunaController.php';
require_once __DIR__ . '/../app/controllers/ModelPakaianController.php';
require_once __DIR__ . '/../app/controllers/PemesananController.php';

// 2. Tangkap parameter action dari URL (Default ke 'login' jika belum login, atau 'dashboard' jika sudah)
$action = $_GET['action'] ?? (isset($_SESSION['user']) ? 'dashboard' : 'login');

// 3. Helper Function untuk Proteksi Halaman
function cekLogin() {
    if (!isset($_SESSION['user'])) {
        header('Location: index.php?action=login');
        exit;
    }
}

// 4. Switch Case Routing Utama
switch ($action) {

    // ==========================================
    // AUTHENTICATION ROUTES
    // ==========================================
    case 'login':
        $auth = new AuthController($pdo);
        $auth->loginForm();
        break;

    case 'login_process':
        $auth = new AuthController($pdo);
        $auth->loginProcess();
        break;

    case 'logout':
        $auth = new AuthController($pdo);
        $auth->logout();
        break;

    // ==========================================
    // DASHBOARD ROUTE
    // ==========================================
    case 'dashboard':
        cekLogin();
        require_once __DIR__ . '/../app/views/dashboard/index.php';
        break;

    // ==========================================
    // PENGGUNA ROUTES
    // ==========================================
    case 'pengguna':
        cekLogin();
        $penggunaController = new PenggunaController($pdo);
        $penggunaList = $penggunaController->index();
        $pesan = $_GET['pesan'] ?? null;
        $tipe  = ($_GET['tipe'] ?? 'success') === 'danger' ? 'danger' : 'success';
        require_once __DIR__ . '/../app/views/pengguna/index.php';
        break;

    case 'pengguna_store':
        cekLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=pengguna');
            exit;
        }
        $penggunaController = new PenggunaController($pdo);
        $result = $penggunaController->store($_POST);
        $type = $result['success'] ? 'success' : 'danger';
        $openCreateParam = $result['success'] ? '' : '&open_create=1';
        header('Location: index.php?action=pengguna&tipe=' . $type . $openCreateParam . '&pesan=' . urlencode($result['message']));
        exit;

    case 'pengguna_edit':
    case 'pengguna_update':
        cekLogin();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=pengguna&tipe=danger&pesan=' . urlencode('Permintaan edit pengguna tidak valid.'));
            exit;
        }

        $penggunaController = new PenggunaController($pdo);
        $result = $penggunaController->update($id, $_POST);
        $type = $result['success'] ? 'success' : 'danger';

        header('Location: index.php?action=pengguna&tipe=' . $type . '&pesan=' . urlencode($result['message']));
        exit;

    case 'pengguna_delete':
        cekLogin();
        require_once __DIR__ . '/../app/views/pengguna/delete.php';
        break;

    // ==========================================
    // MEMBER ROUTES
    // ==========================================
    case 'member':
        cekLogin();
        $memberController = new MemberController($pdo);
        $members = $memberController->index();
        $pesan = $_GET['pesan'] ?? null;
        $tipe  = ($_GET['tipe'] ?? 'success') === 'danger' ? 'danger' : 'success';
        require_once __DIR__ . '/../app/views/member/index.php';
        break;

    case 'member_store':
        cekLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=member');
            exit;
        }
        $memberController = new MemberController($pdo);
        $result = $memberController->store($_POST);
        $type = $result['success'] ? 'success' : 'danger';
        $openCreateParam = $result['success'] ? '' : '&open_create=1';
        header('Location: index.php?action=member&tipe=' . $type . $openCreateParam . '&pesan=' . urlencode($result['message']));
        exit;

    case 'member_edit':
    case 'member_update':
        cekLogin();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            header('Location: index.php?action=member&tipe=danger&pesan=' . urlencode('ID member tidak valid.'));
            exit;
        }

        $memberController = new MemberController($pdo);
        $errorMessage = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $memberController->update($id, $_POST);
            if ($result['success']) {
                header('Location: index.php?action=member&tipe=success&pesan=' . urlencode($result['message']));
                exit;
            }
            $errorMessage = $result['message'];
        }

        $member = $memberController->edit($id);
        if (!$member) {
            header('Location: index.php?action=member&tipe=danger&pesan=' . urlencode('Data member tidak ditemukan.'));
            exit;
        }

        require_once __DIR__ . '/../app/views/member/update.php';
        break;

    case 'member_delete':
        cekLogin();
        require_once __DIR__ . '/../app/views/member/delete.php';
        break;

    // ==========================================
    // MODEL PAKAIAN ROUTES
    // ==========================================
    case 'model_pakaian':
        cekLogin();
        $modelPakaianController = new ModelPakaianController($pdo);
        $modelPakaianController->index();
        break;

    case 'model_pakaian_create':
        cekLogin();
        $modelPakaianController = new ModelPakaianController($pdo);
        $modelPakaianController->create();
        break;

    case 'model_pakaian_store':
        cekLogin();
        $modelPakaianController = new ModelPakaianController($pdo);
        $modelPakaianController->store();
        break;

    case 'model_pakaian_update':
        cekLogin();
        $modelPakaianController = new ModelPakaianController($pdo);
        $modelPakaianController->update();
        break;

    case 'model_pakaian_delete':
        cekLogin();
        $modelPakaianController = new ModelPakaianController($pdo);
        $modelPakaianController->delete();
        break;

       case 'model_pakaian_store_ajax':
    require_once __DIR__ . '/../app/controllers/ModelPakaianController.php';
    $controller = new ModelPakaianController($db);
    $controller->storeAjax();
    break;
    cekLogin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Metode request tidak diizinkan.'
        ]);
        exit;
    }

    $modelPakaianController = new ModelPakaianController($pdo);
    $modelPakaianController->storeAjax();
    break;


// ==========================================
// PEMESANAN ROUTES
// ==========================================
case 'pemesanan':
case 'pemesanan_index':
    cekLogin();
    $pemesananController = new PemesananController($pdo);
    $pemesananController->index();
    break;

case 'pemesanan_create':
    cekLogin();
    $pemesananController = new PemesananController($pdo);
    $pemesananController->create();
    break;



    header('Content-Type: application/json; charset=utf-8');

    // Periksa login
    if (!isset($_SESSION['user'])) {
        http_response_code(401);

        echo json_encode([
            'success' => false,
            'message' => 'Sesi login berakhir. Silakan login kembali.'
        ]);

        exit;
    }

    // Hanya menerima POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);

        echo json_encode([
            'success' => false,
            'message' => 'Metode request tidak diizinkan.'
        ]);

        exit;
    }

    try {
        $memberController = new MemberController($pdo);

        // Ambil data dari input new_member[...]
        $newMember = $_POST['new_member'] ?? [];

        if (!is_array($newMember) || empty($newMember)) {
            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Data member belum dikirim.'
            ]);

            exit;
        }

        // Gunakan fungsi penyimpanan asli
        $result = $memberController->store($newMember);

        http_response_code($result['success'] ? 200 : 422);

        echo json_encode([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => [
                'id' => $result['id'] ?? null
            ]
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $e) {
        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat menyimpan member.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;

    // Pastikan response AJAX berupa JSON jika sesi login berakhir
    if (!isset($_SESSION['user'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Sesi login berakhir. Silakan login kembali.'
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'Metode request tidak diizinkan.'
        ]);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');

    try {
        $memberController = new MemberController($pdo);

        // Ambil data dari form Slide 1
        $newMember = $_POST['new_member'] ?? [];

        // Gunakan fungsi store() asli MemberController
        $result = $memberController->store($newMember);

        http_response_code($result['success'] ? 200 : 422);

        echo json_encode([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => [
                'id' => $result['id'] ?? null
            ]
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $e) {
        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat menyimpan member.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;


// ==========================================
// AJAX SIMPAN MEMBER BARU DARI PEMESANAN
// ==========================================
case 'pemesanan_simpan_member_baru':

    header('Content-Type: application/json; charset=utf-8');

    // Validasi sesi login
    if (!isset($_SESSION['user'])) {
        http_response_code(401);

        echo json_encode([
            'success' => false,
            'message' => 'Sesi login berakhir. Silakan login kembali.'
        ]);

        exit;
    }

    // Validasi metode request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);

        echo json_encode([
            'success' => false,
            'message' => 'Metode request tidak diizinkan.'
        ]);

        exit;
    }

    try {
        // Ambil data member dari form
        $newMember = $_POST['new_member'] ?? [];

        if (!is_array($newMember) || empty($newMember)) {
            http_response_code(422);

            echo json_encode([
                'success' => false,
                'message' => 'Data member belum diisi.'
            ]);

            exit;
        }

        // Gunakan controller dan fungsi store asli
        $memberController = new MemberController($pdo);

        $result = $memberController->store($newMember);

        http_response_code($result['success'] ? 200 : 422);

        echo json_encode([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => [
                'id' => $result['id'] ?? null
            ]
        ], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat menyimpan member.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;


case 'pemesanan_store':
    cekLogin();
    $pemesananController = new PemesananController($pdo);
    $pemesananController->store();
    break;

case 'pemesanan_show':
    cekLogin();
    $pemesananController = new PemesananController($pdo);
    $pemesananController->show();
    break;

case 'pemesanan_bayar':
    cekLogin();
    $pemesananController = new PemesananController($pdo);
    $pemesananController->bayar();
    break;

case 'pemesanan_update_status':
    cekLogin();
    $pemesananController = new PemesananController($pdo);
    $pemesananController->updateStatus();
    break;

    
        // ==========================================
    // PUBLIC PELANGGAN ROUTES (TANPA LOGIN)
    // ==========================================
    case 'cek_status':
    case 'pemesanan_cek_status':
        $pemesananController = new PemesananController($pdo);
        $pemesananController->cekStatus();
        break;

    // ==========================================
    // DEFAULT / FALLBACK ROUTE
    // ==========================================
    default:
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?action=login');
        } else {
            header('Location: index.php?action=dashboard');
        }
        exit;
        break;
}