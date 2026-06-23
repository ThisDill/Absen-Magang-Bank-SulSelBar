<?php
require_once 'config.php';

if(!isLoggedIn() || !isAdmin()){
    header("Location: login.php");
    exit;
}

// Ambil & urutkan data absensi berdasarkan user lalu tanggal
$absensi = readJson(ABSENSI_FILE);
usort($absensi, function($a, $b) {
    return $a['user_id'] <=> $b['user_id'] ?: strtotime($a['tanggal']) <=> strtotime($b['tanggal']);
});

$users = readJson(USERS_FILE);
$divisiList = readJson(DIVISI_FILE);

// Buat lookup user
$userLookup = [];
foreach($users as $user){
    $userLookup[$user['id']] = [
        'username' => $user['username'],
        'divisi' => getDivisiName($user['divisi_id'], $divisiList)
    ];
}

// Buat array data untuk diexport
$exportData = [];
$no = 1;
$lastUserId = null;

foreach($absensi as $row){
    $userInfo = $userLookup[$row['user_id']] ?? ['username' => 'Unknown', 'divisi' => '-'];
    $keterangan = $row['keterangan'] ?? '';
    $jam_masuk = $row['jam_masuk'] ?? '-';
    $jam_keluar = (!empty($row['jam_keluar'])) ? $row['jam_keluar'] : '-';

    $statusText = '';
    if($row['status'] == 'hadir') $statusText = 'Hadir';
    elseif($row['status'] == 'izin') $statusText = 'Izin';
    else $statusText = 'Tidak Hadir';

    $tanggal = date('d-m-Y', strtotime($row['tanggal']));

    if ($lastUserId != $row['user_id']) {
        $exportData[] = [
            'no' => $no++,
            'id_user' => $row['user_id'],
            'nama' => $userInfo['username'],
            'divisi' => $userInfo['divisi'],
            'tanggal' => $tanggal,
            'jam_masuk' => $jam_masuk,
            'jam_keluar' => $jam_keluar,
            'status' => $statusText,
            'keterangan' => $keterangan
        ];
        $lastUserId = $row['user_id'];
    } else {
        $exportData[] = [
            'no' => '',
            'id_user' => '',
            'nama' => '',
            'divisi' => '',
            'tanggal' => $tanggal,
            'jam_masuk' => $jam_masuk,
            'jam_keluar' => $jam_keluar,
            'status' => $statusText,
            'keterangan' => $keterangan
        ];
    }
}

// Header untuk download CSV - kompatibel Excel 2013
header('Content-Type: application/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="absensi_' . date('Y-m-d') . '.csv"');
header('Pragma: public');
header('Cache-Control: max-age=0');

// Gunakan buffer string agar bisa kontrol CRLF & delimiter manual
$delimiter = ';'; // Excel 2013 (lokal Indonesia) lebih kompatibel dengan ; daripada ,
$lines = [];

// BOM UTF-8 agar karakter terbaca benar di Excel
$bom = chr(0xEF).chr(0xBB).chr(0xBF);

// Fungsi escape ala CSV manual (agar bisa kontrol delimiter & CRLF)
function csvLine($fields, $delimiter) {
    $escaped = array_map(function($f) use ($delimiter) {
        $f = (string)$f;
        if (strpos($f, $delimiter) !== false || strpos($f, '"') !== false || strpos($f, "\n") !== false || strpos($f, "\r") !== false) {
            $f = '"' . str_replace('"', '""', $f) . '"';
        }
        return $f;
    }, $fields);
    return implode($delimiter, $escaped) . "\r\n";
}

$output = $bom;
$output .= csvLine(['No', 'ID User', 'Nama', 'Divisi', 'Tanggal', 'Jam Masuk', 'Jam Keluar', 'Status', 'Keterangan Izin'], $delimiter);

foreach($exportData as $row){
    $output .= csvLine($row, $delimiter);
}

echo $output;
exit;
?>