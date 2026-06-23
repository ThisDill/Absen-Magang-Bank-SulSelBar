<?php
session_start();
date_default_timezone_set('Asia/Makassar'); // WITA (UTC+8)
// Konfigurasi file JSON
define('DATA_DIR', __DIR__ . '/data/');
define('USERS_FILE', DATA_DIR . 'users.json');
define('ABSENSI_FILE', DATA_DIR . 'absensi.json');
define('DIVISI_FILE', DATA_DIR . 'divisi.json');

// Buat direktori data jika belum ada
if (!file_exists(DATA_DIR)) {
    mkdir(DATA_DIR, 0777, true);
}

// Baca data dari JSON
function readJson($file) {
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    return json_decode($content, true) ?: [];
}

// Tulis data ke JSON
function writeJson($file, $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

// Inisialisasi divisi default
$divisi = readJson(DIVISI_FILE);
if (empty($divisi)) {
    $defaultDivisi = [
        ['id' => 1, 'nama' => 'Kredit/Pemasaran', 'kode' => 'kredit'],
        ['id' => 2, 'nama' => 'Operasional (Umum)', 'kode' => 'operasional'],
        ['id' => 3, 'nama' => 'Pelayanan', 'kode' => 'pelayanan']
    ];
    writeJson(DIVISI_FILE, $defaultDivisi);
}

// Inisialisasi user default jika file kosong atau tidak ada
$users = readJson(USERS_FILE);
if (empty($users)) {
    $defaultUsers = [
        ['id' => 1, 'username' => 'admin', 'password' => md5('admin123'), 'role' => 'admin', 'divisi_id' => null],
        ['id' => 2, 'username' => 'magang', 'password' => md5('magang123'), 'role' => 'magang', 'divisi_id' => 1],
        ['id' => 3, 'username' => 'magang2', 'password' => md5('magang123'), 'role' => 'magang', 'divisi_id' => 2],
        ['id' => 4, 'username' => 'magang3', 'password' => md5('magang123'), 'role' => 'magang', 'divisi_id' => 3]
    ];
    writeJson(USERS_FILE, $defaultUsers);
}

// Inisialisasi absensi file jika belum ada
if (!file_exists(ABSENSI_FILE)) {
    writeJson(ABSENSI_FILE, []);
}

// Functions
function validateInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function isAdmin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] == 'admin';
}

function showAlert($message, $type = 'success') {
    $icon = $type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                <i class='fas {$icon}'></i> {$message}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

function getNextId($data) {
    if (empty($data)) return 1;
    $ids = array_column($data, 'id');
    return max($ids) + 1;
}

function getDivisiName($divisi_id, $divisiList = null) {
    if ($divisi_id === null) return '-';
    if ($divisiList === null) {
        $divisiList = readJson(DIVISI_FILE);
    }
    foreach ($divisiList as $d) {
        if ($d['id'] == $divisi_id) {
            return $d['nama'];
        }
    }
    return '-';
}

function getStats($conn = null) {
    $absensi = readJson(ABSENSI_FILE);
    $hadir = 0;
    $tidak = 0;
    $izin = 0;
    
    foreach ($absensi as $a) {
        if ($a['status'] == 'hadir') {
            $hadir++;
        } elseif ($a['status'] == 'izin') {
            $izin++;
        } else {
            $tidak++;
        }
    }
    
    $total = $hadir + $tidak + $izin;
    $persen = $total > 0 ? round(($hadir / $total) * 100, 2) : 0;
    return ['hadir' => $hadir, 'tidak' => $tidak, 'izin' => $izin, 'total' => $total, 'persen' => $persen];
}

// Process: Tambah User (Admin only)
if (isset($_POST['add_user']) && isAdmin()) {
    $users = readJson(USERS_FILE);
    $u = validateInput($_POST['username']);
    $p = md5($_POST['password']);
    $role = $_POST['role'] ?? 'magang';
    $divisi_id = isset($_POST['divisi_id']) && $_POST['divisi_id'] != '' ? (int)$_POST['divisi_id'] : null;
    
    $exists = false;
    foreach ($users as $user) {
        if (strtolower($user['username']) == strtolower($u)) {
            $exists = true;
            break;
        }
    }
    
    if (!$exists) {
        $newId = getNextId($users);
        $users[] = [
            'id' => $newId,
            'username' => $u,
            'password' => $p,
            'role' => $role,
            'divisi_id' => $divisi_id
        ];
        writeJson(USERS_FILE, $users);
        header("Location: admin.php?msg=added");
    } else {
        header("Location: admin.php?msg=exists");
    }
    exit;
}

// Process: Edit User Divisi (Admin only)
if (isset($_POST['edit_user']) && isAdmin()) {
    $users = readJson(USERS_FILE);
    $userId = (int)$_POST['user_id'];
    $divisi_id = isset($_POST['divisi_id']) && $_POST['divisi_id'] != '' ? (int)$_POST['divisi_id'] : null;
    
    foreach ($users as &$user) {
        if ($user['id'] == $userId) {
            $user['divisi_id'] = $divisi_id;
            break;
        }
    }
    
    writeJson(USERS_FILE, $users);
    header("Location: admin.php?msg=divisi_updated");
    exit;
}

// Process: Edit Absensi (Admin only)
if (isset($_POST['edit_absensi']) && isAdmin()) {
    $absensi = readJson(ABSENSI_FILE);
    $id = (int)$_POST['absensi_id'];
    $status = validateInput($_POST['status']);
    $keterangan = validateInput($_POST['keterangan']);
    $jam_masuk = validateInput($_POST['jam_masuk']);
    $jam_keluar = validateInput($_POST['jam_keluar']);
    
    foreach ($absensi as &$a) {
        if ($a['id'] == $id) {
            $a['status'] = $status;
            $a['keterangan'] = $keterangan;
            $a['jam_masuk'] = $jam_masuk;
            $a['jam_keluar'] = $jam_keluar;
            break;
        }
    }
    
    writeJson(ABSENSI_FILE, $absensi);
    header("Location: admin.php?msg=edited");
    exit;
}

// Process: Update Jam Keluar (Magang)
if (isset($_POST['update_jam_keluar']) && isLoggedIn() && !isAdmin()) {
    $uid = $_SESSION['user']['id'];
    $today = date('Y-m-d');
    $jam_keluar = validateInput($_POST['jam_keluar']);
    
    $absensi = readJson(ABSENSI_FILE);
    
    foreach ($absensi as &$a) {
        if ($a['user_id'] == $uid && $a['tanggal'] == $today) {
            $a['jam_keluar'] = $jam_keluar;
            break;
        }
    }
    
    writeJson(ABSENSI_FILE, $absensi);
    header("Location: magang.php?msg=jam_keluar_updated");
    exit;
}

// Process: Hapus Absensi (Admin only)
if (isset($_GET['hapus']) && isAdmin()) {
    $id = (int)$_GET['hapus'];
    $absensi = readJson(ABSENSI_FILE);
    
    $newAbsensi = array_filter($absensi, function($item) use ($id) {
        return $item['id'] != $id;
    });
    
    writeJson(ABSENSI_FILE, array_values($newAbsensi));
    
    $redirect = "admin.php?msg=deleted";
    if (isset($_GET['page_absensi'])) $redirect .= "&page_absensi=" . $_GET['page_absensi'];
    if (isset($_GET['filter_divisi'])) $redirect .= "&filter_divisi=" . $_GET['filter_divisi'];
    if (isset($_GET['filter_bulan'])) $redirect .= "&filter_bulan=" . $_GET['filter_bulan'];
    if (isset($_GET['filter_status'])) $redirect .= "&filter_status=" . $_GET['filter_status'];
    if (isset($_GET['search'])) $redirect .= "&search=" . urlencode($_GET['search']);
    
    header("Location: $redirect");
    exit;
}

// Process: Hapus User (Admin only)
if (isset($_GET['hapus_user']) && isAdmin()) {
    $id = (int)$_GET['hapus_user'];
    $users = readJson(USERS_FILE);
    
    $newUsers = array_filter($users, function($user) use ($id) {
        return $user['id'] != $id;
    });
    
    writeJson(USERS_FILE, array_values($newUsers));
    header("Location: admin.php?msg=user_deleted");
    exit;
}

// =============================================
// PROSES GET - EXPORT CSV (Admin)
// =============================================
if (isset($_GET['export']) && isAdmin()) {
    $absensi = readJson(ABSENSI_FILE);
    $users = readJson(USERS_FILE);
    $divisi = readJson(DIVISI_FILE);
    
    // Gabungkan data
    $rows = [];
    foreach ($absensi as $a) {
        $user = array_values(array_filter($users, fn($u) => $u['id'] == $a['user_id']))[0] ?? null;
        if ($user) {
            $rows[] = [
                'username' => $user['username'],
                'divisi' => getDivisiName($user['divisi_id'], $divisi),
                'tanggal' => $a['tanggal'],
                'jam_masuk' => $a['jam_masuk'] ?? '-',
                'jam_keluar' => $a['jam_keluar'] ?? '-',
                'status' => $a['status'],
                'keterangan' => $a['keterangan'] ?? ''
            ];
        }
    }
    
    // Urutkan data
    usort($rows, function($x, $y) {
        return $x['username'] <=> $y['username'] ?: $x['tanggal'] <=> $y['tanggal'];
    });
    
    // Export CSV...
}

// Process: Absensi Manual (Magang)
if (isset($_POST['status']) && isLoggedIn() && !isAdmin()) {
    $uid = $_SESSION['user']['id'];
    $tgl = date("Y-m-d");
    $status = $_POST['status'];
    $keterangan = isset($_POST['keterangan']) ? validateInput($_POST['keterangan']) : '';
    $jam_masuk = isset($_POST['jam_masuk']) && $_POST['jam_masuk'] != '' ? validateInput($_POST['jam_masuk']) : date('H:i');
    
    $absensi = readJson(ABSENSI_FILE);
    
    // Check if already absen today
    $alreadyAbsen = false;
    foreach ($absensi as $a) {
        if ($a['user_id'] == $uid && $a['tanggal'] == $tgl) {
            $alreadyAbsen = true;
            break;
        }
    }
    
    if (!$alreadyAbsen) {
        $newId = getNextId($absensi);
        $newAbsensi = [
            'id' => $newId,
            'user_id' => $uid,
            'tanggal' => $tgl,
            'status' => $status,
            'keterangan' => $keterangan,
            'jam_masuk' => $jam_masuk,
            'jam_keluar' => null,
            'created_at' => date('Y-m-d H:i:s')
        ];
        $absensi[] = $newAbsensi;
        writeJson(ABSENSI_FILE, $absensi);
        header("Location: magang.php?msg=absen_success");
    } else {
        header("Location: magang.php?msg=already_absen");
    }
    exit;
}
?>