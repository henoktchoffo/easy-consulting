<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "easy";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

/* DELETE */
if (isset($_GET['delete'])) {
  $id = intval($_GET['delete']);
  $conn->query("DELETE FROM partner_requests WHERE id=$id");
  header("Location: ".$_SERVER['PHP_SELF']);
  exit();
}

/* EXPORT CSV */
if (isset($_GET['export']) && $_GET['export'] == "csv") {
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="partner_requests.csv"');

  $out = fopen("php://output", "w");
  fputcsv($out, ["ID","Nom","Tel","Email","Profil","Ville","Message","Date"]);

  $res = $conn->query("SELECT * FROM partner_requests ORDER BY id DESC");

  while($row = $res->fetch_assoc()){
    fputcsv($out, $row);
  }
  fclose($out);
  exit();
}

$result = $conn->query("SELECT * FROM partner_requests ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root{
  --bg:#f4f6f9;
  --card:#ffffff;
  --text:#111;
  --primary:#3b82f6;
}

body.dark{
  --bg:#0f172a;
  --card:#1e293b;
  --text:#fff;
}

*{
  margin:0;
  padding:0;
  box-sizing:border-box;
  font-family:Arial;
}

body{
  background:var(--bg);
  color:var(--text);
  transition:0.3s;
}

/* LAYOUT */
.container{
  display:flex;
  height:100vh;
}

/* SIDEBAR */
.sidebar{
  width:260px;
  background:linear-gradient(180deg,#1e293b,#0f172a);
  color:#fff;
  padding:29px;
  animation:slideIn 0.3s ease;
}

@keyframes slideIn{
  from{transform:translateX(-20px);opacity:0;}
  to{transform:translateX(0);opacity:1;}
}

.profile{
  text-align:center;
  margin-bottom:25px;
}

.profile img{
  width:80px;
  height:80px;
  border-radius:50%;
  border:3px solid var(--primary);
}

.menu-item{
  display:flex;
  gap:15px;
  padding:15px;
  margin:6px 0;
  color:#cbd5e1;
  text-decoration:none;
  border-radius:8px;
  transition:0.2s;
}

.menu-item:hover{
  background:#334155;
  transform:translateX(5px);
}

/* MAIN */
.main{
  flex:1;
  padding:20px;
  overflow:auto;
}

/* TOPBAR */
.topbar{
  display:flex;
  justify-content:space-between;
  flex-wrap:wrap;
  gap:10px;
  margin-bottom:15px;
  background:var(--card);
  padding:15px;
  border-radius:10px;
}

.topbar input, select{
  padding:8px;
  border-radius:6px;
  border:1px solid #ccc;
}

.btn{
  padding:8px 12px;
  border:none;
  border-radius:6px;
  cursor:pointer;
}

.green{background:#16a34a;color:#fff;}
.blue{background:#3b82f6;color:#fff;}
.darkbtn{background:#111;color:#fff;}
.langbtn{background:#f59e0b;color:#fff;}

/* TABLE */
.table-box{
  background:var(--card);
  padding:15px;
  border-radius:10px;
  box-shadow:0 2px 10px rgba(0,0,0,0.05);
  overflow-x:auto;
}

table{
  width:100%;
  border-collapse:collapse;
}

th{
  background:var(--primary);
  color:#fff;
  padding:12px;
}

td{
  padding:12px;
  border-bottom:1px solid #ddd;
}

tr:hover{
  background:rgba(0,0,0,0.05);
}

.action a{
  background:red;
  color:#fff;
  padding:5px 10px;
  border-radius:5px;
  text-decoration:none;
}

/* FOOTER */
footer{
  text-align:center;
  padding:15px;
  margin-top:20px;
  background:var(--card);
  border-radius:10px;
}
</style>
</head>

<body>

<div class="container">

<!-- SIDEBAR -->
<aside class="sidebar fade">

  <div class="profile">
    <img src="image/1.jpeg">
    <h3>Henok</h3>
  </div>

 <a href="admin-accueil.html" class="menu-item"><i class="fa fa-home"></i> <span data-key="home">Accueil</span></a>
    <a href="admin-user.html" class="menu-item"><i class="fa fa-user"></i> <span data-key="users">Utilisateur</span></a>
    <a href="admin-message.html" class="menu-item"><i class="fa fa-envelope"></i> <span data-key="messages">Message</span></a>
    <a href="admin-admin.html" class="menu-item"><i class="fa fa-user-shield"></i> <span data-key="admin">Admin</span></a>
    <a href="admin-service.html" class="menu-item"><i class="fa fa-cogs"></i> <span data-key="services">Service</span></a>
    <a href="admin-partenariat.html" class="menu-item"><i class="fa fa-handshake"></i> <span data-key="partner">Partenariat</span></a>
    <a href="admin-formation.html" class="menu-item"><i class="fa fa-graduation-cap"></i> <span data-key="training">Formation</span></a>
    <a href="admin-carriere.html" class="menu-item"><i class="fa fa-briefcase"></i> <span data-key="career">Carrière</span></a>
    <a href="admin-certificate.html" class="menu-item"><i class="fa fa-certificate"></i> <span data-key="cert">Certificat</span></a>

</aside>

<!-- MAIN -->
<div class="main">

<div class="topbar">

<h2 data-key="title">📩 Messages Partenariat</h2>

<div style="display:flex;gap:10px;flex-wrap:wrap;">
<button class="btn langbtn" onclick="toggleLang()">FR/EN</button>
<button class="btn darkbtn" onclick="toggleDark()">🌙</button>

<input type="text" id="search" placeholder="Recherche...">

<select id="filterProfil">
<option value="">Profil</option>
<option value="entreprise">Entreprise</option>
<option value="particulier">Particulier</option>
</select>

<a class="btn green" href="?export=csv">Excel</a>
<button class="btn blue" onclick="window.print()">PDF</button>

</div>
</div>

<!-- TABLE -->
<div class="table-box">

<table id="table">
<thead>
<tr>
<th data-key="name">Nom</th>
<th>Tel</th>
<th>Email</th>
<th>Profil</th>
<th>Ville</th>
<th>Message</th>
<th>Date</th>
<th>Action</th>
</tr>
</thead>

<tbody>
<?php while($row = $result->fetch_assoc()): ?>
<tr>
<td><?= $row['nom'] ?></td>
<td><?= $row['tel'] ?></td>
<td><?= $row['email'] ?></td>
<td><?= $row['profil'] ?></td>
<td><?= $row['ville'] ?></td>
<td><?= $row['messageText'] ?></td>
<td><?= $row['created_at'] ?></td>
<td>
<a 
  href="?delete=<?= $row['id'] ?>" 
  onclick="return confirm('Are you sure you want to delete this?')"
  style="
    display:inline-block;
    background:#ef4444;
    color:#fff;
    padding:6px 12px;
    border-radius:6px;
    text-decoration:none;
    font-size:13px;
    font-weight:500;
    transition:0.2s;
  "
  onmouseover="this.style.background='#dc2626'"
  onmouseout="this.style.background='#ef4444'"
>
  Delete
</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

</div>

<!-- FOOTER -->
<footer>
  © 2026 Admin Dashboard - All Rights Reserved
</footer>

</div>
</div>

<script>

/* SEARCH */
document.getElementById("search").addEventListener("keyup", function(){
let value=this.value.toLowerCase();
document.querySelectorAll("#table tbody tr").forEach(r=>{
r.style.display=r.innerText.toLowerCase().includes(value)?"":"none";
});
});

/* FILTER */
document.getElementById("filterProfil").addEventListener("change", function(){
let val=this.value.toLowerCase();
document.querySelectorAll("#table tbody tr").forEach(r=>{
let p=r.children[3].innerText.toLowerCase();
r.style.display=!val||p===val?"":"none";
});
});

/* DARK MODE */
function toggleDark(){
document.body.classList.toggle("dark");
}

/* LANGUAGE (FULL PAGE FIX) */
let lang="fr";

function toggleLang(){
lang=lang==="fr"?"en":"fr";

document.querySelectorAll("[data-key]").forEach(el=>{
let key=el.dataset.key;

const dict={
fr:{
home:"Accueil",
users:"Utilisateur",
messages:"Message",
partner:"Partenariat",
title:"📩 Messages Partenariat",
name:"Nom"
},
en:{
home:"Home",
users:"Users",
messages:"Messages",
partner:"Partnership",
title:"📩 Partnership Messages",
name:"Name"
}
};

if(dict[lang][key]){
el.innerText=dict[lang][key];
}
});
}

</script>

</body>
</html>

<?php $conn->close(); ?>