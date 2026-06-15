<?php
// เชื่อมต่อฐานข้อมูล (ปรับ Path ให้ตรงกับโครงสร้างของคุณ เช่น ../config/db.php หรือ config/db.php)
include("config/db.php"); 

// 1. ตรวจสอบว่ามีค่า ID ส่งมาเพื่อเปิดอ่านข่าวสารหรือไม่
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ไม่พบข่าวสารที่คุณต้องการเข้าชมค่ะ'); window.location.href='index.php';</script>";
    exit();
}

$news_id = $_GET['id'];

// 2. ใช้ Prepared Statement ดึงข้อมูลข่าวสารชิ้นนี้ออกมาจากตาราง news ตาม ID
$stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result = $stmt->get_result();
$news = $result->fetch_assoc();

// หากไม่พบข้อมูลข่าวสารในตาราง
if (!$news) {
    echo "<script>alert('ไม่พบข่าวสารนี้ในระบบ หรือข่าวสารอาจถูกลบไปแล้วค่ะ'); window.location.href='index.php';</script>";
    exit();
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($news['title']); ?> | ระบบชมรมนักศึกษา มรภ.หมู่บ้านจอมบึง</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        :root {
            --primary-color: #1a237e;
            --secondary-color: #ffca28;
            --dark-color: #2c2c54;
            --bg-light: #f8f9fa;
        }
        body {
            font-family: 'Prompt', sans-serif;
            background-color: var(--bg-light);
            color: #444;
        }
        h1, h2, h3, .news-title {
            font-family: 'Kanit', sans-serif;
            color: var(--dark-color);
        }
        .navbar-custom {
            background: var(--primary-color);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .detail-card {
            background: #white;
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.04);
            overflow: hidden;
            background-color: #ffffff;
        }
        .news-full-img {
            width: 100%;
            max-height: 480px;
            object-fit: cover;
        }
        .news-content {
            font-size: 1.1rem;
            line-height: 1.8;
            white-space: pre-line; /* สำคัญ: เพื่อให้แสดงการเว้นบรรทัดตามที่พิมพ์ในหลังบ้าน */
            color: #4a5568;
        }
        .btn-back {
            transition: all 0.2s ease-in-out;
            border-radius: 10px;
        }
        .btn-back:hover {
            background-color: #e2e8f0;
            transform: translateX(-3px);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-custom py-3 mb-5">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold" href="index.php">
            <i class="fa-solid fa-graduation-cap me-2 text-warning"></i>
            <span>ระบบชมรมนักศึกษามหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</span>
        </a>
    </div>
</nav>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            
            <div class="mb-4">
                <a href="index.php" class="btn btn-link text-decoration-none text-muted p-2 btn-back">
                    <i class="fa-solid fa-arrow-left me-2"></i> ย้อนกลับไปหน้าแรก
                </a>
            </div>

            <div class="card detail-card">
                
                <?php if (!empty($news['image']) && file_exists("uploads/" . $news['image'])): ?>
                    <img src="uploads/<?= htmlspecialchars($news['image']); ?>" class="news-full-img" alt="Cover Image">
                <?php endif; ?>

                <div class="card-body p-4 p-md-5">
                    
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="badge bg-success px-3 py-2 rounded-pill fw-medium" style="font-size: 0.85rem;">ประชาสัมพันธ์</span>
                        <small class="text-muted">
                            <i class="fa-regular fa-calendar me-1"></i> 
                            <?= date('d/m/Y', strtotime($news['created_at'])); ?> 
                            <i class="fa-regular fa-clock ms-2 me-1"></i> 
                            <?= date('H:i', strtotime($news['created_at'])); ?> น.
                        </small>
                    </div>

                    <h2 class="news-title fw-bold mb-4 border-bottom pb-3" style="line-height: 1.4;">
                        <?= htmlspecialchars($news['title']); ?>
                    </h2>

                    <div class="news-content mb-5">
                        <?= htmlspecialchars($news['detail']); ?>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>