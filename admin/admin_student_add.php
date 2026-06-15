<?php
session_start();
include("../config/db.php");

// 🚧 ด่านตรวจ: บล็อกนักศึกษาทั่วไป
if (!isset($_SESSION['role']) || $_SESSION['role'] === 'student') {
    header("Location: ../index.php");
    exit();
}

$user_role = $_SESSION['role'];
$msg = "";
$msg_type = "";

// ดึงรายชื่อชมรมทั้งหมดเพื่อไปแสดงใน Dropdown ให้เลือกสังกัด
$clubs_sql = "SELECT id, name FROM clubs ORDER BY name ASC";
$clubs_result = $conn->query($clubs_sql);

// เมื่อมีการกดปุ่ม บันทึกข้อมูล
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = trim($_POST['student_id']);
    $fullname   = trim($_POST['fullname']);
    $faculty    = trim($_POST['faculty']); // 🛠️ เพิ่ม: รับค่าคณะจาก Dropdown
    $major      = trim($_POST['major']);
    $phone      = trim($_POST['phone']); 
    $club_id    = intval($_POST['club_id']);
    $reg_status = "approved"; // ตั้งค่าเริ่มต้นให้เป็นอนุมัติทันทีเนื่องจากแอดมิน/ประธานเป็นคนเพิ่มเอง

    // 🛠️ เพิ่มเงื่อนไขให้ตรวจสอบ $faculty ด้วยว่าต้องไม่ว่างเปล่า
    if (!empty($student_id) && !empty($fullname) && !empty($faculty) && !empty($major) && $club_id > 0) {
        
        // ตรวจสอบก่อนว่านักศึกษาคนนี้เคยสมัครชมรมนี้ไปแล้วหรือยัง เพื่อป้องกันข้อมูลซ้ำซ้อน
        $check_sql = "SELECT id FROM club_registrations WHERE student_id = ? AND club_id = ?";
        $stmt_check = $conn->prepare($check_sql);
        $stmt_check->bind_param("si", $student_id, $club_id);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();

        if ($res_check->num_rows > 0) {
            $msg = "❌ รหัสนักศึกษานี้ได้ลงทะเบียนในชมรมนี้ไว้เรียบร้อยแล้วค่ะ";
            $msg_type = "danger";
        } else {
            // 🛠️ อัปเดตคำสั่ง SQL คอลัมน์ faculty และผูกตัวแปรเพิ่มลงไป (เพิ่ม s เข้าไปอีก 1 ตัวใน bind_param)
            $insert_sql = "INSERT INTO club_registrations (student_id, fullname, faculty, major, phone, club_id, reg_status, created_at) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt_insert = $conn->prepare($insert_sql);
            $stmt_insert->bind_param("sssssis", $student_id, $fullname, $faculty, $major, $phone, $club_id, $reg_status);

            if ($stmt_insert->execute()) {
                $msg = "🎉 บันทึกข้อมูลและเพิ่มนักศึกษาเข้าชมรมสำเร็จเรียบร้อยแล้วค่ะ!";
                $msg_type = "success";
            } else {
                $msg = "❌ เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $conn->error;
                $msg_type = "danger";
            }
        }
    } else {
        $msg = "⚠️ กรุณากรอกข้อมูลในช่องที่มีเครื่องหมายดอกจัน (*) ให้ครบถ้วนนะคะ";
        $msg_type = "warning";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มรายชื่อนักศึกษาด้วยมือ | ระบบหลังบ้าน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background-color: #f4f6f9;
        }
        .main-sidebar {
            background-color: #1e244d;
            min-height: 100vh;
            color: #fff;
        }
        .sidebar-menu a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            border-left: 4px solid transparent;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(255,255,255,0.05);
            color: #fff;
            border-left-color: #ffca28;
        }
        .card-custom {
            border: none;
            border-radius: 15px;
            background: #fff;
            max-width: 800px;
        }
        label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 5px;
        }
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
                
                <?php if ($user_role === 'admin') { ?>
                    <a href="admin_news.php"><i class="fa-regular fa-newspaper me-2"></i> จัดการข่าวสาร/ประกาศ</a>
                    <a href="admin_clubs.php"><i class="fa-solid fa-users me-2"></i> จัดการข้อมูลชมรม</a>
                <?php } ?>
                
                <a href="admin_students.php" class="active"><i class="fa-solid fa-graduation-cap me-2"></i> จัดการรายชื่อนักศึกษา</a>
                
                <a href="logout.php" class="text-danger mt-5"><i class="fa-solid fa-right-from-bracket me-2"></i> ออกจากระบบ</a>
            </div>
        </div>

        <div class="col-md-9 col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2 fw-bold" style="font-family: 'Kanit'; color: #1e244d;">
                    <i class="fa-solid fa-user-plus text-success me-2"></i>เพิ่มรายชื่อนักศึกษาเข้าชมรมด้วยมือ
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
                <div class="alert alert-info border-0 p-3 d-flex align-items-center mb-4" style="border-radius: 10px; background-color: #e3f2fd;" role="alert">
                    <i class="fa-solid fa-circle-info fa-lg me-2 text-primary"></i>
                    <div class="small text-dark fw-medium">
                        <strong>หมายเหตุ:</strong> ระบบจะใช้ <strong>รหัสนักศึกษา</strong> ที่ท่านกรอก เป็นทั้ง Username และ Password ในการล็อกอินเข้าสู่ระบบของนักศึกษาคนนี้โดยอัตโนมัติค่ะ
                    </div>
                </div>

                <form method="POST" action="admin_student_add.php" class="row g-3">
                    <div class="col-md-10">
                        <label for="student_id"><span class="text-danger">*</span> รหัสนักศึกษา</label>
                        <input type="text" name="student_id" id="student_id" class="form-control rounded-3" placeholder="ตัวอย่าง: 661234567" required>
                    </div>

                    <div class="col-md-10">
                        <label for="fullname"><span class="text-danger">*</span> ชื่อ-นามสกุล</label>
                        <input type="text" name="fullname" id="fullname" class="form-control rounded-3" placeholder="ตัวอย่าง: นายสมชาย เรียนดี" required>
                    </div>

                    <div class="col-md-10">
                        <label for="faculty"><span class="text-danger">*</span> คณะ</label>
                        <select name="faculty" id="faculty" class="form-select rounded-3" required>
                            <option value="" selected disabled hidden>--- กรุณาเลือกคณะ ---</option>
                            <option value="คณะวิทยาศาสตร์และเทคโนโลยี">คณะวิทยาศาสตร์และเทคโนโลยี</option>
                            <option value="คณะครุศาสตร์">คณะครุศาสตร์</option>
                            <option value="คณะวิทยาการจัดการ">คณะวิทยาการจัดการ</option>
                            <option value="คณะมนุษยศาสตร์และสังคมศาสตร์">คณะมนุษยศาสตร์และสังคมศาสตร์</option>
                            <option value="คณะเทคโนโลยีอุตสาหกรรม">คณะเทคโนโลยีอุตสาหกรรม</option>
                            <option value="วิทยาลัยมวยไทยศึกษาและการแพทย์แผนไทย">วิทยาลัยมวยไทยศึกษาและการแพทย์แผนไทย</option>
                        </select>
                    </div>

                    <div class="col-md-10">
                        <label for="major"><span class="text-danger">*</span> สาขาวิชา</label>
                        <input type="text" name="major" id="major" class="form-control rounded-3" placeholder="ตัวอย่าง: วิทยาการคอมพิวเตอร์" required>
                    </div>

                    <div class="col-md-10">
                        <label for="phone">เบอร์โทรศัพท์</label>
                        <input type="tel" name="phone" id="phone" class="form-control rounded-3" placeholder="ตัวอย่าง: 0812345678" maxlength="10" pattern="[0-9]{9,10}">
                    </div>

                    <div class="col-md-10">
                        <label for="club_id"><span class="text-danger">*</span> เลือกชมรมที่เข้าสังกัด</label>
                        <select name="club_id" id="club_id" class="form-select rounded-3" required>
                            <option value="">--- กรุณาเลือกชมรม ---</option>
                            <?php 
                            if (isset($clubs_result) && $clubs_result->num_rows > 0) {
                                while($club = $clubs_result->fetch_assoc()) {
                                    echo "<option value='".$club['id']."'>".$club['name']."</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-10 mt-4 pt-2 border-top d-flex gap-2">
                        <button type="submit" class="btn btn-success px-4 rounded-3"><i class="fa-solid fa-floppy-disk me-1"></i> บันทึกข้อมูล</button>
                        <button type="reset" class="btn btn-light px-4 rounded-3 text-secondary border">ล้างฟอร์ม</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>