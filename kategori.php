<?php
require_once 'config.php';

// Ambil ID kategori dari URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id_kategori = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data kategori
$query_kategori = "SELECT * FROM kategori WHERE id_kategori = '$id_kategori'";
$result_kategori = mysqli_query($conn, $query_kategori);

if (mysqli_num_rows($result_kategori) == 0) {
    header("Location: index.php?error=Kategori tidak ditemukan");
    exit();
}

$kategori = mysqli_fetch_assoc($result_kategori);

// Hitung total berita dalam kategori
$query_count = "SELECT COUNT(*) as total FROM berita WHERE id_kategori = '$id_kategori' AND status = 'publish'";
$result_count = mysqli_query($conn, $query_count);
$total_berita = mysqli_fetch_assoc($result_count)['total'];

// Ambil berita dalam kategori dengan pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 9; // Jumlah berita per halaman
$offset = ($page - 1) * $limit;

$query_berita = "SELECT b.*, k.nama_kategori, a.nama_lengkap 
                 FROM berita b 
                 JOIN kategori k ON b.id_kategori = k.id_kategori 
                 JOIN admin a ON b.id_admin = a.id_admin 
                 WHERE b.id_kategori = '$id_kategori' AND b.status = 'publish' 
                 ORDER BY b.tanggal_publish DESC 
                 LIMIT $limit OFFSET $offset";
$result_berita = mysqli_query($conn, $query_berita);

// Hitung total halaman
$total_pages = ceil($total_berita / $limit);

// Ambil berita populer dalam kategori yang sama
$query_populer = "SELECT b.*, k.nama_kategori 
                  FROM berita b 
                  JOIN kategori k ON b.id_kategori = k.id_kategori 
                  WHERE b.id_kategori = '$id_kategori' AND b.status = 'publish' 
                  ORDER BY b.views DESC 
                  LIMIT 5";
$result_populer = mysqli_query($conn, $query_populer);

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
    <title><?php echo htmlspecialchars($kategori['nama_kategori']); ?> - Portal Berita Sepakbola</title>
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
            --category-color: #1a73e8;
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
            min-width: 250px;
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
        
        /* Tombol Login di pojok kanan */
        .login-button {
            margin-left: 10px;
        }
        .btn-login {
            border-radius: 20px;
            padding: 8px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, var(--primary-color), #0d47a1);
            border: none;
            color: white;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 115, 232, 0.4);
            color: white;
        }
        
        /* Category Header */
        .category-header {
            background: linear-gradient(135deg, var(--category-color), #0d47a1);
            color: white;
            padding: 80px 0 60px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .category-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1575361204480-aadea25e6e68?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') center/cover;
            opacity: 0.1;
        }
        
        .category-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .category-description {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .category-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 30px;
        }
        
        .stat-item {
            text-align: center;
            background: rgba(255,255,255,0.1);
            padding: 15px 25px;
            border-radius: 10px;
            backdrop-filter: blur(5px);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            display: block;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        /* Card Article */
        .card-article {
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            background-color: white;
        }
        
        .card-article:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .article-img {
            height: 200px;
            object-fit: cover;
            width: 100%;
            transition: transform 0.5s ease;
        }
        .card-article:hover .article-img {
            transform: scale(1.05);
        }
        
        .category-badge {
            background-color: var(--category-color);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .article-title {
            color: var(--dark-color);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
            line-height: 1.4;
            font-size: 1.1rem;
        }
        
        .article-title:hover {
            color: var(--primary-color);
        }
        
        .article-excerpt {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .article-meta {
            color: #888;
            font-size: 0.85rem;
        }
        
        .article-meta i {
            margin-right: 5px;
        }
        
        .views-count {
            color: #666;
            font-size: 0.9rem;
        }
        
        .views-count i {
            color: var(--accent-color);
        }
        
        /* Sidebar */
        .sidebar-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .sidebar-title {
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            color: var(--dark-color);
        }
        
        .category-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .category-list li {
            margin-bottom: 10px;
        }
        
        .category-list a {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .category-list a:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateX(5px);
        }
        
        .category-count {
            background-color: white;
            color: var(--primary-color);
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .category-list a:hover .category-count {
            background-color: rgba(255,255,255,0.2);
            color: white;
        }
        
        .popular-article {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .popular-article:last-child {
            border-bottom: none;
        }
        
        .popular-img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            margin-right: 15px;
        }
        
        .popular-title {
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 5px;
            line-height: 1.4;
        }
        
        .popular-title a {
            color: var(--dark-color);
            text-decoration: none;
        }
        
        .popular-title a:hover {
            color: var(--primary-color);
        }
        
        .popular-meta {
            font-size: 0.8rem;
            color: #888;
        }
        
        /* Pagination */
        .pagination-container {
            margin-top: 50px;
        }
        
        .pagination-custom .page-link {
            color: var(--primary-color);
            border: 1px solid #dee2e6;
            padding: 10px 18px;
            margin: 0 5px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .pagination-custom .page-link:hover {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .pagination-custom .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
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
        
        /* No Articles */
        .no-articles {
            text-align: center;
            padding: 60px 20px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .no-articles i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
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
            .category-header {
                padding: 60px 0 40px;
            }
            
            .category-title {
                font-size: 2rem;
            }
            
            .category-stats {
                flex-direction: column;
                gap: 15px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .search-form .form-control {
                min-width: auto;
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
                        <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">
                            Kategori
                        </a>
                        <ul class="dropdown-menu">
                            <?php 
                            mysqli_data_seek($result_all_kategori, 0);
                            while($kat = mysqli_fetch_assoc($result_all_kategori)): 
                            ?>
                            <li><a class="dropdown-item" href="kategori.php?id=<?php echo $kat['id_kategori']; ?>">
                                <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                                <span class="badge bg-secondary float-end"><?php echo $kat['jumlah_berita']; ?></span>
                            </a></li>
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
                <form class="d-flex search-form" action="cari.php" method="GET">
                    <input class="form-control" type="search" name="q" placeholder="Cari berita..." aria-label="Search">
                    <button class="btn-search" type="submit"><i class="fas fa-search"></i></button>
                </form>

                <!-- Tombol Login di pojok kanan -->
                <a href="admin/login.php" class="btn btn-login login-button">
                    <i class="fas fa-sign-in-alt me-1"></i>Login Admin
                </a>
            </div>
        </div>
    </nav>

    <!-- Category Header -->
    <div class="category-header">
        <div class="container">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="breadcrumb-custom">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home me-1"></i>Beranda</a></li>
                    <li class="breadcrumb-item"><a href="index.php#kategori">Kategori</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($kategori['nama_kategori']); ?></li>
                </ol>
            </nav>
            
            <div class="text-center">
                <h1 class="category-title"><?php echo htmlspecialchars($kategori['nama_kategori']); ?></h1>
                <p class="category-description">
                    Dapatkan berita terbaru seputar <?php echo htmlspecialchars($kategori['nama_kategori']); ?> 
                    dari berbagai liga dan kompetisi sepakbola dunia.
                </p>
                
                <div class="category-stats">
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $total_berita; ?></span>
                        <span class="stat-label">Total Berita</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $total_pages; ?></span>
                        <span class="stat-label">Halaman</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo date('Y'); ?></span>
                        <span class="stat-label">Tahun Ini</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="row">
            <!-- Berita Kategori -->
            <div class="col-lg-8 mb-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="mb-0">Berita Terbaru</h3>
                    <span class="badge bg-primary fs-6"><?php echo $total_berita; ?> Berita</span>
                </div>
                
                <?php if(mysqli_num_rows($result_berita) > 0): ?>
                <div class="row">
                    <?php while($berita = mysqli_fetch_assoc($result_berita)): 
                        $tanggal = date("d M Y", strtotime($berita['tanggal_publish']));
                        $excerpt = substr(strip_tags($berita['isi_berita']), 0, 150) . "...";
                    ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card card-article h-100">
                            <div class="position-relative overflow-hidden">
                                <?php 
                                $gambar_path = 'assets/' . $berita['gambar'];
                                $gambar_url = file_exists($gambar_path) ? $gambar_path : 'https://via.placeholder.com/800x450/1a73e8/ffffff?text=FootNews';
                                ?>
                                <img src="<?php echo $gambar_url; ?>" class="card-img-top article-img" alt="<?php echo htmlspecialchars($berita['judul']); ?>"
                                     onerror="this.onerror=null; this.src='https://via.placeholder.com/800x450/1a73e8/ffffff?text=FootNews'">
                                <div class="position-absolute top-0 start-0 m-3">
                                    <span class="category-badge"><?php echo htmlspecialchars($berita['nama_kategori']); ?></span>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <div class="article-meta mb-2">
                                    <small><i class="far fa-calendar me-1"></i><?php echo $tanggal; ?></small>
                                    <small class="ms-3"><i class="far fa-user me-1"></i><?php echo htmlspecialchars($berita['nama_lengkap']); ?></small>
                                </div>
                                <h5 class="card-title">
                                    <a href="berita.php?slug=<?php echo $berita['slug']; ?>" class="article-title"><?php echo htmlspecialchars($berita['judul']); ?></a>
                                </h5>
                                <p class="article-excerpt flex-grow-1"><?php echo $excerpt; ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <a href="berita.php?slug=<?php echo $berita['slug']; ?>" class="btn btn-sm btn-outline-primary">
                                        Baca Selengkapnya <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                    <div class="views-count">
                                        <i class="far fa-eye me-1"></i><?php echo $berita['views']; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <div class="pagination-container">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center pagination-custom">
                            <?php if($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="kategori.php?id=<?php echo $id_kategori; ?>&page=<?php echo $page-1; ?>" aria-label="Previous">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php 
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for($i = $start_page; $i <= $end_page; $i++): 
                            ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="kategori.php?id=<?php echo $id_kategori; ?>&page=<?php echo $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="kategori.php?id=<?php echo $id_kategori; ?>&page=<?php echo $page+1; ?>" aria-label="Next">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <div class="no-articles">
                    <i class="far fa-newspaper"></i>
                    <h4>Belum ada berita dalam kategori ini</h4>
                    <p class="text-muted">
                        Saat ini belum ada berita yang dipublikasikan dalam kategori <?php echo htmlspecialchars($kategori['nama_kategori']); ?>.
                    </p>
                    <a href="index.php" class="btn btn-primary mt-3">
                        <i class="fas fa-arrow-left me-2"></i>Kembali ke Beranda
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Kategori Lainnya -->
                <div class="sidebar-card">
                    <h5 class="sidebar-title">Kategori Lainnya</h5>
                    <ul class="category-list">
                        <?php 
                        mysqli_data_seek($result_all_kategori, 0);
                        while($kat = mysqli_fetch_assoc($result_all_kategori)): 
                            if($kat['id_kategori'] != $id_kategori):
                        ?>
                        <li>
                            <a href="kategori.php?id=<?php echo $kat['id_kategori']; ?>">
                                <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                                <span class="category-count"><?php echo $kat['jumlah_berita']; ?></span>
                            </a>
                        </li>
                        <?php 
                            endif;
                        endwhile; 
                        ?>
                    </ul>
                </div>
                
                <!-- Berita Populer di Kategori -->
                <div class="sidebar-card">
                    <h5 class="sidebar-title">Populer di <?php echo htmlspecialchars($kategori['nama_kategori']); ?></h5>
                    <?php if(mysqli_num_rows($result_populer) > 0): ?>
                        <?php while($populer = mysqli_fetch_assoc($result_populer)): 
                            $tanggal_populer = date("d M", strtotime($populer['tanggal_publish']));
                        ?>
                        <div class="popular-article">
                            <?php 
                            $gambar_populer_path = 'uploads/' . $populer['gambar'];
                            $gambar_populer_url = file_exists($gambar_populer_path) ? $gambar_populer_path : 'https://via.placeholder.com/800x450/1a73e8/ffffff?text=FootNews';
                            ?>
                            <img src="<?php echo $gambar_populer_url; ?>" alt="<?php echo htmlspecialchars($populer['judul']); ?>" 
                                 class="popular-img"
                                 onerror="this.onerror=null; this.src='https://via.placeholder.com/800x450/1a73e8/ffffff?text=FootNews'">
                            <div>
                                <h6 class="popular-title">
                                    <a href="berita.php?slug=<?php echo $populer['slug']; ?>"><?php echo htmlspecialchars($populer['judul']); ?></a>
                                </h6>
                                <div class="popular-meta">
                                    <span><i class="far fa-calendar me-1"></i><?php echo $tanggal_populer; ?></span>
                                    <span class="ms-2"><i class="far fa-eye me-1"></i><?php echo $populer['views']; ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-chart-line fa-2x text-muted mb-3"></i>
                            <p class="text-muted mb-0">Belum ada berita populer</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Newsletter -->
                <div class="sidebar-card">
                    <h5 class="sidebar-title">Berlangganan Newsletter</h5>
                    <p class="text-muted mb-3">Dapatkan berita terbaru seputar <?php echo htmlspecialchars($kategori['nama_kategori']); ?> langsung ke email Anda!</p>
                    <form id="newsletterForm">
                        <div class="mb-3">
                            <input type="email" class="form-control" placeholder="Masukkan email Anda" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-paper-plane me-2"></i>Berlangganan
                        </button>
                    </form>
                </div>
                
                <!-- Info Kategori -->
                <div class="sidebar-card">
                    <h5 class="sidebar-title">Tentang <?php echo htmlspecialchars($kategori['nama_kategori']); ?></h5>
                    <p class="text-muted mb-3">
                        Kategori <?php echo htmlspecialchars($kategori['nama_kategori']); ?> menyajikan berita terkini seputar 
                        <?php echo strtolower(htmlspecialchars($kategori['nama_kategori'])); ?> dari berbagai sumber terpercaya.
                    </p>
                    <div class="d-grid">
                        <a href="index.php" class="btn btn-outline-primary">
                            <i class="fas fa-globe me-2"></i>Lihat Semua Kategori
                        </a>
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
        // Newsletter Form
        document.getElementById('newsletterForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            
            if (!email) {
                alert('Silakan masukkan email Anda!');
                return;
            }
            
            // Simulasi pengiriman newsletter
            alert('Terima kasih! Anda telah berlangganan newsletter kami.');
            this.reset();
        });
        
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
        
        // Dynamic category color based on category name
        function getCategoryColor(categoryName) {
            const colors = {
                'Liga Inggris': '#1a73e8',
                'Liga Spanyol': '#ff6b00',
                'Liga Italia': '#28a745',
                'Liga Champions': '#6f42c1',
                'Transfer Pemain': '#17a2b8',
                'Tim Nasional': '#dc3545'
            };
            
            return colors[categoryName] || '#1a73e8';
        }
        
        // Set category color
        document.addEventListener('DOMContentLoaded', function() {
            const categoryName = "<?php echo $kategori['nama_kategori']; ?>";
            const categoryColor = getCategoryColor(categoryName);
            
            // Update CSS variables
            document.documentElement.style.setProperty('--category-color', categoryColor);
            
            // Update category badge color
            document.querySelectorAll('.category-badge').forEach(badge => {
                badge.style.backgroundColor = categoryColor;
            });
            
            // Update header background
            const header = document.querySelector('.category-header');
            if (header) {
                header.style.background = `linear-gradient(135deg, ${categoryColor}, ${darkenColor(categoryColor, 20)})`;
            }
        });
        
        // Helper function to darken color
        function darkenColor(color, percent) {
            let r = parseInt(color.substring(1, 3), 16);
            let g = parseInt(color.substring(3, 5), 16);
            let b = parseInt(color.substring(5, 7), 16);
            
            r = Math.floor(r * (100 - percent) / 100);
            g = Math.floor(g * (100 - percent) / 100);
            b = Math.floor(b * (100 - percent) / 100);
            
            return `#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${b.toString(16).padStart(2, '0')}`;
        }
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>