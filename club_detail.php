<?php
session_start();
include("config/db.php");

// 1. ตรวจสอบว่ามีการส่งค่า id มาทาง URL หรือไม่
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$club_id = intval($_GET['id']);

// 2. คิวรีดึงข้อมูลชมรมเฉพาะ ID ที่เลือก
$sql = "SELECT * FROM clubs WHERE id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $club_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('ไม่พบข้อมูลชมรมที่ท่านเลือก'); window.location='index.php';</script>";
    exit();
}

$club = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดชมรม <?= htmlspecialchars($club['name']); ?> | มรภ.หมู่บ้านจอมบึง</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        :root {
            --primary-color: #1a237e;
            --secondary-color: #ffca28;
            --dark-color: #2c2c54;
            --light-bg: #f8f9fa;
        }
        body {
            font-family: 'Prompt', sans-serif;
            background-color: var(--light-bg);
            color: #454d55;
        }
        h1, h2, h3, h4, h5, .club-title {
            font-family: 'Kanit', sans-serif;
            color: var(--primary-color);
        }
        
        /* แก้ไขแถบเมนูด้านบน */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--dark-color));
            padding: 12px 0;
        }

        .detail-card {
            background: white;
            border: none;
            border-radius: 24px;
        }
        .icon-circle {
            width: 90px;
            height: 90px;
            background: rgba(26, 35, 126, 0.08);
            color: var(--primary-color);
            font-size: 2.8rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 6px 16px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center text-decoration-none text-white" href="index.php">
            <img src="mcru.png" alt="Logo" class="me-3" style="height: 60px; width: auto; object-fit: contain;">
            <div class="d-flex flex-column">
                <span class="fs-5 fw-bold text-white mb-0" style="font-family: 'Kanit', sans-serif; letter-spacing: 0.3px;">ระบบชมรมนักศึกษา</span>
                <span class="small text-warning opacity-90" style="font-size: 0.75rem;">มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</span>
            </div>
        </a>
        <a href="index.php" class="btn btn-outline-light rounded-pill px-4 fw-medium btn-sm transition-all">
            <i class="fa-solid fa-arrow-left me-2"></i> กลับหน้าแรก
        </a>
    </div>
</nav>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="detail-card shadow-sm p-4 p-md-5">
                
                <div class="d-flex flex-column flex-sm-row align-items-center text-center text-sm-start mb-4">
                    <div class="icon-circle mb-3 mb-sm-0 me-sm-4">
                        <i class="fa-solid <?= !empty($club['icon']) ? htmlspecialchars($club['icon']) : 'fa-users'; ?>"></i>
                    </div>
                    <div>
                        <h2 class="club-title fw-bold mb-2"><?= htmlspecialchars($club['name']); ?></h2>
                        <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-sm-start align-items-center">
                            <?php if ($club['status'] == 'open') { ?>
                                <span class="badge bg-success-subtle text-success border border-success rounded-pill status-badge">
                                    <i class="fa-solid fa-circle-check me-1"></i> เปิดรับสมัครสมาชิก
                                </span>
                            <?php } else { ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger rounded-pill status-badge">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> ปิดรับสมัครแล้ว
                                </span>
                            <?php } ?>
                            
                            <span class="badge bg-light text-dark border rounded-pill status-badge">
                                <i class="fa-solid fa-user-group me-1 text-primary"></i> โควตาที่รับ: <?= htmlspecialchars($club['club_limit']); ?> คน
                            </span>
                        </div>
                    </div>
                </div>

                <hr class="opacity-25 my-4">

                <div class="p-3 bg-light rounded-3 mb-4">
                    <h6 class="fw-bold mb-2 text-dark"><i class="fa-solid fa-id-card text-secondary me-2"></i>บุคลากรที่ปรึกษาชมรม</h6>
                    <p class="mb-0 text-secondary ps-4">
                        <?= htmlspecialchars($club['advisor_name']); ?>
                    </p>
                </div>

                <div class="mb-5">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-info me-2 text-primary"></i>รายละเอียดและวัตถุประสงค์</h5>
                    <div class="text-secondary ps-2" style="line-height: 1.8; white-space: pre-line;">
                        <?= !empty($club['detail']) ? htmlspecialchars($club['detail']) : 'ไม่ได้ระบุรายละเอียดเพิ่มเติม'; ?>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <?php if ($club['status'] == 'open') { ?>
                        <a href="register_club_process.php?id=<?= $club['id']; ?>" class="btn btn-warning btn-lg px-5 rounded-pill fw-medium shadow-sm text-dark w-100 py-3 fs-5" onclick="return confirm('ยืนยันที่จะส่งคำขอเข้าสมัครชมรมนี้ใช่หรือไม่?');">
                            <i class="fa-solid fa-user-plus me-2"></i> กดสมัครสมาชิกชมรมนี้
                        </a>
                    <?php } else { ?>
                        <button class="btn btn-secondary btn-lg px-5 rounded-pill w-100 py-3 disabled" disabled>
                            <i class="fa-solid fa-ban me-2"></i> ไม่สามารถสมัครได้เนื่องจากปิดระบบแล้ว
                        </button>
                    <?php } ?>
                </div>

            </div>
        </div>
    </div>
</div>

<footer class="text-center p-4 mt-5">
    <div class="container">
        <p class="mb-0 small text-muted">&copy; 2026 ระบบบริหารจัดการชมรม มหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>