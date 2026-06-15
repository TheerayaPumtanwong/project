<?php
$conn = new mysqli("localhost","root","","club_db");

if ($conn->connect_error) {
    die("Connection failed");
}
?>