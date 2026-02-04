<?php
require_once 'config.php';


// Ambil slug dari URL
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

// Query untuk mengambil data berita berdasarkan slug
$query = "SELECT b.*, k.nama_kategori, a.nama_lengkap 
          FROM berita b 
          JOIN kategori k ON b.id_kategori = k.id_kategori 
          JOIN admin a ON b.id_admin = a.id_admin 
          WHERE b.slug = '$slug' AND b.status = 'publish'";
$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    // Redirect ke halaman 404 jika berita tidak ditemukan
    header("Location: 404.php");
    exit();
}

$berita = mysqli_fetch_assoc($result);

// Update jumlah view
$id_berita = $berita['id_berita'];
$update_view = "UPDATE berita SET views = views + 1 WHERE id_berita = $id_berita";
mysqli_query($conn, $update_view);

// Ambil berita terkait (dari kategori yang sama)
$id_kategori = $berita['id_kategori'];
$query_terkait = "SELECT * FROM berita WHERE id_kategori = $id_kategori AND id_berita != $id_berita AND status = 'publish' ORDER BY tanggal_publish DESC LIMIT 3";
$result_terkait = mysqli_query($conn, $query_terkait);

// Ambil komentar untuk berita ini
$query_komentar = "SELECT * FROM komentar WHERE id_berita = $id_berita AND status = 'approved' ORDER BY tanggal DESC";
$result_komentar = mysqli_query($conn, $query_komentar);

$tanggal = date("d F Y, H:i", strtotime($berita['tanggal_publish']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $berita['judul']; ?> - Portal Berita Sepakbola</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Gunakan style yang sama dengan index.php */
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #f8f9fa;
            --accent-color: #ff6b00;
            --dark-color: #202124;
            --light-color: #f8f9fa;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
            font-size: 1.5rem;
        }
        
        .article-header {
            background-color: white;
            padding: 40px 0;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .article-title {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .article-meta {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 20px;
        }
        
        .article-meta span {
            margin-right: 20px;
        }
        
        .article-meta i {
            color: var(--primary-color);
            margin-right: 5px;
        }
        
        .article-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .article-content {
            font-size: 1.1rem;
            line-height: 1.8;
            margin-bottom: 40px;
        }
        
        .article-content p {
            margin-bottom: 20px;
        }
        
        .sidebar-title {
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--accent-color);
        }
        
        .related-article {
            display: flex;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .related-img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 15px;
        }
        
        .related-title {
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .related-title a {
            color: var(--dark-color);
            text-decoration: none;
        }
        
        .related-title a:hover {
            color: var(--primary-color);
        }
        
        .comment-section {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-top: 40px;
        }
        
        .comment {
            border-bottom: 1px solid #eee;
            padding: 20px 0;
        }
        
        .comment:last-child {
            border-bottom: none;
        }
        
        .comment-author {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .comment-date {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        .comment-text {
            line-height: 1.6;
        }
        
        .category-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .footer {
            background-color: var(--dark-color);
            color: white;
            padding: 40px 0 20px;
            margin-top: 60px;
        }
        
        @media (max-width: 768px) {
            .article-image {
                height: 250px;
            }
            
            .article-title {
                font-size: 1.5rem;
            }
        }
        .form-control.is-valid {
    border-color: #198754;
    padding-right: calc(1.5em + .75rem);
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%23198754' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(.375em + .1875rem) center;
    background-size: calc(.75em + .375rem) calc(.75em + .375rem);
}

.form-control.is-invalid {
    border-color: #dc3545;
    padding-right: calc(1.5em + .75rem);
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(.375em + .1875rem) center;
    background-size: calc(.75em + .375rem) calc(.75em + .375rem);
}

.spinner-border {
    vertical-align: middle;
}
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-futbol me-2"></i>FootNews
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kategori.php?id=<?php echo $berita['id_kategori']; ?>"><?php echo $berita['nama_kategori']; ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tentang.php">Tentang</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <a href="admin/login.php" class="btn btn-outline-primary me-2">Login Admin</a>
                    <form class="d-flex" action="cari.php" method="GET">
                        <input class="form-control me-2" type="search" name="q" placeholder="Cari berita..." aria-label="Search">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Tambahkan kode ini setelah navbar di berita.php -->
<?php
// Tampilkan pesan sukses atau error
if (isset($_GET['success'])) {
    echo '<div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                ' . htmlspecialchars($_GET['success']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          </div>';
}

if (isset($_GET['error'])) {
    echo '<div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                ' . htmlspecialchars($_GET['error']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          </div>';
}
?>

    <!-- Article Header -->
    <div class="article-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <span class="category-badge"><?php echo $berita['nama_kategori']; ?></span>
                    <h1 class="article-title"><?php echo $berita['judul']; ?></h1>
                    <div class="article-meta">
                        <span><i class="far fa-calendar"></i> <?php echo $tanggal; ?></span>
                        <span><i class="far fa-user"></i> <?php echo $berita['nama_lengkap']; ?></span>
                        <span><i class="far fa-eye"></i> <?php echo $berita['views']+1; ?> views</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Article Content -->
    <div class="container">
        <div class="row">
            <!-- Main Article -->
            <div class="col-lg-8">
                <img src="assets/<?php echo $berita['gambar']; ?>" alt="<?php echo $berita['judul']; ?>" class="article-image">
                
                <div class="article-content">
                    <?php echo nl2br($berita['isi_berita']); ?>
                </div>
                
                <!-- Komentar -->
                <div class="comment-section">
                    <h3 class="sidebar-title">Komentar (<?php echo mysqli_num_rows($result_komentar); ?>)</h3>
                    
                    <?php if(mysqli_num_rows($result_komentar) > 0): ?>
                        <?php while($komentar = mysqli_fetch_assoc($result_komentar)): 
                            $tanggal_komentar = date("d M Y, H:i", strtotime($komentar['tanggal']));
                        ?>
                        <div class="comment">
                            <div class="comment-author"><?php echo $komentar['nama']; ?></div>
                            <div class="comment-date"><?php echo $tanggal_komentar; ?></div>
                            <div class="comment-text"><?php echo nl2br($komentar['isi_komentar']); ?></div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">Belum ada komentar untuk berita ini.</p>
                    <?php endif; ?>
        
                    <!-- Form Komentar -->
                    <h4 class="mt-5 mb-4">Tambah Komentar</h4>
                    <form action="proses_komentar.php" method="POST" id="formKomentar">
                        <input type="hidden" name="id_berita" value="<?php echo $id_berita; ?>">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nama" class="form-label">Nama <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nama" name="nama" required 
                                        minlength="3" maxlength="100" 
                                        placeholder="Masukkan nama lengkap">
                                    <div class="invalid-feedback" id="namaError"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                        placeholder="nama@contoh.com">
                                    <div class="invalid-feedback" id="emailError"></div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-4">
                            <label for="komentar" class="form-label">Komentar <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="komentar" name="komentar" rows="4" required 
                                    minlength="10" maxlength="1000" 
                                    placeholder="Tulis komentar Anda di sini..."></textarea>
                            <small class="form-text text-muted">Minimal 10 karakter. Komentar akan ditampilkan setelah disetujui admin.</small>
                            <div class="invalid-feedback" id="komentarError"></div>
                        </div>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <span id="submitText">Kirim Komentar</span>
                            <span id="loadingSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sticky-top" style="top: 80px;">
                    <!-- Berita Terkait -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="sidebar-title">Berita Terkait</h5>
                            <?php if(mysqli_num_rows($result_terkait) > 0): ?>
                                <?php while($terkait = mysqli_fetch_assoc($result_terkait)): ?>
                                <div class="related-article">
                                    <img src="assets/<?php echo $terkait['gambar']; ?>" alt="<?php echo $terkait['judul']; ?>" class="related-img">
                                    <div>
                                        <h6 class="related-title">
                                            <a href="berita.php?slug=<?php echo $terkait['slug']; ?>"><?php echo $terkait['judul']; ?></a>
                                        </h6>
                                        <small class="text-muted"><?php echo date("d M Y", strtotime($terkait['tanggal_publish'])); ?></small>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">Tidak ada berita terkait.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Share -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="sidebar-title">Bagikan</h5>
                            <div class="d-flex">
                                <a href="#" class="btn btn-outline-primary me-2"><i class="fab fa-facebook-f"></i></a>
                                <a href="#" class="btn btn-outline-info me-2"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="btn btn-outline-danger me-2"><i class="fab fa-instagram"></i></a>
                                <a href="#" class="btn btn-outline-success"><i class="fab fa-whatsapp"></i></a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Info -->
                    <div class="card">
                        <div class="card-body">
                            <h5 class="sidebar-title">Info Penulis</h5>
                            <p>Berita ini ditulis oleh <strong><?php echo $berita['nama_lengkap']; ?></strong>, reporter sepakbola dengan pengalaman lebih dari 10 tahun meliput berbagai liga sepakbola di Eropa.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-futbol me-2"></i>FootNews</h5>
                    <p>Portal berita sepakbola terkini yang menyajikan informasi terpercaya seputar dunia sepakbola dari berbagai liga top dunia.</p>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Menu</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-white text-decoration-none">Beranda</a></li>
                        <li class="mb-2"><a href="tentang.php" class="text-white text-decoration-none">Tentang Kami</a></li>
                        <li class="mb-2"><a href="kontak.php" class="text-white text-decoration-none">Kontak</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Kategori Populer</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="kategori.php?id=1" class="text-white text-decoration-none">Liga Inggris</a></li>
                        <li class="mb-2"><a href="kategori.php?id=2" class="text-white text-decoration-none">Liga Spanyol</a></li>
                        <li class="mb-2"><a href="kategori.php?id=4" class="text-white text-decoration-none">Liga Champions</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h5>Kontak Kami</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2"></i> Jl. Sepakbola No. 123, Jakarta
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2"></i> (021) 1234-5678
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2"></i> info@footnews.com
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="mt-4 mb-4">
            <div class="row">
                <div class="col-md-6">
                    <p>&copy; 2023 FootNews. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script>
// Validasi form komentar
document.getElementById('formKomentar').addEventListener('submit', function(e) {
    let isValid = true;
    
    // Reset error messages
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    
    // Validasi nama
    const nama = document.getElementById('nama');
    if (nama.value.trim().length < 3) {
        nama.classList.add('is-invalid');
        document.getElementById('namaError').textContent = 'Nama minimal 3 karakter';
        isValid = false;
    }
    
    // Validasi email
    const email = document.getElementById('email');
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email.value)) {
        email.classList.add('is-invalid');
        document.getElementById('emailError').textContent = 'Format email tidak valid';
        isValid = false;
    }
    
    // Validasi komentar
    const komentar = document.getElementById('komentar');
    if (komentar.value.trim().length < 10) {
        komentar.classList.add('is-invalid');
        document.getElementById('komentarError').textContent = 'Komentar minimal 10 karakter';
        isValid = false;
    }
    
    if (!isValid) {
        e.preventDefault();
        return false;
    }
    
    // Tampilkan loading spinner
    document.getElementById('submitText').classList.add('d-none');
    document.getElementById('loadingSpinner').classList.remove('d-none');
    document.getElementById('submitBtn').disabled = true;
    
    return true;
});

// Validasi real-time untuk nama
document.getElementById('nama').addEventListener('input', function() {
    if (this.value.trim().length >= 3) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
    }
});

// Validasi real-time untuk email
document.getElementById('email').addEventListener('input', function() {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (emailPattern.test(this.value)) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
    }
});

// Validasi real-time untuk komentar
document.getElementById('komentar').addEventListener('input', function() {
    if (this.value.trim().length >= 10) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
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
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>