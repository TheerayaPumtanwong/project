<?php
session_start();
// ตรวจสอบสิทธิ์การเข้าใช้งาน
if(!isset($_SESSION['user'])){
    header("Location: ../login.php");
    exit();
}
include("../config/db.php");

if(isset($_POST['add_news'])){
    $title = $_POST['title'];
    $detail = $_POST['detail'];
    
    // จัดการเรื่องการอัปโหลดรูปภาพ
    $filename = "";
    if(isset($_FILES['image']) && $_FILES['image']['name'] != ""){
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION); // นามสกุลไฟล์
        $filename = "news_" . date('YmdHis') . "_" . rand(100,999) . "." . $ext; // ตั้งชื่อไฟล์ใหม่เพื่อกันชื่อซ้ำ
        $target = "../uploads/" . $filename;
        
        // ย้ายไฟล์ไปที่โฟลเดอร์ uploads
        if(!move_uploaded_file($_FILES['image']['tmp_name'], $target)){
            $_SESSION['error'] = "ไม่สามารถอัปโหลดรูปภาพได้";
            $filename = ""; // ถ้าอัปโหลดไม่สำเร็จให้เป็นค่าว่าง
        }
    }

    // สั่งบันทึกลงฐานข้อมูล (ฟิลด์ตรงตามตาราง news ของคุณ: title, detail, image)
    $stmt = $conn->prepare("INSERT INTO news (title, detail, image, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("sss", $title, $detail, $filename);

    if($stmt->execute()){
        $_SESSION['msg'] = "เพิ่มข่าวสารใหม่เรียบร้อยแล้วค่ะ!";
        header("Location: manage_news.php"); // เพิ่มเสร็จแล้วเด้งกลับไปหน้าจัดการ
        exit();
    } else {
        $error_msg = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มข่าวสารใหม่ | Admin Panel</title>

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
        h1, h2, h3, h4, h5, .sidebar-heading, label {
            font-family: 'Kanit', sans-serif;
        }
        .wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar {
            min-width: 260px; max-width: 260px;
            background: linear-gradient(180deg, var(--primary-color), var(--dark-color));
            color: #fff; min-height: 100vh; transition: all 0.3s;
        }
        #sidebar ul li a { padding: 12px 20px; color: rgba(255, 255, 255, 0.8); text-decoration: none; display: flex; align-items: center; }
        #sidebar ul li a:hover, #sidebar ul li.active > a { color: var(--secondary-color); background: rgba(255, 255, 255, 0.08); border-left: 4px solid var(--secondary-color); }
        
        #content { width: 100%; padding: 30px; }
        .form-card {
            background: white; padding: 40px; border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-top: 5px solid var(--primary-color);
        }
        .btn-save { background: var(--primary-color); color: white; padding: 10px 30px; border-radius: 10px; border: none; }
        .btn-save:hover { background: var(--dark-color); color: var(--secondary-color); }
        
        /* สไตล์ช่องอัปโหลดรูปภาพ */
        .image-preview-box {
            width: 100%; max-width: 300px; height: 180px;
            border: 2px dashed #cbd5e1; border-radius: 15px;
            display: flex; align-items: center; justify-content: center;
            margin-top: 10px; overflow: hidden; background: #f8fafc;
        }
        #preview-img { width: 100%; height: 100%; object-fit: cover; display: none; }
    </style>
</head>
<body>

<div class="wrapper">
    <nav id="sidebar">
       <ul class="list-unstyled components mt-3">
    <li><a href="dashboard.php"><i class="fa-solid fa-chart-pie me-2"></i> หน้าแรกแดชบอร์ด</a></li>
    <li><a href="../index.php" target="_blank"><i class="fa-solid fa-globe me-2"></i> ดูหน้าแรกเว็บไซต์</a></li>
    <li class="active"><a href="manage_news.php"><i class="fa-solid fa-newspaper me-2"></i> จัดการข่าวสาร/ประกาศ</a></li>
    <li><a href="manage_clubs.php"><i class="fa-solid fa-people-group me-2"></i> จัดการชมรมข้อมูล</a></li>
    <li><a href="manage_students.php"><i class="fa-solid fa-user-graduate me-2"></i> จัดการรายชื่อนักศึกษา</a></li>
    <li class="mt-5"><a href="logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket me-2"></i> ออกจากระบบ</a></li>
</ul>
    </nav>

    <div id="content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark"><i class="fa-solid fa-plus-circle me-2 text-primary"></i>เพิ่มข่าวสารใหม่</h4>
            <a href="manage_news.php" class="btn btn-light rounded-pill px-3 shadow-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> ย้อนกลับ
            </a>
        </div>

        <?php if(isset($error_msg)){ ?>
            <div class="alert alert-danger mb-4"><?= $error_msg ?></div>
        <?php } ?>

        <div class="form-card">
            <form action="add_news.php" method="post" enctype="multipart/form-data">
                
                <div class="mb-4">
                    <label class="form-label fw-bold">หัวข้อข่าวสาร/ประกาศ <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control form-control-lg fs-6" placeholder="ระบุหัวข้อที่น่าสนใจ..." required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">รายละเอียดข่าวสาร <span class="text-danger">*</span></label>
                    <textarea name="detail" class="form-control" rows="8" placeholder="กรอกเนื้อหาข่าวสารที่ต้องการประชาสัมพันธ์..." required></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">รูปภาพหน้าปกข่าว</label>
                    <input type="file" name="image" id="image-input" class="form-control" accept="image/*" onchange="previewImage(this)">
                    <div class="image-preview-box">
                        <div id="placeholder-text" class="text-muted small text-center">
                            <i class="fa-regular fa-image fa-2x d-block mb-2"></i>
                            ตัวอย่างรูปภาพจะแสดงที่นี่
                        </div>
                        <img id="preview-img" src="#" alt="Preview">
                    </div>
                    <small class="text-muted mt-2 d-block">แนะนำขนาดภาพ 800x500 px (ไฟล์ .jpg, .png)</small>
                </div>

                <hr class="my-4">

                <div class="text-end">
                    <button type="reset" class="btn btn-light px-4 me-2 rounded-pill">ล้างข้อมูล</button>
                    <button type="submit" name="add_news" class="btn btn-save px-5 shadow-sm rounded-pill">
                        <i class="fa-solid fa-save me-2"></i> บันทึกข้อมูลข่าว
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
    // ฟังก์ชันสำหรับพรีวิวรูปภาพก่อนอัปโหลด
    function previewImage(input) {
        const preview = document.getElementById('preview-img');
        const placeholder = document.getElementById('placeholder-text');
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>