<?php
require 'db.php'; // <-- this is your connection file

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $phone = htmlspecialchars($_POST['phone']);
    $email = htmlspecialchars($_POST['email']);
    $message = htmlspecialchars($_POST['message']);

    if(empty($phone) || empty($email) || empty($message)){
        echo "empty";
        exit;
    }

    try {
        $sql = "INSERT INTO messages (phone, email, message) VALUES (:phone, :email, :message)";
        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':phone' => $phone,
            ':email' => $email,
            ':message' => $message
        ]);

        echo "success";

    } catch(PDOException $e){
        echo "error";
    }
}
?>