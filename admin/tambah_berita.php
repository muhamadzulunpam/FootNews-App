<?php
session_start();
require_once '../config.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Ambil data kategori untuk dropdown
$query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori";
$result_kategori = mysqli_query($conn, $query_kategori);

// Proses form tambah berita
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_kategori = mysqli_real_escape_string($conn, $_POST['id_kategori']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi_berita = mysqli_real_escape_string($conn, $_POST['isi_berita']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $id_admin = 1; // Admin yang login
    
    // Generate slug dari judul
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $judul)));
    
    // Handle upload gambar
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['gambar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '_' . preg_replace('/[^A-Za-z0-9\.]/', '', $filename);
            $upload_path = '../assets/' . $new_filename;
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                $gambar = $new_filename;
            }
        }
    }
    
    // Insert ke database
    $query = "INSERT INTO berita (id_kategori, id_admin, judul, isi_berita, gambar, tanggal_publish, status, slug) 
              VALUES ('$id_kategori', '$id_admin', '$judul', '$isi_berita', '$gambar', NOW(), '$status', '$slug')";
    
    if (mysqli_query($conn, $query)) {
        $success = "Berita berhasil ditambahkan!";
        header("Location: manage_berita.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Gagal menambahkan berita: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Berita - Admin Portal</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Summernote CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        /* Gunakan style yang sama dengan manage_berita.php */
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
        
        .image-preview {
            width: 100%;
            max-width: 300px;
            height: 200px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-top: 10px;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }
        
        .preview-placeholder {
            color: #999;
            text-align: center;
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
            <a href="tambah_berita.php" class="active">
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
            <h4 class="page-title">Tambah Berita Baru</h4>
            <a href="manage_berita.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
        
        <!-- Alert Messages -->
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Form Tambah Berita -->
        <div class="form-container">
            <form method="POST" action="" enctype="multipart/form-data" id="formTambahBerita">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-4">
                            <label for="judul" class="form-label required">Judul Berita</label>
                            <input type="text" class="form-control form-control-lg" id="judul" name="judul" 
                                   placeholder="Masukkan judul berita" required>
                            <div class="form-text">Judul yang menarik akan meningkatkan pembaca.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="isi_berita" class="form-label required">Isi Berita</label>
                            <textarea class="form-control" id="isi_berita" name="isi_berita" rows="15" required></textarea>
                            <div class="form-text">Gunakan editor untuk memformat teks dengan baik.</div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-4">
                            <label for="id_kategori" class="form-label required">Kategori</label>
                            <select class="form-select" id="id_kategori" name="id_kategori" required>
                                <option value="">Pilih Kategori</option>
                                <?php while($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                                <option value="<?php echo $kategori['id_kategori']; ?>">
                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="status" class="form-label required">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="draft">Draft</option>
                                <option value="publish" selected>Publish</option>
                            </select>
                            <div class="form-text">Draft: Simpan tanpa publikasi. Publish: Tampilkan di website.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="gambar" class="form-label required">Gambar Berita</label>
                            <input type="file" class="form-control" id="gambar" name="gambar" 
                                   accept="image/*" required onchange="previewImage(this)">
                            <div class="form-text">Ukuran maksimal 2MB. Format: JPG, PNG, GIF.</div>
                            
                            <div class="image-preview mt-3" id="imagePreview">
                                <div class="preview-placeholder">
                                    <i class="fas fa-image fa-3x mb-2"></i>
                                    <p>Preview gambar akan muncul di sini</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-5">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save me-2"></i>Simpan Berita
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="fas fa-redo me-2"></i>Reset Form
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Form Guidelines -->
        <div class="mt-4">
            <div class="alert alert-info">
                <h6><i class="fas fa-info-circle me-2"></i>Panduan Penulisan Berita</h6>
                <ul class="mb-0">
                    <li>Gunakan judul yang menarik dan relevan dengan isi berita</li>
                    <li>Pilih kategori yang sesuai untuk memudahkan pengorganisasian</li>
                    <li>Gunakan gambar dengan kualitas baik dan relevan dengan berita</li>
                    <li>Periksa kembali tulisan sebelum dipublikasikan</li>
                    <li>Gunakan fitur "Draft" untuk menyimpan berita yang belum siap dipublikasikan</li>
                </ul>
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
        
        // Preview gambar sebelum upload
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.innerHTML = `
                    <div class="preview-placeholder">
                        <i class="fas fa-image fa-3x mb-2"></i>
                        <p>Preview gambar akan muncul di sini</p>
                    </div>
                `;
            }
        }
        
        // Validasi form sebelum submit
        document.getElementById('formTambahBerita').addEventListener('submit', function(e) {
            const judul = document.getElementById('judul').value.trim();
            const kategori = document.getElementById('id_kategori').value;
            const gambar = document.getElementById('gambar').value;
            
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
            
            if (!gambar) {
                e.preventDefault();
                alert('Silakan pilih gambar!');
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
            
            return true;
        });
        
        // Auto-generate slug dari judul
        document.getElementById('judul').addEventListener('input', function() {
            const slug = this.value
                .toLowerCase()
                .replace(/[^\w\s]/gi, '')
                .replace(/\s+/g, '-')
                .trim();
            
            // Update slug preview (jika ada elemen untuk slug)
            const slugPreview = document.getElementById('slugPreview');
            if (slugPreview) {
                slugPreview.textContent = slug;
            }
        });
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>