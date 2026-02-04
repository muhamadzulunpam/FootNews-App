<?php
session_start();
require_once '../config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Ambil ID berita dari URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: manage_berita.php");
    exit();
}

$id_berita = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data berita yang akan diedit
$query_berita = "SELECT b.*, k.nama_kategori 
                 FROM berita b 
                 JOIN kategori k ON b.id_kategori = k.id_kategori 
                 WHERE b.id_berita = '$id_berita'";
$result_berita = mysqli_query($conn, $query_berita);

if (mysqli_num_rows($result_berita) == 0) {
    header("Location: manage_berita.php?error=Berita tidak ditemukan");
    exit();
}

$berita = mysqli_fetch_assoc($result_berita);

// Ambil data kategori untuk dropdown
$query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori";
$result_kategori = mysqli_query($conn, $query_kategori);

// Proses form edit berita
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_kategori = mysqli_real_escape_string($conn, $_POST['id_kategori']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi_berita = mysqli_real_escape_string($conn, $_POST['isi_berita']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Generate slug dari judul
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $judul)));
    
    // Handle upload gambar baru (jika ada)
    $gambar = $berita['gambar']; // Default ke gambar lama
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['gambar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '_' . preg_replace('/[^A-Za-z0-9\.]/', '', $filename);
            $upload_path = '../assets/' . $new_filename;
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                // Hapus gambar lama jika bukan default
                if ($gambar && file_exists('../assets/' . $gambar) && $gambar != '692f1e1b1199d_download.jpg') {
                    unlink('../assets/' . $gambar);
                }
                $gambar = $new_filename;
            }
        }
    }
    
    // Update data di database
    $query = "UPDATE berita SET 
              id_kategori = '$id_kategori',
              judul = '$judul',
              isi_berita = '$isi_berita',
              gambar = '$gambar',
              status = '$status',
              slug = '$slug'
              WHERE id_berita = '$id_berita'";
    
    if (mysqli_query($conn, $query)) {
        $success = "Berita berhasil diperbarui!";
        header("Location: manage_berita.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Gagal memperbarui berita: " . mysqli_error($conn);
    }
}

// Proses hapus gambar
if (isset($_GET['action']) && $_GET['action'] == 'hapus_gambar') {
    if ($berita['gambar'] && file_exists('../assets/' . $berita['gambar']) && $berita['gambar'] != '692f1e1b1199d_download.jpg') {
        unlink('../assets/' . $berita['gambar']);
        $update_gambar = "UPDATE berita SET gambar = '692f1e1b1199d_download.jpg' WHERE id_berita = '$id_berita'";
        if (mysqli_query($conn, $update_gambar)) {
            $berita['gambar'] = '692f1e1b1199d_download.jpg';
            $success = "Gambar berhasil dihapus!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Berita - Admin Portal</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Summernote CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #f8f9fa;
            --accent-color: #ff6b00;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--primary-color), #0d47a1);
            color: white;
            position: fixed;
            width: 250px;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .sidebar-brand {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-brand h3 {
            margin: 0;
            font-weight: 700;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
            border-left: 3px solid var(--accent-color);
        }
        
        .sidebar-menu i {
            width: 25px;
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .navbar-top {
            background-color: white;
            border-radius: 10px;
            padding: 15px 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 0;
        }
        
        .form-container {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .form-label {
            font-weight: 600;
            color: #555;
        }
        
        .required::after {
            content: " *";
            color: #dc3545;
        }
        
        .image-preview-container {
            margin-top: 20px;
        }
        
        .current-image {
            max-width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #eee;
            margin-bottom: 10px;
        }
        
        .image-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn-image-action {
            flex: 1;
            padding: 8px;
            font-size: 0.9rem;
        }
        
        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid var(--primary-color);
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .info-box h6 {
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .info-box ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
        
        .info-box li {
            margin-bottom: 5px;
            color: #666;
        }
        
        .stat-badge {
            background-color: #e9ecef;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            color: #495057;
            margin-right: 10px;
            margin-bottom: 10px;
            display: inline-block;
        }
        
        .stat-badge i {
            margin-right: 5px;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-brand h3, .sidebar-menu span {
                display: none;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 1.3rem;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .sidebar {
                display: none;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .image-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h3><i class="fas fa-futbol me-2"></i>FootNews</h3>
            <small class="text-white-50">Admin Panel</small>
        </div>
        
        <div class="sidebar-menu">
            <a href="index.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="manage_berita.php">
                <i class="fas fa-newspaper"></i>
                <span>Berita</span>
            </a>
            <a href="tambah_berita.php">
                <i class="fas fa-plus-circle"></i>
                <span>Tambah Berita</span>
            </a>
            <a href="manage_kategori.php">
                <i class="fas fa-list"></i>
                <span>Kategori</span>
            </a>
            <a href="manage_komentar.php">
                <i class="fas fa-comments"></i>
                <span>Komentar</span>
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar Top -->
        <div class="navbar-top">
            <h4 class="page-title">Edit Berita</h4>
            <div>
                <a href="../berita.php?slug=<?php echo $berita['slug']; ?>" target="_blank" class="btn btn-outline-primary btn-sm me-2">
                    <i class="fas fa-eye me-1"></i>Lihat
                </a>
                <a href="manage_berita.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Kembali
                </a>
            </div>
        </div>
        
        <!-- Alert Messages -->
        <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Informasi Berita -->
        <div class="info-box mb-4">
            <h6><i class="fas fa-info-circle me-2"></i>Informasi Berita</h6>
            <div class="d-flex flex-wrap">
                <span class="stat-badge">
                    <i class="far fa-calendar"></i> Dibuat: <?php echo date("d M Y, H:i", strtotime($berita['tanggal_publish'])); ?>
                </span>
                <span class="stat-badge">
                    <i class="far fa-eye"></i> Views: <?php echo $berita['views']; ?>
                </span>
                <span class="stat-badge">
                    <i class="fas fa-tag"></i> Kategori: <?php echo htmlspecialchars($berita['nama_kategori']); ?>
                </span>
                <span class="stat-badge">
                    <i class="fas fa-link"></i> Slug: <?php echo htmlspecialchars($berita['slug']); ?>
                </span>
                <span class="stat-badge">
                    <i class="fas fa-toggle-<?php echo ($berita['status'] == 'publish') ? 'on' : 'off'; ?>"></i> 
                    Status: <?php echo ucfirst($berita['status']); ?>
                </span>
            </div>
        </div>
        
        <!-- Form Edit Berita -->
        <div class="form-container">
            <form method="POST" action="" enctype="multipart/form-data" id="formEditBerita">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="mb-4">
                            <label for="judul" class="form-label required">Judul Berita</label>
                            <input type="text" class="form-control form-control-lg" id="judul" name="judul" 
                                   value="<?php echo htmlspecialchars($berita['judul']); ?>" 
                                   placeholder="Masukkan judul berita" required>
                            <div class="form-text">
                                Judul yang menarik akan meningkatkan pembaca. <span id="slugPreview"></span>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="isi_berita" class="form-label required">Isi Berita</label>
                            <textarea class="form-control" id="isi_berita" name="isi_berita" rows="15" required><?php echo htmlspecialchars($berita['isi_berita']); ?></textarea>
                            <div class="form-text">Gunakan editor untuk memformat teks dengan baik.</div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="mb-4">
                            <label for="id_kategori" class="form-label required">Kategori</label>
                            <select class="form-select" id="id_kategori" name="id_kategori" required>
                                <option value="">Pilih Kategori</option>
                                <?php 
                                mysqli_data_seek($result_kategori, 0);
                                while($kategori = mysqli_fetch_assoc($result_kategori)): 
                                ?>
                                <option value="<?php echo $kategori['id_kategori']; ?>"
                                    <?php echo ($berita['id_kategori'] == $kategori['id_kategori']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="status" class="form-label required">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="draft" <?php echo ($berita['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                <option value="publish" <?php echo ($berita['status'] == 'publish') ? 'selected' : ''; ?>>Publish</option>
                            </select>
                            <div class="form-text">Draft: Simpan tanpa publikasi. Publish: Tampilkan di website.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="gambar" class="form-label">Gambar Berita Baru</label>
                            <input type="file" class="form-control" id="gambar" name="gambar" 
                                   accept="image/*" onchange="previewNewImage(this)">
                            <div class="form-text">Unggah gambar baru untuk mengganti yang lama. Maksimal 2MB.</div>
                            
                            <!-- Preview Gambar Baru -->
                            <div class="image-preview-container d-none" id="newImagePreview">
                                <h6 class="mt-3 mb-2">Preview Gambar Baru:</h6>
                                <div class="current-image-container">
                                    <img id="newImagePreviewImg" class="current-image" alt="Preview Gambar Baru">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Gambar Saat Ini -->
                        <div class="mb-4">
                            <label class="form-label">Gambar Saat Ini</label>
                            <div class="image-preview-container">
                                <?php if($berita['gambar'] && file_exists('../assets/' . $berita['gambar'])): ?>
                                <img src="../asstes/<?php echo $berita['gambar']; ?>" 
                                     alt="Gambar Saat Ini" 
                                     class="current-image"
                                     onerror="this.src='../assets/692f1e1b1199d_download.jpg'">
                                <?php else: ?>
                                <img src="../assets/692f1e1b1199d_download.jpg" 
                                     alt="Gambar Default" 
                                     class="current-image">
                                <?php endif; ?>
                                
                                <div class="image-actions">
                                    <a href="edit_berita.php?id=<?php echo $id_berita; ?>&action=hapus_gambar" 
                                       class="btn btn-outline-danger btn-image-action"
                                       onclick="return confirm('Yakin ingin menghapus gambar ini?')">
                                        <i class="fas fa-trash me-1"></i>Hapus
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary btn-image-action" 
                                            onclick="document.getElementById('gambar').click()">
                                        <i class="fas fa-sync me-1"></i>Ganti
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save me-2"></i>Simpan Perubahan
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="fas fa-redo me-2"></i>Reset Perubahan
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Komentar Terkait -->
        <div class="form-container mt-4">
            <h5 class="mb-3"><i class="fas fa-comments me-2"></i>Komentar Terkait</h5>
            
            <?php
            // Ambil komentar untuk berita ini
            $query_komentar = "SELECT COUNT(*) as total FROM komentar WHERE id_berita = '$id_berita'";
            $result_komentar = mysqli_query($conn, $query_komentar);
            $total_komentar = mysqli_fetch_assoc($result_komentar);
            
            $query_komentar_pending = "SELECT COUNT(*) as total FROM komentar WHERE id_berita = '$id_berita' AND status = 'pending'";
            $result_komentar_pending = mysqli_query($conn, $query_komentar_pending);
            $total_komentar_pending = mysqli_fetch_assoc($result_komentar_pending);
            ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="alert alert-info">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="mb-1">Total Komentar</h6>
                                <p class="mb-0 fs-4"><?php echo $total_komentar['total']; ?></p>
                            </div>
                            <div class="text-end">
                                <h6 class="mb-1">Menunggu</h6>
                                <p class="mb-0 fs-4 text-warning"><?php echo $total_komentar_pending['total']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-grid">
                        <a href="manage_komentar.php?filter_berita=<?php echo $id_berita; ?>" 
                           class="btn btn-outline-primary">
                            <i class="fas fa-comment-dots me-2"></i>Kelola Komentar
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tips Edit Berita -->
        <div class="form-container mt-4">
            <h5 class="mb-3"><i class="fas fa-lightbulb me-2"></i>Tips Editing</h5>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="d-flex">
                        <div class="me-3">
                            <i class="fas fa-search fa-lg text-primary"></i>
                        </div>
                        <div>
                            <h6>SEO Optimization</h6>
                            <p class="text-muted mb-0">Pastikan judul mengandung kata kunci utama dan slug URL relevan.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="d-flex">
                        <div class="me-3">
                            <i class="fas fa-mobile-alt fa-lg text-success"></i>
                        </div>
                        <div>
                            <h6>Mobile Friendly</h6>
                            <p class="text-muted mb-0">Gunakan paragraf pendek dan gambar yang responsif untuk pengguna mobile.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="d-flex">
                        <div class="me-3">
                            <i class="fas fa-share-alt fa-lg text-warning"></i>
                        </div>
                        <div>
                            <h6>Social Sharing</h6>
                            <p class="text-muted mb-0">Gambar yang menarik akan meningkatkan engagement di media sosial.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Summernote JS -->
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    
    <script>
        // Inisialisasi Summernote
        $(document).ready(function() {
            $('#isi_berita').summernote({
                height: 400,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });
        });
        
        // Preview gambar baru sebelum upload
        function previewNewImage(input) {
            const previewContainer = document.getElementById('newImagePreview');
            const previewImg = document.getElementById('newImagePreviewImg');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewContainer.classList.remove('d-none');
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                previewContainer.classList.add('d-none');
            }
        }
        
        // Auto-generate slug dari judul
        document.getElementById('judul').addEventListener('input', function() {
            const judul = this.value;
            const slug = generateSlug(judul);
            document.getElementById('slugPreview').innerHTML = `<br>Slug: <code>${slug}</code>`;
        });
        
        // Fungsi untuk generate slug
        function generateSlug(text) {
            return text
                .toLowerCase()
                .replace(/[^\w\s]/gi, '')
                .replace(/\s+/g, '-')
                .trim();
        }
        
        // Tampilkan slug saat ini
        document.addEventListener('DOMContentLoaded', function() {
            const judul = document.getElementById('judul').value;
            const slug = generateSlug(judul);
            document.getElementById('slugPreview').innerHTML = `<br>Slug: <code>${slug}</code>`;
        });
        
        // Validasi form sebelum submit
        document.getElementById('formEditBerita').addEventListener('submit', function(e) {
            const judul = document.getElementById('judul').value.trim();
            const kategori = document.getElementById('id_kategori').value;
            
            if (judul.length < 10) {
                e.preventDefault();
                alert('Judul harus minimal 10 karakter!');
                return false;
            }
            
            if (!kategori) {
                e.preventDefault();
                alert('Silakan pilih kategori!');
                return false;
            }
            
            // Validasi ukuran file (maks 2MB)
            const fileInput = document.getElementById('gambar');
            if (fileInput.files[0]) {
                const fileSize = fileInput.files[0].size / 1024 / 1024; // dalam MB
                if (fileSize > 2) {
                    e.preventDefault();
                    alert('Ukuran file maksimal 2MB!');
                    return false;
                }
            }
            
            // Konfirmasi jika mengubah status dari publish ke draft
            const currentStatus = "<?php echo $berita['status']; ?>";
            const newStatus = document.getElementById('status').value;
            
            if (currentStatus === 'publish' && newStatus === 'draft') {
                if (!confirm('Mengubah status dari Publish ke Draft akan menyembunyikan berita dari website. Lanjutkan?')) {
                    e.preventDefault();
                    return false;
                }
            }
            
            return true;
        });
        
        // Reset form dengan konfirmasi
        const resetButton = document.querySelector('button[type="reset"]');
        resetButton.addEventListener('click', function(e) {
            if (!confirm('Yakin ingin mengembalikan semua perubahan? Semua data akan kembali ke nilai semula.')) {
                e.preventDefault();
            }
        });
        
        // Auto-hide alert setelah 5 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(() => bsAlert.close(), 5000);
            });
        }, 100);
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>