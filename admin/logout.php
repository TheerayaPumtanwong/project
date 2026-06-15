<?php
session_start();
session_destroy(); // ล้างค่า Session ทั้งหมดออกจากเบราว์เซอร์
header("Location: ../index.php"); // เด้งหน้าจอกลับออกไปที่หน้าแรกของเว็บทันที
exit();
?>