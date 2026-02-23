<?php
require_once 'config.php';

// Proses form kontak
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $subjek = mysqli_real_escape_string($conn, $_POST['subjek']);
    $pesan = mysqli_real_escape_string($conn, $_POST['pesan']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    $tanggal = date('Y-m-d H:i:s');
    
    // Validasi
    if (empty($nama) || empty($email) || empty($subjek) || empty($pesan)) {
        $error_message = "Semua field wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid!";
    } else {
        // Simpan ke database (buat tabel kontak jika belum ada)
        $check_table = "SHOW TABLES LIKE 'kontak'";
        $result_check = mysqli_query($conn, $check_table);
        
        if (mysqli_num_rows($result_check) == 0) {
            // Buat tabel kontak
            $create_table = "CREATE TABLE kontak (
                id_kontak INT(11) PRIMARY KEY AUTO_INCREMENT,
                nama VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                subjek VARCHAR(200) NOT NULL,
                pesan TEXT NOT NULL,
                jenis ENUM('pertanyaan', 'masukan', 'kerjasama', 'lainnya') DEFAULT 'pertanyaan',
                tanggal DATETIME NOT NULL,
                status ENUM('unread', 'read', 'replied') DEFAULT 'unread'
            )";
            mysqli_query($conn, $create_table);
        }
        
        // Insert data
        $query = "INSERT INTO kontak (nama, email, subjek, pesan, jenis, tanggal) 
                  VALUES ('$nama', '$email', '$subjek', '$pesan', '$jenis', '$tanggal')";
        
        if (mysqli_query($conn, $query)) {
            $success_message = "Pesan Anda berhasil dikirim! Kami akan membalasnya secepatnya.";
            
            // Reset form
            $_POST = array();
        } else {
            $error_message = "Terjadi kesalahan: " . mysqli_error($conn);
        }
    }
}

//  Ambil semua kategori untuk sidebar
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
    <title>Kontak Kami - Portal Berita Sepakbola Online</title>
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
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('https://images.unsplash.com/photo-1517649763962-0c623066013b?ixlib=rb-4.0.3&auto=format&fit=crop&w=1470&q=80');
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
        
        /* Contact Section */
        .contact-section {
            margin-bottom: 80px;
        }
        
        .contact-card {
            background-color: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            height: 100%;
            transition: transform 0.3s;
        }
        
        .contact-card:hover {
            transform: translateY(-10px);
        }
        
        .contact-form-card {
            background-color: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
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
        
        /* Contact Info */
        .contact-info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 30px;
            padding: 25px;
            background-color: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .contact-info-item:hover {
            background-color: rgba(26, 115, 232, 0.05);
            transform: translateX(10px);
        }
        
        .contact-icon {
            width: 60px;
            height: 60px;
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
        
        .contact-info-content h4 {
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .contact-info-content p {
            color: #666;
            margin-bottom: 0;
        }
        
        /* Form Styles */
        .form-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(26, 115, 232, 0.25);
        }
        
        .required::after {
            content: " *";
            color: #dc3545;
        }
        
        /* Map */
        .map-container {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 40px;
        }
        
        .map-container iframe {
            width: 100%;
            height: 400px;
            border: none;
        }
        
        /* Social Media */
        .social-section {
            text-align: center;
            padding: 60px 0;
            background-color: white;
            border-radius: 15px;
            margin-bottom: 60px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .social-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background-color: #f8f9fa;
            color: #555;
            font-size: 1.8rem;
            margin: 0 10px 20px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .social-icon:hover {
            transform: translateY(-10px);
        }
        
        .social-icon.facebook:hover {
            background-color: #1877f2;
            color: white;
        }
        
        .social-icon.twitter:hover {
            background-color: #1da1f2;
            color: white;
        }
        
        .social-icon.instagram:hover {
            background: linear-gradient(45deg, #405de6, #5851db, #833ab4, #c13584, #e1306c, #fd1d1d);
            color: white;
        }
        
        .social-icon.youtube:hover {
            background-color: #ff0000;
            color: white;
        }
        
        .social-icon.whatsapp:hover {
            background-color: #25d366;
            color: white;
        }
        
        .social-icon.telegram:hover {
            background-color: #0088cc;
            color: white;
        }
        
        /* FAQ Section */
        .faq-section {
            margin-bottom: 60px;
        }
        
        .accordion-custom .accordion-item {
            border: none;
            border-radius: 10px;
            margin-bottom: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .accordion-custom .accordion-button {
            background-color: white;
            color: var(--dark-color);
            font-weight: 600;
            padding: 20px 25px;
            border: none;
            border-radius: 10px !important;
        }
        
        .accordion-custom .accordion-button:not(.collapsed) {
            background-color: var(--primary-color);
            color: white;
            box-shadow: none;
        }
        
        .accordion-custom .accordion-button:focus {
            box-shadow: none;
            border-color: transparent;
        }
        
        .accordion-custom .accordion-body {
            padding: 25px;
            background-color: #f8f9fa;
        }
        
        /* Working Hours */
        .hours-card {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .hours-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .hours-list li {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .hours-list li:last-child {
            border-bottom: none;
        }
        
        .hours-day {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .hours-time {
            color: var(--primary-color);
            font-weight: 500;
        }
        
        /* Alert Messages */
        .alert-contact {
            border-radius: 10px;
            border: none;
            padding: 20px 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
            
            .contact-card, .contact-form-card {
                padding: 25px;
            }
            
            .contact-info-item {
                padding: 20px;
            }
            
            .social-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
                margin: 0 5px 15px;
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
                            <?php while($kategori = mysqli_fetch_assoc($result_all_kategori)): ?>
                            <li><a class="dropdown-item" href="kategori.php?id=<?php echo $kategori['id_kategori']; ?>">
                                <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                            </a></li>
                            <?php endwhile; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tentang.php">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="kontak.php">Kontak</a>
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
                    <li class="breadcrumb-item active" aria-current="page">Kontak Kami</li>
                </ol>
            </nav>
            
            <div class="text-center">
                <h1 class="hero-title">Hubungi Kami</h1>
                <p class="hero-subtitle">
                    Kami siap membantu menjawab pertanyaan, menerima masukan, atau membicarakan kerjasama. 
                    Jangan ragu untuk menghubungi tim kami.
                </p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Contact Info & Form -->
        <div class="contact-section">
            <div class="row">
                <!-- Contact Information -->
                <div class="col-lg-4 mb-4">
                    <div class="contact-card">
                        <h2 class="section-title">Informasi Kontak</h2>
                        
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-info-content">
                                <h4>Alamat Kantor</h4>
                                <p>
                                    Jl. Sepakbola No. 123, Kuningan<br>
                                    Jakarta Selatan 12940<br>
                                    Indonesia
                                </p>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-info-content">
                                <h4>Telepon & Fax</h4>
                                <p>
                                    <strong>Redaksi:</strong> (021) 1234-5678<br>
                                    <strong>Iklan:</strong> (021) 1234-5679<br>
                                    <strong>Fax:</strong> (021) 1234-5680
                                </p>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-info-content">
                                <h4>Email</h4>
                                <p>
                                    <strong>Redaksi:</strong> redaksi@footnews.com<br>
                                    <strong>Iklan:</strong> iklan@footnews.com<br>
                                    <strong>Support:</strong> support@footnews.com
                                </p>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-info-content">
                                <h4>Jam Operasional</h4>
                                <p>
                                    <strong>Senin - Jumat:</strong> 08:00 - 17:00 WIB<br>
                                    <strong>Sabtu:</strong> 08:00 - 14:00 WIB<br>
                                    <strong>Minggu & Libur:</strong> Tutup
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Contact Form -->
                <div class="col-lg-8 mb-4">
                    <div class="contact-form-card">
                        <h2 class="section-title">Kirim Pesan</h2>
                        <p class="mb-4">Isi form di bawah ini untuk menghubungi kami. Kami akan membalas pesan Anda secepatnya.</p>
                        
                        <!-- Alert Messages -->
                        <?php if ($success_message): ?>
                        <div class="alert alert-success alert-contact alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-contact alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="contactForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nama" class="form-label required">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama" name="nama" 
                                           value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>" 
                                           placeholder="Masukkan nama lengkap" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label required">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                           placeholder="nama@contoh.com" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="subjek" class="form-label required">Subjek</label>
                                    <input type="text" class="form-control" id="subjek" name="subjek" 
                                           value="<?php echo isset($_POST['subjek']) ? htmlspecialchars($_POST['subjek']) : ''; ?>" 
                                           placeholder="Subjek pesan" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="jenis" class="form-label required">Jenis Pesan</label>
                                    <select class="form-select" id="jenis" name="jenis" required>
                                        <option value="">Pilih jenis pesan</option>
                                        <option value="pertanyaan" <?php echo (isset($_POST['jenis']) && $_POST['jenis'] == 'pertanyaan') ? 'selected' : ''; ?>>Pertanyaan</option>
                                        <option value="masukan" <?php echo (isset($_POST['jenis']) && $_POST['jenis'] == 'masukan') ? 'selected' : ''; ?>>Masukan/Saran</option>
                                        <option value="kerjasama" <?php echo (isset($_POST['jenis']) && $_POST['jenis'] == 'kerjasama') ? 'selected' : ''; ?>>Kerjasama</option>
                                        <option value="lainnya" <?php echo (isset($_POST['jenis']) && $_POST['jenis'] == 'lainnya') ? 'selected' : ''; ?>>Lainnya</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="pesan" class="form-label required">Pesan</label>
                                <textarea class="form-control" id="pesan" name="pesan" rows="6" 
                                          placeholder="Tulis pesan Anda di sini..." required><?php echo isset($_POST['pesan']) ? htmlspecialchars($_POST['pesan']) : ''; ?></textarea>
                                <div class="form-text">Maksimal 1000 karakter.</div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Kirim Pesan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map Section -->
        <div class="map-container">
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.521260322283!2d106.8195613506864!3d-6.194741395493371!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f5390917b759%3A0x6b45e67356080477!2sJl.%20Jend.%20Sudirman%2C%20RT.5%2FRW.4%2C%20Karet%20Semanggi%2C%20Kecamatan%20Setiabudi%2C%20Kota%20Jakarta%20Selatan%2C%20Daerah%20Khusus%20Ibukota%20Jakarta%2012930!5e0!3m2!1sen!2sid!4v1636017281231!5m2!1sen!2sid" 
                allowfullscreen="" 
                loading="lazy">
            </iframe>
        </div>

        <!-- Social Media Section -->
        <div class="social-section">
            <h2 class="section-title center">Ikuti Kami di Media Sosial</h2>
            <p class="lead mb-5">Tetap terhubung dengan kami melalui media sosial untuk update terbaru.</p>
            
            <div class="social-icons-container">
                <a href="#" class="social-icon facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" class="social-icon twitter">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" class="social-icon instagram">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" class="social-icon youtube">
                    <i class="fab fa-youtube"></i>
                </a>
                <a href="#" class="social-icon whatsapp">
                    <i class="fab fa-whatsapp"></i>
                </a>
                <a href="#" class="social-icon telegram">
                    <i class="fab fa-telegram"></i>
                </a>
            </div>
            
            <p class="mt-4 text-muted">
                <i class="fas fa-hashtag me-1"></i> #FootNews #SepakbolaIndonesia
            </p>
        </div>

        <!-- FAQ & Working Hours -->
        <div class="row">
            <!-- FAQ Section -->
            <div class="col-lg-8 mb-4">
                <div class="faq-section">
                    <h2 class="section-title">Pertanyaan yang Sering Diajukan</h2>
                    <div class="accordion accordion-custom" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    Bagaimana cara mengirim berita atau press release ke FootNews?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Anda dapat mengirimkan berita atau press release melalui email ke redaksi@footnews.com. 
                                    Pastikan untuk mencantumkan informasi kontak yang jelas dan lampirkan materi pendukung 
                                    seperti foto atau dokumen yang relevan. Tim redaksi kami akan meninjau dan menghubungi 
                                    Anda jika diperlukan informasi tambahan.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    Berapa lama waktu tunggu untuk mendapatkan balasan dari tim?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Kami berusaha membalas semua pesan dalam waktu 1-2 hari kerja. Untuk pertanyaan mendesak, 
                                    Anda dapat menghubungi kami melalui telepon di (021) 1234-5678 pada jam operasional. 
                                    Pesan yang diterima di akhir pekan atau hari libur akan dibalas pada hari kerja berikutnya.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    Apakah FootNews menerima kontributor atau penulis lepas?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Ya, kami selalu terbuka untuk bekerja sama dengan penulis lepas yang memiliki pengetahuan 
                                    mendalam tentang sepakbola. Silakan kirimkan portofolio dan contoh tulisan Anda ke 
                                    redaksi@footnews.com dengan subjek "Lamaran Penulis Lepas". Tim kami akan meninjau 
                                    aplikasi Anda dan menghubungi jika ada kesempatan kerja sama.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    Bagaimana cara memasang iklan di FootNews?
                                </button>
                            </h2>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Untuk informasi pemasangan iklan, silakan hubungi tim iklan kami di iklan@footnews.com 
                                    atau telepon (021) 1234-5679. Kami menyediakan berbagai pilihan iklan termasuk banner, 
                                    sponsored content, newsletter sponsorship, dan kemitraan khusus. Tim kami akan memberikan 
                                    informasi lengkap mengenai paket iklan dan harga.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                    Apakah ada syarat khusus untuk mengirimkan komentar di berita?
                                </button>
                            </h2>
                            <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Semua pengunjung dapat mengirimkan komentar selama mengikuti pedoman komunitas kami. 
                                    Komentar harus relevan dengan topik berita, tidak mengandung konten SARA, ujaran kebencian, 
                                    atau informasi palsu. Semua komentar akan dimoderasi sebelum ditampilkan untuk menjaga 
                                    kualitas diskusi di platform kami.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Working Hours -->
            <div class="col-lg-4 mb-4">
                <div class="hours-card">
                    <h2 class="section-title">Jam Operasional</h2>
                    <ul class="hours-list">
                        <li>
                            <span class="hours-day">Senin</span>
                            <span class="hours-time">08:00 - 17:00</span>
                        </li>
                        <li>
                            <span class="hours-day">Selasa</span>
                            <span class="hours-time">08:00 - 17:00</span>
                        </li>
                        <li>
                            <span class="hours-day">Rabu</span>
                            <span class="hours-time">08:00 - 17:00</span>
                        </li>
                        <li>
                            <span class="hours-day">Kamis</span>
                            <span class="hours-time">08:00 - 17:00</span>
                        </li>
                        <li>
                            <span class="hours-day">Jumat</span>
                            <span class="hours-time">08:00 - 17:00</span>
                        </li>
                        <li>
                            <span class="hours-day">Sabtu</span>
                            <span class="hours-time">08:00 - 14:00</span>
                        </li>
                        <li>
                            <span class="hours-day">Minggu</span>
                            <span class="hours-time text-muted">Tutup</span>
                        </li>
                    </ul>
                    
                    <div class="alert alert-info mt-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Catatan:</strong> Jam operasional dapat berubah pada hari libur nasional. 
                        Silakan hubungi kami terlebih dahulu untuk konfirmasi.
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
        // Form validation
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const nama = document.getElementById('nama').value.trim();
            const email = document.getElementById('email').value.trim();
            const subjek = document.getElementById('subjek').value.trim();
            const pesan = document.getElementById('pesan').value.trim();
            const jenis = document.getElementById('jenis').value;
            
            // Reset error states
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
            
            let isValid = true;
            
            // Validate name
            if (nama.length < 3) {
                showError('nama', 'Nama harus minimal 3 karakter');
                isValid = false;
            }
            
            // Validate email
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email)) {
                showError('email', 'Format email tidak valid');
                isValid = false;
            }
            
            // Validate subject
            if (subjek.length < 5) {
                showError('subjek', 'Subjek harus minimal 5 karakter');
                isValid = false;
            }
            
            // Validate message
            if (pesan.length < 20) {
                showError('pesan', 'Pesan harus minimal 20 karakter');
                isValid = false;
            }
            
            // Validate message type
            if (!jenis) {
                showError('jenis', 'Silakan pilih jenis pesan');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
            }
            
            function showError(fieldId, message) {
                const field = document.getElementById(fieldId);
                field.classList.add('is-invalid');
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'invalid-feedback';
                errorDiv.textContent = message;
                field.parentNode.appendChild(errorDiv);
            }
        });
        
        // Character counter for message
        const messageField = document.getElementById('pesan');
        if (messageField) {
            const charCounter = document.createElement('div');
            charCounter.className = 'form-text text-end';
            charCounter.id = 'charCounter';
            charCounter.textContent = '0/1000 karakter';
            messageField.parentNode.appendChild(charCounter);
            
            messageField.addEventListener('input', function() {
                const charCount = this.value.length;
                charCounter.textContent = `${charCount}/1000 karakter`;
                
                if (charCount > 1000) {
                    charCounter.classList.add('text-danger');
                    this.classList.add('is-invalid');
                } else {
                    charCounter.classList.remove('text-danger');
                    this.classList.remove('is-invalid');
                }
            });
        }
        
        // Auto-hide alert after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(() => bsAlert.close(), 5000);
            });
        }, 100);
        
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
        
        // Form field focus effects
        const formFields = document.querySelectorAll('.form-control, .form-select');
        formFields.forEach(field => {
            field.addEventListener('focus', function() {
                this.parentNode.classList.add('focused');
            });
            
            field.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentNode.classList.remove('focused');
                }
            });
        });
        
        // Social media icon hover enhancement
        const socialIcons = document.querySelectorAll('.social-icon');
        socialIcons.forEach(icon => {
            icon.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.1)';
            });
            
            icon.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
    </script>
</body>
</html>
<?php
// Tutup koneksi database
mysqli_close($conn);
?>