<?php
require 'db.php';

$stmt = $conn->query("SELECT * FROM messages ORDER BY created_at DESC");
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Messages</title>
    <style>
        body { font-family: Arial; padding: 20px; background:#f4f7fc; }
        table { width: 100%; border-collapse: collapse; background:white; }
        th, td { padding: 12px; border: 1px solid #ddd; }
        th { background: #0b2b3b; color: white; }
    </style>
</head>
<body>

<h2>📩 Messages des utilisateurs</h2>

<table>
    <tr>
        <th>ID</th>
        <th>Téléphone</th>
        <th>Email</th>
        <th>Message</th>
        <th>Date</th>
    </tr>

    <?php foreach($messages as $msg): ?>
    <tr>
        <td><?= $msg['id'] ?></td>
        <td><?= $msg['phone'] ?></td>
        <td><?= $msg['email'] ?></td>
        <td><?= $msg['message'] ?></td>
        <td><?= $msg['created_at'] ?></td>
    </tr>
    <?php endforeach; ?>

</table>

</body>
</html>