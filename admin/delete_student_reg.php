<?php
session_start();
include("../config/db.php");

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $reg_id = intval($_GET['id']);

    $sql = "DELETE FROM club_registrations WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $reg_id);

    if ($stmt->execute()) {
        header("Location: admin_students.php");
        exit();
    } else {
        echo "<script>alert('ไม่สามารถลบข้อมูลได้ เนื่องจากเกิดข้อผิดพลาดภายในระบบ'); window.location='admin_students.php';</script>";
    }
} else {
    header("Location: admin_students.php");
    exit();
}
?>