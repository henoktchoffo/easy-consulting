<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "easy";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nom = $_POST['nom'];
    $tel = $_POST['tel'];
    $email = $_POST['email'];
    $profil = $_POST['profil'];
    $ville = $_POST['ville'];
    $messageText = $_POST['messageText'];

    if (empty($nom) || empty($tel) || empty($email) || empty($ville) || empty($messageText)) {
        $error_message = 'Veuillez remplir tous les champs obligatoires.';
    } else {

        $stmt = $conn->prepare("INSERT INTO partner_requests (nom, tel, email, profil, ville, messageText) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $nom, $tel, $email, $profil, $ville, $messageText);

        if ($stmt->execute()) {
            $success_message = "✅ Message envoyé avec succès !";
        } else {
            $error_message = "❌ Une erreur est survenue.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Partenariat - Easy Consulting</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root{
    --primary:#1e2533;
    --dark:#1a1a2e;
    --light:#f5f6fa;
}

*{margin:0;padding:0;box-sizing:border-box;}

body{
    font-family:'Segoe UI',sans-serif;
    background:var(--light);
}

/* ANIMATION */
@keyframes fadeIn{
from{opacity:0;transform:translateY(20px);}
to{opacity:1;transform:translateY(0);}
}

/* HERO */
.slider{
    height:40vh;
    position:relative;
    display:flex;
    align-items:center;
    justify-content:center;
    color:white;
    text-align:center;
}
.slider::before{
    content:"";
    position:absolute;
    inset:0;
    background:url("https://images.unsplash.com/photo-1454165804606-c3d57bc86b40") center/cover no-repeat;
}
.overlay{
    position:absolute;
    inset:0;
    background:rgba(0,0,0,0.7);
}
.content{position:relative;z-index:2;animation:fadeIn 1s;}

/* SECTION */
.section{
    padding:40px 20px;
    max-width:1000px;
    margin:auto;
    animation:fadeIn 1s;
}

/* SERVICES */
.services{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
gap:15px;
margin-top:20px;
}
.service{
background:white;
padding:15px;
border-radius:8px;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
transition:0.3s;
}
.service:hover{
transform:translateY(-5px);
}

/* ALERT */
.alert{
background:#fff3cd;
padding:15px;
border-left:5px solid #ffc107;
border-radius:8px;
margin:20px 0;
}

/* BUTTON */
.btn,.btn1{
background:var(--primary);
color:white;
padding:12px;
border:none;
border-radius:5px;
cursor:pointer;
transition:0.3s;
}
.btn:hover{background:#3d1f70;}

/* KEY POINTS */
.key-points{
display:none;
grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
gap:10px;
margin-top:15px;
}
.key{
background:white;
padding:15px;
border-radius:8px;
box-shadow:0 5px 10px rgba(0,0,0,0.1);
}

/* FORM */
.form{
background:white;
padding:20px;
border-radius:10px;
margin-top:20px;
box-shadow:0 10px 25px rgba(0,0,0,0.1);
}
.form-grid{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
gap:10px;
}
input,select,textarea{
padding:10px;
border-radius:5px;
border:1px solid #ccc;
width:100%;
}

/* POPUP */
.popup{
padding:10px;
border-radius:5px;
margin-bottom:10px;
}
.success{background:#d4edda;color:#155724;}
.error{background:#f8d7da;color:#721c24;}

/* CONTACT */
.contact-box{
background:white;
padding:20px;
border-radius:10px;
margin-top:30px;
box-shadow:0 10px 25px rgba(0,0,0,0.1);
text-align:center;
}

.contact-btn{
display:inline-block;
margin:5px;
padding:10px 15px;
background:#1e2533;
color:white;
text-decoration:none;
border-radius:5px;
transition:0.3s;
}
.contact-btn:hover{
background:#3d1f70;
}
.whatsapp{
background:#25D366;
}
.whatsapp:hover{
background:#1ebe5d;
}

/* FOOTER */
.footer{
background:var(--dark);
color:white;
padding:20px;
text-align:center;
}
.copy{
text-align:center;
background:#111;
color:white;
padding:10px;
}

/* MOBILE */
@media(max-width:600px){
.slider{height:30vh;}
}
/* PARTNER SECTION */
.partner-section{
  padding:50px 20px;
  background:#f8f9fb;
  text-align:center;
}

.partner-title{
  font-size:26px;
  margin-bottom:25px;
  color:#1e2533;
}

/* SLIDER */
.partner-slider{
  position:relative;
  max-width:800px;
  margin:auto;
  overflow:hidden;
}

/* CARD */
.partner-card{
  display:none;
  background:white;
  padding:20px;
  border-radius:10px;
  box-shadow:0 5px 15px rgba(0,0,0,0.1);
  animation:fadeIn 1s;
}

.partner-card.active{
  display:block;
}

.partner-card img{
  width:100%;
  height:250px;
  object-fit:cover;
  border-radius:10px;
  margin-bottom:15px;
}

.partner-card h3{
  color:#1e2533;
  margin-bottom:10px;
}

.partner-card p{
  color:#555;
  font-size:14px;
}
</style>
</head>

<body>

<section class="slider">
<div class="overlay"></div>
<div class="content">
<h2>Partenariat stratégique</h2>
<p>Développez votre entreprise avec Easy Consulting</p>
</div>
</section>

<!-- PARTENAIRES SLIDER -->
<div class="partner-section">

<h2 class="partner-title">Nos entreprises partenaires</h2>

<div class="partner-slider" id="partnerSlider">

    <!-- PARTENAIRE 1 -->
    <div class="partner-card active">
        <img src="https://images.unsplash.com/photo-1521737604893-d14cc237f11d" alt="Entreprise 1">
        <h3>Global Finance Group</h3>
        <p>Société spécialisée en gestion financière et audit international. Partenaire stratégique en optimisation fiscale.</p>
    </div>

    <!-- PARTENAIRE 2 -->
    <div class="partner-card">
        <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c" alt="Entreprise 2">
        <h3>Smart Business Solutions</h3>
        <p>Cabinet de conseil en stratégie d’entreprise et accompagnement des PME en Afrique et en Europe.</p>
    </div>

    <!-- PARTENAIRE 3 -->
    <div class="partner-card">
        <img src="https://images.unsplash.com/photo-1551836022-4c4c79ecde51" alt="Entreprise 3">
        <h3>Elite Consulting Group</h3>
        <p>Expert en comptabilité, fiscalité et structuration d’entreprises modernes à forte croissance.</p>
    </div>

</div>

</div>

<div class="section">

<h2>Pourquoi travailler avec nous ?</h2>

<p>Nous aidons les entreprises à être en conformité fiscale et à maximiser leurs profits.</p>

<div class="services">
<div class="service">✔ Création d’entreprise</div>
<div class="service">✔ Déclarations fiscales</div>
<div class="service">✔ Assistance comptable</div>
<div class="service">✔ Gestion de la paie</div>
<div class="service">✔ Élaboration DSF</div>
<div class="service">✔ Optimisation financière</div>
</div>

<div class="alert">
⚠️ <b>IMPORTANT :</b> Non conformité fiscale = amende jusqu'à <b>25 000 FCFA</b>
</div>

<button class="btn1" onclick="togglePoints()">Voir les avantages</button>

<div class="key-points" id="points">
<div class="key">Protection fiscale complète</div>
<div class="key">Optimisation financière</div>
<div class="key">Accompagnement personnalisé</div>
<div class="key">Certification rapide</div>
</div>

<div class="form">
<h3>Formulaire de partenariat</h3>

<?php if ($success_message): ?>
<div id="successBox" class="popup success"><?php echo $success_message; ?></div>

<script>
setTimeout(()=>{
document.getElementById("successBox").innerHTML =
"📞 Nos experts vous contacteront sous <b>48h</b>.";
},5000);
</script>

<?php elseif ($error_message): ?>
<div class="popup error"><?php echo $error_message; ?></div>
<?php endif; ?>

<form method="POST">
<div class="form-grid">
<input type="text" name="nom" placeholder="Nom complet *">
<input type="tel" name="tel" placeholder="Téléphone *">
<input type="email" name="email" placeholder="Email *">

<select name="profil">
<option value="">Choisir</option>
<option>Entreprise</option>
<option>Particulier</option>
</select>

<input type="text" name="ville" placeholder="Ville *">
<textarea name="messageText" placeholder="Message *"></textarea>
</div>

<br>
<button class="btn">ENVOYER</button>
</form>
</div>

<div class="contact-box">
<h3>📍 Nous trouver</h3>
<p><b>Douala – Cité SIC (derrière la Saladière)</b></p>

<iframe 
src="https://www.google.com/maps?q=Douala%20Cité%20SIC&output=embed"
width="100%" height="250" style="border:0;border-radius:10px;">
</iframe>

<div style="margin-top:15px;">
<a href="tel:+237683354495" class="contact-btn">📞 Appeler</a>
<a href="mailto:easyconsultings78@gmail.com" class="contact-btn">📧 Email</a>
<a href="https://wa.me/237683354495" class="contact-btn whatsapp">💬 WhatsApp</a>
</div>
</div>

</div>
<div class="copy">© 2026 EASY CONSULTING</div>

<script>
function togglePoints(){
let p=document.getElementById("points");
p.style.display = p.style.display==="grid" ? "none" : "grid";
}
// PARTNER SLIDER AUTO
let partnerIndex = 0;
const partners = document.querySelectorAll(".partner-card");

function showPartner(){
    partners.forEach(p => p.classList.remove("active"));

    partnerIndex++;
    if(partnerIndex >= partners.length){
        partnerIndex = 0;
    }

    partners[partnerIndex].classList.add("active");
}

setInterval(showPartner, 4000);
</script>

</body>
</html>

<?php $conn->close(); ?>