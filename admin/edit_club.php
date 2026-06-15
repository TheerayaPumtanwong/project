<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: ../login.php");
    exit();
}
include("../config/db.php");

// 1. ดึงข้อมูลเดิมมาแสดงผลในฟอร์ม
if(isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $query = "SELECT * FROM clubs WHERE id = $id";
    $result = $conn->query($query);
    
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
    } else {
        header("Location: manage_clubs.php");
        exit();
    }
} else {
    header("Location: manage_clubs.php");
    exit();
}

// 2. เมื่อมีการกดปุ่มอัปเดตข้อมูล (Method POST)
if(isset($_POST['btn_update'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $advisor_name = mysqli_real_escape_string($conn, $_POST['advisor_name']);
    $icon = mysqli_real_escape_string($conn, $_POST['icon']);
    $detail = mysqli_real_escape_string($conn, $_POST['detail']);
    $club_limit = intval($_POST['club_limit']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // คำสั่ง SQL อัปเดตข้อมูล
    $sql_update = "UPDATE clubs SET 
                    name = '$name', 
                    advisor_name = '$advisor_name', 
                    icon = '$icon', 
                    detail = '$detail', 
                    club_limit = '$club_limit', 
                    status = '$status' 
                  WHERE id = $id";
    
    if($conn->query($sql_update)){
        $_SESSION['msg'] = "แก้ไขข้อมูลชมรมเรียบร้อยแล้วค่ะ!";
        header("Location: manage_clubs.php");
        exit();
    } else {
        $error = "เกิดข้อผิดพลาด: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลชมรม | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root { --primary-color: #1a237e; --secondary-color: #ffca28; --dark-color: #2c2c54; --bg-light: #f4f6f9; }
        body { font-family: 'Prompt', sans-serif; background-color: var(--bg-light); margin: 0; }
        h1, h2, h3, h4, h5, .form-label { font-family: 'Kanit', sans-serif; }
        .wrapper { display: flex; width: 100%; }
        #sidebar { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, var(--primary-color), var(--dark-color)); color: #fff; min-height: 100vh; }
        #sidebar ul p { color: rgba(255,255,255,0.5); padding: 10px 20px 5px; font-size: 0.85rem; margin: 0; }
        #sidebar ul.components { padding: 15px 0; }
        #sidebar ul li a { padding: 12px 20px; font-size: 1rem; display: flex; align-items: center; color: rgba(255, 255, 255, 0.8); text-decoration: none; }
        #sidebar ul li a i { margin-right: 12px; width: 20px; text-align: center; }
        #sidebar ul li.active > a { color: var(--secondary-color); background: rgba(255, 255, 255, 0.08); border-left: 4px solid var(--secondary-color); }
        .form-card { background: white; padding: 35px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .form-control, .form-select { border-radius: 10px; padding: 10px 15px; }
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
            <li class="active"><a href="manage_clubs.php"><i class="fa-solid fa-people-group"></i> จัดการชมรมข้อมูล</a></li>
            <li><a href="manage_students.php"><i class="fa-solid fa-user-graduate"></i> จัดการรายชื่อนักศึกษา</a></li>
            <p>บัญชีผู้ใช้</p>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ</a></li>
        </ul>
    </nav>

    <div id="content" class="p-4 w-100">
        <div class="bg-white p-3 rounded-3 shadow-sm mb-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>แก้ไขข้อมูลชมรม</h5>
            <a href="manage_clubs.php" class="btn btn-light border btn-sm px-3 rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> ย้อนกลับ</a>
        </div>

        <div class="form-card">
            <form action="edit_club.php?id=<?= $id; ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-dark fw-medium">ชื่อชมรม</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($row['name']); ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label text-dark fw-medium">อาจารย์ที่ปรึกษาชมรม</label>
                        <input type="text" name="advisor_name" class="form-control" value="<?= htmlspecialchars($row['advisor_name']); ?>">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label text-dark fw-medium">สัญลักษณ์ไอคอน</label>
                        <select name="icon" class="form-select" required>
                            <option value="fa-solid fa-users" <?= $row['icon'] == 'fa-solid fa-users' ? 'selected' : ''; ?>>👥 ทั่วไป / อาสา</option>
                            <option value="fa-solid fa-laptop-code" <?= $row['icon'] == 'fa-solid fa-laptop-code' ? 'selected' : ''; ?>>💻 เทคโนโลยี / คอมพิวเตอร์</option>
                            <option value="fa-solid fa-music" <?= $row['icon'] == 'fa-solid fa-music' ? 'selected' : ''; ?>>🎵 ดนตรี / ศิลปะ</option>
                            <option value="fa-solid fa-dumbbell" <?= $row['icon'] == 'fa-solid fa-dumbbell' ? 'selected' : ''; ?>>🏋️ กีฬา / สุขภาพ</option>
                            <option value="fa-solid fa-book-open" <?= $row['icon'] == 'fa-solid fa-book-open' ? 'selected' : ''; ?>>📖 วิชาการ / การอ่าน</option>
                            <option value="fa-solid fa-hand-holding-heart" <?= $row['icon'] == 'fa-solid fa-hand-holding-heart' ? 'selected' : ''; ?>>❤️ จิตอาสา</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label text-dark fw-medium">จำนวนรับสมัครสูงสุด (คน)</label>
                        <input type="number" name="club_limit" class="form-control" value="<?= $row['club_limit']; ?>" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label text-dark fw-medium">สถานะเปิดรับสมัคร</label>
                        <select name="status" class="form-select" required>
                            <option value="open" <?= $row['status'] == 'open' ? 'selected' : ''; ?>>เปิดรับสมัครสมาชิก</option>
                            <option value="closed" <?= $row['status'] == 'closed' ? 'selected' : ''; ?>>ปิดรับสมัครชั่วคราว</option>
                        </select>
                    </div>

                    <div class="col-12 mb-4">
                        <label class="form-label text-dark fw-medium">รายละเอียด/วัตถุประสงค์ของชมรม</label>
                        <textarea name="detail" class="form-control" rows="5"><?= htmlspecialchars($row['detail']); ?></textarea>
                    </div>
                </div>

                <div class="text-end border-top pt-3">
                    <button type="submit" name="btn_update" class="btn btn-warning text-dark px-5 py-2 rounded-pill shadow-sm fw-medium"><i class="fa-solid fa-floppy-disk me-1.5"></i> บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>