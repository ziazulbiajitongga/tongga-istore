<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$is_admin = ($_SESSION['role'] === 'admin');
$username = $_SESSION['username'];

// Ambil dan kelompokkan kategori utama & sub-seri dari database
$cat_res = mysqli_query($conn, "SELECT DISTINCT series FROM products ORDER BY series ASC");
$categories = [];
while ($c = mysqli_fetch_assoc($cat_res)) {
    $raw = trim($c['series']);
    if (strpos($raw, ' - ') !== false) {
        [$main, $sub] = array_map('trim', explode(' - ', $raw, 2));
    } else {
        $main = $raw;
        $sub  = '';
    }
    if (!isset($categories[$main])) {
        $categories[$main] = [];
    }
    if ($sub !== '' && !in_array($sub, $categories[$main])) {
        $categories[$main][] = $sub;
    }
}

$products = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TONGGA iSTORE - Katalog Produk</title>
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="brand"><?= brandLogoHTML() ?></a>
        <div class="nav-links">
            <!-- Tombol Chat / Inden WA Terpisah di Atas (Navbar) -->
            <button type="button" class="btn" onclick="openGeneralWA()" style="background:#16a34a; color:#fff;">
                💬 Chat / Inden WA
            </button>
            <button type="button" class="btn btn-outline" onclick="openCart()" style="position:relative;">
                🛒 Keranjang
                <span id="cartBadge" style="position:absolute; top:-8px; right:-8px; background:#ef4444; color:#fff; font-size:0.7rem; font-weight:700; min-width:20px; height:20px; border-radius:999px; display:flex; align-items:center; justify-content:center; padding:0 5px;">0</span>
            </button>
            <span style="color:var(--muted); font-size:0.9rem;">Halo, <strong style="color:#fff;"><?= htmlspecialchars($username) ?></strong></span>
            <?php if ($is_admin): ?>
                <a href="admin.php" class="btn btn-primary">Panel Admin</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-outline">Logout</a>
        </div>
    </nav>

    <header class="container" style="text-align:center; padding:3rem 0 2rem;">
        <div class="badge badge-info" style="margin-bottom:1rem;">✨ Terpercaya • Harga Terbaik • Bergaransi</div>
        <h1 style="font-size:clamp(2rem, 5vw, 3.2rem); margin-bottom:0.8rem;">Katalog Produk Pilihan.</h1>
        <p style="color:var(--muted); max-width:580px; margin:0 auto 1.4rem;">
            Klik produk untuk melihat detail spesifikasi, tambahkan ke keranjang, lalu checkout via WhatsApp &amp; cetak nota.
        </p>
        <!-- Ajakan Tanya / Inden di Atas -->
        <button type="button" class="btn" onclick="openGeneralWA()" style="background:rgba(22, 163, 74, 0.16); border:1px solid rgba(22, 163, 74, 0.5); color:#86efac; padding:0.65rem 1.3rem; border-radius:999px;">
            💬 Barang tidak ada / mau tanya-tanya &amp; inden? Chat WA Admin
        </button>
    </header>

    <main class="container" style="padding-bottom:4rem;">
        <!-- Baris 1: Kategori Utama -->
        <div class="filter-bar" id="mainFilterBar">
            <button type="button" class="filter-btn main-filter active" data-main="all">Semua Produk</button>
            <?php foreach (array_keys($categories) as $mainCat): ?>
                <button type="button" class="filter-btn main-filter" data-main="<?= htmlspecialchars($mainCat) ?>">
                    <?= htmlspecialchars($mainCat) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Baris 2: Sub-Seri (Otomatis muncul saat kategori utama diklik) -->
        <div class="filter-bar sub-filter-bar" id="subFilterBar" style="display:none;"></div>

        <!-- Grid Produk -->
        <div class="grid">
            <?php if (mysqli_num_rows($products) === 0): ?>
                <div style="grid-column:1/-1; text-align:center; padding:3rem; color:var(--muted);">
                    Belum ada produk di katalog.
                </div>
            <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($products)): ?>
                    <article class="card" data-series="<?= htmlspecialchars($row['series']) ?>">
                        <img src="<?= htmlspecialchars($row['image_url']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="card-img" onerror="this.src='https://via.placeholder.com/400x300/141822/94a3b8?text=TONGGA+iSTORE'">
                        <div class="card-body">
                            <span class="badge badge-info" style="align-self:flex-start; margin-bottom:0.5rem;">
                                <?= htmlspecialchars($row['series']) ?>
                            </span>
                            <h3 class="card-title"><?= htmlspecialchars($row['name']) ?></h3>
                            <p style="color:var(--muted); font-size:0.86rem; margin-bottom:0.8rem;">
                                <?= htmlspecialchars($row['storage']) ?> • <?= htmlspecialchars($row['battery_health']) ?>
                            </p>
                            <div class="card-price"><?= formatRupiah($row['price']) ?></div>
                            <div style="display:flex; gap:0.5rem; margin-top:auto;">
                                <button type="button" class="btn btn-outline" style="flex:1; justify-content:center;" onclick='openSpec(<?= htmlspecialchars(json_encode($row), ENT_QUOTES) ?>)'>
                                    Detail
                                </button>
                                <button type="button" class="btn btn-primary" style="flex:1; justify-content:center;" onclick="addToCart(<?= (int)$row['id'] ?>, '<?= htmlspecialchars(addslashes($row['name'])) ?>', '<?= htmlspecialchars(addslashes($row['storage'])) ?>', <?= (int)$row['price'] ?>)">
                                    + Keranjang
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Detail Spesifikasi -->
    <div id="specModal" class="modal">
        <div class="modal-content">
            <button type="button" class="close-btn" onclick="closeModal('specModal')">&times;</button>
            <img id="specImg" src="" alt="Foto Produk" class="modal-img">
            <h3 id="specName" style="margin-bottom:0.3rem;"></h3>
            <div id="specPrice" style="font-size:1.3rem; font-weight:700; color:#60a5fa; margin-bottom:1rem;"></div>
            <div style="display:grid; gap:0.5rem; font-size:0.9rem; margin-bottom:1.2rem;">
                <div><span style="color:var(--muted);">Kategori / Seri:</span> <strong id="specSeries"></strong></div>
                <div><span style="color:var(--muted);">Varian / Spesifikasi:</span> <strong id="specStorage"></strong></div>
                <div><span style="color:var(--muted);">Kondisi:</span> <strong id="specCond"></strong></div>
                <div><span style="color:var(--muted);">Info Tambahan:</span> <strong id="specBH"></strong></div>
            </div>
            <button type="button" id="specAddBtn" class="btn btn-primary" style="width:100%; justify-content:center;">
                + Tambah ke Keranjang
            </button>
        </div>
    </div>

    <!-- Modal Keranjang -->
    <div id="cartModal" class="modal">
        <div class="modal-content">
            <button type="button" class="close-btn" onclick="closeModal('cartModal')">&times;</button>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; padding-right:1.5rem;">
                <h3 style="margin:0;">Keranjang Belanja</h3>
                <button type="button" class="btn btn-danger" style="padding:0.25rem 0.6rem; font-size:0.75rem;" onclick="clearCart()">
                    Kosongkan
                </button>
            </div>
            <div id="cartItems" style="max-height:280px; overflow-y:auto; margin-bottom:1rem;"></div>
            <div class="form-group">
                <label>Nama Pembeli</label>
                <input type="text" id="buyerName" class="form-control" value="<?= htmlspecialchars($username) ?>" placeholder="Masukkan nama pembeli">
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:1.1rem; font-weight:700; margin:1rem 0;">
                <span>Total:</span>
                <span id="cartTotal" style="color:#60a5fa;">Rp 0</span>
            </div>
            <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                <button type="button" class="btn btn-primary" style="flex:1; justify-content:center;" onclick="checkoutWA()">
                    Checkout via WhatsApp
                </button>
                <button type="button" class="btn btn-outline" style="flex:1; justify-content:center;" onclick="showNota()">
                    Lihat &amp; Cetak Nota
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Nota -->
    <div id="notaModal" class="modal">
        <div class="modal-content" style="background:#fff; color:#111;">
            <button type="button" class="close-btn" style="color:#111;" onclick="closeModal('notaModal')">&times;</button>
            <div id="notaContent"></div>
            <button type="button" class="btn btn-primary" style="width:100%; justify-content:center; margin-top:1rem;" onclick="window.print()">
                🖨️ Cetak Nota
            </button>
        </div>
    </div>

    <script>
        const CATEGORY_MAP = <?= json_encode($categories) ?>;
        const CURRENT_USER = <?= json_encode($username) ?>;
    </script>
    <script src="script.js?v=5"></script>
</body>
</html>