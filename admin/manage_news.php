<?php
session_start();
// ตรวจสอบสิทธิ์การเข้าใช้งาน
if(!isset($_SESSION['user'])){
    header("Location: ../login.php");
    exit();
}
include("../config/db.php");

// ส่วนของโค้ดสำหรับลบข่าวสาร (เมื่อมีการกดปุ่ม ลบ)
if(isset($_GET['delete_id'])){
    $delete_id = $_GET['delete_id'];
    
    // คิวรีดึงชื่อรูปภาพเก่าออกมาก่อนเพื่อลบไฟล์รูปออกจากโฟลเดอร์
    $stmt_img = $conn->prepare("SELECT image FROM news WHERE id = ?");
    $stmt_img->bind_param("i", $delete_id);
    $stmt_img->execute();
    $res_img = $stmt_img->get_result()->fetch_assoc();
    
    if($res_img && $res_img['image'] != '' && file_exists("../uploads/".$res_img['image'])){
        unlink("../uploads/".$res_img['image']); // ลบไฟล์รูปภาพออกจากเซิร์ฟเวอร์
    }

    // สั่งลบข้อมูลแถวนั้นออกจากตาราง news
    $stmt_del = $conn->prepare("DELETE FROM news WHERE id = ?");
    $stmt_del->bind_param("i", $delete_id);
    
    if($stmt_del->execute()){
        $_SESSION['msg'] = "ลบข่าวสารเรียบร้อยแล้วค่ะ!";
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาด ไม่สามารถลบข้อมูลได้";
    }
    $stmt_del->close();
    header("Location: manage_news.php");
    exit();
}

// ดึงข้อมูลข่าวสารทั้งหมดจากตาราง news เรียงจากใหม่ล่าสุดไปเก่าสุด
$query = "SELECT * FROM news ORDER BY id DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการข่าวสาร/ประกาศ | Admin Panel</title>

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
        /* Table Style */
        .table-responsive-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }
        .news-img-preview {
            width: 80px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
        }
        /* Custom Custom Buttons */
        .btn-edit-custom {
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease-in-out;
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
            <h4 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-newspaper me-2 text-primary"></i>จัดการข่าวสารและประกาศ</h4>
            <div class="d-flex align-items-center">
                <span class="badge bg-primary px-3 py-2 rounded-pill fw-medium"><?= htmlspecialchars($_SESSION['user']); ?></span>
            </div>
        </div>

        <?php if(isset($_SESSION['msg'])){ ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm p-3 mb-4" style="border-radius: 12px;" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i><?= $_SESSION['msg']; unset($_SESSION['msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php } ?>
        
        <?php if(isset($_SESSION['error'])){ ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm p-3 mb-4" style="border-radius: 12px;" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i><?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php } ?>

        <div class="table-responsive-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list text-secondary me-2"></i>รายการข่าวสารในระบบ</h5>
                <a href="add_news.php" class="btn btn-primary rounded-pill px-4 shadow-sm fw-medium">
                    <i class="fa-solid fa-plus me-1"></i> เพิ่มข่าวสารใหม่
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 8%;">ลำดับ</th>
                            <th style="width: 15%;">รูปภาพปก</th>
                            <th style="width: 40%;">หัวข้อประกาศ/ข่าวสาร</th>
                            <th style="width: 17%;">วันที่โพสต์</th>
                            <th style="width: 20%;" class="text-center">การจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if($result->num_rows > 0){
                            $i = 1;
                            while($row = $result->fetch_assoc()){ 
                        ?>
                            <tr>
                                <td class="fw-bold text-secondary"><?= $i++; ?></td>
                                <td>
                                    <?php if($row['image'] != '' && file_exists("../uploads/".$row['image'])){ ?>
                                        <img src="../uploads/<?= htmlspecialchars($row['image']); ?>" class="news-img-preview" alt="news-image">
                                    <?php } else { ?>
                                        <span class="badge bg-light text-muted p-2 border">ไม่มีรูปภาพ</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark mb-1 text-truncate" style="max-width: 350px;">
                                        <?= htmlspecialchars($row['title']); ?>
                                    </div>
                                    <small class="text-muted text-truncate d-block" style="max-width: 350px;">
                                        <?= htmlspecialchars(strip_tags($row['detail'])); ?>
                                    </small>
                                </td>
                                <td class="small text-muted">
                                    <i class="fa-regular fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($row['created_at'])); ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-2">
                                        <a href="edit_news.php?id=<?= $row['id']; ?>" 
                                           class="btn btn-outline-warning btn-sm d-inline-flex align-items-center justify-content-center border-1 btn-edit-custom"
                                           onmouseover="this.className='btn btn-warning btn-sm d-inline-flex align-items-center justify-content-center text-dark btn-edit-custom';"
                                           onmouseout="this.className='btn btn-outline-warning btn-sm d-inline-flex align-items-center justify-content-center btn-edit-custom';">
                                            <i class="fa-regular fa-pen-to-square me-1.5" style="font-size: 0.9rem;"></i> แก้ไข
                                        </a>

                                        <a href="manage_news.php?delete_id=<?= $row['id']; ?>" 
                                           class="btn btn-outline-danger btn-sm d-inline-flex align-items-center justify-content-center border-1 btn-edit-custom" 
                                           onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบข่าวสารนี้?');"
                                           onmouseover="this.className='btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center text-white btn-edit-custom';"
                                           onmouseout="this.className='btn btn-outline-danger btn-sm d-inline-flex align-items-center justify-content-center btn-edit-custom';">
                                            <i class="fa-regular fa-trash-can me-1.5" style="font-size: 0.9rem;"></i> ลบ
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php 
                            } 
                        } else { 
                        ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-folder-open fa-2x mb-3 d-block"></i>
                                    ยังไม่มีข้อมูลข่าวสารในตารางนี้ค่ะ ลองกด "เพิ่มข่าวสารใหม่" ดูนะคะ
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>