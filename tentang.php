<?php
require_once 'config.php';

// Ambil statistik untuk ditampilkan
$total_berita = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM berita WHERE status = 'publish'"));
$total_kategori = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kategori"));
$total_views = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(views) as total FROM berita WHERE status = 'publish'"));
$total_komentar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM komentar WHERE status = 'approved'"));

// Ambil semua kategori untuk sidebar
$query_all_kategori = "SELECT k.*, COUNT(b.id_berita) as jumlah_berita 
                       FROM kategori k 
                       LEFT JOIN berita b ON k.id_kategori = b.id_kategori AND b.status = 'publish' 
                       GROUP BY k.id_kategori 
                       ORDER BY k.nama_kategori";
$result_all_kategori = mysqli_query($conn, $query_all_kategori);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Portal Berita Sepakbola Online</title>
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
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('https://images.unsplash.com/photo-1575361204480-aadea25e6e68?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 120px 0 80px;
            margin-bottom: 60px;
            position: relative;
        }
        
        .hero-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .hero-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* About Content */
        .about-content {
            background-color: white;
            border-radius: 15px;
            padding: 50px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 60px;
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
        
        .section-title.center {
            text-align: center;
        }
        
        .section-title.center:after {
            left: 50%;
            transform: translateX(-50%);
        }
        
        .mission-vision {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 40px;
            margin: 40px 0;
        }
        
        .mission-card, .vision-card {
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 100%;
            transition: transform 0.3s;
        }
        
        .mission-card:hover, .vision-card:hover {
            transform: translateY(-5px);
        }
        
        .mission-card i, .vision-card i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .mission-card h4, .vision-card h4 {
            color: var(--dark-color);
            margin-bottom: 15px;
        }
        
        /* Stats Section */
        .stats-section {
            background: linear-gradient(135deg, var(--primary-color), #0d47a1);
            color: white;
            padding: 80px 0;
            margin: 60px 0;
            border-radius: 15px;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 10px;
            display: block;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* Team Section */
        .team-section {
            margin-bottom: 60px;
        }
        
        .team-card {
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            margin-bottom: 30px;
            height: 100%;
        }
        
        .team-card:hover {
            transform: translateY(-10px);
        }
        
        .team-img {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }
        
        .team-info {
            padding: 30px;
        }
        
        .team-name {
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        
        .team-position {
            color: var(--primary-color);
            font-weight: 500;
            margin-bottom: 15px;
        }
        
        .team-social {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .team-social a {
            width: 40px;
            height: 40px;
            background-color: #f8f9fa;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .team-social a:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        /* Values Section */
        .values-section {
            margin-bottom: 60px;
        }
        
        .value-card {
            text-align: center;
            padding: 30px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 100%;
            transition: transform 0.3s;
        }
        
        .value-card:hover {
            transform: translateY(-5px);
        }
        
        .value-icon {
            width: 80px;
            height: 80px;
            background-color: rgba(26, 115, 232, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        
        .value-icon i {
            font-size: 2rem;
            color: var(--primary-color);
        }
        
        /* Timeline */
        .timeline {
            position: relative;
            max-width: 800px;
            margin: 40px auto;
        }
        
        .timeline:before {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 4px;
            height: 100%;
            background-color: var(--primary-color);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 50px;
            width: 100%;
        }
        
        .timeline-item:nth-child(odd) {
            padding-right: calc(50% + 30px);
            text-align: right;
        }
        
        .timeline-item:nth-child(even) {
            padding-left: calc(50% + 30px);
        }
        
        .timeline-dot {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 20px;
            background-color: var(--primary-color);
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 0 0 4px var(--primary-color);
        }
        
        .timeline-content {
            background-color: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .timeline-year {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        /* Contact Info */
        .contact-info {
            background-color: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .contact-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            background-color: rgba(26, 115, 232, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .contact-icon i {
            font-size: 1.5rem;
            color: var(--primary-color);
        }
        
        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--accent-color), #ff8b33);
            color: white;
            padding: 80px 0;
            margin-top: 60px;
            border-radius: 15px;
            text-align: center;
        }
        
        .cta-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        /* Breadcrumb */
        .breadcrumb-custom {
            background-color: transparent;
            padding: 15px 0;
            margin-bottom: 0;
        }
        
        .breadcrumb-custom .breadcrumb-item a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
        }
        
        .breadcrumb-custom .breadcrumb-item.active {
            color: white;
        }
        
        .breadcrumb-custom .breadcrumb-item + .breadcrumb-item::before {
            color: rgba(255,255,255,0.5);
        }
        
        /* Footer */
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero-section {
                padding: 80px 0 60px;
            }
            
            .hero-title {
                font-size: 2.5rem;
            }
            
            .about-content {
                padding: 30px;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
            
            .timeline:before {
                left: 30px;
            }
            
            .timeline-item:nth-child(odd),
            .timeline-item:nth-child(even) {
                padding-left: 60px;
                padding-right: 0;
                text-align: left;
            }
            
            .timeline-dot {
                left: 30px;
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
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            Kategori
                        </a>
                        <ul class="dropdown-menu">
                            <?php 
                            $query_kategori = "SELECT * FROM kategori ORDER BY nama_kategori";
                            $result_kategori = mysqli_query($conn, $query_kategori);
                            while($kategori = mysqli_fetch_assoc($result_kategori)): 
                            ?>
                            <li><a class="dropdown-item" href="kategori.php?id=<?php echo $kategori['id_kategori']; ?>">
                                <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                            </a></li>
                            <?php endwhile; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="tentang.php">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kontak.php">Kontak</a>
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

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="breadcrumb-custom">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home me-1"></i>Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tentang Kami</li>
                </ol>
            </nav>
            
            <div class="text-center">
                <h1 class="hero-title">Tentang FootNews</h1>
                <p class="hero-subtitle">
                    Portal berita sepakbola terpercaya yang menyajikan informasi terkini, analisis mendalam, 
                    dan liputan eksklusif dari dunia sepakbola nasional dan internasional.
                </p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- About Content -->
        <div class="about-content">
            <h2 class="section-title">Siapa Kami?</h2>
            <p class="lead">
                FootNews adalah portal berita sepakbola online yang didedikasikan untuk para penggemar sepakbola 
                di Indonesia dan seluruh dunia. Didirikan pada tahun 2020, kami telah tumbuh menjadi salah satu 
                sumber informasi sepakbola terpercaya dengan jutaan pembaca setia.
            </p>
            
            <p>
                Kami menyajikan berita terkini dari berbagai liga top dunia seperti Premier League, La Liga, 
                Serie A, Bundesliga, Liga Champions, serta perkembangan sepakbola nasional. Dengan tim jurnalis 
                yang berpengalaman dan jaringan koresponden di berbagai negara, kami memastikan setiap berita 
                yang kami sajikan akurat, terkini, dan komprehensif.
            </p>
            
            <div class="mission-vision">
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="mission-card">
                            <i class="fas fa-bullseye"></i>
                            <h4>Misi Kami</h4>
                            <p>
                                Menyediakan informasi sepakbola yang akurat, cepat, dan mendalam untuk 
                                memenuhi kebutuhan informasi para penggemar sepakbola di Indonesia.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="vision-card">
                            <i class="fas fa-eye"></i>
                            <h4>Visi Kami</h4>
                            <p>
                                Menjadi portal berita sepakbola terdepan di Indonesia yang diakui secara 
                                nasional dan internasional sebagai sumber informasi terpercaya.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Section -->
        <div class="stats-section">
            <div class="container">
                <h2 class="section-title center text-white">FootNews dalam Angka</h2>
                <div class="row">
                    <div class="col-md-3 col-6 mb-4">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $total_berita['total']; ?>+</span>
                            <span class="stat-label">Berita Dipublikasi</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-4">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $total_kategori['total']; ?>+</span>
                            <span class="stat-label">Kategori Berita</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-4">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo number_format($total_views['total']); ?>+</span>
                            <span class="stat-label">Total Views</span>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-4">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $total_komentar['total']; ?>+</span>
                            <span class="stat-label">Komentar</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Values Section -->
        <div class="values-section">
            <h2 class="section-title center">Nilai-Nilai Kami</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h4>Akurasi</h4>
                        <p>
                            Setiap informasi yang kami sajikan diverifikasi dari sumber terpercaya 
                            untuk memastikan keakuratannya.
                        </p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h4>Keterbaruan</h4>
                        <p>
                            Berita yang selalu up-to-date dengan perkembangan tercepat di dunia sepakbola.
                        </p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-gem"></i>
                        </div>
                        <h4>Kualitas</h4>
                        <p>
                            Konten berkualitas tinggi dengan analisis mendalam dan perspektif yang unik.
                        </p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4>Komunitas</h4>
                        <p>
                            Membangun komunitas penggemar sepakbola yang aktif dan saling berbagi informasi.
                        </p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>Integritas</h4>
                        <p>
                            Menjunjung tinggi integritas jurnalistik dan independensi dalam setiap pemberitaan.
                        </p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h4>Passion</h4>
                        <p>
                            Didorong oleh kecintaan terhadap sepakbola dan dedikasi untuk para penggemarnya.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline Section -->
        <div class="about-content">
            <h2 class="section-title center">Perjalanan FootNews</h2>
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-content">
                        <div class="timeline-year">2020</div>
                        <h4>Lahirnya FootNews</h4>
                        <p>
                            FootNews didirikan oleh sekelompok penggemar sepakbola yang ingin menyediakan 
                            sumber informasi sepakbola yang terpercaya dan komprehensif.
                        </p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-content">
                        <div class="timeline-year">2021</div>
                        <h4>Ekspansi Konten</h4>
                        <p>
                            Meluncurkan rubrik-rubrik baru termasuk analisis taktik, profil pemain, 
                            dan liputan eksklusif langsung dari stadion.
                        </p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-content">
                        <div class="timeline-year">2022</div>
                        <h4>Pertumbuhan Pesat</h4>
                        <p>
                            Mencapai 1 juta pembaca bulanan dan membangun jaringan koresponden 
                            di 10 negara berbeda.
                        </p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-content">
                        <div class="timeline-year">2023</div>
                        <h4>Inovasi Teknologi</h4>
                        <p>
                            Meluncurkan aplikasi mobile dan sistem portal berita yang lebih canggih 
                            untuk pengalaman membaca yang lebih baik.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Team Section -->
        <div class="team-section">
            <h2 class="section-title center">Tim Kami</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="team-card">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" 
                             alt="Redaksi Utama" class="team-img">
                        <div class="team-info">
                            <h4 class="team-name">Ahmad Rizky</h4>
                            <div class="team-position">Redaksi Utama</div>
                            <p>
                                Penggemar sepakbola sejak kecil dengan pengalaman 10 tahun di jurnalistik olahraga.
                            </p>
                            <div class="team-social">
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                <a href="#"><i class="fab fa-instagram"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="team-card">
                        <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" 
                             alt="Editor Liga Inggris" class="team-img">
                        <div class="team-info">
                            <h4 class="team-name">Sari Dewi</h4>
                            <div class="team-position">Editor Liga Inggris</div>
                            <p>
                                Spesialis Premier League dengan pengetahuan mendalam tentang sepakbola Inggris.
                            </p>
                            <div class="team-social">
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                <a href="#"><i class="fab fa-instagram"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="team-card">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" 
                             alt="Analis Taktik" class="team-img">
                        <div class="team-info">
                            <h4 class="team-name">Budi Santoso</h4>
                            <div class="team-position">Analis Taktik</div>
                            <p>
                                Mantan pemain semi-profesional dengan keahlian analisis taktik dan strategi permainan.
                            </p>
                            <div class="team-social">
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                                <a href="#"><i class="fab fa-instagram"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Info -->
        <div class="row">
            <div class="col-lg-8">
                <div class="contact-info">
                    <h2 class="section-title">Kontak & Informasi</h2>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h5>Alamat Kantor</h5>
                            <p>Jl. Sepakbola No. 123, Kuningan, Jakarta Selatan 12940</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <h5>Telepon</h5>
                            <p>(021) 1234-5678 (Redaksi)<br>(021) 1234-5679 (Iklan)</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h5>Email</h5>
                            <p>redaksi@footnews.com (Berita)<br>iklan@footnews.com (Kerjasama)</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h5>Jam Operasional</h5>
                            <p>Senin - Jumat: 08:00 - 17:00 WIB<br>Sabtu: 08:00 - 14:00 WIB</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="contact-info h-100">
                    <h2 class="section-title">Sosial Media</h2>
                    <p class="mb-4">Ikuti kami di media sosial untuk update terbaru:</p>
                    <div class="d-flex flex-column gap-3">
                        <a href="#" class="btn btn-outline-primary d-flex align-items-center justify-content-center">
                            <i class="fab fa-facebook-f me-3"></i> Facebook
                        </a>
                        <a href="#" class="btn btn-outline-info d-flex align-items-center justify-content-center">
                            <i class="fab fa-twitter me-3"></i> Twitter
                        </a>
                        <a href="#" class="btn btn-outline-danger d-flex align-items-center justify-content-center">
                            <i class="fab fa-instagram me-3"></i> Instagram
                        </a>
                        <a href="#" class="btn btn-outline-success d-flex align-items-center justify-content-center">
                            <i class="fab fa-whatsapp me-3"></i> WhatsApp Channel
                        </a>
                        <a href="#" class="btn btn-outline-dark d-flex align-items-center justify-content-center">
                            <i class="fab fa-telegram me-3"></i> Telegram
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2 class="cta-title">Siap Bergabung dengan Komunitas Kami?</h2>
            <p class="lead mb-4">
                Bergabunglah dengan ribuan penggemar sepakbola lainnya dan dapatkan informasi terkini 
                langsung ke email Anda.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="index.php#newsletter" class="btn btn-light btn-lg">
                    <i class="fas fa-paper-plane me-2"></i>Berlangganan Newsletter
                </a>
                <a href="kontak.php" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-envelope me-2"></i>Hubungi Kami
                </a>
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
                        <?php 
                        mysqli_data_seek($result_all_kategori, 0);
                        $count = 0;
                        while ($count < 4 && ($kat = mysqli_fetch_assoc($result_all_kategori))):
                            $count++;
                        ?>
                            <li class="mb-2">
                                <a href="kategori.php?id=<?php echo $kat['id_kategori']; ?>">
                                    <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                                </a>
                            </li>
                        <?php endwhile; ?>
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
        // Smooth scroll untuk link dengan hash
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
        
        // Counter animation for stats
        document.addEventListener('DOMContentLoaded', function() {
            const stats = document.querySelectorAll('.stat-number');
            
            stats.forEach(stat => {
                const target = parseInt(stat.textContent);
                const duration = 2000; // 2 seconds
                const increment = target / (duration / 16); // 60fps
                let current = 0;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    stat.textContent = Math.floor(current) + '+';
                }, 16);
            });
        });
        
        // Team card hover effect enhancement
        const teamCards = document.querySelectorAll('.team-card');
        teamCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.boxShadow = '0 20px 40px rgba(0,0,0,0.15)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.boxShadow = '0 10px 30px rgba(0,0,0,0.1)';
            });
        });
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>