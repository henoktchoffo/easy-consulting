
<?php
$host = 'localhost';
$dbname = 'easy';
$user = 'root';      // ton user MySQL
$pass = '';          // ton mot de passe MySQL

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("Connexion échouée : " . $e->getMessage());
}
?>