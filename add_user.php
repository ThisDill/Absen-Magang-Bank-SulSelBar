<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    header("Location: login.php");
    exit;
}

if (!isset($_POST['add_user'])) {
    header("Location: admin.php");
    exit;
}

$users    = readJson(USERS_FILE);
$u        = validateInput($_POST['username']);
$p        = md5($_POST['password']);
$role     = $_POST['role'] ?? 'magang';
$divisi_id = isset($_POST['divisi_id']) && $_POST['divisi_id'] != '' ? (int)$_POST['divisi_id'] : null;

// Cek username sudah ada
$exists = false;
foreach ($users as $user) {
    if (strtolower($user['username']) == strtolower($u)) {
        $exists = true;
        break;
    }
}

if ($exists) {
    header("Location: admin.php?msg=exists");
    exit;
}

$newId = getNextId($users);
$users[] = [
    'id'        => $newId,
    'username'  => $u,
    'password'  => $p,
    'role'      => $role,
    'divisi_id' => $divisi_id
];

writeJson(USERS_FILE, $users);
header("Location: admin.php?msg=added");
exit;