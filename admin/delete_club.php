<?php
session_start();
// ตรวจสอบสิทธิ์การเข้าใช้งานหลังบ้าน
if(!isset($_SESSION['user'])){
    header("Location: ../login.php");
    exit();
}
include("../config/db.php");

// ตรวจสอบว่ามีการส่งค่า id มาทาง URL หรือไม่
if(isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // คำสั่ง SQL สำหรับลบข้อมูลชมรม
    $sql_delete = "DELETE FROM clubs WHERE id = $id";

    if($conn->query($sql_delete)) {
        $_SESSION['msg'] = "ลบข้อมูลชมรมเรียบร้อยแล้วค่ะ!";
    } else {
        $_SESSION['msg'] = "ไม่สามารถลบข้อมูลได้เนื่องจาก: " . $conn->error;
    }
}

// วิ่งกลับไปหน้าจัดการชมรมหลัก
header("Location: manage_clubs.php");
exit();
?>