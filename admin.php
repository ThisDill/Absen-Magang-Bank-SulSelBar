<?php
require_once 'config.php';

if(!isLoggedIn() || !isAdmin()){
    header("Location: login.php");
    exit;
}

$stats      = getStats();
$divisiList = readJson(DIVISI_FILE);
$msg        = '';

if(isset($_GET['msg'])){
    if($_GET['msg'] == 'added')          $msg = showAlert('User berhasil ditambahkan!');
    if($_GET['msg'] == 'deleted')        $msg = showAlert('Data absensi berhasil dihapus!');
    if($_GET['msg'] == 'user_deleted')   $msg = showAlert('User berhasil dihapus!');
    if($_GET['msg'] == 'divisi_updated') $msg = showAlert('Divisi user berhasil diupdate!');
    if($_GET['msg'] == 'exists')         $msg = showAlert('Username sudah ada!', 'warning');
    if($_GET['msg'] == 'edited')         $msg = showAlert('Data absensi berhasil diedit!');
    if($_GET['msg'] == 'error')          $msg = showAlert('Terjadi kesalahan!', 'danger');
}

$absensiAll = readJson(ABSENSI_FILE);
$users      = readJson(USERS_FILE);

// Lookup user
$userLookup = [];
foreach($users as $user){
    $userLookup[$user['id']] = [
        'username' => $user['username'],
        'divisi'   => getDivisiName($user['divisi_id'], $divisiList),
        'divisi_id'=> $user['divisi_id']
    ];
}

// Kelompokkan & urutkan absensi per user
$absensiPerUser = [];
foreach($absensiAll as $row){
    $uid = $row['user_id'];
    $absensiPerUser[$uid][] = [
        'id'         => $row['id'],
        'tanggal'    => $row['tanggal'],
        'status'     => $row['status'],
        'keterangan' => $row['keterangan'] ?? '',
        'jam_masuk'  => $row['jam_masuk']  ?? '-',
        'jam_keluar' => ($row['jam_keluar'] ?? '') ?: '-',
    ];
}
foreach($absensiPerUser as &$data){
    usort($data, fn($a,$b) => strtotime($b['tanggal']) - strtotime($a['tanggal']));
}

// Statistik per divisi
$divisiStats = [];
foreach($divisiList as $d){
    $divisiStats[$d['id']] = ['nama'=>$d['nama'],'hadir'=>0,'izin'=>0,'tidak'=>0,'total'=>0];
}
foreach($absensiAll as $row){
    $uid = $row['user_id'];
    $did = $userLookup[$uid]['divisi_id'] ?? null;
    if($did && isset($divisiStats[$did])){
        $divisiStats[$did]['total']++;
        if($row['status']=='hadir')      $divisiStats[$did]['hadir']++;
        elseif($row['status']=='izin')   $divisiStats[$did]['izin']++;
        else                              $divisiStats[$did]['tidak']++;
    }
}

// Export CSV
if(isset($_GET['export']) && isAdmin()){
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="absensi_'.date('Y-m-d').'.csv"');
    $out = fopen('php://output','w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['LAPORAN ABSENSI SEMUA USER']);
    fputcsv($out, []);
    foreach($absensiPerUser as $uid => $rows){
        $info = $userLookup[$uid] ?? ['username'=>'Unknown','divisi'=>'-'];
        fputcsv($out, ['USER: '.$info['username'].' - '.$info['divisi']]);
        fputcsv($out, ['No','Tanggal','Jam Masuk','Jam Keluar','Status','Keterangan']);
        $no = 1;
        $sorted = $rows;
        usort($sorted, fn($a,$b)=>strtotime($a['tanggal'])-strtotime($b['tanggal']));
        foreach($sorted as $r){
            $st = $r['status']=='hadir'?'Hadir':($r['status']=='izin'?'Izin':'Tidak Hadir');
            fputcsv($out,[$no++, date('d-m-Y',strtotime($r['tanggal'])), $r['jam_masuk'], $r['jam_keluar'], $st, $r['keterangan']]);
        }
        fputcsv($out,[]);
    }
    fclose($out); exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Absensi Magang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-calendar-check"></i> Admin Dashboard</a>
            <div class="navbar-right">
                <span class="nav-user"><i class="fas fa-user-shield"></i> <?= $_SESSION['user']['username'] ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?= $msg ?>

        <!-- Stats Cards -->
        <div class="stats-grid mb-4">
            <div class="stat-card stat-card-hadir text-center">
                <i class="fas fa-check-circle fa-2x"></i>
                <div class="stat-number"><?= $stats['hadir'] ?></div>
                <div class="stat-label">Total Hadir</div>
            </div>
            <div class="stat-card stat-card-izin text-center">
                <i class="fas fa-clipboard-list fa-2x"></i>
                <div class="stat-number"><?= $stats['izin'] ?></div>
                <div class="stat-label">Total Izin</div>
            </div>
            <div class="stat-card stat-card-tidak text-center">
                <i class="fas fa-times-circle fa-2x"></i>
                <div class="stat-number"><?= $stats['tidak'] ?></div>
                <div class="stat-label">Tidak Hadir</div>
            </div>
            <div class="stat-card stat-card-total text-center">
                <i class="fas fa-chart-line fa-2x"></i>
                <div class="stat-number"><?= $stats['persen'] ?>%</div>
                <div class="stat-label">Tingkat Kehadiran</div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-bar mb-4">
            <a href="?export=1" class="btn btn-success">
                <i class="fas fa-download"></i> Export CSV
            </a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus"></i> Tambah User
            </button>
        </div>

        <!-- Kehadiran Per Divisi -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="fas fa-building"></i> Kehadiran Per Divisi</h5>
            </div>
            <div class="card-body">
                <div class="divisi-grid">
                <?php foreach($divisiStats as $ds):
                    $pDivisi  = $ds['total'] > 0 ? round(($ds['hadir']/$ds['total'])*100) : 0;
                    $barColor = $pDivisi >= 80 ? '#28a745' : ($pDivisi >= 50 ? '#ffc107' : '#dc3545');
                ?>
                <div class="divisi-stat-block">
                    <div class="divisi-stat-header">
                        <span class="divisi-stat-name"><?= $ds['nama'] ?></span>
                        <span class="divisi-stat-pct" style="color:<?= $barColor ?>;"><?= $pDivisi ?>%</span>
                    </div>
                    <div class="divisi-stat-bar-wrap">
                        <div class="divisi-stat-bar" style="width:<?= $pDivisi ?>%;background:<?= $barColor ?>;"></div>
                    </div>
                    <div class="divisi-stat-counts">
                        <span class="ds-count ds-hadir"><i class="fas fa-check-circle"></i> Hadir: <strong><?= $ds['hadir'] ?></strong></span>
                        <span class="ds-count ds-izin"><i class="fas fa-clipboard-list"></i> Izin: <strong><?= $ds['izin'] ?></strong></span>
                        <span class="ds-count ds-tidak"><i class="fas fa-times-circle"></i> Absen: <strong><?= $ds['tidak'] ?></strong></span>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Daftar User -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="fas fa-users"></i> Daftar User</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Divisi</th>
                                <th>Role</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach($users as $user):
                            $divisiName = getDivisiName($user['divisi_id'], $divisiList); ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td>
                                    <?php if($user['role'] != 'admin'): ?>
                                        <div class="d-flex gap-2 align-items-center flex-wrap">
                                            <span class="divisi-badge"><i class="fas fa-building"></i> <?= $divisiName ?></span>
                                            <button class="btn btn-sm btn-outline-primary" onclick="editDivisi(<?= $user['id'] ?>,'<?= $user['divisi_id'] ?>','<?= $user['username'] ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $user['role']=='admin'?'bg-danger':'bg-info' ?>">
                                        <?= $user['role'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($user['role'] != 'admin'): ?>
                                    <a href="?hapus_user=<?= $user['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus user ini?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Data Absensi Per User (Accordion) -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="fas fa-list"></i> Data Absensi Per User</h5>
            </div>
            <div class="card-body">
                <?php
                $userCount = 0;
                foreach($users as $user):
                    if($user['role'] == 'admin') continue;
                    $userId      = $user['id'];
                    $userAbsensi = $absensiPerUser[$userId] ?? [];
                    $divisiName  = getDivisiName($user['divisi_id'], $divisiList);
                    $hadirCount  = 0; $izinCount = 0; $tidakCount = 0;
                    foreach($userAbsensi as $a){
                        if($a['status']=='hadir') $hadirCount++;
                        elseif($a['status']=='izin') $izinCount++;
                        else $tidakCount++;
                    }
                    $userCount++;
                ?>
                <div class="accordion user-accordion" id="accordionUser<?= $userId ?>">
                    <div class="card">
                        <div class="card-header" data-bs-toggle="collapse" data-bs-target="#collapseUser<?= $userId ?>" style="cursor:pointer;">
                            <h5>
                                <div class="acc-user-info">
                                    <i class="fas fa-user-circle me-2"></i>
                                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                                    <span class="user-badge ms-2"><?= $divisiName ?></span>
                                </div>
                                <div class="acc-stats">
                                    <span class="acc-stat text-success"><i class="fas fa-check-circle"></i> <?= $hadirCount ?></span>
                                    <span class="acc-stat text-warning"><i class="fas fa-clipboard-list"></i> <?= $izinCount ?></span>
                                    <span class="acc-stat text-danger"><i class="fas fa-times-circle"></i> <?= $tidakCount ?></span>
                                    <span class="acc-stat text-muted"><i class="fas fa-calendar"></i> <?= count($userAbsensi) ?></span>
                                    <i class="fas fa-chevron-down collapse-icon"></i>
                                </div>
                            </h5>
                        </div>
                        <div id="collapseUser<?= $userId ?>" class="collapse <?= $userCount==1?'show':'' ?>">
                            <div class="card-body p-0">
                                <?php if(empty($userAbsensi)): ?>
                                    <div class="alert alert-info m-3 mb-0">
                                        <i class="fas fa-info-circle"></i> Belum ada data absensi
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-per-user mb-0">
                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Tanggal</th>
                                                    <th>Jam Masuk</th>
                                                    <th>Jam Keluar</th>
                                                    <th>Status</th>
                                                    <th>Keterangan</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            <?php $no=1; foreach($userAbsensi as $row): ?>
                                                <tr>
                                                    <td><?= $no++ ?></td>
                                                    <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                                                    <td class="jam-cell"><?= $row['jam_masuk'] ?></td>
                                                    <td class="jam-cell"><?= $row['jam_keluar'] ?></td>
                                                    <td>
                                                        <?php if($row['status']=='hadir'): ?>
                                                            <span class="badge-status badge-hadir">Hadir</span>
                                                        <?php elseif($row['status']=='izin'): ?>
                                                            <span class="badge-status badge-izin">Izin</span>
                                                        <?php else: ?>
                                                            <span class="badge-status badge-tidak">Tidak Hadir</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if(!empty($row['keterangan'])): ?>
                                                            <small class="text-muted"><?= htmlspecialchars($row['keterangan']) ?></small>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-1">
                                                            <button class="btn btn-sm btn-outline-primary" onclick="editAbsensi(<?= $row['id'] ?>,'<?= $row['status'] ?>','<?= htmlspecialchars($row['keterangan'],ENT_QUOTES) ?>','<?= $row['jam_masuk'] ?>','<?= $row['jam_keluar'] ?>')">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <a href="?hapus=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data ini?')">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if($userCount == 0): ?>
                <div class="alert alert-warning text-center">
                    <i class="fas fa-exclamation-triangle"></i> Belum ada user magang
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Tambah User -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Tambah User Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="add_user.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="magang">Magang</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Divisi</label>
                            <select name="divisi_id" class="form-select">
                                <option value="">-- Pilih Divisi --</option>
                                <?php foreach($divisiList as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="add_user" class="btn btn-primary">Tambah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Divisi -->
    <div class="modal fade" id="editDivisiModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-building me-2"></i>Edit Divisi User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="config.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" id="edit_username" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Divisi</label>
                            <select name="divisi_id" id="edit_divisi_id" class="form-select">
                                <option value="">-- Pilih Divisi --</option>
                                <?php foreach($divisiList as $d): ?>
                                <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <input type="hidden" name="user_id" id="edit_user_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_user" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Absensi -->
    <div class="modal fade" id="editAbsensiModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Data Absensi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="edit_absensi.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="hadir">Hadir</option>
                                <option value="izin">Izin</option>
                                <option value="tidak">Tidak Hadir</option>
                            </select>
                        </div>
                        <div class="mb-3" id="edit_keterangan_div" style="display:none;">
                            <label class="form-label">Keterangan Izin</label>
                            <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jam Masuk</label>
                            <input type="time" name="jam_masuk" id="edit_jam_masuk" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jam Keluar</label>
                            <input type="time" name="jam_keluar" id="edit_jam_keluar" class="form-control">
                        </div>
                        <input type="hidden" name="absensi_id" id="edit_absensi_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_absensi" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="tooltipOverlay" class="tooltip-overlay"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editDivisi(userId, divisiId, username) {
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_divisi_id').value = divisiId || '';
            new bootstrap.Modal(document.getElementById('editDivisiModal')).show();
        }

        function editAbsensi(id, status, keterangan, jamMasuk, jamKeluar) {
            document.getElementById('edit_absensi_id').value = id;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_keterangan').value = keterangan;
            document.getElementById('edit_jam_masuk').value = (jamMasuk && jamMasuk !== '-') ? jamMasuk : '';
            document.getElementById('edit_jam_keluar').value = (jamKeluar && jamKeluar !== '-') ? jamKeluar : '';
            document.getElementById('edit_keterangan_div').style.display = status == 'izin' ? 'block' : 'none';
            new bootstrap.Modal(document.getElementById('editAbsensiModal')).show();
        }

        document.getElementById('edit_status')?.addEventListener('change', function() {
            document.getElementById('edit_keterangan_div').style.display = this.value == 'izin' ? 'block' : 'none';
        });

        // Tooltip izin
        document.querySelectorAll('.izin-tooltip').forEach(t => {
            let k = t.getAttribute('data-keterangan');
            if(k) {
                let d = document.createElement('div');
                d.className = 'tooltip-content';
                d.innerHTML = '<i class="fas fa-comment"></i> <strong>Keterangan:</strong><br>' + k;
                t.appendChild(d);
            }
            t.addEventListener('touchstart', function(e) {
                e.preventDefault();
                document.querySelectorAll('.izin-tooltip').forEach(x => x.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('tooltipOverlay').style.display = 'block';
                setTimeout(() => {
                    this.classList.remove('active');
                    document.getElementById('tooltipOverlay').style.display = 'none';
                }, 3000);
            });
        });

        document.getElementById('tooltipOverlay')?.addEventListener('click', function() {
            document.querySelectorAll('.izin-tooltip').forEach(t => t.classList.remove('active'));
            this.style.display = 'none';
        });

        // Chevron accordion
        document.querySelectorAll('.accordion .card-header').forEach(header => {
            header.addEventListener('click', function() {
                const icon = this.querySelector('.collapse-icon');
                if(icon) {
                    setTimeout(() => {
                        const target = document.querySelector(this.getAttribute('data-bs-target'));
                        if(target) icon.classList.toggle('rotate-icon', target.classList.contains('show'));
                    }, 100);
                }
            });
        });
        document.querySelectorAll('.accordion .card-header').forEach(header => {
            const target = document.querySelector(header.getAttribute('data-bs-target'));
            const icon   = header.querySelector('.collapse-icon');
            if(target && target.classList.contains('show') && icon) icon.classList.add('rotate-icon');
        });
    </script>
</body>
</html>