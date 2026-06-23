<?php
require_once 'config.php';

if(isLoggedIn()){
    header("Location: index.php");
    exit;
}

$error = '';
if(isset($_POST['login'])){
    $u = validateInput($_POST['username']);
    $p = md5($_POST['password']);
    
    $users = readJson(USERS_FILE);
    $user = null;
    
    // Case-insensitive username comparison
    foreach($users as $usr){
        if(strtolower($usr['username']) == strtolower($u) && $usr['password'] == $p){
            $user = $usr;
            break;
        }
    }
    
    if($user){
        $_SESSION['user'] = $user;
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Absensi Magang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="login">
                     <img src="logo.png" style="width: 200px; height: 200px">
                </div>
                <h3>Sistem Absensi Magang</h3>
                <p>Silakan login untuk melanjutkan</p>
            </div>
            <div class="login-body">
                <?php if($error): ?>
                    <?= showAlert($error, 'danger') ?>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-user"></i> Username
                        </label>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary w-100">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>