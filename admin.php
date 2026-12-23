<?php
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

$msg = "";
$err = "";
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'tambah';

$upload_dir = __DIR__ . '/uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $series  = mysqli_real_escape_string($conn, trim($_POST['series']));
    $name    = mysqli_real_escape_string($conn, trim($_POST['name']));
    $storage = mysqli_real_escape_string($conn, trim($_POST['storage']));
    $cond    = mysqli_real_escape_string($conn, trim($_POST['condition_status']));
    $bh      = mysqli_real_escape_string($conn, trim($_POST['battery_health']));
    $price   = (int)$_POST['price'];
    $img_url = trim($_POST['image_url']);

    $final_img = $img_url;

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $tmp_name  = $_FILES['image_file']['tmp_name'];
        $orig_name = $_FILES['image_file']['name'];
        $ext       = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $allowed   = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (in_array($ext, $allowed)) {
            $new_name = 'prod_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($tmp_name, $upload_dir . $new_name)) {
                $final_img = 'uploads/' . $new_name;
            } else {
                $err = "Gagal menyimpan file foto ke folder uploads.";
            }
        } else {
            $err = "Format file tidak didukung. Gunakan JPG, JPEG, PNG, WEBP, atau GIF.";
        }
    }

    if (empty($final_img) && empty($err)) {
        $err = "Silakan upload file foto atau masukkan link URL gambar.";
    }

    if (empty($err)) {
        $final_img_esc = mysqli_real_escape_string($conn, $final_img);
        mysqli_query($conn, "INSERT INTO products (series, name, storage, condition_status, battery_health, price, image_url) VALUES ('$series', '$name', '$storage', '$cond', '$bh', $price, '$final_img_esc')");
        $msg = "Produk berhasil ditambahkan!";
        $tab = 'produk';
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $q = mysqli_query($conn, "SELECT image_url FROM products WHERE id=$id");
    if ($r = mysqli_fetch_assoc($q)) {
        if (strpos($r['image_url'], 'uploads/') === 0 && file_exists(__DIR__ . '/' . $r['image_url'])) {
            unlink(__DIR__ . '/' . $r['image_url']);
        }
    }
    mysqli_query($conn, "DELETE FROM products WHERE id=$id");
    header("Location: admin.php?tab=produk");
    exit;
}

if (isset($_GET['delete_order'])) {
    $oid = (int)$_GET['delete_order'];
    mysqli_query($conn, "DELETE FROM orders WHERE id=$oid");
    header("Location: admin.php?tab=pesanan");
    exit;
}

$products      = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
$orders        = mysqli_query($conn, "SELECT * FROM orders ORDER BY id DESC");
$total_produk  = mysqli_num_rows($products);
$total_pesanan = mysqli_num_rows($orders);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - TONGGA iSTORE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <a href="index.php" class="brand"><?= brandLogoHTML() ?></a>
            <div class="sidebar-menu">
                <a href="admin.php?tab=tambah" class="side-link <?= $tab === 'tambah' ? 'active' : '' ?>">
                    <span>➕ Tambah Produk</span>
                </a>
                <a href="admin.php?tab=produk" class="side-link <?= $tab === 'produk' ? 'active' : '' ?>">
                    <span>📦 Daftar Produk</span>
                    <span class="side-badge"><?= $total_produk ?></span>
                </a>
                <a href="admin.php?tab=pesanan" class="side-link <?= $tab === 'pesanan' ? 'active' : '' ?>">
                    <span>🧾 Riwayat Pesanan</span>
                    <span class="side-badge"><?= $total_pesanan ?></span>
                </a>
                <hr style="border:none; border-top:1px solid var(--border); margin:0.8rem 0;">
                <a href="index.php" class="side-link"><span>🏠 Lihat Toko</span></a>
                <a href="logout.php" class="side-link" style="color:#fca5a5;"><span>🚪 Logout</span></a>
            </div>
            <div style="font-size:0.78rem; color:var(--muted); padding-top:1rem;">
                Login sebagai: <strong style="color:#fff;"><?= htmlspecialchars($_SESSION['username']) ?></strong>
            </div>
        </aside>

        <main class="main-content">
            <?php if ($msg): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <?php if ($tab === 'tambah'): ?>
                <h2 style="margin-bottom:0.3rem;">Tambah Produk Baru</h2>
                <p style="color:var(--muted); margin-bottom:1.5rem;">Pilih kategori &amp; seri produk, lalu upload foto ukuran bebas dari laptop/HP atau gunakan link URL.</p>

                <div class="auth-card" style="max-width:600px;">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="add_product" value="1">
                        <input type="hidden" name="series" id="finalSeries" value="iPhone - iPhone 13 Series">

                        <div class="form-group">
                            <label>Kategori Utama</label>
                            <select id="mainCategory" class="form-control" onchange="updateSeriesOptions()" required>
                                <option value="iPhone">iPhone</option>
                                <option value="iPad">iPad</option>
                                <option value="MacBook">MacBook</option>
                                <option value="Apple Watch">Apple Watch</option>
                                <option value="Aksesoris">Aksesoris</option>
                                <option value="Lainnya">Lainnya (Ketik Sendiri)</option>
                            </select>
                        </div>

                        <div class="form-group" id="subSeriesGroup">
                            <label>Seri / Model</label>
                            <select id="subSeries" class="form-control" onchange="syncFinalSeries()" required></select>
                        </div>

                        <div class="form-group" id="customSeriesGroup" style="display:none;">
                            <label>Tulis Kategori / Seri Bebas</label>
                            <input type="text" id="customSeries" class="form-control" placeholder="Contoh: Samsung - S24 Ultra" oninput="syncFinalSeries()">
                        </div>

                        <div class="form-group">
                            <label>Nama Produk Lengkap</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: iPhone 15 Pro Max / iPad Air M2" required>
                        </div>
                        <div class="form-group">
                            <label>Varian / Spesifikasi</label>
                            <input type="text" name="storage" class="form-control" placeholder="Contoh: 256GB / Wi-Fi + Cellular" required>
                        </div>
                        <div class="form-group">
                            <label>Kondisi</label>
                            <input type="text" name="condition_status" class="form-control" placeholder="Contoh: Baru / Mulus 98%" required>
                        </div>
                        <div class="form-group">
                            <label>Info Tambahan (BH / Garansi)</label>
                            <input type="text" name="battery_health" class="form-control" placeholder="Contoh: BH 92% / Garansi iBox" required>
                        </div>
                        <div class="form-group">
                            <label>Harga (Angka saja)</label>
                            <input type="number" name="price" class="form-control" placeholder="Contoh: 12500000" required>
                        </div>
                        <div class="form-group">
                            <label>Upload File Foto (Rekomendasi — Bebas Ukuran Pixel)</label>
                            <input type="file" name="image_file" class="form-control" accept="image/*">
                            <div class="upload-hint">Otomatis rapi menyesuaikan kartu produk (JPG, PNG, WEBP, GIF).</div>
                        </div>
                        <div class="form-group">
                            <label>Atau Link URL Foto (Opsional jika sudah upload file)</label>
                            <input type="text" name="image_url" class="form-control" placeholder="https://...">
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Simpan Produk</button>
                    </form>
                </div>

            <?php elseif ($tab === 'produk'): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.2rem;">
                    <div>
                        <h2>Daftar Produk Toko</h2>
                        <p style="color:var(--muted);">Total <?= $total_produk ?> produk aktif di katalog.</p>
                    </div>
                    <a href="admin.php?tab=tambah" class="btn btn-primary">+ Tambah Produk</a>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Produk</th>
                                <th>Detail</th>
                                <th>Harga</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_produk === 0): ?>
                                <tr><td colspan="5" style="text-align:center; color:var(--muted); padding:1.5rem;">Belum ada produk.</td></tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($products)): ?>
                                    <tr>
                                        <td><img src="<?= htmlspecialchars($row['image_url']) ?>" class="thumb" onerror="this.src='https://via.placeholder.com/60/141822/94a3b8?text=IMG'"></td>
                                        <td>
                                            <strong><?= htmlspecialchars($row['name']) ?></strong><br>
                                            <small style="color:var(--muted);"><?= htmlspecialchars($row['series']) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($row['storage']) ?><br>
                                            <small style="color:#6ee7b7;"><?= htmlspecialchars($row['battery_health']) ?></small>
                                        </td>
                                        <td><strong><?= formatRupiah($row['price']) ?></strong></td>
                                        <td>
                                            <a href="admin.php?delete=<?= $row['id'] ?>" class="btn btn-danger" onclick="return confirm('Hapus produk ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($tab === 'pesanan'): ?>
                <h2 style="margin-bottom:0.3rem;">Riwayat Pesanan Masuk</h2>
                <p style="color:var(--muted); margin-bottom:1.2rem;">Daftar pesanan pembeli yang melakukan checkout via WhatsApp atau Cetak Nota.</p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Invoice / Waktu</th>
                                <th>Pembeli</th>
                                <th>Rincian Produk</th>
                                <th>Total</th>
                                <th>Metode</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_pesanan === 0): ?>
                                <tr><td colspan="6" style="text-align:center; color:var(--muted); padding:1.5rem;">Belum ada pesanan masuk.</td></tr>
                            <?php else: ?>
                                <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($o['invoice_no']) ?></strong><br>
                                            <small style="color:var(--muted);"><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($o['buyer_name']) ?></td>
                                        <td style="white-space:pre-line; font-size:0.84rem; color:#cbd5e1;"><?= htmlspecialchars($o['items_summary']) ?></td>
                                        <td><strong><?= formatRupiah($o['total_price']) ?></strong></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($o['order_method']) ?></span></td>
                                        <td>
                                            <a href="admin.php?delete_order=<?= $o['id'] ?>" class="btn btn-danger" onclick="return confirm('Hapus riwayat pesanan ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        const seriesData = {
            "iPhone": [
                "iPhone SE", "iPhone X / XR / XS",
                "iPhone 11 Series", "iPhone 12 Series",
                "iPhone 13 Series", "iPhone 14 Series",
                "iPhone 15 Series", "iPhone 16 Series"
            ],
            "iPad": ["iPad Regular", "iPad Mini", "iPad Air", "iPad Pro"],
            "MacBook": ["MacBook Air", "MacBook Pro"],
            "Apple Watch": ["Watch SE", "Watch Series", "Watch Ultra"],
            "Aksesoris": ["Charger & Kabel", "AirPods / Audio", "Case & Tempered Glass", "Apple Pencil & Keyboard"]
        };

        function updateSeriesOptions() {
            const cat = document.getElementById("mainCategory").value;
            const subGroup = document.getElementById("subSeriesGroup");
            const subSelect = document.getElementById("subSeries");
            const customGroup = document.getElementById("customSeriesGroup");

            if (cat === "Lainnya") {
                subGroup.style.display = "none";
                customGroup.style.display = "block";
                subSelect.required = false;
                document.getElementById("customSeries").required = true;
            } else {
                subGroup.style.display = "block";
                customGroup.style.display = "none";
                subSelect.required = true;
                document.getElementById("customSeries").required = false;
                subSelect.innerHTML = seriesData[cat].map(s => `<option value="${s}">${s}</option>`).join("");
            }
            syncFinalSeries();
        }

        function syncFinalSeries() {
            const cat = document.getElementById("mainCategory").value;
            const finalInput = document.getElementById("finalSeries");
            if (cat === "Lainnya") {
                finalInput.value = document.getElementById("customSeries").value.trim() || "Lainnya";
            } else {
                finalInput.value = `${cat} - ${document.getElementById("subSeries").value}`;
            }
        }

        document.addEventListener("DOMContentLoaded", () => {
            if (document.getElementById("mainCategory")) {
                updateSeriesOptions();
            }
        });
    </script>
</body>
</html>