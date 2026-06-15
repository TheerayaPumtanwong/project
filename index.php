<?php
session_start();
include("config/db.php");

// 🌟 เพิ่มคำสั่งดึงข้อมูลชมรมของนักศึกษาที่ล็อกอินอยู่มาแสดงบน Navbar (แก้ไข SESSION KEY ให้ถูกต้อง)
$student_club_name = ""; // กำหนดตัวแปรเริ่มต้น
if (isset($_SESSION['role']) && $_SESSION['role'] === 'student') {
    // 🛠️ แก้ไขจาก $_SESSION['username'] เป็น $_SESSION['student_id'] เพื่อให้ตรงกับโครงสร้างล็อกอินหลัก
    $student_user = $_SESSION['student_id'] ?? '';
    if (!empty($student_user)) {
        // ดึงเฉพาะชมรมที่ได้รับการอนุมัติ (approved) ล่าสุด
        $club_check_sql = "SELECT c.name AS club_name 
                           FROM club_registrations r
                           JOIN clubs c ON r.club_id = c.id
                           WHERE r.student_id = ? AND r.reg_status = 'approved'
                           LIMIT 1";
        
        if ($stmt_club = $conn->prepare($club_check_sql)) {
            $stmt_club->bind_param("s", $student_user);
            $stmt_club->execute();
            $club_res = $stmt_club->get_result();
            if ($club_res->num_rows > 0) {
                $club_row = $club_res->fetch_assoc();
                $student_club_name = $club_row['club_name'];
            }
            $stmt_club->close();
        }
    }
}

// 1. ดึงข้อมูลข่าวสารล่าสุด 3 รายการแรกจากตาราง news จริงในระบบ
$query_news = "SELECT * FROM news ORDER BY id DESC LIMIT 3";
$result_news = $conn->query($query_news);

// 2. เพิ่มคิวรีดึงข้อมูลชมรมทั้งหมดที่เปิดระบบอยู่ (status = 'open') เพื่อไปแสดงด้านล่าง
$query_clubs = "SELECT * FROM clubs WHERE status = 'open' ORDER BY id DESC";
$result_clubs = $conn->query($query_clubs);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบบริหารจัดการชมรมนักศึกษา | มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</title>

    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        :root {
            --primary-color: #1a237e; /* น้ำเงินเข้ม */
            --secondary-color: #ffca28; /* เหลืองทอง */
            --accent-color: #2e7d32; /* เขียว */
            --dark-color: #2c2c54;
            --light-bg: #f8f9fa;
        }

        body {
            font-family: 'Prompt', sans-serif;
            background-color: var(--light-bg);
            color: #454d55;
        }

        h1, h2, h3, h4, h5, h6, .navbar-brand {
            font-family: 'Kanit', sans-serif;
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--dark-color));
            padding: 12px 0;
        }
        .navbar-brand {
            font-weight: 600;
            letter-spacing: 0.5px;
            font-size: 1.4rem;
        }
        .nav-link {
            font-weight: 400;
            transition: 0.3s;
        }
        .nav-link:hover {
            color: var(--secondary-color) !important;
        }
        
        .transition-all {
            transition: all 0.25s ease-in-out;
        }

        /* 📸 ปรับปรุง Hero Section เพื่อเพิ่ม Contrast และลดความฉูดฉาดของรูปฉากหลัง */
        .hero {
            /* ใช้ Linear Gradient ซ้อนกันสองชั้นเพื่อทำหน้าที่เป็น Overlay มืดเข้มขึ้น ป้องกันรูป mm.jpg แย่งซีนตัวหนังสือ */
            background: linear-gradient(rgba(15, 23, 42, 0.65), rgba(30, 41, 59, 0.75)), url('mm.jpg');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed; /* Parallax effect */
            padding: 160px 0; /* เพิ่มพื้นที่ความสูงให้ดูโปร่ง หรูหราแบบเว็บสมัยใหม่ */
            color: white;
            text-align: center;
            border-bottom: 5px solid var(--secondary-color);
        }
        
        /* 🌟 ปรับปรุงดีไซน์เป็นสไตล์กระจกฝ้า (Glassmorphism) สวยพรีเมียมแบบตัวอย่างเป๊ะๆ */
        .hero-text-container {
            background: rgba(255, 255, 255, 0.1); /* พื้นหลังขาวโปร่งแสงบางๆ */
            display: inline-block;
            padding: 40px 60px; /* เพิ่ม Padding ให้มีพื้นที่หายใจ */
            border-radius: 16px; /* ขอบมนละมุนขึ้น */
            backdrop-filter: blur(12px); /* เพิ่มความเบลอฉากหลังให้ดูนวลตา */
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.2); /* เส้นขอบแก้วบางๆ */
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25); /* มิติเงาฟุ้งลอยเด่น */
        }

        .hero h1 {
            font-weight: 600;
            font-size: 3.2rem;
            text-shadow: 0 4px 12px rgba(0,0,0,0.3); /* เงาฟอนต์นุ่มขึ้น ไม่แข็งกระด้าง */
            letter-spacing: 1px;
        }
        .hero p {
            font-size: 1.3rem;
            opacity: 0.9;
            text-shadow: 0 2px 6px rgba(0,0,0,0.3);
        }

        /* Section Title */
        .section-title {
            position: relative;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 30px;
            padding-bottom: 10px;
        }
        .section-title::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 60px;
            height: 4px;
            background-color: var(--secondary-color);
            border-radius: 2px;
        }

        /* News Cards */
        .card-news {
            border: none;
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .card-news:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .card-news .img-wrapper {
            height: 200px;
            overflow: hidden;
        }
        .card-news img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: 0.5s;
        }
        .card-news:hover img {
            transform: scale(1.05);
        }

        /* Activity Cards */
        .card-activity {
            border: none;
            border-left: 5px solid var(--accent-color);
            background: #fff;
            border-radius: 4px 16px 16px 4px;
            transition: 0.3s;
        }
        .card-activity:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        /* Club Box / Card Styling */
        .club-box {
            background: white;
            padding: 30px 20px;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
        }
        .club-box .club-icon-wrapper {
            width: 70px;
            height: 70px;
            background-color: #f0f2f5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            transition: 0.3s;
        }
        .club-box i {
            font-size: 2rem;
            color: var(--primary-color);
            transition: 0.3s;
        }
        .club-box:hover {
            background: linear-gradient(135deg, var(--primary-color), var(--dark-color));
            color: white;
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(26, 35, 126, 0.2);
        }
        .club-box:hover .club-icon-wrapper {
            background-color: rgba(255, 255, 255, 0.15);
        }
        .club-box:hover i {
            color: var(--secondary-color);
        }
        .club-box:hover .text-muted {
            color: rgba(255,255,255,0.7) !important;
        }

        /* จำกัดรายละเอียดไม่ให้ยาวเกินและทำการ์ดเบี้ยว */
        .text-truncate-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.8rem;
        }
        
        /* Footer */
        footer {
            background: var(--dark-color);
            color: rgba(255,255,255,0.7);
            border-top: 4px solid var(--primary-color);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="mcru.png" alt="Logo" class="me-3" style="height: 60px; width: auto; object-fit: contain;">
            <div class="d-flex flex-column">
                <span class="fs-5 fw-bold text-white mb-0" style="font-family: 'Kanit', sans-serif; letter-spacing: 0.3px;">ระบบชมรมนักศึกษา</span>
                <span class="small text-warning opacity-90" style="font-size: 0.75rem; font-family: 'Prompt', sans-serif;">มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</span>
            </div>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link active px-3" href="index.php">หน้าแรก</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="#news-section">ข่าวสาร</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="contact.php">ติดต่อเรา</a></li>
                
                <?php if(isset($_SESSION['role'])){ ?>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <span class="text-white small me-2" style="font-family: 'Prompt', sans-serif;">
                            <i class="fa-regular fa-user me-1 text-warning"></i> 
                            สวัสดี, <strong class="text-warning">
                                <?= ($_SESSION['role'] === 'student') ? htmlspecialchars($_SESSION['fullname']) : htmlspecialchars($_SESSION['username']); ?>
                            </strong>
                            
                            <?php if ($_SESSION['role'] === 'student') { ?>
                                <?php if (!empty($student_club_name)) { ?>
                                    <span class="badge bg-success text-white rounded-pill ms-2 px-2 py-1" style="font-size: 0.8rem; font-weight: 400;">
                                        <i class="fa-solid fa-house-chimney-user me-1"></i> สังกัด: <?= htmlspecialchars($student_club_name); ?>
                                    </span>
                                <?php } else { ?>
                                    <span class="badge bg-secondary text-white rounded-pill ms-2 px-2 py-1" style="font-size: 0.8rem; font-weight: 400;">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> ยังไม่มีสังกัดชมรม
                                    </span>
                                <?php } ?>
                            <?php } ?>
                        </span>
                    </li>
                    
                    <?php if($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'president'){ ?>
                        <li class="nav-item mt-2 mt-lg-0 ms-lg-1">
                            <a class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-medium transition-all" href="admin/dashboard.php" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-gauge me-1"></i> หลังบ้าน
                            </a>
                        </li>
                    <?php } ?>

                    <li class="nav-item mt-2 mt-lg-0 ms-lg-1">
                        <a class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-medium bg-transparent text-white-50 border-secondary-subtle transition-all" 
                           href="admin/logout.php" 
                           onclick="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?');"
                           style="font-size: 0.85rem; border-color: rgba(255,255,255,0.2) !important;"
                           onmouseover="this.style.color='#fff'; this.style.backgroundColor='#dc3545'; this.style.borderColor='#dc3545';"
                           onmouseout="this.style.color='rgba(255,255,255,0.7)'; this.style.backgroundColor='transparent'; this.style.borderColor='rgba(255,255,255,0.2)';"
                        >
                            <i class="fa-solid fa-right-from-bracket me-1 text-danger"></i> ออกจากระบบ
                        </a>
                    </li>
                <?php } else { ?>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <a class="btn btn-warning text-dark px-4 rounded-pill fw-medium shadow-sm" href="login.php" style="font-size: 0.9rem; font-family: 'Kanit', sans-serif;">
                            <i class="fa-solid fa-right-to-bracket me-1"></i> เข้าสู่ระบบ
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </div>
</nav>

<div class="hero">
    <div class="container">
        <div class="hero-text-container">
            <h1 class="mb-2">ระบบบริหารจัดการชมรม</h1>
            <p class="lead mb-4 fw-light">มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง | Student Club Management System</p>
            <a href="#clubs" class="btn btn-warning text-dark rounded-pill px-4 fs-6 fw-medium shadow-sm border-0 transition-all" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">ดูชมรมทั้งหมด</a>
        </div>
    </div>
</div>

<main class="container my-5">
    <section class="mb-5" id="news-section">
        <h3 class="section-title"><i class="fa-solid fa-bullhorn me-2 text-danger"></i>ข่าวสารและประกาศ</h3>
        <div class="row g-4">
            <?php 
            if($result_news && $result_news->num_rows > 0){
                while($news = $result_news->fetch_assoc()){
            ?>
                <div class="col-md-4">
                    <div class="card-news shadow-sm">
                        <div class="img-wrapper">
                            <?php if($news['image'] != '' && file_exists("uploads/".$news['image'])){ ?>
                                <img src="uploads/<?= htmlspecialchars($news['image']); ?>" alt="news-cover">
                            <?php } else { ?>
                                <div class="bg-light d-flex align-items-center justify-content-center h-100 border-bottom">
                                    <div class="text-muted text-center py-5">
                                        <i class="fa-regular fa-image fa-3x d-block mb-2"></i>ไม่มีภาพหน้าปก
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="card-body p-4 d-flex flex-column flex-grow-1">
                            <span class="badge bg-success mb-2 align-self-start">ประชาสัมพันธ์</span>
                            <h5 class="card-title fw-bold text-truncate" title="<?= htmlspecialchars($news['title']); ?>">
                                <?= htmlspecialchars($news['title']); ?>
                            </h5>
                            <p class="text-muted small mb-4" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 3rem;">
                                <?= htmlspecialchars(strip_tags($news['detail'])); ?>
                            </p>
                            <div class="mt-auto">
                                <hr>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">
                                        <i class="fa-regular fa-calendar me-1"></i> 
                                        <?= date('d/m/Y', strtotime($news['created_at'])); ?>
                                    </span>
                                    <a href="news_detail.php?id=<?= $news['id']; ?>" class="btn btn-link btn-sm text-decoration-none p-0 fw-medium">
                                        อ่านต่อ <i class="fa-solid fa-arrow-right-long ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php 
                }
            } else {
            ?>
                <div class="col-12 text-center py-5 text-muted">
                    <i class="fa-regular fa-folder-open fa-3x mb-3 d-block"></i>
                    ยังไม่มีการประกาศข่าวสารในขณะนี้ค่ะ
                </div>
            <?php } ?>
        </div>
    </section>

    <section id="clubs" class="mb-5">
        <h3 class="section-title"><i class="fa-solid fa-users me-2 text-primary"></i>ชมรมในมหาวิทยาลัย</h3>
        <div class="row g-4">
            <?php 
            if($result_clubs && $result_clubs->num_rows > 0){
                while($club = $result_clubs->fetch_assoc()){
            ?>
                <div class="col-md-4 col-sm-6">
                    <div class="club-box shadow-sm">
                        <div class="club-icon-wrapper">
                            <i class="fa-solid <?= !empty($club['icon']) ? htmlspecialchars($club['icon']) : 'fa-users'; ?>"></i>
                        </div>
                        
                        <h5 class="fw-bold mb-2"><?= htmlspecialchars($club['name']); ?></h5>
                        
                        <p class="text-muted small mb-2">
                            <i class="fa-regular fa-id-card me-1 text-secondary"></i> อ.ที่ปรึกษา: <?= htmlspecialchars($club['advisor_name']); ?>
                        </p>
                        
                        <p class="text-secondary small text-truncate-2 px-2 mb-3">
                            <?= !empty($club['detail']) ? htmlspecialchars(strip_tags($club['detail'])) : 'ไม่มีรายละเอียดชมรม'; ?>
                        </p>
                        
                        <span class="badge bg-light text-dark border mb-3 px-3 py-2 rounded-pill small">
                            <i class="fa-solid fa-user-plus me-1 text-primary"></i> รับจำกัด <?= htmlspecialchars($club['club_limit']); ?> คน
                        </span>
                        
                        <a href="club_detail.php?id=<?= $club['id']; ?>" class="btn btn-primary btn-sm w-100 rounded-pill mt-2">
                            ดูรายละเอียดชมรม
                        </a>
                    </div>
                </div>
            <?php 
                }
            } else {
            ?>
                <div class="col-12 text-center py-5 text-muted">
                    <i class="fa-solid fa-ghost fa-3x mb-3 d-block text-secondary opacity-50"></i>
                    ยังไม่มีข้อมูลชมรมที่เปิดระบบรับสมัครในขณะนี้ค่ะ
                </div>
            <?php } ?>
        </div>
    </section>
</main>

<footer class="text-center p-4">
    <div class="container">
        <p class="mb-1 text-white">&copy; 2026 ระบบบริหารจัดการชมรม มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</p>
        
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>