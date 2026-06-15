<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}
include("../config/db.php");

if(isset($_POST['btn_save'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $advisor_name = mysqli_real_escape_string($conn, $_POST['advisor_name']);
    $icon = mysqli_real_escape_string($conn, $_POST['icon']);
    $detail = mysqli_real_escape_string($conn, $_POST['detail']);
    $club_limit = intval($_POST['club_limit']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // บันทึกข้อมูลลงตารางคอลัมน์ clubs
    $stmt = $conn->prepare("INSERT INTO clubs (name, advisor_name, icon, detail, club_limit, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssis", $name, $advisor_name, $icon, $detail, $club_limit, $status);
    
    if($stmt->execute()){
        $_SESSION['msg'] = "เพิ่มข้อมูลชมรมใหม่เรียบร้อยแล้วค่ะ!";
        header("Location: manage_clubs.php");
        exit();
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $conn->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มชมรมใหม่ | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2 family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary-color: #1a237e; --secondary-color: #ffca28; --dark-color: #2c2c54; --bg-light: #f4f6f9; }
        body { font-family: 'Prompt', sans-serif; background-color: var(--bg-light); margin: 0; }
        h4, h5, .form-label { font-family: 'Kanit', sans-serif; }
        .wrapper { display: flex; width: 100%; }
        #sidebar { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, var(--primary-color), var(--dark-color)); color: #fff; min-height: 100vh; }
        #sidebar ul p { color: rgba(255,255,255,0.5); padding: 10px 20px 5px; font-size: 0.85rem; margin: 0; }
        #sidebar ul.components { padding: 15px 0; }
        #sidebar ul li a { padding: 12px 20px; font-size: 1rem; display: flex; align-items: center; color: rgba(255, 255, 255, 0.8); text-decoration: none; }
        #sidebar ul li.active > a { color: var(--secondary-color); background: rgba(255, 255, 255, 0.08); border-left: 4px solid var(--secondary-color); }
        #content { width: 100%; padding: 30px; }
        .form-card { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .form-control, .form-select { border-radius: 8px; padding: 10px 15px; }
    </style>
</head>
<body>

<div class="wrapper">
    <nav id="sidebar">
        <ul class="list-unstyled components">
            <p>เมนูหลัก</p>
            <li><a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> หน้าแรกแดชบอร์ด</a></li>
            <li><a href="../index.php" target="_blank"><i class="fa-solid fa-globe"></i> ดูหน้าแรกเว็บไซต์</a></li>
            <li><a href="manage_news.php"><i class="fa-solid fa-newspaper"></i> จัดการข่าวสาร/ประกาศ</a></li>
            <li class="active"><a href="manage_clubs.php"><i class="fa-solid fa-people-group"></i> จัดการข้อมูลชมรม</a></li>
            <li><a href="manage_students.php"><i class="fa-solid fa-user-graduate"></i> จัดการรายชื่อนักศึกษา</a></li>
            <p>บัญชีผู้ใช้</p>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ</a></li>
        </ul>
    </nav>

    <div id="content">
        <div class="bg-white p-3 rounded-3 shadow-sm mb-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-plus text-primary me-2"></i>เพิ่มข้อมูลชมรมใหม่เข้าสู่ระบบ</h5>
            <a href="manage_clubs.php" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">ย้อนกลับ</a>
        </div>

        <div class="form-card">
            <form action="add_club.php" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">ชื่อชมรม <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="กรอกชื่อชมรมกิจกรรม" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">อาจารย์ที่ปรึกษาชมรม</label>
                        <input type="text" name="advisor_name" class="form-control" placeholder="ชื่อ-นามสกุล อาจารย์ที่ปรึกษา">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">สัญลักษณ์ไอคอนหมวดหมู่</label>
                        <select name="icon" class="form-select">
                            <option value="fa-solid fa-laptop-code">💻 เทคโนโลยี / คอมพิวเตอร์</option>
                            <option value="fa-solid fa-users">👥 กิจกรรมอาสา / พัฒนาชุมชน</option>
                            <option value="fa-solid fa-dumbbell">🏋️ กีฬา / นันทนาการ</option>
                            <option value="fa-solid fa-music">🎵 ศิลปวัฒนธรรม / ดนตรี</option>
                            <option value="fa-solid fa-book-open">📖 วิชาการ / ส่งเสริมการเรียนรู้</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">จำนวนจำกัดรับสมัคร (คน) <span class="text-danger">*</span></label>
                        <input type="number" name="club_limit" class="form-control" value="50" min="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">สถานะการเปิดระบบ</label>
                        <select name="status" class="form-select">
                            <option value="open">เปิดรับสมัครสมาชิก</option>
                            <option value="closed">ปิดรับสมัครชั่วคราว</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">รายละเอียด / วัตถุประสงค์ของชมรม</label>
                        <textarea name="detail" class="form-control" rows="4" placeholder="กรอกรายละเอียดเนื้อหาของชมรมย่อย..."></textarea>
                    </div>
                </div>
                <div class="text-end mt-4 border-top pt-3">
                    <button type="submit" name="btn_save" class="btn btn-primary px-4 rounded-pill fw-medium"><i class="fa-solid fa-floppy-disk me-1"></i> บันทึกข้อมูลชมรม</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>