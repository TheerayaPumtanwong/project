<?php
session_start();
include("../config/db.php");

// 🚧 ด่านตรวจ: บล็อกนักศึกษาทั่วไป ป้องกันความปลอดภัย
if (!isset($_SESSION['role']) || $_SESSION['role'] === 'student') {
    header("Location: ../index.php");
    exit();
}

$user_role = $_SESSION['role'];
// ดึง club_id ของประธานชมรมที่ผูกไว้ตอน Login (ถ้าเป็น admin ค่านี้จะเป็นค่าว่างหรือไม่มี)
$user_club_id = isset($_SESSION['club_id']) ? intval($_SESSION['club_id']) : 0; 

$msg = "";
$msg_type = "";
$user_club_name = ""; // 🌟 สร้างตัวแปรไว้เก็บชื่อชมรมของประธานคนนี้

// 🔑 ดึงชื่อชมรมของประธานที่กำลัง Login อยู่มาแสดงผลในฟอร์มช่องตัวกรอง
if ($user_role !== 'admin' && $user_club_id > 0) {
    $club_name_sql = "SELECT name FROM clubs WHERE id = ?";
    $stmt_c = $conn->prepare($club_name_sql);
    $stmt_c->bind_param("i", $user_club_id);
    $stmt_c->execute();
    $res_c = $stmt_c->get_result()->fetch_assoc();
    if ($res_c) {
        $user_club_name = $res_c['name']; // ได้ชื่อชมรมจริง เช่น "ชมรม comsci เพื่อการพัฒนาท้องถิ่น"
    }
}

// --- 🛠️ ส่วนของระบบลบรายชื่อนักศึกษาออกจากชมรม (เพิ่มด่านตรวจสิทธิ์) ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // ตรวจสอบก่อนว่าถ้านี่คือประธานชมรม นักศึกษาที่จะลบอยู่ชมรมเดียวกับเขาไหม
    if ($user_role !== 'admin') {
        $check_sql = "SELECT club_id FROM club_registrations WHERE id = ?";
        $chk_stmt = $conn->prepare($check_sql);
        $chk_stmt->bind_param("i", $delete_id);
        $chk_stmt->execute();
        $chk_res = $chk_stmt->get_result()->fetch_assoc();
        
        if (!$chk_res || intval($chk_res['club_id']) !== $user_club_id) {
            header("Location: admin_students.php?msg_err=permission_denied");
            exit();
        }
    }
    
    $delete_sql = "DELETE FROM club_registrations WHERE id = ?";
    $stmt_del = $conn->prepare($delete_sql);
    $stmt_del->bind_param("i", $delete_id);
    
    if ($stmt_del->execute()) {
        $msg = "🗑️ ลบรายชื่อนักศึกษาออกจากชมรมเรียบร้อยแล้วค่ะ";
        $msg_type = "success";
    } else {
        $msg = "❌ เกิดข้อผิดพลาดในการลบข้อมูล: " . $conn->error;
        $msg_type = "danger";
    }
}

// รับค่าจากแจ้งเตือนความปลอดภัย
if (isset($_GET['msg_err']) && $_GET['msg_err'] === 'permission_denied') {
    $msg = "🛑 คุณไม่มีสิทธิ์จัดการข้อมูลนักศึกษาของชมรมอื่นค่ะ!";
    $msg_type = "danger";
}

// --- 🔍 ระบบตัวกรองข้อมูลขั้นสูง (Advanced Filter) ---
$filter_club    = isset($_GET['club_id']) ? trim($_GET['club_id']) : '';
$filter_faculty = isset($_GET['faculty']) ? trim($_GET['faculty']) : '';
$filter_major   = isset($_GET['major']) ? trim($_GET['major']) : '';
$search_keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// สร้างเงื่อนไข Dynamic SQL สำหรับตัวกรอง
$where_clauses = [];
$params = [];
$types = "";

// 🔒 [จุดสำคัญ] ถ้าเป็นประธานชมรม บังคับล็อกผลลัพธ์ให้เห็นแค่ชมรมตัวเองทันที
if ($user_role !== 'admin') {
    $where_clauses[] = "r.club_id = ?";
    $params[] = $user_club_id;
    $types .= "i";
} else {
    // ถ้าเป็น Admin ถึงจะสามารถเลือกกรองตามชมรมต่าง ๆ ได้อิสระ
    if ($filter_club !== '') {
        $where_clauses[] = "r.club_id = ?";
        $params[] = intval($filter_club);
        $types .= "i";
    }
}

// ตัวกรองคณะ
if ($filter_faculty !== '') {
    $where_clauses[] = "r.faculty = ?";
    $params[] = $filter_faculty;
    $types .= "s";
}

// ตัวกรองสาขาวิชา
if ($filter_major !== '') {
    $where_clauses[] = "r.major = ?";
    $params[] = $filter_major;
    $types .= "s";
}

// ช่องค้นหารายชื่อ (ชื่อ-นามสกุล หรือ รหัสนักศึกษา)
if ($search_keyword !== '') {
    $where_clauses[] = "(r.fullname LIKE ? OR r.student_id LIKE ?)";
    $bind_keyword = "%" . $search_keyword . "%";
    $params[] = $bind_keyword;
    $params[] = $bind_keyword;
    $types .= "ss";
}

// รวมคำสั่ง SQL WHERE
$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = " WHERE " . implode(" AND ", $where_clauses);
}

// --- 📊 คำสั่ง SQL คิวรีข้อมูลหลัก ---
$sql = "SELECT r.*, c.name AS club_name 
        FROM club_registrations r 
        LEFT JOIN clubs c ON r.club_id = c.id" 
        . $where_sql . 
        " ORDER BY r.id DESC";

$stmt = $conn->prepare($sql);
if (count($where_clauses) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// ดึงรายชื่อชมรมเฉพาะเมื่อเป็น Admin (ถ้าเป็นประธานไม่ต้องดึงทั้งหมดมาแสดงในดรอปดาวน์)
$clubs_dropdown_result = null;
if ($user_role === 'admin') {
    $clubs_dropdown_sql = "SELECT id, name FROM clubs ORDER BY name ASC";
    $clubs_dropdown_result = $conn->query($clubs_dropdown_sql);
}

// รายชื่อคณะและสาขาวิชาของ มรภ.หมู่บ้านจอมบึง
$faculties_and_majors = [
    "คณะวิทยาศาสตร์และเทคโนโลยี" => ["วิทยาการคอมพิวเตอร์", "เทคโนโลยีสารสนเทศ", "ดิจิทัลคอนเทนต์และสื่อสร้างสรรค์", "สาธารณสุขศาสตร์", "คณิตศาสตร์"],
    "คณะครุศาสตร์" => ["คอมพิวเตอร์ศึกษา", "ภาษาไทย", "ภาษาอังกฤษ", "สังคมศึกษา", "พลศึกษา", "การศึกษาปฐมวัย"],
    "คณะวิทยาการจัดการ" => ["การจัดการทั่วไป", "การบัญชี", "การตลาด", "คอมพิวเตอร์ธุรกิจ", "การจัดการโลจิสติกส์"],
    "คณะมนุษยศาสตร์และสังคมศาสตร์" => ["นิติศาสตร์", "รัฐประศาสนศาสตร์", "การพัฒนาชุมชน", "ภาษาจีน"],
    "คณะเทคโนโลยีอุตสาหกรรม" => ["เทคโนโลยีวิศวกรรมไฟฟ้า", "เทคโนโลยีวิศวกรรมเครื่องกล", "การจัดการเทคโนโลยีการผลิต", "ออกแบบผลิตภัณฑ์อุตสาหกรรม"],
    "วิทยาลัยมวยไทยศึกษาและการแพทย์แผนไทย" => ["มวยไทยศึกษา", "การแพทย์แผนไทย"]
];
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการรายชื่อนักศึกษาเข้าชมรม | ระบบหลังบ้าน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&family=Prompt:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f4f6f9; }
        .main-sidebar { background-color: #1e244d; min-height: 100vh; color: #fff; }
        .sidebar-menu a { color: rgba(255,255,255,0.7); text-decoration: none; padding: 12px 20px; display: block; border-left: 4px solid transparent; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: rgba(255,255,255,0.05); color: #fff; border-left-color: #ffca28; }
        .card-custom { border: none; border-radius: 15px; background: #fff; }
        .table thead th { background-color: #f8f9fa; color: #495057; font-weight: 600; }
        .filter-box { background-color: #fff; border-radius: 12px; border: 1px solid #e3e6f0; }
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
                <small class="text-white opacity-50">ผู้ลงชื่อเข้าใช้: <?= htmlspecialchars($_SESSION['username'] ?? 'user'); ?></small>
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
                    <i class="fa-solid fa-users text-primary me-2"></i>จัดการรายชื่อนักศึกษาเข้าชมรม
                </h1>
                <div>
                    <a href="admin_student_add.php" class="btn btn-success rounded-pill px-4">
                        <i class="fa-solid fa-user-plus me-1"></i> เพิ่มรายชื่อนักศึกษาด้วยมือ
                    </a>
                </div>
            </div>

            <?php if(!empty($msg)){ ?>
                <div class="alert alert-<?= $msg_type; ?> alert-dismissible fade show border-0 shadow-sm mb-4" style="border-radius: 12px;" role="alert">
                    <?= $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php } ?>

            <div class="filter-box shadow-sm p-3 mb-4">
                <form method="GET" action="admin_students.php" class="row g-2 align-items-end">
                    
                    <?php if ($user_role === 'admin') { ?>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-users-gear me-1"></i> เลือกชมรม</label>
                            <select name="club_id" class="form-select form-select-sm rounded-3">
                                <option value="">--- ทุกชมรม ---</option>
                                <?php 
                                if ($clubs_dropdown_result && $clubs_dropdown_result->num_rows > 0) {
                                    while($c_row = $clubs_dropdown_result->fetch_assoc()) {
                                        $selected = ($filter_club == $c_row['id']) ? 'selected' : '';
                                        echo "<option value='".$c_row['id']."' $selected>".$c_row['name']."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    <?php } else { ?>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-house-flag me-1"></i> ชมรมที่ท่านดูแล</label>
                            <input type="text" class="form-control form-select-sm rounded-3 bg-light text-primary fw-bold border-primary-subtle" 
                                   value="<?= htmlspecialchars($user_club_name ?: 'ไม่มีสังกัด'); ?>" readonly>
                        </div>
                    <?php } ?>

                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-filter me-1"></i> เลือกคณะ</label>
                        <select name="faculty" id="filter_faculty" class="form-select form-select-sm rounded-3">
                            <option value="">--- ทุกคณะ ---</option>
                            <?php foreach (array_keys($faculties_and_majors) as $f) { ?>
                                <option value="<?= $f; ?>" <?= ($filter_faculty === $f) ? 'selected' : ''; ?>><?= $f; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-graduation-cap me-1"></i> เลือกสาขาวิชา</label>
                        <select name="major" id="filter_major" class="form-select form-select-sm rounded-3">
                            <option value="">--- ทุกสาขาวิชา ---</option>
                            <?php 
                            if ($filter_faculty !== '' && isset($faculties_and_majors[$filter_faculty])) {
                                foreach ($faculties_and_majors[$filter_faculty] as $m) {
                                    $selected = ($filter_major === $m) ? 'selected' : '';
                                    echo "<option value='$m' $selected>$m</option>";
                                }
                            } else {
                                foreach ($faculties_and_majors as $faculty_name => $majors) {
                                    foreach ($majors as $m) {
                                        $selected = ($filter_major === $m) ? 'selected' : '';
                                        echo "<option value='$m' $selected>$m</option>";
                                    }
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-magnifying-glass me-1"></i> ค้นหารายชื่อนักศึกษา</label>
                        <input type="text" name="keyword" class="form-control form-select-sm rounded-3" placeholder="ชื่อ, นามสกุล หรือรหัส..." value="<?= htmlspecialchars($search_keyword); ?>">
                    </div>

                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-primary btn-sm rounded-3 w-100">
                            <i class="fa-solid fa-filter-circle-xmark me-1"></i> ค้นหา
                        </button>
                        <?php if ($filter_club !== '' || $filter_faculty !== '' || $filter_major !== '' || $search_keyword !== '') { ?>
                            <a href="admin_students.php" class="btn btn-outline-secondary btn-sm rounded-3" title="ล้างการค้นหา">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        <?php } ?>
                    </div>
                </form>
            </div>

            <div class="card card-custom shadow-sm p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr class="text-center">
                                <th width="6%">ลำดับ</th>
                                <th width="12%">รหัสนักศึกษา</th>
                                <th width="18%">ชื่อ-นามสกุล</th>
                                <th width="18%">คณะ</th> 
                                <th width="15%">สาขาวิชา</th>
                                <th width="11%">เบอร์โทรศัพท์</th>
                                <th width="16%">ชมรมที่สมัคร</th>
                                <th width="10%">สถานะ</th>
                                <th width="8%">การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if ($result && $result->num_rows > 0) {
                                $i = 1;
                                while($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td class='text-center text-muted'>".$i++."</td>";
                                    echo "<td class='text-center fw-bold'>".htmlspecialchars($row['student_id'])."</td>";
                                    echo "<td>".htmlspecialchars($row['fullname'])."</td>";
                                    echo "<td><span class='text-muted small'>".htmlspecialchars($row['faculty'] ?? 'ไม่ได้ระบุ')."</span></td>"; 
                                    echo "<td>".htmlspecialchars($row['major'])."</td>";
                                    echo "<td class='text-center'>".htmlspecialchars($row['phone'] ?? '-')."</td>";
                                    echo "<td><span class='badge bg-light text-primary border border-primary-subtle px-3 py-2 rounded-pill'><i class='fa-solid fa-award me-1'></i>".htmlspecialchars($row['club_name'] ?? 'ไม่มีสังกัด')."</span></td>";
                                    echo "<td class='text-center'><span class='badge bg-success px-3 py-2 rounded-pill'>อนุมัติแล้ว</span></td>";
                                    echo "<td class='text-center'>
                                            <div class='d-flex justify-content-center gap-1'>
                                                <a href='admin_student_edit.php?id=".$row['id']."' class='btn btn-outline-warning btn-sm rounded-circle' title='แก้ไขข้อมูล'>
                                                    <i class='fa-solid fa-pen-to-square'></i>
                                                </a>
                                                <a href='admin_students.php?delete_id=".$row['id']."' class='btn btn-outline-danger btn-sm rounded-circle' onclick='return confirm(\"คุณแน่ใจหรือไม่ว่าต้องการลบรายชื่อนักศึกษาคนนี้ออกจากชมรม?\");' title='ลบรายชื่อ'>
                                                    <i class='fa-solid fa-trash-can'></i>
                                                </a>
                                            </div>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='9' class='text-center text-muted py-4'>📭 ไม่พบข้อมูลนักศึกษาในชมรมของท่านตามเงื่อนไขที่เลือกไว้ค่ะ</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const faculty_majors = <?= json_encode($faculties_and_majors); ?>;
const faculty_select = document.getElementById('filter_faculty');
const major_select = document.getElementById('filter_major');

faculty_select.addEventListener('change', function() {
    const selected_faculty = this.value;
    major_select.innerHTML = '<option value="">--- ทุกสาขาวิชา ---</option>';
    
    if(selected_faculty && faculty_majors[selected_faculty]) {
        faculty_majors[selected_faculty].forEach(function(major) {
            const option = document.createElement('option');
            option.value = major;
            option.textContent = major;
            major_select.appendChild(option);
        });
    } else {
        Object.keys(faculty_majors).forEach(function(fac) {
            faculty_majors[fac].forEach(function(major) {
                const option = document.createElement('option');
                option.value = major;
                option.textContent = major;
                major_select.appendChild(option);
            });
        });
    }
});
</script>
</body>
</html>