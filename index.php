<?php
require_once 'config.php';

if(!isLoggedIn()){
    header("Location: login.php");
    exit;
}

if(isAdmin()){
    header("Location: admin.php");
} else {
    header("Location: magang.php");
}
exit;
?>