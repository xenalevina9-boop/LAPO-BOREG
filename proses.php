<?php
// proses.php
session_start();
require_once 'koneksi.php';

$db_file = 'database_users.json';
if (!file_exists($db_file)) {
    file_put_contents($db_file, json_encode([]));
}

$error = '';
$success = '';

// A. PROSES DAFTAR AKUN (REGISTER)
if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $users = json_decode(file_get_contents($db_file), true);
    
    if (isset($users[$username])) {
        $error = 'Username sudah terdaftar!';
    } else if (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        $users[$username] = password_hash($password, PASSWORD_DEFAULT);
        file_put_contents($db_file, json_encode($users));
        $success = 'Akun berhasil dibuat! Silakan masuk.';
    }
}

// B. PROSES MASUK AKUN (LOGIN)
if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $users = json_decode(file_get_contents($db_file), true);
    
    if (isset($users[$username]) && password_verify($password, $users[$username])) {
        $_SESSION['user_lapo'] = $username;
        header("Location: index.php");
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}

// C. PROSES KELUAR AKUN (LOGOUT)
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$is_logged_in = isset($_SESSION['user_lapo']);

// D. PROSES AMBIL DATA MENU DARI MYSQL
$menus_from_db = [];
if ($is_logged_in) {
    $sql = "SELECT m.*, c.nama_kategori as kategori FROM menus m LEFT JOIN categories c ON m.category_id = c.id ORDER BY m.id ASC";
    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        while($row = $res->fetch_assoc()) {
            $menus_from_db[] = $row;
        }
    }
}
?>