<?php
session_start();
// ตรวจสอบสิทธิ์การเข้าใช้งาน
if(!isset($_SESSION['user'])){
    header("Location: ../login.php");
    exit();
}
include("../config/db.php");

// 1. ตรวจสอบว่าส่ง ID ข่าวสารที่ต้องการแก้ไขมาหรือไม่
if(!isset($_GET['id']) || empty($_GET['id'])){
    $_SESSION['error'] = "ไม่พบรหัสข่าวสารที่ต้องการแก้ไข";
    header("Location: manage_news.php");
    exit();
}

$id = $_GET['id'];

// 2. ดึงข้อมูลเดิมของข่าวสารนี้มาจากตาราง news
$stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$news = $result->fetch_assoc();

// ถ้าไม่พบข้อมูลในระบบ
if(!$news){
    $_SESSION['error'] = "ไม่พบข้อมูลข่าวสารนี้ในระบบ";
    header("Location: manage_news.php");
    exit();
}
$stmt->close();

// 3. ส่วนของ Logic เมื่อกดปุ่ม "บันทึกการแก้ไข" (POST)
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $title = $_POST['title'];
    $detail = $_POST['detail'];
    $old_image = $news['image'];
    $new_image = $old_image; // ตั้งต้นใช้ชื่อรูปเดิมไว้ก่อน

    // ตรวจสอบว่าผู้ใช้งานมีการอัปโหลดรูปภาพใหม่เข้ามาไหม
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $allowed = array('jpg', 'jpeg', 'png', 'webp');

        if(in_array(strtolower($ext), $allowed)){
            // ตั้งชื่อไฟล์รูปใหม่ป้องกันการซ้ำ
            $new_image = "news_" . time() . "." . $ext;
            $target = "../uploads/" . $new_image;

            if(move_uploaded_file($_FILES['image']['tmp_name'], $target)){
                // ถ้าย้ายไฟล์ใหม่สำเร็จ และมีรูปเก่าอยู่ ให้ลบรูปเก่าออกจากเซิร์ฟเวอร์ด้วย
                if($old_image != '' && file_exists("../uploads/".$old_image)){
                    unlink("../uploads/".$old_image);
                }
            }
        }
    }

    // ทำการอัปเดตข้อมูลลงฐานข้อมูล
    $stmt_update = $conn->prepare("UPDATE news SET title = ?, detail = ?, image = ? WHERE id = ?");
    $stmt_update->bind_param("sssi", $title, $detail, $new_image, $id);

    if($stmt_update->execute()){
        $_SESSION['msg'] = "แก้ไขข้อมูลข่าวสารเรียบร้อยแล้วค่ะ!";
        header("Location: manage_news.php");
        exit();
    } else {
        $error_msg = "เกิดข้อผิดพลาด ไม่สามารถอัปเดตข้อมูลได้";
    }
    $stmt_update->close();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขข่าวสาร/ประกาศ | Admin Panel</title>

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
        h1, h2, h3, h4, h5, .sidebar-heading, th {
            font-family: 'Kanit', sans-serif;
        }
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }
        /* Sidebar Style */
        #sidebar {
            min-width: 260px;
            max-width: 260px;
            background: linear-gradient(180deg, var(--primary-color), var(--dark-color));
            color: #fff;
            min-height: 100vh;
            transition: all 0.3s;
        }
        #sidebar ul p {
            color: rgba(255,255,255,0.5);
            padding: 10px 20px 5px;
            font-size: 0.85rem;
            margin: 0;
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
        #content {
            width: 100%;
            padding: 30px;
        }
        .top-navbar {
            background: #fff;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            margin-bottom: 30px;
        }
        /* Card Style */
        .form-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }
        .current-img-preview {
            max-width: 180px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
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
            <li>
                <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i> หน้าแรกแดชบอร์ด</a>
            </li>
            <li>
                <a href="../index.php" target="_blank"><i class="fa-solid fa-globe"></i> ดูหน้าแรกเว็บไซต์</a>
            </li>
            <li class="active">
                <a href="manage_news.php"><i class="fa-solid fa-newspaper"></i> จัดการข่าวสาร/ประกาศ</a>
            </li>
            <?php if($_SESSION['role'] == 'admin'){ ?>
            <li>
                <a href="manage_clubs.php"><i class="fa-solid fa-people-group"></i> จัดการชมรมข้อมูล</a>
            </li>
            <?php } ?>
            <li>
                <a href="manage_students.php"><i class="fa-solid fa-user-graduate"></i> จัดการรายชื่อนักศึกษา</a>
            </li>
            <p>บัญชีผู้ใช้</p>
            <li class="logout-item">
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ</a>
            </li>
        </ul>
    </nav>

    <div id="content">
        <div class="top-navbar d-flex justify-content-between align-items-center">
            <h4 class="mb-0 fw-bold text-dark"><i class="fa-regular fa-pen-to-square me-2 text-warning"></i>แก้ไขข้อมูลข่าวสาร</h4>
            <div class="d-flex align-items-center">
                <span class="badge bg-primary px-3 py-2 rounded-pill fw-medium"><?= htmlspecialchars($_SESSION['user']); ?></span>
            </div>
        </div>

        <?php if(isset($error_msg)){ ?>
            <div class="alert alert-danger border-0 shadow-sm p-3 mb-4" style="border-radius: 12px;">
                <i class="fa-solid fa-circle-exclamation me-2"></i><?= $error_msg; ?>
            </div>
        <?php } ?>

        <div class="form-card">
            <div class="d-flex align-items-center mb-4 border-bottom pb-3">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-pen text-secondary me-2"></i>แบบฟอร์มแก้ไขข้อมูลข่าวสาร</h5>
            </div>

            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="mb-4">
                    <label for="title" class="form-label fw-medium text-dark">หัวข้อประกาศ / ข่าวสาร <span class="text-danger">*</span></label>
                    <input type="text" class="form-control px-3 py-2.5" id="title" name="title" 
                           style="border-radius: 10px;" value="<?= htmlspecialchars($news['title']); ?>" required>
                </div>

                <div class="mb-4">
                    <label for="detail" class="form-label fw-medium text-dark">รายละเอียดข่าวสาร <span class="text-danger">*</span></label>
                    <textarea class="form-control px-3 py-2.5" id="detail" name="detail" rows="6" 
                              style="border-radius: 10px;" required><?= htmlspecialchars($news['detail']); ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-medium text-dark d-block">รูปภาพปกปัจจุบัน</label>
                    <div class="mb-3">
                        <?php if($news['image'] != '' && file_exists("../uploads/".$news['image'])){ ?>
                            <img src="../uploads/<?= htmlspecialchars($news['image']); ?>" class="current-img-preview border p-1" alt="Current Image">
                        <?php } else { ?>
                            <span class="badge bg-light text-muted p-2.5 border">ไม่มีรูปภาพปกเดิม</span>
                        <?php } ?>
                    </div>
                    
                    <label Chet for="image" class="form-label fw-medium text-dark">เปลี่ยนรูปภาพปกใหม่ <small class="text-muted">(เฉพาะไฟล์ .jpg, .png, .webp หากไม่ต้องการเปลี่ยนให้เว้นว่างไว้)</small></label>
                    <input class="form-control" type="file" id="image" name="image" style="border-radius: 10px;">
                </div>

                <div class="d-flex gap-2 mt-5 border-top pt-4">
                    <button type="submit" class="btn btn-warning px-4 py-2.5 rounded-pill text-dark fw-medium shadow-sm">
                        <i class="fa-regular fa-floppy-disk me-1.5"></i> บันทึกการแก้ไข
                    </button>
                    <a href="manage_news.php" class="btn btn-light px-4 py-2.5 rounded-pill border fw-medium text-muted">
                        ยกเลิก
                    </a>
                </div>

            </form>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>