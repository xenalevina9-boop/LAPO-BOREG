<?php
// ========================================================
// 1. SISTEM LOGIC LOGIN, REGISTER & ORDER (DATABASE MYSQL)
// ========================================================
session_start();

// SINKRONISASI: Menggunakan file koneksi.php milikmu
require_once 'koneksi.php'; 

$error = '';
$success = '';

// PROSES DAFTAR AKUN BARU (REGISTER)
if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (strlen($password) < 6) {
        $error = 'Password terlalu pendek! Minimal harus 6 karakter.';
    } else {
        $stmt_cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt_cek->bind_param("s", $username);
        $stmt_cek->execute();
        $res_cek = $stmt_cek->get_result();
        
        if ($res_cek->num_rows > 0) {
            $error = 'Username sudah terdaftar! Silakan gunakan nama lain.';
        } else {
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt_ins = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt_ins->bind_param("ss", $username, $password_hashed);
            if ($stmt_ins->execute()) {
                $success = 'Akun berhasil dibuat! Silakan masuk menggunakan akun tersebut.';
            } else {
                $error = 'Gagal mendaftarkan akun ke database.';
            }
        }
    }
}

// PROSES MASUK AKUN (LOGIN)
if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $stmt_log = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt_log->bind_param("s", $username);
    $stmt_log->execute();
    $res_log = $stmt_log->get_result();
    
    if ($res_log->num_rows > 0) {
        $user_data = $res_log->fetch_assoc();
        if (password_verify($password, $user_data['password'])) {
            $_SESSION['user_lapo'] = $username;
            header("Location: index.php");
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    } else {
        $error = 'Username atau password salah!';
    }
}

// PROSES SIMPAN ORDER & ITEM KE PHPMYADMIN (VIA AJAX FETCH)
if (isset($_POST['action']) && $_POST['action'] == 'simpan_order') {
    $username = $_SESSION['user_lapo'] ?? 'Pelanggan';
    $total_bayar = intval($_POST['total_bayar']);
    $metode = $_POST['metode_pembayaran'];
    $cart_data = json_decode($_POST['cart'], true);

    if(!empty($cart_data)) {
        $stmt_order = $conn->prepare("INSERT INTO orders (username, total_bayar, metode_pembayaran) VALUES (?, ?, ?)");
        $stmt_order->bind_param("sis", $username, $total_bayar, $metode);
        
        if($stmt_order->execute()) {
            $order_id = $conn->insert_id;
            foreach($cart_data as $nama_menu => $detail) {
                $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, nama_produk, harga, jumlah) VALUES (?, ?, ?, ?)");
                $stmt_item->bind_param("isii", $order_id, $nama_menu, $detail['harga'], $detail['jumlah']);
                $stmt_item->execute();
            }
            echo json_encode(['status' => 'success', 'msg' => 'Pesanan berhasil disimpan ke database!']);
        } else {
            echo json_encode(['status' => 'error', 'msg' => 'Gagal menyimpan data ke database.']);
        }
    }
    exit;
}

// PROSES LOGOUT
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$is_logged_in = isset($_SESSION['user_lapo']);

// AMBIL SEMUA DATA MENU/PRODUK DARI PHPMYADMIN
$menus_from_db = [];
if ($is_logged_in && isset($conn)) {
    // Mengambil dari tabel 'menus' yang sudah kamu buat
    $sql = "SELECT * FROM menus ORDER BY id ASC";
    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        while($row = $res->fetch_assoc()) {
            $menus_from_db[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapo Boreg - Boru Ni Raja</title>
    
    <style>
        :root {
            --primary-red: #A91D3A;
            --dark-red: #5A0000;
            --cream: #FFFDD0;
            --white: #ffffff;
            --black: #151515;
            --text-dark: #333333;
        }

        body { font-family: 'Segoe UI', sans-serif; margin: 0; background-color: #fdfbf7; color: var(--text-dark); }

        /* Auth Screen */
        .auth-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(135deg, rgba(26,26,26,0.98) 0%, rgba(139,0,0,0.98) 100%); z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .auth-box { background: var(--cream); padding: 40px 30px; border-radius: 16px; width: 100%; max-width: 400px; box-shadow: 0 15px 35px rgba(0,0,0,0.6); border: 3px solid var(--primary-red); text-align: center; }
        .form-group { text-align: left; margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px; box-sizing: border-box; }
        .btn-auth { width: 100%; padding: 14px; background: var(--primary-red); color: var(--white); border: none; border-radius: 8px; font-weight: 700; cursor: pointer; }

        /* Navbar Sesuai Screenshot */
        .header { background-color: var(--black); color: var(--white); position: sticky; top: 0; z-index: 1000; }
        .header-top { background-color: var(--primary-red); text-align: center; padding: 8px; font-size: 12px; font-weight: bold;}
        .header-main { display: flex; justify-content: space-between; align-items: center; padding: 10px 5%; }
        .logo-text h1 { margin: 0; font-size: 22px; color: var(--white); font-weight: bold; letter-spacing: 1px;}
        .logo-text p { margin: 0; font-size: 11px; color: #aaa; letter-spacing: 1px;}
        
        .nav-container { display: flex; align-items: center; gap: 20px; }
        .nav-menu { display: flex; list-style: none; gap: 25px; margin: 0; padding: 0; align-items: center;}
        .nav-menu li a { color: white; text-decoration: none; font-weight: 600; font-size: 15px; cursor: pointer;}
        
        /* Capsul Capsul Sesuai Gambar */
        .btn-beranda { background-color: var(--primary-red); padding: 10px 24px; border-radius: 50px; color: white !important;}
        .btn-cart { background-color: var(--primary-red); padding: 10px 24px; border-radius: 50px; font-weight: bold; display: flex; align-items: center; gap: 5px; color: white !important;}
        .btn-logout { background: #333; padding: 8px 18px; border-radius: 6px; text-decoration: none; color: #fff !important; font-size: 13px !important; border: none; cursor: pointer;}

        /* Menu Section Layout */
        .section { padding: 40px 5%; text-align: center; }
        .menu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin-top: 20px; }
        .menu-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border: 1px solid #eee; text-align: left; position: relative; display: flex; flex-direction: column; justify-content: space-between;}
        
        .card-badge { position: absolute; top: 15px; left: 15px; background: var(--primary-red); color: white; padding: 4px 12px; font-size: 11px; border-radius: 20px; font-weight: bold; z-index: 2;}
        
        /* FIXED CSS: Memastikan ukuran gambar terkunci rata, proporsional, dan tidak rusak */
        .menu-card-img { width: 100%; height: 220px; background-color: #f0f0f0; overflow: hidden; }
        .menu-card-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
        
        .menu-card-body { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .menu-card-body h3 { margin: 0 0 10px 0; font-size: 20px; color: #111; }
        .menu-desc { color: #666; font-size: 14px; margin-bottom: 20px; min-height: 40px; }
        .menu-card-footer { display: flex; justify-content: space-between; align-items: center; }
        .menu-price { font-weight: bold; color: var(--primary-red); font-size: 18px; }
        
        /* Tombol bulat + merah pas di pojok kanan bawah */
        .btn-add { background: var(--primary-red); color: white; border: none; width: 36px; height: 36px; border-radius: 50%; font-size: 22px; cursor: pointer; display: flex; align-items: center; justify-content: center; line-height: 0; padding-bottom: 4px;}

        /* Floating Checkout via WA */
        .floating-wa { position: fixed; bottom: 20px; right: 20px; background: #25d366; color: white; padding: 12px 24px; border-radius: 30px; display: flex; align-items: center; gap: 10px; text-decoration: none; font-weight: bold; box-shadow: 0 4px 12px rgba(0,0,0,0.2); z-index: 999; cursor: pointer;}

        /* Modal Box */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 10000; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 12px; width: 90%; max-width: 450px; text-align: left; border-top: 6px solid var(--primary-red); }
        .radio-group { margin: 15px 0; display: flex; gap: 20px; }
        .radio-group label { font-weight: bold; cursor: pointer; display: flex; align-items: center; gap: 5px;}
        .modal-buttons { display: flex; justify-content: flex-end; gap: 10px; margin-top: 25px; }
        .btn-cancel { padding: 10px 20px; background: #ccc; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;}
        .btn-confirm { padding: 10px 20px; background: var(--primary-red); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;}
    </style>
</head>
<body>

    <?php if (!$is_logged_in): ?>
    <div class="auth-overlay">
        <div class="auth-box" id="loginBox">
            <h2>Masuk Lapo Boreg</h2>
            <form action="index.php" method="POST">
                <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <button type="submit" name="login" class="btn-auth">Masuk Sekarang</button>
            </form>
            <div class="auth-switch">Belum punya akun? <a href="#" onclick="toggleAuth('register')">Daftar Baru</a></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($is_logged_in): ?>
    <header class="header">
        <div class="header-top">PROMO HARI INI: Diskon 20% untuk semua makanan khas Batak!</div>
        <div class="header-main">
            <div class="logo-text">
                <h1>LAPO BOREG</h1>
                <p>Boru Ni Raja</p>
            </div>
            <div class="nav-container">
                <ul class="nav-menu">
                    <li><a href="#beranda" class="btn-beranda">Beranda</a></li>
                    <li><a href="#menu">Menu</a></li>
                    <li><a href="#tentang">Tentang</a></li>
                    <li><a href="#kontak">Kontak</a></li>
                    <li><a onclick="bukaModalPembayaran()" class="btn-cart" id="cartBadge">🛒 Keranjang (0)</a></li>
                </ul>
                <a href="index.php?logout=1" class="btn-logout">Logout</a>
            </div>
        </div>
    </header>

    <section class="section" id="menu">
        <div class="menu-grid">
            <?php if (!empty($menus_from_db)): ?>
                <?php foreach ($menus_from_db as $menu): ?>
                    <div class="menu-card">
                        <div class="card-badge">🌶️ Pilihan Terbaik</div>
                        <div class="menu-card-img">
                            <!-- FIXED HTML: Menambahkan fallback onerror jika file gambar lokal tidak ditemukan -->
                            <img src="<?php echo htmlspecialchars($menu['gambar']); ?>" alt="Menu" onerror="this.onerror=null; this.src='default.jpg';">
                        </div>
                        <div class="menu-card-body">
                            <div>
                                <h3><?php echo htmlspecialchars($menu['nama_menu']); ?></h3>
                                <p class="menu-desc"><?php echo htmlspecialchars($menu['deskripsi']); ?></p>
                            </div>
                            <div class="menu-card-footer">
                                <span class="menu-price">Rp <?php echo number_format($menu['harga'], 0, ',', '.'); ?></span>
                                <button class="btn-add" onclick="tambahKeKeranjang('<?php echo addslashes($menu['nama_menu']); ?>', <?php echo $menu['harga']; ?>)">+</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="menu-card">
                    <div class="card-badge">🌶️ Best Seller</div>
                    <div class="menu-card-img"><img src="Saksang.jpeg"></div>
                    <div class="menu-card-body">
                        <div>
                            <h3>Saksang Babi</h3>
                            <p class="menu-desc">Daging babi segar dimasak dengan bumbu andaliman khas Batak.</p>
                        </div>
                        <div class="menu-card-footer">
                            <span class="menu-price">Rp 45.000</span>
                            <button class="btn-add" onclick="tambahKeKeranjang('Saksang Babi', 45000)">+</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <a onclick="bukaModalPembayaran()" class="floating-wa"><span>Checkout Pembayaran</span></a>

    <div class="modal" id="pembayaranModal">
        <div class="modal-content">
            <h3>Konfirmasi Pembayaran</h3>
            <div id="rincianKeranjang"></div>
            <hr>
            <p><strong>Pilih Metode Pembayaran:</strong></p>
            <div class="radio-group">
                <label><input type="radio" name="metode" value="Tunai" checked>💵 Tunai (Cash)</label>
                <label><input type="radio" name="metode" value="Transfer">🏦 Transfer Bank (TF)</label>
            </div>
            <div class="modal-buttons">
                <button class="btn-cancel" onclick="tutupModalPembayaran()">Batal</button>
                <button class="btn-confirm" onclick="prosesBayarDanSimpan()">Bayar Sekarang</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        let keranjang = {};

        function tambahKeKeranjang(namaItem, hargaItem) {
            if (keranjang[namaItem]) {
                keranjang[namaItem].jumlah += 1;
            } else {
                keranjang[namaItem] = { harga: hargaItem, jumlah: 1 };
            }
            alert(`"${namaItem}" dimasukkan ke keranjang!`);
            updateBadgeKeranjang();
        }

        function updateBadgeKeranjang() {
            let totalItem = 0;
            for (let item in keranjang) { totalItem += keranjang[item].jumlah; }
            document.getElementById('cartBadge').innerText = `🛒 Keranjang (${totalItem})`;
        }

        function bukaModalPembayaran() {
            let rincianDiv = document.getElementById('rincianKeranjang');
            rincianDiv.innerHTML = "";
            let totalBayar = 0;
            let baris = "";

            for (let menu in keranjang) {
                let sub = keranjang[menu].harga * keranjang[menu].jumlah;
                totalBayar += sub;
                baris += `<p>• ${menu} x${keranjang[menu].jumlah} = Rp ${sub.toLocaleString('id-ID')}</p>`;
            }

            if (totalBayar === 0) {
                alert("Keranjang masih kosong!");
                return;
            }

            rincianDiv.innerHTML = baris + `<p><strong>Total: Rp ${totalBayar.toLocaleString('id-ID')}</strong></p>`;
            document.getElementById('pembayaranModal').style.display = 'flex';
        }

        function tutupModalPembayaran() {
            document.getElementById('pembayaranModal').style.display = 'none';
        }

        function prosesBayarDanSimpan() {
            let metodePilihan = document.querySelector('input[name="metode"]:checked').value;
            let totalBayar = 0;
            let teksWA = "Horas Lapo Boreg! Berikut pesanan saya:\n\n";

            for (let menu in keranjang) {
                let sub = keranjang[menu].harga * keranjang[menu].jumlah;
                totalBayar += sub;
                teksWA += `• *${menu}* x${keranjang[menu].jumlah} (Rp ${sub.toLocaleString('id-ID')})\n`;
            }
            teksWA += `\n💰 *Total:* Rp ${totalBayar.toLocaleString('id-ID')}\n💳 *Metode:* ${metodePilihan}\n\nMohon segera diproses, Mauliate!`;

            let formData = new FormData();
            formData.append('action', 'simpan_order');
            formData.append('total_bayar', totalBayar);
            formData.append('metode_pembayaran', metodePilihan);
            formData.append('cart', JSON.stringify(keranjang));

            fetch('index.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    alert(data.msg);
                    keranjang = {};
                    updateBadgeKeranjang();
                    tutupModalPembayaran();
                    window.open(`https://wa.me/6281234567890?text=${encodeURIComponent(teksWA)}`, '_blank');
                } else {
                    alert("Gagal memproses data.");
                }
            });
        }
    </script>
</body>
</html>