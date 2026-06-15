<?php include("config/db.php"); ?>

<h2>ข่าวสาร</h2>

<?php
$res = $conn->query("SELECT * FROM news ORDER BY id DESC");

while($row = $res->fetch_assoc()){
?>
    <div>
        <h3><?= $row['title']; ?></h3>
        <img src="uploads/<?= $row['image']; ?>" width="200">
        <p><?= $row['detail']; ?></p>
    </div>
<?php } ?>