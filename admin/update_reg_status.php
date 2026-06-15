<?php
session_start();
include("../config/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reg_id']) && isset($_POST['status'])) {
    $reg_id = intval($_POST['reg_id']);
    $status = $_POST['status'];

    // ตรวจสอบค่าสถานะที่ส่งมาเพื่อความปลอดภัย
    if (in_array($status, ['pending', 'approved', 'rejected'])) {
        $sql = "UPDATE club_registrations SET reg_status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $reg_id);
        
        if ($stmt->execute()) {
            header("Location: admin_students.php");
            exit();
        } else {
            echo "<script>alert('เกิดข้อผิดพลาดในการอัปเดตข้อมูล'); window.location='admin_students.php';</script>";
        }
    }
}
header("Location: admin_students.php");
exit();
?>