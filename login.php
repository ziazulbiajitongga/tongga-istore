<?php
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'index.php'));
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_user']);
    $email = trim($_POST['email_user']);

    if ($nama === '' || $email === '') {
        $error = "Silakan isi nama dan email kamu terlebih dahulu.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid. Contoh: budi@gmail.com";
    } else {
        $_SESSION['user_id']    = 'guest_' . time();
        $_SESSION['username']   = $nama;
        $_SESSION['user_email'] = $email;
        $_SESSION['role']       = 'user';
        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - TONGGA iSTORE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-brand" id="logoTrigger" style="user-select:none; cursor:default;">
                <div class="brand"><?= brandLogoHTML() ?></div>
            </div>

            <h2>Selamat Datang</h2>
            <p class="sub">Masukkan nama dan emailmu untuk langsung mulai belanja.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_user" class="form-control" placeholder="Contoh: Budi Santoso" required>
                </div>

                <div class="form-group">
                    <label>Alamat Email</label>
                    <input type="email" name="email_user" class="form-control" placeholder="Contoh: budi@gmail.com" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; margin-top:0.6rem;">
                    Mulai Belanja
                </button>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('keydown', function (e) {
            if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === 'a') {
                e.preventDefault();
                window.location.href = 'admin_login.php';
            }
        });

        let taps = 0;
        let tapTimer = null;
        document.getElementById('logoTrigger').addEventListener('click', function () {
            taps++;
            clearTimeout(tapTimer);
            if (taps >= 3) {
                window.location.href = 'admin_login.php';
                taps = 0;
            }
            tapTimer = setTimeout(() => { taps = 0; }, 700);
        });
    </script>
</body>
</html>