<?php
session_start();
// เชื่อมต่อฐานข้อมูลด้วยไฟล์เดิมของโปรเจกต์คุณ
include("../config/db.php");

// เช็คสิทธิ์ Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$club_id = isset($_GET['club_id']) ? intval($_GET['club_id']) : 0;
$msg = "";
$msg_type = "";

// เมื่อ Admin กดบันทึกการตั้งรหัสผ่าน
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $new_password = $_POST['new_password'];
    
    if (!empty($username) && !empty($new_password)) {
        // เข้ารหัสพาสเวิร์ดเพื่อความปลอดภัย
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // เช็คว่าเคยมีบัญชีประธานชมรมนี้หรือยัง
        $check = $conn->query("SELECT id FROM users WHERE club_id = $club_id AND role = 'president'");
        
        if ($check && $check->num_rows > 0) {
            // มีแล้ว -> ทำการอัปเดตรหัสผ่านใหม่ (Reset Password)
            $conn->query("UPDATE users SET username = '$username', password = '$hashed_password' WHERE club_id = $club_id AND role = 'president'");
            $msg = "🔒 รีเซ็ทรหัสผ่านของประธานชมรมเรียบร้อยแล้วค่ะ";
            $msg_type = "success";
        } else {
            // ยังไม่มี -> สร้างบัญชีประธานให้ใหม่เลย
            $conn->query("INSERT INTO users (username, password, role, club_id) VALUES ('$username', '$hashed_password', 'president', $club_id)");
            $msg = "✨ สร้างบัญชีและตั้งรหัสผ่านให้ประธานชมรมใหม่สำเร็จแล้วค่ะ";
            $msg_type = "success";
        }
    }
}

// ดึงชื่อชมรมและชื่อประธานปัจจุบันมาโชว์
$club_res = $conn->query("SELECT c.name AS club_name, u.username FROM clubs c LEFT JOIN users u ON c.id = u.club_id AND u.role = 'president' WHERE c.id = $club_id");
$club_data = $club_res->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการรหัสผ่านประธานชมรม</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f4f6f9; }
        .sidebar { width: 260px; background-color: #1e244d; min-height: 100vh; position: fixed; color: #fff; }
        .main-content { margin-left: 260px; padding: 30px; }
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .nav-link-custom { color: #b6b7cf; padding: 12px 20px; display: block; text-decoration: none; }
        .nav-link-custom:hover, .nav-link-custom.active { background-color: #2a3166; color: #fff; border-left: 4px solid #ffc107; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="p-4 text-center border-bottom border-secondary">
        <h5 class="fw-bold text-warning mb-1">ผู้ดูแลระบบส่วนกลาง</h5>
        <small class="text-muted">ผู้ลงชื่อเข้าใช้: Admin ส่วนกลาง</small>
    </div>
    <div class="py-3">
        <a href="dashboard.php" class="nav-link-custom"><i class="fa-solid fa-chart-pie me-2"></i> หน้าแรกแดชบอร์ด</a>
        <a href="manage_news.php" class="nav-link-custom"><i class="fa-solid fa-newspaper me-2"></i> จัดการข่าวสาร/ประกาศ</a>
        <a href="manage_clubs.php" class="nav-link-custom active"><i class="fa-solid fa-users-gear me-2"></i> จัดการข้อมูลชมรม</a>
        <a href="admin_students.php" class="nav-link-custom"><i class="fa-solid fa-graduation-cap me-2"></i> จัดการรายชื่อนักศึกษา</a>
        <a href="logout.php" class="nav-link-custom text-danger mt-5"><i class="fa-solid fa-right-from-bracket me-2"></i> ออกจากระบบ</a>
    </div>
</div>

<div class="main-content">
    <div class="mb-4">
        <a href="manage_clubs.php" class="btn btn-sm btn-outline-secondary rounded-pill mb-2"><i class="fa-solid fa-arrow-left me-1"></i> ย้อนกลับ</a>
        <h3 class="fw-bold" style="color: #1e244d;"><i class="fa-solid fa-key me-2 text-primary"></i> จัดการบัญชีเข้าใช้งานประธานชมรม</h3>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card card-custom p-4 bg-white">
                <h5 class="fw-bold mb-1 text-secondary">ชมรม: <span class="text-dark"><?= htmlspecialchars($club_data['club_name'] ?? ''); ?></span></h5>
                <hr>

                <?php if(!empty($msg)) { ?>
                    <div class="alert alert-<?= $msg_type; ?> border-0 small" style="border-radius: 10px;"><?= $msg; ?></div>
                <?php } ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">ชื่อผู้ใช้งาน (Username) ของประธานชมรม</label>
                        <input type="text" name="username" class="form-control rounded-3" 
                               value="<?= htmlspecialchars($club_data['username'] ?? ''); ?>" required placeholder="เช่น cs_club">
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">
                            <?= ($club_data['username'] ?? '') ? 'ระบุรหัสผ่านใหม่เพื่อทำการ Reset Password' : 'กำหนดรหัสผ่านแรกเข้าให้กับประธานชมรม'; ?>
                        </label>
                        <input type="password" name="new_password" class="form-control rounded-3" required placeholder="กรอกพาสเวิร์ดที่นี่...">
                    </div>

                    <button type="submit" class="btn btn-primary rounded-pill w-100 py-2" style="background-color: #1e244d; border: none;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> บันทึกข้อมูลรหัสผ่าน
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>