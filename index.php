<?php
require_once 'config.php';

// Ambil data berita terbaru
$query_berita_terbaru = "SELECT b.*, k.nama_kategori, a.nama_lengkap 
                         FROM berita b 
                         JOIN kategori k ON b.id_kategori = k.id_kategori 
                         JOIN admin a ON b.id_admin = a.id_admin 
                         WHERE b.status = 'publish' 
                         ORDER BY b.tanggal_publish DESC 
                         LIMIT 6";
$result_berita_terbaru = mysqli_query($conn, $query_berita_terbaru);

// Ambil berita populer
$query_berita_populer = "SELECT b.*, k.nama_kategori 
                         FROM berita b 
                         JOIN kategori k ON b.id_kategori = k.id_kategori 
                         WHERE b.status = 'publish' 
                         ORDER BY b.views DESC 
                         LIMIT 5";
$result_berita_populer = mysqli_query($conn, $query_berita_populer);

// Ambil semua kategori
$query_kategori = "SELECT * FROM kategori";
$result_kategori = mysqli_query($conn, $query_kategori);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Berita Sepakbola Online</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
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
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        /* Style untuk form pencarian dengan icon di dalam */
        .search-form {
            position: relative;
        }
        .search-form .form-control {
            padding-right: 40px; /* Memberi ruang untuk icon */
            border-radius: 20px;
            border: 1px solid #ced4da;
            transition: all 0.3s ease;
        }
        .search-form .form-control:focus {
            box-shadow: 0 0 0 0.2rem rgba(26, 115, 232, 0.25);
            border-color: var(--primary-color);
        }
        .search-form .btn-search {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #6c757d;
            cursor: pointer;
            padding: 5px 10px;
            transition: color 0.3s ease;
        }
        .search-form .btn-search:hover {
            color: var(--primary-color);
        }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1575361204480-aadea25e6e68?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            margin-bottom: 40px;
        }
        
        /* Card Artikel */
        .card-article {
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border-radius: 15px;
            overflow: hidden;
        }
        
        .card-article:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .article-img {
            height: 200px;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .card-article:hover .article-img {
            transform: scale(1.05);
        }
        
        .category-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .article-title {
            color: var(--dark-color);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .article-title:hover {
            color: var(--primary-color);
        }
        
        .footer {
            background-color: var(--dark-color);
            color: white;
            padding: 40px 0 20px;
            margin-top: 60px;
        }
        
        .footer h5 {
            color: var(--accent-color);
            margin-bottom: 20px;
        }
        
        .footer a {
            color: #ddd;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer a:hover {
            color: var(--accent-color);
        }
        
        .social-icons a {
            display: inline-block;
            width: 40px;
            height: 40px;
            background-color: rgba(255,255,255,0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 40px;
            margin-right: 10px;
            transition: background-color 0.3s;
        }
        
        .social-icons a:hover {
            background-color: var(--primary-color);
        }
        
        .trending-article {
            border-bottom: 1px solid #eee;
            padding: 10px 0;
        }
        
        .trending-article:last-child {
            border-bottom: none;
        }
        
        .trending-number {
            background-color: var(--primary-color);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
        }
        
        .trending-title {
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .section-title {
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background-color: var(--accent-color);
            border-radius: 2px;
        }
        
        .read-more {
            color: var(--primary-color);
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        
        .read-more i {
            margin-left: 5px;
            transition: transform 0.3s;
        }
        
        .read-more:hover i {
            transform: translateX(5px);
        }
        
        .views-count {
            color: #666;
            font-size: 0.9rem;
        }
        
        .views-count i {
            color: var(--accent-color);
        }

        /* Tombol Login di pojok kanan */
        .login-button {
            margin-left: 10px;
        }
        .btn-login {
            border-radius: 20px;
            padding: 8px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 60px 0;
            }
            
            .hero-section h1 {
                font-size: 1.8rem;
            }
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
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            Kategori
                        </a>
                        <ul class="dropdown-menu">
                            <?php while($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                            <li><a class="dropdown-item" href="kategori.php?id=<?php echo $kategori['id_kategori']; ?>"><?php echo $kategori['nama_kategori']; ?></a></li>
                            <?php endwhile; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tentang.php">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kontak.php">Kontak</a>
                    </li>
                </ul>
                
                <!-- Form Pencarian dengan Icon di Dalam -->
                <form class="d-flex search-form me-2" action="cari.php" method="GET">
                    <input class="form-control" type="search" name="q" placeholder="Cari berita..." aria-label="Search">
                    <button class="btn-search" type="submit"><i class="fas fa-search"></i></button>
                </form>

                <!-- Tombol Login di pojok kanan -->
                <a href="admin/login.php" class="btn btn-primary btn-login login-button">
                    <i class="fas fa-sign-in-alt me-1"></i>Login
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-4 fw-bold mb-4">Portal Berita Sepakbola Terkini</h1>
                    <p class="lead mb-4">Dapatkan informasi terbaru seputar dunia sepakbola dari liga-liga top Eropa, transfer pemain, hingga berita tim nasional.</p>
                    <a href="#berita-terbaru" class="btn btn-primary btn-lg">Lihat Berita Terbaru <i class="fas fa-arrow-down ms-2"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="row">
            <!-- Berita Terbaru -->
            <div class="col-lg-8 mb-5" id="berita-terbaru">
                <h2 class="section-title">Berita Terbaru</h2>
                <div class="row">
                    <?php while($berita = mysqli_fetch_assoc($result_berita_terbaru)): 
                        $tanggal = date("d M Y", strtotime($berita['tanggal_publish']));
                        $excerpt = substr(strip_tags($berita['isi_berita']), 0, 150) . "...";
                    ?>
                    <div class="col-md-6 mb-4">
                        <div class="card card-article h-100">
                            <div class="position-relative overflow-hidden">
                                <img src="assets/<?php echo $berita['gambar']; ?>" class="card-img-top article-img" alt="<?php echo $berita['judul']; ?>">
                                <div class="position-absolute top-0 start-0 m-3">
                                    <span class="category-badge"><?php echo $berita['nama_kategori']; ?></span>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <div class="mb-2">
                                    <small class="text-muted"><i class="far fa-calendar me-1"></i><?php echo $tanggal; ?></small>
                                    <small class="text-muted ms-3"><i class="far fa-user me-1"></i><?php echo $berita['nama_lengkap']; ?></small>
                                </div>
                                <h5 class="card-title">
                                    <a href="berita.php?slug=<?php echo $berita['slug']; ?>" class="article-title"><?php echo $berita['judul']; ?></a>
                                </h5>
                                <p class="card-text flex-grow-1"><?php echo $excerpt; ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <a href="berita.php?slug=<?php echo $berita['slug']; ?>" class="read-more">Baca Selengkapnya <i class="fas fa-arrow-right"></i></a>
                                    <div class="views-count">
                                        <i class="far fa-eye me-1"></i><?php echo $berita['views']; ?> views
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Kategori -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Kategori Berita</h5>
                        <div class="list-group list-group-flush">
                            <?php 
                            mysqli_data_seek($result_kategori, 0); // Reset pointer result kategori
                            while($kategori = mysqli_fetch_assoc($result_kategori)): 
                                // Hitung jumlah berita per kategori
                                $query_count = "SELECT COUNT(*) as jumlah FROM berita WHERE id_kategori = " . $kategori['id_kategori'] . " AND status = 'publish'";
                                $result_count = mysqli_query($conn, $query_count);
                                $count = mysqli_fetch_assoc($result_count);
                            ?>
                            <a href="kategori.php?id=<?php echo $kategori['id_kategori']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <?php echo $kategori['nama_kategori']; ?>
                                <span class="badge bg-primary rounded-pill"><?php echo $count['jumlah']; ?></span>
                            </a>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

                <!-- Berita Populer -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Berita Populer</h5>
                        <?php 
                        $counter = 1;
                        while($populer = mysqli_fetch_assoc($result_berita_populer)): 
                            $tanggal_populer = date("d M", strtotime($populer['tanggal_publish']));
                        ?>
                        <div class="trending-article d-flex">
                            <div class="trending-number me-3 flex-shrink-0"><?php echo $counter; ?></div>
                            <div>
                                <h6 class="trending-title">
                                    <a href="berita.php?slug=<?php echo $populer['slug']; ?>" class="text-dark text-decoration-none"><?php echo $populer['judul']; ?></a>
                                </h6>
                                <div class="d-flex justify-content-between">
                                    <small class="text-muted"><?php echo $populer['nama_kategori']; ?></small>
                                    <small class="text-muted"><?php echo $tanggal_populer; ?></small>
                                </div>
                            </div>
                        </div>
                        <?php 
                        $counter++;
                        endwhile; 
                        ?>
                    </div>
                </div>

                <!-- Newsletter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Berlangganan Newsletter</h5>
                        <p class="card-text">Dapatkan berita sepakbola terbaru langsung ke email Anda!</p>
                        <form>
                            <div class="mb-3">
                                <input type="email" class="form-control" placeholder="Masukkan email Anda" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Berlangganan</button>
                        </form>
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
                    <div class="social-icons mt-4">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Menu</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php">Beranda</a></li>
                        <li class="mb-2"><a href="tentang.php">Tentang Kami</a></li>
                        <li class="mb-2"><a href="kontak.php">Kontak</a></li>
                        <li class="mb-2"><a href="admin/login.php">Admin Login</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Kategori Populer</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="kategori.php?id=1">Liga Inggris</a></li>
                        <li class="mb-2"><a href="kategori.php?id=2">Liga Spanyol</a></li>
                        <li class="mb-2"><a href="kategori.php?id=4">Liga Champions</a></li>
                        <li class="mb-2"><a href="kategori.php?id=5">Transfer Pemain</a></li>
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
                <div class="col-md-6 text-md-end">
                    <p>Designed with <i class="fas fa-heart text-danger"></i> for football fans</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Tambahkan efek smooth scroll untuk link dengan hash
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if(targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if(targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>