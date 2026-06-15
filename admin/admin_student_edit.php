<?php
session_start();
include("../config/db.php");

// 🚧 ด่านตรวจความปลอดภัย
if (!isset($_SESSION['role']) || $_SESSION['role'] === 'student') {
    header("Location: ../index.php");
    exit();
}

$user_role = $_SESSION['role'];
$msg = "";
$msg_type = "";

// 1. ตรวจสอบและดึงข้อมูลเดิมของนักศึกษาขึ้นมากางในฟอร์ม
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $fetch_sql = "SELECT * FROM club_registrations WHERE id = ?";
    $stmt_fetch = $conn->prepare($fetch_sql);
    $stmt_fetch->bind_param("i", $id);
    $stmt_fetch->execute();
    $result = $stmt_fetch->get_result();
    
    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();
    } else {
        echo "<script>alert('ไม่พบข้อมูลนักศึกษาคนนี้ในระบบค่ะ'); window.location.href='admin_students.php';</script>";
        exit();
    }
} else if (!isset($_POST['id'])) {
    header("Location: admin_students.php");
    exit();
}

// 2. เมื่อมีการกดปุ่ม "บันทึกการแก้ไข" (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id         = intval($_POST['id']);
    $student_id = trim($_POST['student_id']);
    $fullname   = trim($_POST['fullname']);
    $faculty    = trim($_POST['faculty']); // รับค่าจาก Dropdown คณะ
    $major      = trim($_POST['major']);
    $phone      = trim($_POST['phone']);
    $club_id    = intval($_POST['club_id']);

    if (!empty($student_id) && !empty($fullname) && !empty($faculty) && !empty($major) && $club_id > 0) {
        
        // คำสั่ง SQL Update ข้อมูลโดยอ้างอิงจาก ID หลัก
        $update_sql = "UPDATE club_registrations SET student_id = ?, fullname = ?, faculty = ?, major = ?, phone = ?, club_id = ? WHERE id = ?";
        $stmt_update = $conn->prepare($update_sql);
        $stmt_update->bind_param("sssssii", $student_id, $fullname, $faculty, $major, $phone, $club_id, $id);

        if ($stmt_update->execute()) {
            echo "<script>
                    alert('🎉 แก้ไขข้อมูลนักศึกษาสำเร็จเรียบร้อยแล้วค่ะ!');
                    window.location.href = 'admin_students.php';
                  </script>";
            exit();
        } else {
            $msg = "❌ เกิดข้อผิดพลาดในการอัปเดตข้อมูล: " . $conn->error;
            $msg_type = "danger";
        }
    } else {
        $msg = "⚠️ กรุณากรอกข้อมูลในช่องที่มีเครื่องหมายดอกจัน (*) ให้ครบถ้วนนะคะ";
        $msg_type = "warning";
    }
}

// ดึงรายชื่อชมรมไปใช้งานใน Dropdown ชมรม
$clubs_sql = "SELECT id, name FROM clubs ORDER BY name ASC";
$clubs_result = $conn->query($clubs_sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข้อมูลนักศึกษา | ระบบหลังบ้าน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f4f6f9; }
        .main-sidebar { background-color: #1e244d; min-height: 100vh; color: #fff; }
        .sidebar-menu a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 12px 20px; display: block; border-left: 4px solid transparent; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: rgba(255,255,255,0.05); color: #fff; border-left-color: #ffca28; }
        .card-custom { border: none; border-radius: 15px; background: #fff; max-width: 800px; }
        label { font-weight: 500; color: #495057; margin-bottom: 5px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <div class="col-md-3 col-lg-2 px-0 main-sidebar d-none d-md-block">
            <div class="p-3 text-center border-bottom border-secondary">
                <h5 class="fw-bold mb-0 text-warning" style="font-family: 'Kanit';">
                    <?= ($user_role === 'admin') ? 'ผู้ดูแลระบบส่วนกลาง' : 'ประธานชมรม'; ?>
                </h5>
                <small class="text-white opacity-50">ผู้ลงชื่อเข้าใช้: <?= htmlspecialchars($_SESSION['username'] ?? ''); ?></small>
            </div>
            <div class="sidebar-menu mt-3">
                <a href="dashboard.php"><i class="fa-solid fa-chart-pie me-2"></i> หน้าแรกแดชบอร์ด</a>
                <a href="admin_students.php" class="active"><i class="fa-solid fa-graduation-cap me-2"></i> จัดการรายชื่อนักศึกษา</a>
                <a href="logout.php" class="text-danger mt-5"><i class="fa-solid fa-right-from-bracket me-2"></i> ออกจากระบบ</a>
            </div>
        </div>

        <div class="col-md-9 col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2 fw-bold" style="font-family: 'Kanit'; color: #1e244d;">
                    <i class="fa-solid fa-pen-to-square text-warning me-2"></i>แก้ไขข้อมูลนักศึกษาเข้าชมรม
                </h1>
                <div>
                    <a href="admin_students.php" class="btn btn-outline-secondary rounded-pill px-3 btn-sm">
                        <i class="fa-solid fa-arrow-left-long me-1"></i> ย้อนกลับหน้าตาราง
                    </a>
                </div>
            </div>

            <?php if(!empty($msg)){ ?>
                <div class="alert alert-<?= $msg_type; ?> alert-dismissible fade show border-0 shadow-sm max-width: 800px; mb-4" style="border-radius: 12px;" role="alert">
                    <?= $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php } ?>

            <div class="card card-custom shadow-sm p-4">
                <form method="POST" action="admin_student_edit.php" class="row g-3">
                    
                    <input type="hidden" name="id" value="<?= $student['id']; ?>">

                    <div class="col-md-10">
                        <label for="student_id"><span class="text-danger">*</span> รหัสนักศึกษา</label>
                        <input type="text" name="student_id" id="student_id" class="form-control rounded-3" value="<?= htmlspecialchars($student['student_id']); ?>" required>
                    </div>

                    <div class="col-md-10">
                        <label for="fullname"><span class="text-danger">*</span> ชื่อ-นามสกุล</label>
                        <input type="text" name="fullname" id="fullname" class="form-control rounded-3" value="<?= htmlspecialchars($student['fullname']); ?>" required>
                    </div>

                    <div class="col-md-10">
                        <label for="faculty"><span class="text-danger">*</span> คณะ</label>
                        <select name="faculty" id="faculty" class="form-select rounded-3" required>
                            <option value="" disabled hidden>--- กรุณาเลือกคณะ ---</option>
                            <?php
                            $faculties = [
                                "คณะวิทยาศาสตร์และเทคโนโลยี",
                                "คณะครุศาสตร์",
                                "คณะวิทยาการจัดการ",
                                "คณะมนุษยศาสตร์และสังคมศาสตร์",
                                "คณะเทคโนโลยีอุตสาหกรรม",
                                "วิทยาลัยมวยไทยศึกษาและการแพทย์แผนไทย"
                            ];
                            foreach ($faculties as $fac) {
                                $selected = ($student['faculty'] === $fac) ? "selected" : "";
                                echo "<option value='$fac' $selected>$fac</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-10">
                        <label for="major"><span class="text-danger">*</span> สาขาวิชา</label>
                        <input type="text" name="major" id="major" class="form-control rounded-3" value="<?= htmlspecialchars($student['major']); ?>" required>
                    </div>

                    <div class="col-md-10">
                        <label for="phone">เบอร์โทรศัพท์</label>
                        <input type="tel" name="phone" id="phone" class="form-control rounded-3" value="<?= htmlspecialchars($student['phone']); ?>" maxlength="10" pattern="[0-9]{9,10}">
                    </div>

                    <div class="col-md-10">
                        <label for="club_id"><span class="text-danger">*</span> เลือกชมรมที่เข้าสังกัด</label>
                        <select name="club_id" id="club_id" class="form-select rounded-3" required>
                            <option value="">--- กรุณาเลือกชมรม ---</option>
                            <?php 
                            if ($clubs_result && $clubs_result->num_rows > 0) {
                                while($club = $clubs_result->fetch_assoc()) {
                                    $selected = ($student['club_id'] == $club['id']) ? "selected" : "";
                                    echo "<option value='".$club['id']."' $selected>".$club['name']."</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-10 mt-4 pt-2 border-top d-flex gap-2">
                        <button type="submit" class="btn btn-warning px-4 rounded-3 text-dark fw-medium"><i class="fa-solid fa-floppy-disk me-1"></i> บันทึกการแก้ไข</button>
                        <a href="admin_students.php" class="btn btn-light px-4 rounded-3 text-secondary border">ยกเลิก</a>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>