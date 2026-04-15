<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "easy";

$conn = new mysqli($servername, $username, $password, $dbname);

// ── Create tables if not exist ──────────────────────────────────────────────

$conn->query("INSERT IGNORE INTO ec_settings (id) VALUES (1)");


// Seed services if empty
$cnt = $conn->query("SELECT COUNT(*) c FROM ec_services")->fetch_assoc()['c'];
if ($cnt == 0) {
    $seeds = [
        ['fas fa-file-invoice-dollar','Fiscalité & déclarations',"Immatriculation fiscale & NIU\nDéclaration impôts / taxes (IR, IS, ACF)\nÉdition ACF\nMontage DSF\nAssistance contrôle fiscal & suivi calendrier",1],
        ['fas fa-chart-pie','Comptabilité & stratégie',"Établissement DSF & fichiers digitalisés\nGestion paie & ressources humaines\nManagement stratégique & manuels procédures\nMontage dossiers crédits & business plans\nConseil fiscal personnalisé",2],
        ['fas fa-graduation-cap','Formations & répétitions',"Formation Comptabilité (40k FCFA/mois, 2 mois)\nFormation Fiscalité (40k FCFA/mois, 2 mois)\nPack complet 3 mois (40k/mois)\nRépétition BTS-CGE : EPS, TQG, Économie & Droit\nInscription 3000 FCFA, planning flexible",3],
    ];
    $st = $conn->prepare("INSERT INTO ec_services (icon,title,items,sort_order) VALUES (?,?,?,?)");
    foreach ($seeds as $s) { $st->bind_param("sssi",$s[0],$s[1],$s[2],$s[3]); $st->execute(); }
    $st->close();
}

// ── Handle form submission ───────────────────────────────────────────────────
$successMessage = $errorMessage = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom       = trim($_POST['nom'] ?? '');
    $prenom    = trim($_POST['prenom'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $message   = trim($_POST['message'] ?? '');

    if ($nom && $prenom && $email && $telephone && $message) {
        $stmt = $conn->prepare("INSERT INTO contact_messages (phone, email, message) VALUES (?, ?, ?)");
        if ($stmt) {
            $fullMessage = "$nom $prenom\n$message";
            $stmt->bind_param("sss", $telephone, $email, $fullMessage);
            if ($stmt->execute()) $successMessage = "✅ Message envoyé avec succès !";
            else $errorMessage = "❌ Erreur lors de l'envoi.";
            $stmt->close();
        } else { $errorMessage = "❌ Erreur de préparation."; }
    } else { $errorMessage = "❌ Tous les champs sont obligatoires."; }
}

// ── Fetch dynamic data ──────────────────────────────────────────────────────
$s   = $conn->query("SELECT * FROM ec_settings WHERE id=1 LIMIT 1")->fetch_assoc();
$svs = $conn->query("SELECT * FROM ec_services ORDER BY sort_order ASC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($s['hero_title']) ?> - Services</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:linear-gradient(135deg,#e6ecf2,#d4dde7);}
.hero{position:relative;padding:5rem 2rem;color:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;overflow:hidden;border-radius:5px;}
.hero::before{content:"";position:absolute;inset:0;background:url("<?= htmlspecialchars($s['hero_image_url'] ?: 'https://images.unsplash.com/photo-1556740749-887f6717d7e4') ?>") center/cover no-repeat;}
.hero::after{content:"";position:absolute;inset:0;background:rgba(0,0,0,0.6);}
.hero-content{position:relative;z-index:2;}
.hero h1{font-size:2rem;margin-bottom:.3rem;}
.hero p{font-size:1rem;opacity:.85;}
.badge{margin-top:10px;display:inline-block;padding:8px 15px;background:rgba(255,255,255,.2);border-radius:40px;font-size:.8rem;border:1px solid rgba(255,255,255,.2);}
.container{max-width:1200px;margin:auto;}
.alert{background:#fff3cd;border-left:5px solid #ffc107;padding:15px;border-radius:10px;margin:25px 0;}
.alert strong{color:#b8860b;}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-top:1.5rem;}
.order-card{background:#f8fafc;border-radius:24px;padding:1.5rem;box-shadow:0 10px 20px rgba(0,0,0,.05);}
.order-card h3{margin:.7rem 0 .5rem;color:#0b2b3b;}
.order-card ul{list-style:disc;margin-left:1.2rem;}
.order-card ul li{margin:5px 0;font-size:.93rem;}
.form-section{margin:30px 0;padding:24px;background:#f8f9fc;border-radius:15px;}
.form-section h3{margin-bottom:16px;font-size:1.1rem;color:#333;}
.form-group{margin-bottom:15px;}
.form-group input,.form-group textarea{width:100%;padding:10px;border-radius:8px;border:1px solid #ccc;font-family:inherit;}
.form-group textarea{height:100px;resize:none;}
.btn{background:#5a2ca0;color:white;border:none;padding:12px 20px;border-radius:8px;cursor:pointer;font-size:.95rem;}
.btn:hover{background:#4a2390;}
.success{color:green;margin-top:10px;font-size:.9rem;}
.error{color:red;margin-top:10px;font-size:.9rem;}
.contact{margin-top:30px;padding:20px;background:#f8f9fc;border-radius:15px;}
.contact p{margin:8px 0;}
footer{text-align:center;padding:15px;background:#111;color:white;font-size:.8rem;margin-top:30px;}
@media(max-width:768px){.hero{flex-direction:column;text-align:center;}.hero h1{font-size:1.5rem;}}
</style>
</head>
<body>
<div class="container">

  <!-- HERO -->
  <section class="hero">
    <div class="hero-content">
      <h1><?= htmlspecialchars($s['hero_title']) ?></h1>
      <p><?= htmlspecialchars($s['hero_subtitle']) ?></p>
      <div class="badge"><i class="fas fa-shield-alt"></i> <?= htmlspecialchars($s['hero_badge']) ?></div>
    </div>
    <a href="home.html" style="position:relative;z-index:2;color:#fff;">Accueil &gt; service</a>
  </section>

  <!-- ALERT -->
  <?php if (!empty($s['alert_text'])): ?>
  <div class="alert"><strong>⚠ AVERTISSEMENT IMPORTANT :</strong><br><?= nl2br(htmlspecialchars($s['alert_text'])) ?></div>
  <?php endif; ?>

  <!-- INTRO CARD -->
  <div class="order-card">
    <h1><i class="fas fa-clipboard-list"></i> Nos Services</h1>
    <span style="background:#ffc10720;padding:.5rem 1rem;border-radius:40px;display:inline-block;margin-top:.5rem;"><i class="fas fa-calendar-alt"></i> Mise à jour 2026</span>
    <p style="margin-top:1rem;"><?= nl2br(htmlspecialchars($s['order_intro'] ?: '✅ Easy Consulting vous accompagne dans toutes vos obligations comptables, fiscales et stratégiques.')) ?></p>
  </div>

  <!-- SERVICES GRID -->
  <div class="grid">
    <?php while ($sv = $svs->fetch_assoc()): ?>
    <div class="order-card">
      <i class="<?= htmlspecialchars($sv['icon']) ?>" style="font-size:2rem;color:#ffc107;"></i>
      <h3><?= htmlspecialchars($sv['title']) ?></h3>
      <ul>
        <?php foreach (explode("\n", $sv['items']) as $item): if(trim($item)==='') continue; ?>
          <li><?= htmlspecialchars(trim($item)) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endwhile; ?>
  </div>

  <!-- ORDER INFO -->
  <div class="order-card" style="margin-top:1rem;background:#eef3fc;">
    <h3><i class="fas fa-shopping-cart"></i> Comment passer une commande ou obtenir un devis ?</h3>
    <p>📌 Rendez-vous sur l'onglet <strong>Contact</strong> et remplissez le formulaire. Nos experts vous répondent sous 24h.</p>
    <p>📞 <strong><?= htmlspecialchars($s['phone1']) ?> / <?= htmlspecialchars($s['phone2']) ?></strong> | 📧 <?= htmlspecialchars($s['email']) ?></p>
  </div>

  <!-- CONTACT FORM (PHP-powered) -->
  <div class="form-section">
    <h3>Envoyez-nous un message</h3>
    <?php if($successMessage): ?><p class="success"><?= $successMessage ?></p><?php endif; ?>
    <?php if($errorMessage):   ?><p class="error"><?= $errorMessage ?></p><?php endif; ?>
    <form method="POST">
      <div class="form-group"><input type="text"  name="nom"       placeholder="Nom"       required></div>
      <div class="form-group"><input type="text"  name="prenom"    placeholder="Prénom"    required></div>
      <div class="form-group"><input type="email" name="email"     placeholder="Email"     required></div>
      <div class="form-group"><input type="text"  name="telephone" placeholder="Téléphone" required></div>
      <div class="form-group"><textarea name="message" placeholder="Votre message" required></textarea></div>
      <button type="submit" class="btn">Envoyer</button>
    </form>
  </div>

  <!-- CONTACT INFO -->
  <div class="contact">
    <h3>Contactez-nous</h3>
    <p><i class="fas fa-phone"></i> +237 <?= htmlspecialchars($s['phone1']) ?> / <?= htmlspecialchars($s['phone2']) ?></p>
    <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($s['email']) ?></p>
    <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($s['address']) ?></p>
  </div>
</div>

<footer><?= htmlspecialchars($s['footer_text']) ?></footer>
</body>
</html>
<?php $conn->close(); ?>
