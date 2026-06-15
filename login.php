<?php
session_start();
include("config/db.php"); // เชื่อมต่อฐานข้อมูล

$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        
        // ------------------------------------------------------------
        // กลุ่มที่ 1 & 2: ค้นหาผู้ใช้จากตาราง users (Admin และ President)
        // ------------------------------------------------------------
        $user_sql = "SELECT * FROM users WHERE username = ? LIMIT 1";
        $stmt_user = $conn->prepare($user_sql);
        $stmt_user->bind_param("s", $username);
        $stmt_user->execute();
        $res_user = $stmt_user->get_result();

        if ($res_user->num_rows > 0) {
            $user_data = $res_user->fetch_assoc();
            
            // 📌 จุดสำคัญ: เข้ารหัสรหัสผ่านที่กรอกเข้ามาด้วย md5() ก่อนนำไปเปรียบเทียบกับฐานข้อมูล
            if (md5($password) === $user_data['password']) {
                
                // บันทึกสิทธิ์ลง Session ตามข้อมูลจริงในตาราง users
                $_SESSION['role'] = $user_data['role']; // 'admin' หรือ 'president'
                
                if ($user_data['role'] === 'admin') {
                    $_SESSION['username'] = 'Admin ส่วนกลาง';
                } else {
                    $_SESSION['username'] = $user_data['username']; // ชื่อประธาน เช่น cs_club
                    $_SESSION['club_id']  = intval($user_data['club_id']); // ผูก ID ชมรมให้ประธานเข้าดูแดชบอร์ดตนเอง
                }

                header("Location: admin/dashboard.php");
                exit();
            } else {
                $error_msg = "รหัสผ่านไม่ถูกต้องสำหรับชื่อผู้ใช้งานนี้ค่ะ";
            }
        } 
        
        // ------------------------------------------------------------
        // กลุ่มที่ 3: เช็กสิทธิ์ นักศึกษาทั่วไป (ใช้รหัสนักศึกษาล็อกอิน)
        // ------------------------------------------------------------
        else {
            if ($username === $password) {
                $sql = "SELECT * FROM club_registrations WHERE student_id = ? LIMIT 1";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    
                    $_SESSION['role'] = 'student';                      
                    $_SESSION['student_id'] = $user['student_id'];       
                    $_SESSION['fullname'] = $user['fullname'];           
                    $_SESSION['club_id'] = $user['club_id'];             
                    
                    header("Location: index.php");
                    exit();
                } else {
                    $error_msg = "ไม่พบข้อมูลรหัสนักศึกษาหรือชื่อผู้ใช้งานนี้ในระบบค่ะ";
                }
            } else {
                $error_msg = "สำหรับการเข้าใช้งานครั้งแรก รหัสผ่านต้องตรงกับรหัสนักศึกษาค่ะ";
            }
        }

    } else {
        $error_msg = "กรุณากรอกข้อมูลให้ครบถ้วนค่ะ";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | ระบบจัดการชมรม</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background: linear-gradient(135deg, #1e244d 0%, #2a347c 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            background: #fff;
            max-width: 420px;
            width: 100%;
        }
        .btn-primary-custom {
            background-color: #1e244d;
            color: #fff;
            border: none;
        }
        .btn-primary-custom:hover {
            background-color: #ffca28;
            color: #1e244d;
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <div class="card login-card p-4 m-3">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-dark" style="font-family: 'Kanit';">ลงชื่อเข้าสู่ระบบ</h3>
            <p class="text-muted small">ระบบจัดการชมรมนักศึกษา มรภ.หมู่บ้านจอมบึง</p>
        </div>

        <?php if (!empty($error_msg)) { ?>
            <div class="alert alert-danger py-2 rounded-pill text-center small" role="alert">
                <i class="fa-solid fa-circle-exclamation me-1"></i> <?= $error_msg; ?>
            </div>
        <?php } ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label for="username" class="form-label small fw-bold text-secondary">ชื่อผู้ใช้งาน </label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-secondary"><i class="fa-solid fa-user"></i></span>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Username" required>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label small fw-bold text-secondary">รหัสผ่าน</label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-secondary"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 rounded-pill py-2 fw-medium mb-3">
                <i class="fa-solid fa-right-to-bracket me-1"></i> เข้าสู่ระบบ
            </button>
            
            <div class="text-center">
                <a href="index.php" class="text-decoration-none small text-secondary"><i class="fa-solid fa-house me-1"></i> กลับหน้าหลักเว็บไซต์</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>