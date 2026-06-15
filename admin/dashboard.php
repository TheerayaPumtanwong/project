<?php
session_start();

// 🛠️ แก้ไขจุดที่ 1: เปลี่ยนมาเช็กตัวแปร 'username' ให้ตรงกันกับไฟล์ login.php
if(!isset($_SESSION['username'])){
    header("Location: ../login.php");
    exit();
}
include("../config/db.php");

// หากใน login.php ยังไม่ได้ตั้งค่า $_SESSION['role'] ให้กำหนดค่าเริ่มต้นเป็นสิทธิ์ทั่วไปก่อน
if(!isset($_SESSION['role'])){
    $_SESSION['role'] = ''; 
}

// 🛠️ สร้างตัวแปรแก้บั๊กจุดที่ 2: ผูกค่าให้กับ $_SESSION['user'] เพื่อให้ด้านล่างเรียกใช้แล้วไม่ Error
if(!isset($_SESSION['user'])){
    $_SESSION['user'] = $_SESSION['username'];
}

// ดึงข้อมูลสถิติต่างๆ มาโชว์บน Dashboard (แบบ Real-time ดึงจากฐานข้อมูลจริง)
$count_news = $conn->query("SELECT COUNT(*) as c FROM news")->fetch_assoc();

$count_students = 0;
$count_clubs = 0;

if ($conn->query("SHOW TABLES LIKE 'club_registrations'")->num_rows > 0) {
    // 🛠️ ปรับปรุง: นับจำนวนนักศึกษาจากตารางจริงที่มีข้อมูลอยู่ (club_registrations)
    $res = $conn->query("SELECT COUNT(DISTINCT student_id) as c FROM club_registrations")->fetch_assoc();
    $count_students = $res['c'];
}

if ($conn->query("SHOW TABLES LIKE 'clubs'")->num_rows > 0) {
    $res = $conn->query("SELECT COUNT(*) as c FROM clubs")->fetch_assoc();
    $count_clubs = $res['c'];
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แผงควบคุมผู้ดูแลระบบ | ระบบจัดการชมรม มรภ.หมู่บ้านจอมบึง</title>

    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        :root {
            --primary-color: #1a237e;
            --secondary-color: #ffca28;
            --dark-color: #2c2c54;
            --bg-light: #f4f6f9;
        }

        body {
            font-family: 'Prompt', sans-serif;
            background-color: var(--bg-light);
            margin: 0;
        }

        h1, h2, h3, h4, h5, .sidebar-heading {
            font-family: 'Kanit', sans-serif;
        }

        /* Layout โครงสร้างหน้า Dashboard */
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }

        /* Sidebar สไตล์โมเดิร์น */
        #sidebar {
            min-width: 260px;
            max-width: 260px;
            background: linear-gradient(180deg, var(--primary-color), var(--dark-color));
            color: #fff;
            min-height: 100vh;
            transition: all 0.3s;
        }
        .sidebar-header {
            padding: 20px;
            background: rgba(0, 0, 0, 0.15);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        #sidebar ul p {
            color: rgba(255,255,255,0.5);
            padding: 10px 20px 5px;
            font-size: 0.85rem;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        #sidebar ul.components {
            padding: 15px 0;
        }
        #sidebar ul li a {
            padding: 12px 20px;
            font-size: 1rem;
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: 0.3s;
        }
        #sidebar ul li a i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        #sidebar ul li a:hover, #sidebar ul li.active > a {
            color: var(--secondary-color);
            background: rgba(255, 255, 255, 0.08);
            border-left: 4px solid var(--secondary-color);
        }
        #sidebar ul li.logout-item a:hover {
            color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
            border-left-color: #ff6b6b;
        }

        /* ส่วนเนื้อหาหลัก (Content Area) */
        #content {
            width: 100%;
            padding: 30px;
            transition: all 0.3s;
        }

        /* Top Navigation Bar Inside Content */
        .top-navbar {
            background: #fff;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            margin-bottom: 30px;
        }

        /* การตกแต่งการ์ดสถิติ (Stat Cards) */
        .stat-card {
            border: none;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            transition: 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
        }
        .icon-box {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
        }

        /* ปรับแต่งปุ่ม Quick Action */
        .btn-action {
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
            transition: 0.3s;
        }

        /* สำหรับหน้าจอมือถือ */
        @media (max-width: 768px) {
            .wrapper { flex-direction: column; }
            #sidebar { min-width: 100%; max-width: 100%; min-height: auto; }
            #content { padding: 15px; }
        }
    </style>
</head>
<body>

<div class="wrapper">
    <nav id="sidebar">
        <ul class="list-unstyled components">
            <p>เมนูหลัก</p>
            <li class="active">
                <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> หน้าแรกแดชบอร์ด</a>
            </li>
            <li>
                <a href="../index.php" target="_blank"><i class="fa-solid fa-globe"></i> ดูหน้าแรกเว็บไซต์</a>
            </li>
            <li>
                <a href="manage_news.php"><i class="fa-solid fa-newspaper"></i> จัดการข่าวสาร/ประกาศ</a>
            </li>
            
            <?php if($_SESSION['role'] == 'admin'){ ?>
            <li>
                <a href="manage_clubs.php"><i class="fa-solid fa-people-group"></i> จัดการข้อมูลชมรม</a>
            </li>
            <?php } ?>
            
            <li>
                <a href="admin_students.php"><i class="fa-solid fa-user-graduate"></i> จัดการรายชื่อนักศึกษา</a>
            </li>
            
            <p>บัญชีผู้ใช้</p>
            <li class="logout-item">
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ</a>
            </li>
        </ul>
    </nav>

    <div id="content">
        <div class="top-navbar d-flex justify-content-between align-items-center">
            <h4 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-gauge me-2 text-primary"></i>Dashboard</h4>
            <div class="d-flex align-items-center">
                <span class="me-3 text-muted small d-none d-sm-inline"><i class="fa-regular fa-user me-1"></i> ผู้ลงชื่อเข้าใช้:</span>
                <span class="badge bg-primary px-3 py-2 rounded-pill fw-medium"><?= htmlspecialchars($_SESSION['user']); ?></span>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card stat-card p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small fw-medium">ข่าวสารและประกาศทั้งหมด</p>
                            <h2 class="fw-bold mb-0 text-dark"><?= $count_news['c']; ?> <span class="fs-6 text-muted fw-normal">รายการ</span></h2>
                        </div>
                        <div class="icon-box bg-primary-subtle text-primary">
                            <i class="fa-solid fa-bullhorn"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card stat-card p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small fw-medium">ชมรมในมหาวิทยาลัย</p>
                            <h2 class="fw-bold mb-0 text-dark"><?= $count_clubs; ?> <span class="fs-6 text-muted fw-normal">ชมรม</span></h2>
                        </div>
                        <div class="icon-box bg-success-subtle text-success">
                            <i class="fa-solid fa-building-shield"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card stat-card p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 small fw-medium">นักศึกษาในระบบรวม</p>
                            <h2 class="fw-bold mb-0 text-dark"><?= $count_students; ?> <span class="fs-6 text-muted fw-normal">คน</span></h2>
                        </div>
                        <div class="icon-box bg-warning-subtle text-warning">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 p-4 shadow-sm mb-4" style="border-radius: 16px;">
            <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-bolt text-warning me-2"></i>ทางลัดการจัดการด่วน (Quick Actions)</h5>
            <div class="d-flex flex-wrap gap-3">
                <a href="manage_news.php" class="btn btn-primary btn-action shadow-sm">
                    <i class="fa-solid fa-plus me-1"></i> เพิ่มข่าวสาร/ประกาศใหม่
                </a>
                <a href="admin_students.php" class="btn btn-success btn-action text-white shadow-sm">
                    <i class="fa-solid fa-user-plus me-1"></i> จัดการ/เพิ่มรายชื่อนักศึกษา
                </a>
                
                <?php if($_SESSION['role'] == 'admin'){ ?>
                <a href="manage_clubs.php" class="btn btn-info btn-action text-white shadow-sm">
                    <i class="fa-solid fa-layer-group me-1"></i> ควบคุมข้อมูลชมรม
                </a>
                <?php } ?>
            </div>
        </div>

        <div class="alert alert-info border-0 p-4 d-flex align-items-start" style="border-radius: 16px;" role="alert">
            <i class="fa-solid fa-circle-info fa-xl me-3 mt-1"></i>
            <div>
                <h5 class="alert-heading fw-bold">ยินดีต้อนรับเข้าสู่ระบบจัดการหลังบ้าน</h5>
                <p class="mb-0 small text-secondary">คุณสามารถใช้เมนูด้านซ้ายมือหรือปุ่มทางลัดด้านบนในการแก้ไข ปรับปรุง และควบคุมข้อมูลทั้งหมดภายในระบบชมรมของมหาวิทยาลัยราชภัฏหมู่บ้านจอมบึง หากต้องการออกจากระบบอย่างปลอดภัย กรุณากดปุ่ม "ออกจากระบบ" ทุกครั้งหลังเสร็จสิ้นการทำงานค่ะ</p>
            </div>
        </div>
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>