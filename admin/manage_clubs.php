<?php
session_start();
// เชื่อมต่อฐานข้อมูลอ้างอิงตามโฟลเดอร์ในระบบของคุณ
include("../config/db.php");

// ตรวจสอบสิทธิ์ผู้ใช้งาน (ปรับ session ให้ตรงกับระบบ login หลักของคุณ)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// คิวรี่ข้อมูลชมรมทั้งหมดที่มีในระบบขึ้นมาแสดงผล
$sql = "SELECT * FROM clubs ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ควบคุมและจัดการข้อมูลชมรม</title>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold" style="color: #1e244d;"><i class="fa-solid fa-users-rectangle me-2 text-primary"></i> ควบคุมและจัดการข้อมูลชมรม</h3>
        <a href="add_club.php" class="btn btn-primary rounded-pill px-4 shadow-sm" style="background-color: #1e244d; border: none;"><i class="fa-solid fa-plus me-1"></i> เพิ่มชมรมใหม่</a>
    </div>

    <div class="card card-custom p-4 bg-white">
        <h5 class="fw-bold mb-4 text-secondary"><i class="fa-solid fa-list-check me-2"></i> รายชื่อชมรมย่อยทั้งหมด</h5>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;" class="text-center">สัญลักษณ์</th>
                        <th style="width: 45%;">ชื่อชมรม / อาจารย์ที่ปรึกษา</th>
                        <th style="width: 20%;" class="text-center">โควตาที่รับ (คน)</th>
                        <th style="width: 25%;" class="text-center">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // ตรวจสอบว่าในฐานข้อมูลมีชมรมอยู่จริงหรือไม่
                    if ($result && $result->num_rows > 0) {
                        // วนลูปพ่นแถวตารางข้อมูลชมรมแต่ละอันออกมาอัตโนมัติ
                        while ($row = $result->fetch_assoc()) {
                    ?>
                    <tr>
                        <td class="text-center">
                            <div class="p-2 bg-light rounded d-inline-block">
                                <i class="fa-solid fa-users text-primary fs-5"></i>
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['name']); ?></div>
                            <small class="text-muted"><i class="fa-solid fa-user-tie me-1"></i>ที่ปรึกษา: <?= htmlspecialchars($row['advisor'] ?? 'ยังไม่ได้ระบุ'); ?></small>
                        </td>
                        <td class="text-center fw-medium text-secondary">
                            <?= htmlspecialchars($row['quota'] ?? '0'); ?> คน
                        </td>
                        
                        <td class="text-center">
                            <a href="admin_club_manage_user.php?club_id=<?= $row['id']; ?>" 
                               class="btn btn-sm btn-outline-dark rounded-3 me-1 shadow-sm" 
                               title="จัดการบัญชี/รหัสผ่านประธาน">
                                <i class="fa-solid fa-key text-warning"></i>
                            </a>

                            <a href="edit_club.php?id=<?= $row['id']; ?>" 
                               class="btn btn-sm btn-outline-warning rounded-3 me-1 shadow-sm">
                                <i class="fa-solid fa-pen-to-square"></i> แก้ไข
                            </a>

                            <a href="delete_club.php?id=<?= $row['id']; ?>" 
                               class="btn btn-sm btn-outline-danger rounded-3 shadow-sm"
                               onclick="return confirm('ยืนยันที่จะลบข้อมูลชมรมนี้ออกใช่หรือไม่?');">
                                <i class="fa-solid fa-trash-can"></i> ลบ
                            </a>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        // แสดงกรณีที่เปิดหน้าตารางมาแล้วยังไม่มีข้อมูลในตารางคิวรี่เลย
                        echo "<tr><td colspan='4' class='text-center text-muted py-5'><i class='fa-regular fa-folder-open me-2 fs-4 d-block mb-2'></i> ยังไม่มีข้อมูลชมรมในฐานข้อมูลค่ะ</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>