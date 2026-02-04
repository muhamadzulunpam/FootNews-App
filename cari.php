<?php
require_once 'config.php';

// Ambil kata kunci pencarian dari URL
$keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

// Jika tidak ada kata kunci, redirect ke beranda
if (empty($keyword)) {
    header("Location: index.php");
    exit();
}

// Ambil berita berdasarkan kata kunci dengan pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12; // Jumlah berita per halaman
$offset = ($page - 1) * $limit;

// Query pencarian
$query = "SELECT b.*, k.nama_kategori, a.nama_lengkap 
          FROM berita b 
          JOIN kategori k ON b.id_kategori = k.id_kategori 
          JOIN admin a ON b.id_admin = a.id_admin 
          WHERE b.status = 'publish' 
          AND (b.judul LIKE '%$keyword%' 
               OR b.isi_berita LIKE '%$keyword%' 
               OR k.nama_kategori LIKE '%$keyword%'
               OR a.nama_lengkap LIKE '%$keyword%')
          ORDER BY b.tanggal_publish DESC";

$result = mysqli_query($conn, $query);
$total_results = mysqli_num_rows($result);

// Query dengan limit untuk pagination
$query_limit = $query . " LIMIT $limit OFFSET $offset";
$result_limit = mysqli_query($conn, $query_limit);

// Hitung total halaman
$total_pages = ceil($total_results / $limit);

// Ambil kategori untuk sidebar
$query_kategori = "SELECT k.*, COUNT(b.id_berita) as jumlah_berita 
                   FROM kategori k 
                   LEFT JOIN berita b ON k.id_kategori = b.id_kategori AND b.status = 'publish' 
                   GROUP BY k.id_kategori 
                   ORDER BY k.nama_kategori";
$result_kategori = mysqli_query($conn, $query_kategori);

// Ambil berita populer untuk sidebar
$query_populer = "SELECT b.*, k.nama_kategori 
                  FROM berita b 
                  JOIN kategori k ON b.id_kategori = k.id_kategori 
                  WHERE b.status = 'publish' 
                  ORDER BY b.views DESC 
                  LIMIT 5";
$result_populer = mysqli_query($conn, $query_populer);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Pencarian: <?php echo htmlspecialchars($keyword); ?> - Portal Berita Sepakbola</title>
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
        
        /* Search Header */
        .search-header {
            background: linear-gradient(135deg, var(--primary-color), #0d47a1);
            color: white;
            padding: 80px 0 60px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .search-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1575361204480-aadea25e6e68?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') center/cover;
            opacity: 0.1;
        }
        
        .search-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .search-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 30px;
        }
        
        .stat-item {
            text-align: center;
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
        
        /* Search Box */
        .search-box-large {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .search-box-large .input-group {
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border-radius: 50px;
            overflow: hidden;
        }
        
        .search-box-large .form-control {
            border: none;
            padding: 20px 30px;
            font-size: 1.1rem;
            border-radius: 50px 0 0 50px;
        }
        
        .search-box-large .btn {
            border: none;
            padding: 20px 40px;
            border-radius: 0 50px 50px 0;
            background-color: var(--accent-color);
            color: white;
            font-weight: 600;
        }
        
        .search-box-large .btn:hover {
            background-color: #e55a00;
        }
        
        /* Search Results */
        .search-results {
            margin-bottom: 50px;
        }
        
        .result-item {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .result-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .result-category {
            background-color: var(--primary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 15px;
        }
        
        .result-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 15px;
            line-height: 1.4;
        }
        
        .result-title a {
            color: var(--dark-color);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .result-title a:hover {
            color: var(--primary-color);
        }
        
        .result-excerpt {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .highlight {
            background-color: #fff9c4;
            padding: 2px 4px;
            border-radius: 4px;
            font-weight: 500;
        }
        
        .result-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #eee;
            color: #888;
            font-size: 0.9rem;
        }
        
        .result-date, .result-author, .result-views {
            display: flex;
            align-items: center;
            gap: 5px;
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
        
        /* No Results */
        .no-results {
            text-align: center;
            padding: 80px 20px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .no-results i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .suggestions {
            margin-top: 30px;
            text-align: left;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .suggestions h5 {
            margin-bottom: 15px;
            color: #555;
        }
        
        .suggestions ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .suggestions li {
            margin-bottom: 10px;
        }
        
        .suggestions a {
            display: block;
            padding: 10px 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .suggestions a:hover {
            background-color: var(--primary-color);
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
            .search-header {
                padding: 60px 0 40px;
            }
            
            .search-title {
                font-size: 2rem;
            }
            
            .search-stats {
                flex-direction: column;
                gap: 15px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .search-box-large .form-control,
            .search-box-large .btn {
                padding: 15px 20px;
            }
            
            .result-item {
                padding: 20px;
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
                            <?php while($kategori = mysqli_fetch_assoc($result_kategori)): ?>
                            <li><a class="dropdown-item" href="kategori.php?id=<?php echo $kategori['id_kategori']; ?>">
                                <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                <span class="badge bg-secondary float-end"><?php echo $kategori['jumlah_berita']; ?></span>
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
                <div class="d-flex">
                    <a href="admin/login.php" class="btn btn-outline-primary me-2">Login Admin</a>
                    <form class="d-flex" action="cari.php" method="GET">
                        <input class="form-control me-2" type="search" name="q" 
                               value="<?php echo htmlspecialchars($keyword); ?>" 
                               placeholder="Cari berita..." aria-label="Search">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Search Header -->
    <div class="search-header">
        <div class="container">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="breadcrumb-custom">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home me-1"></i>Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Hasil Pencarian</li>
                </ol>
            </nav>
            
            <div class="text-center">
                <h1 class="search-title">Hasil Pencarian</h1>
                <p class="category-description">
                    Menampilkan hasil pencarian untuk: "<strong><?php echo htmlspecialchars($keyword); ?></strong>"
                </p>
                
                <div class="search-stats">
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $total_results; ?></span>
                        <span class="stat-label">Hasil Ditemukan</span>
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
                
                <!-- Search Form -->
                <div class="search-box-large mt-5">
                    <form action="cari.php" method="GET">
                        <div class="input-group">
                            <input type="text" class="form-control" name="q" 
                                   value="<?php echo htmlspecialchars($keyword); ?>" 
                                   placeholder="Cari berita sepakbola..." required>
                            <button class="btn" type="submit">
                                <i class="fas fa-search me-2"></i>Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="row">
            <!-- Search Results -->
            <div class="col-lg-8 mb-5">
                <?php if($total_results > 0): ?>
                <div class="search-results">
                    <?php while($berita = mysqli_fetch_assoc($result_limit)): 
                        $tanggal = date("d M Y", strtotime($berita['tanggal_publish']));
                        $excerpt = strip_tags($berita['isi_berita']);
                        
                        // Highlight keyword in excerpt
                        $highlighted_excerpt = preg_replace(
                            "/(" . preg_quote($keyword, '/') . ")/i",
                            '<span class="highlight">$1</span>',
                            substr($excerpt, 0, 300)
                        ) . "...";
                        
                        // Highlight keyword in title
                        $highlighted_title = preg_replace(
                            "/(" . preg_quote($keyword, '/') . ")/i",
                            '<span class="highlight">$1</span>',
                            $berita['judul']
                        );
                    ?>
                    <div class="result-item">
                        <span class="result-category"><?php echo htmlspecialchars($berita['nama_kategori']); ?></span>
                        <h3 class="result-title">
                            <a href="berita.php?slug=<?php echo $berita['slug']; ?>">
                                <?php echo $highlighted_title; ?>
                            </a>
                        </h3>
                        <p class="result-excerpt">
                            <?php echo $highlighted_excerpt; ?>
                        </p>
                        <div class="result-meta">
                            <div class="result-date">
                                <i class="far fa-calendar"></i>
                                <?php echo $tanggal; ?>
                            </div>
                            <div class="result-author">
                                <i class="far fa-user"></i>
                                <?php echo htmlspecialchars($berita['nama_lengkap']); ?>
                            </div>
                            <div class="result-views">
                                <i class="far fa-eye"></i>
                                <?php echo $berita['views']; ?> views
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
                                <a class="page-link" href="cari.php?q=<?php echo urlencode($keyword); ?>&page=<?php echo $page-1; ?>" aria-label="Previous">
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
                                <a class="page-link" href="cari.php?q=<?php echo urlencode($keyword); ?>&page=<?php echo $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="cari.php?q=<?php echo urlencode($keyword); ?>&page=<?php echo $page+1; ?>" aria-label="Next">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <div class="text-center text-muted mt-2">
                        Menampilkan <?php echo min($limit, $total_results - $offset); ?> dari <?php echo $total_results; ?> hasil
                        (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>)
                    </div>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>Tidak ada hasil ditemukan</h3>
                    <p class="text-muted">
                        Maaf, tidak ada berita yang ditemukan untuk "<strong><?php echo htmlspecialchars($keyword); ?></strong>".
                    </p>
                    
                    <div class="suggestions">
                        <h5>Saran Pencarian:</h5>
                        <ul>
                            <li><a href="cari.php?q=Liga Inggris">Cari "Liga Inggris"</a></li>
                            <li><a href="cari.php?q=Liga Champions">Cari "Liga Champions"</a></li>
                            <li><a href="cari.php?q=Transfer Pemain">Cari "Transfer Pemain"</a></li>
                            <li><a href="cari.php?q=Manchester City">Cari "Manchester City"</a></li>
                            <li><a href="cari.php?q=Barcelona">Cari "Barcelona"</a></li>
                        </ul>
                    </div>
                    
                    <a href="index.php" class="btn btn-primary mt-4">
                        <i class="fas fa-arrow-left me-2"></i>Kembali ke Beranda
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Kategori -->
                <div class="sidebar-card">
                    <h5 class="sidebar-title">Kategori Berita</h5>
                    <ul class="category-list">
                        <?php 
                        mysqli_data_seek($result_kategori, 0);
                        while($kat = mysqli_fetch_assoc($result_kategori)): 
                        ?>
                        <li>
                            <a href="kategori.php?id=<?php echo $kat['id_kategori']; ?>">
                                <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                                <span class="category-count"><?php echo $kat['jumlah_berita']; ?></span>
                            </a>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
                
                <!-- Berita Populer -->
                <div class="sidebar-card">
                    <h5 class="sidebar-title">Berita Populer</h5>
                    <?php if(mysqli_num_rows($result_populer) > 0): ?>
                        <?php while($populer = mysqli_fetch_assoc($result_populer)): 
                            $tanggal_populer = date("d M", strtotime($populer['tanggal_publish']));
                        ?>
                        <div class="popular-article">
                            <?php 
                            $gambar_populer_path = 'assets/' . $populer['gambar'];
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
                
                <!-- Tips Pencarian -->
                <div class="sidebar-card">
                    <h5 class="sidebar-title">Tips Pencarian</h5>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <small>Gunakan kata kunci spesifik</small>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <small>Coba sinonim atau kata terkait</small>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <small>Periksa ejaan kata kunci</small>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <small>Gunakan nama tim atau pemain lengkap</small>
                        </li>
                        <li>
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <small>Coba cari berdasarkan kategori</small>
                        </li>
                    </ul>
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
                        mysqli_data_seek($result_kategori, 0);
                        $count = 0;
                        while($kat = mysqli_fetch_assoc($result_kategori) && $count < 4): 
                            $count++;
                        ?>
                        <li class="mb-2"><a href="kategori.php?id=<?php echo $kat['id_kategori']; ?>"><?php echo htmlspecialchars($kat['nama_kategori']); ?></a></li>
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
        // Auto-focus search box
        document.addEventListener('DOMContentLoaded', function() {
            const searchBox = document.querySelector('.search-box-large input');
            if (searchBox) {
                searchBox.focus();
                // Select all text for easy typing
                searchBox.select();
            }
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
        
        // Search suggestions
        const searchForm = document.querySelector('.search-box-large form');
        const searchInput = document.querySelector('.search-box-large input');
        
        if (searchForm && searchInput) {
            // Example search suggestions
            const suggestions = [
                'Liga Inggris', 'Liga Spanyol', 'Liga Italia', 'Liga Champions',
                'Transfer Pemain', 'Manchester City', 'Barcelona', 'Real Madrid',
                'Liverpool', 'Cristiano Ronaldo', 'Lionel Messi', 'Premier League',
                'La Liga', 'Serie A', 'Bundesliga', 'Piala Dunia'
            ];
            
            // Show suggestions on focus
            searchInput.addEventListener('focus', function() {
                showSuggestions();
            });
            
            function showSuggestions() {
                // You can implement a dropdown with suggestions here
                // For now, we'll just log them
                console.log('Search suggestions:', suggestions);
            }
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Focus search with Ctrl+K or Cmd+K
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const searchBox = document.querySelector('.search-box-large input');
                if (searchBox) {
                    searchBox.focus();
                    searchBox.select();
                }
            }
            
            // Clear search with Escape
            if (e.key === 'Escape') {
                const searchBox = document.querySelector('.search-box-large input');
                if (document.activeElement === searchBox) {
                    searchBox.blur();
                }
            }
        });
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>