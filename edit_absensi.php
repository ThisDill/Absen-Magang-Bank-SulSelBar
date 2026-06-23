<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    header("Location: login.php");
    exit;
}

if (!isset($_POST['edit_absensi']) || !isset($_POST['absensi_id'])) {
    header("Location: admin.php");
    exit;
}

$id         = (int)$_POST['absensi_id'];
$status     = validateInput($_POST['status']);
$keterangan = isset($_POST['keterangan']) ? validateInput($_POST['keterangan']) : '';
$jam_masuk  = isset($_POST['jam_masuk'])  && $_POST['jam_masuk']  != '' ? validateInput($_POST['jam_masuk'])  : null;
$jam_keluar = isset($_POST['jam_keluar']) && $_POST['jam_keluar'] != '' ? validateInput($_POST['jam_keluar']) : null;

$absensi = readJson(ABSENSI_FILE);

$found = false;
foreach ($absensi as &$a) {
    if ((int)$a['id'] === $id) {
        $a['status']     = $status;
        $a['keterangan'] = $keterangan;
        if ($jam_masuk  !== null) $a['jam_masuk']  = $jam_masuk;
        if ($jam_keluar !== null) $a['jam_keluar'] = $jam_keluar;
        $found = true;
        break;
    }
}
unset($a);

if ($found) {
    writeJson(ABSENSI_FILE, $absensi);
    header("Location: admin.php?msg=edited");
} else {
    header("Location: admin.php?msg=error");
}
exit;