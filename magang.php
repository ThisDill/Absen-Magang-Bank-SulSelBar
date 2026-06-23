<?php
require_once 'config.php';

if(!isLoggedIn() || isAdmin()){
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$today = date('Y-m-d');

// Get divisi name
$divisiList = readJson(DIVISI_FILE);
$userDivisi = getDivisiName($user['divisi_id'], $divisiList);

// Read absensi data
$absensi = readJson(ABSENSI_FILE);
$todayAbsen = null;
foreach($absensi as $a){
    if($a['user_id'] == $user['id'] && $a['tanggal'] == $today){
        $todayAbsen = $a;
        break;
    }
}

// Filter history untuk user ini
$allHistory = [];
foreach($absensi as $a){
    if($a['user_id'] == $user['id']){
        $allHistory[] = $a;
    }
}

// Sort by tanggal descending
usort($allHistory, function($a, $b) {
    return strtotime($b['tanggal']) - strtotime($a['tanggal']);
});

// Pagination settings
$limit = 10;
$totalData = count($allHistory);
$totalPages = ceil($totalData / $limit);
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$currentPage = max(1, min($currentPage, $totalPages > 0 ? $totalPages : 1));
$offset = ($currentPage - 1) * $limit;
$history = array_slice($allHistory, $offset, $limit);

$msg = '';
if(isset($_GET['msg'])){
    if($_GET['msg'] == 'absen_success') $msg = showAlert('Absensi berhasil direkam! Jangan lupa isi jam keluar nanti ya!');
    if($_GET['msg'] == 'already_absen') $msg = showAlert('Anda sudah melakukan absensi hari ini!', 'warning');
    if($_GET['msg'] == 'jam_keluar_updated') $msg = showAlert('Jam keluar berhasil diupdate!');
    if($_GET['msg'] == 'invalid_time') $msg = showAlert('Format jam tidak valid! Gunakan format HH:MM (contoh: 08:30 atau 13:45)', 'danger');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Magang - <?= $user['username'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-calendar-check"></i> Absensi Magang
            </a>
            <div>
                <span class="text-light me-3">
                    <i class="fas fa-user"></i> <?= $user['username'] ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?= $msg ?>
        
        <div class="row">
            <div class="col-md-6 mx-auto">
                <div class="absensi-card">
                    <div class="text-center mb-4">
                        <div class="date-badge">
                            <i class="fas fa-calendar-alt"></i> 
                            <?= date('l, d F Y') ?>
                        </div>
                        <h4 class="mt-3">Halo, <?= $user['username'] ?>!</h4>
                        <div class="user-info mt-2">
                            <span class="badge bg-info p-2">
                                <i class="fas fa-building"></i> Divisi: <?= $userDivisi ?>
                            </span>
                        </div>
                        <p class="mt-3">Silakan lakukan absensi hari ini</p>
                    </div>
                    
                    <?php if($todayAbsen): ?>
                        <!-- Sudah Absen -->
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> 
                            Anda sudah melakukan absensi hari ini
                        </div>
                        
                        <!-- Jam Masuk & Jam Keluar Card -->
                        <div class="jam-card">
                            <!-- Jam Masuk -->
                            <div class="jam-section mb-3">
                                <label><i class="fas fa-clock"></i> Jam Masuk</label>
                                <div class="jam-display text-success">
                                    <?= isset($todayAbsen['jam_masuk']) ? $todayAbsen['jam_masuk'] : '-' ?>
                                </div>
                            </div>

                            <!-- Jam Keluar -->
                            <div class="jam-section">
                                <form method="POST" id="formJamKeluar">
                                    <label><i class="fas fa-clock"></i> JAM KELUAR JANGAN LUPA DI ISI! (24 Jam)</label>
                                    <?php if(isset($todayAbsen['jam_keluar']) && $todayAbsen['jam_keluar']): ?>
                                        <div class="jam-display text-danger">
                                            <?= $todayAbsen['jam_keluar'] ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="time-input-wrapper">
                                            <input type="text" 
                                                   name="jam_keluar" 
                                                   class="form-control" 
                                                   placeholder="HH:MM" 
                                                   pattern="([01]?[0-9]|2[0-3]):[0-5][0-9]"
                                                   maxlength="5"
                                                   value="<?= date('H:i') ?>"
                                                   required>
                                            <div class="time-hint">Format 24 jam: 08:00, 13:30, 17:45</div>
                                        </div>
                                        <button type="submit" name="update_jam_keluar" class="btn btn-update-keluar w-100 mt-2">
                                            <i class="fas fa-save"></i> Simpan Jam Keluar
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <div class="mt-3 text-center">
                                <span class="badge <?= $todayAbsen['status'] == 'hadir' ? 'bg-success' : ($todayAbsen['status'] == 'izin' ? 'bg-warning' : 'bg-danger') ?>">
                                    Status: <?= ucfirst($todayAbsen['status']) ?>
                                </span>
                                <?php if($todayAbsen['status'] == 'izin' && !empty($todayAbsen['keterangan'])): ?>
                                    <div class="mt-2 small text-muted">
                                        <i class="fas fa-comment"></i> <?= htmlspecialchars($todayAbsen['keterangan']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Form Absen Manual -->
                        <form id="absenForm" method="POST" class="text-center">
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-clock"></i> Jam Masuk (Format 24 Jam)</label>
                                <div class="time-input-wrapper">
                                    <input type="text" 
                                           name="jam_masuk" 
                                           id="jam_masuk_input"
                                           class="form-control text-center" 
                                           placeholder="HH:MM" 
                                           pattern="([01]?[0-9]|2[0-3]):[0-5][0-9]"
                                           maxlength="5"
                                           value="<?= date('H:i') ?>" 
                                           required
                                           style="font-size: 1.2rem; font-family: monospace;">
                                    <div class="time-hint">Contoh: 08:00 (jam 8 pagi), 13:30 (jam 1 siang), 17:45 (jam 5 sore)</div>
                                </div>
                            </div>
                            
                            <div class="btn-group-vertical w-100 gap-3">
                                <button type="button" class="btn btn-absen-hadir" data-status="hadir">
                                    <i class="fas fa-check-circle fa-2x d-block mb-2"></i>
                                    Hadir
                                </button>
                                <button type="button" class="btn btn-absen-izin" data-status="izin" data-bs-toggle="modal" data-bs-target="#izinModal">
                                    <i class="fas fa-clipboard-list fa-2x d-block mb-2"></i>
                                    Izin
                                </button>
                                <button type="button" class="btn btn-absen-tidak" data-status="tidak">
                                    <i class="fas fa-times-circle fa-2x d-block mb-2"></i>
                                    Tidak Hadir
                                </button>
                            </div>
                            <input type="hidden" name="status" id="status">
                            <input type="hidden" name="keterangan" id="keterangan">
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-10 mx-auto">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h5><i class="fas fa-history"></i> Riwayat Absensi</h5>
                        <span class="badge bg-secondary">Total: <?= $totalData ?> hari</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Tanggal</th>
                                        <th>Jam Masuk</th>
                                        <th>Jam Keluar</th>
                                        <th>Status</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = $offset + 1;
                                    foreach($history as $row):
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                                        <td class="text-center font-monospace"><?= isset($row['jam_masuk']) ? $row['jam_masuk'] : '-' ?></td>
                                        <td class="text-center font-monospace"><?= isset($row['jam_keluar']) && $row['jam_keluar'] ? $row['jam_keluar'] : '-' ?></td>
                                        <td>
                                            <?php if($row['status'] == 'hadir'): ?>
                                                <span class="badge bg-success">Hadir</span>
                                            <?php elseif($row['status'] == 'izin'): ?>
                                                <span class="badge bg-warning">Izin</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Tidak Hadir</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if(!empty($row['keterangan'])): ?>
                                                <span title="<?= htmlspecialchars($row['keterangan']) ?>" style="cursor: help;">
                                                    <i class="fas fa-comment-dots text-info"></i> 
                                                    <?= htmlspecialchars(substr($row['keterangan'], 0, 30)) . (strlen($row['keterangan']) > 30 ? '...' : '') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if(empty($history)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Belum ada riwayat absensi</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if($totalPages > 1): ?>
                        <nav class="mt-3">
                            <ul class="pagination justify-content-center flex-wrap">
                                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $currentPage - 1 ?>"><i class="fas fa-chevron-left"></i></a>
                                </li>
                                <?php
                                $startPage = max(1, $currentPage - 2);
                                $endPage = min($totalPages, $currentPage + 2);
                                if($startPage > 1): ?>
                                    <li class="page-item"><a class="page-link" href="?page=1">1</a></li>
                                    <?php if($startPage > 2): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php for($i = $startPage; $i <= $endPage; $i++): ?>
                                    <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <?php if($endPage < $totalPages): ?>
                                    <?php if($endPage < $totalPages - 1): ?>
                                        <li class="page-item disabled"><span class="page-link">...</span></li>
                                    <?php endif; ?>
                                    <li class="page-item"><a class="page-link" href="?page=<?= $totalPages ?>"><?= $totalPages ?></a></li>
                                <?php endif; ?>
                                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $currentPage + 1 ?>"><i class="fas fa-chevron-right"></i></a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Izin -->
    <div class="modal fade" id="izinModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-clipboard-list"></i> Form Izin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Keterangan Izin</label>
                        <textarea class="form-control" id="keteranganText" rows="4" placeholder="Masukkan alasan izin (sakit, keperluan keluarga, dll)"></textarea>
                        <small class="text-muted">* Isian ini akan terlihat di dashboard admin</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="simpanIzin">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi validasi format jam 24 jam
        function isValidTime(time) {
            const timeRegex = /^([01]?[0-9]|2[0-3]):[0-5][0-9]$/;
            return timeRegex.test(time);
        }
        
        // Handle Hadir
        document.querySelectorAll('.btn-absen-hadir').forEach(btn => {
            btn.addEventListener('click', function(e) {
                let jamMasuk = document.getElementById('jam_masuk_input');
                if(jamMasuk && !isValidTime(jamMasuk.value)) {
                    alert('Format jam tidak valid! Gunakan format HH:MM (contoh: 08:30 atau 13:45)');
                    jamMasuk.focus();
                    return;
                }
                document.getElementById('status').value = this.getAttribute('data-status');
                document.getElementById('keterangan').value = '';
                document.getElementById('absenForm').submit();
            });
        });
        
        // Handle Tidak Hadir (tidak perlu validasi jam)
        document.querySelectorAll('.btn-absen-tidak').forEach(btn => {
            btn.addEventListener('click', function(e) {
                document.getElementById('status').value = this.getAttribute('data-status');
                document.getElementById('keterangan').value = '';
                document.getElementById('absenForm').submit();
            });
        });
        
        // Handle validasi jam keluar
        document.getElementById('formJamKeluar')?.addEventListener('submit', function(e) {
            let jamKeluar = document.querySelector('input[name="jam_keluar"]');
            if(jamKeluar && !isValidTime(jamKeluar.value)) {
                e.preventDefault();
                alert('Format jam tidak valid! Gunakan format HH:MM (contoh: 08:30 atau 13:45)');
                jamKeluar.focus();
            }
        });
        
        // Auto-format input jam (tambahkan : otomatis)
        function autoFormatTime(input) {
            let value = input.value.replace(/\D/g, '');
            if (value.length >= 2) {
                let hours = value.substring(0, 2);
                let minutes = value.substring(2, 4);
                if (parseInt(hours) > 23) hours = '23';
                if (minutes && parseInt(minutes) > 59) minutes = '59';
                if (minutes) {
                    input.value = hours + ':' + minutes;
                } else {
                    input.value = hours;
                }
            }
        }
        
        // Apply auto-format ke semua input jam
        document.querySelectorAll('input[pattern="([01]?[0-9]|2[0-3]):[0-5][0-9]"]').forEach(input => {
            input.addEventListener('input', function() { autoFormatTime(this); });
            input.addEventListener('keyup', function(e) {
                if (e.key === 'Enter') {
                    if (!isValidTime(this.value)) {
                        alert('Format jam tidak valid! Contoh: 08:30');
                        this.focus();
                    }
                }
            });
        });
        
        // Handle Izin with modal
        let selectedStatus = null;
        let izinModal = new bootstrap.Modal(document.getElementById('izinModal'));
        
        document.querySelector('.btn-absen-izin')?.addEventListener('click', function() {
            let jamMasuk = document.getElementById('jam_masuk_input');
            if(jamMasuk && !isValidTime(jamMasuk.value)) {
                alert('Format jam tidak valid! Gunakan format HH:MM (contoh: 08:30 atau 13:45)');
                jamMasuk.focus();
                return;
            }
            selectedStatus = this.getAttribute('data-status');
        });
        
        document.getElementById('simpanIzin').addEventListener('click', function() {
            let keterangan = document.getElementById('keteranganText').value.trim();
            if(keterangan === '') {
                alert('Harap isi keterangan izin!');
                return;
            }
            document.getElementById('status').value = selectedStatus;
            document.getElementById('keterangan').value = keterangan;
            izinModal.hide();
            document.getElementById('absenForm').submit();
        });
        
        document.getElementById('izinModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('keteranganText').value = '';
        });
    </script>
</body>
</html>