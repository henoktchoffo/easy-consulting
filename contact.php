<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "easy";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$successMessage = "";
$errorMessage = "";

/* INSERT MESSAGE */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!empty($phone) && !empty($email) && !empty($message)) {
        $stmt = $conn->prepare("INSERT INTO contact_messages (phone, email, message) VALUES (?, ?, ?)");

        if ($stmt) {
            $stmt->bind_param("sss", $phone, $email, $message);

            if ($stmt->execute()) {
                $successMessage = "Message envoyé avec succès !";
            } else {
                $errorMessage = "Erreur lors de l'envoi du message.";
            }

            $stmt->close();
        } else {
            $errorMessage = "Erreur de préparation de la requête.";
        }
    } else {
        $errorMessage = "Tous les champs sont obligatoires.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Easy Consulting | Contact & Localisation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: #f4f7fc;
    color: #1a2c3e;
    line-height: 1.5;
    scroll-behavior: smooth;
}

img {
    max-width: 100%;
    height: auto;
}

h1, h2, h3 {
    line-height: 1.2;
    word-break: break-word;
}

.navbar {
    background: #04151e96;
    padding: 1rem 2rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    height: 235px;
}

.logo h2 {
    color: #f4f3ef;
    font-weight: 700;
    letter-spacing: -0.5px;
    font-size: 1.8rem;
    margin-top: 50px;
}

.logo p {
    color: #e0f2fe;
    font-size: 0.75rem;
    font-weight: 500;
    margin-top: 0.2rem;
}

.nav-links {
    display: flex;
    gap: 2rem;
    list-style: none;
    flex-wrap: wrap;
}

.nav-links a {
    color: white;
    text-decoration: none;
    font-weight: 500;
    font-size: 1.05rem;
    transition: 0.2s;
    padding: 0.5rem 0;
    border-bottom: 2px solid transparent;
}

.nav-links a:hover,
.nav-links a.active {
    border-bottom-color: #b7890b;
    color: #f5f4f0;
}

.container {
    max-width: 1200px;
    width: 100%;
    margin: 2rem auto;
    padding: 0 1rem;
}

.contact-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2rem;
}

.info-card {
    background: white;
    border-radius: 28px;
    padding: 1.8rem;
    box-shadow: 0 20px 35px -12px rgba(0,0,0,0.08);
    transition: all 0.2s;
    border: 1px solid rgba(0,0,0,0.03);
}

.info-card h3 {
    font-size: 1.7rem;
    font-weight: 600;
    margin-bottom: 1rem;
    color: #0c2a3c;
    border-left: 5px solid #ffc107;
    padding-left: 1rem;
}

.contact-details {
    margin: 1.5rem 0;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.4rem;
    font-size: 1rem;
}

.contact-item i {
    width: 40px;
    height: 40px;
    background: #eef2fa;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    color: #0b2b3b;
    font-size: 1.2rem;
}

.contact-item a {
    color: #1e4a6e;
    text-decoration: none;
    font-weight: 500;
}

.contact-item a:hover {
    text-decoration: underline;
    color: #ff8c00;
}

.badge-rccm {
    background: #f0f4f9;
    padding: 0.7rem;
    border-radius: 18px;
    font-size: 0.8rem;
    margin-top: 1.2rem;
    font-family: monospace;
}

.map-placeholder {
    margin-top: 1.2rem;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 12px 24px -8px rgba(0,0,0,0.15);
    background: #e9ecef;
    border: 1px solid #dee2e6;
}

.map-img {
    width: 100%;
    height: 220px;
    object-fit: cover;
}

.map-caption {
    padding: 0.9rem 1rem;
    font-size: 0.95rem;
    color: #27475f;
    background: #f8fbff;
}

.flex-badge {
    display: flex;
    flex-wrap: wrap;
    gap: 0.7rem;
    margin-top: 1rem;
}

.service-tag {
    background: #eef4ff;
    color: #0b2b3b;
    padding: 0.55rem 0.85rem;
    border-radius: 999px;
    font-size: 0.9rem;
    font-weight: 600;
}

.form-card {
    background: white;
    border-radius: 28px;
    padding: 1.8rem;
    box-shadow: 0 20px 35px -12px rgba(0,0,0,0.08);
}

.form-card h3 {
    font-size: 1.7rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: #0b2b3b;
}

.form-sub {
    color: #4b6b83;
    margin-bottom: 1.5rem;
    border-left: 3px solid #ffc107;
    padding-left: 0.8rem;
}

.form-group {
    margin-bottom: 1.4rem;
}

label {
    font-weight: 600;
    display: block;
    margin-bottom: 0.5rem;
    color: #1e3a4d;
}

input, textarea {
    width: 100%;
    padding: 0.9rem 1rem;
    border: 1px solid #cbd5e1;
    border-radius: 20px;
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
}

.btn-submit {
    background: #0b2b3b;
    color: white;
    border: none;
    padding: 0.9rem;
    font-weight: 600;
    font-size: 1rem;
    border-radius: 40px;
    cursor: pointer;
    width: 100%;
}

.btn-submit:hover {
    background: #12425a;
}

.small-note {
    margin-top: 0.8rem;
    font-size: 0.85rem;
    color: #50697e;
}

.message-feedback {
    padding: 0.9rem 1rem;
    border-radius: 14px;
    margin-bottom: 1rem;
    font-weight: 600;
}

.success-msg {
    background: #d1fae5;
    color: #065f46;
}

.error-msg {
    background: #fee2e2;
    color: #991b1b;
}

footer {
    background: #0b2b3b;
    color: #adb7c2;
    text-align: center;
    padding: 1.5rem;
    margin-top: 3rem;
    font-size: 0.85rem;
}

@media (max-width: 850px) {
    .navbar {
        flex-direction: column;
        text-align: center;
        height: auto;
    }

    .nav-links {
        justify-content: center;
        gap: 1rem;
    }
}

@media (max-width: 600px) {
    .logo h2 {
        font-size: 1.4rem;
    }

    .form-card,
    .info-card {
        padding: 1.2rem;
        border-radius: 20px;
    }

    input, textarea {
        font-size: 0.95rem;
        padding: 0.8rem;
    }

    .contact-item {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 480px) {
    body {
        font-size: 0.95rem;
    }

    .logo p {
        font-size: 0.7rem;
    }
}
    </style>

<script src="index.js"></script>

<script type="text/javascript"
        src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js">
</script>
<script type="text/javascript">
   (function(){
      emailjs.init({
        publicKey: "QnZ87k1jTIUCoiwDm",
      });
   })();
</script>


</head>
<body>

<header>
    <nav class="navbar">
        <div class="logo">
            <h2>EASY CONSULTING</h2>
            <p>La qualité du service qui fait la différence</p>
        </div>
        <span><a href="home.html" style="color:white; text-decoration:none;">Accueil > contact</a></span>
        <ul class="nav-links">
            <li><a href="#" class="active" id="contactLinkNav">Contact</a></li>
            <li><a href="#" id="ordersLinkNav">Ordres & Services</a></li>
        </ul>
    </nav>
</header>

<main class="container" id="mainContent">
    <div id="dynamicView"></div>
</main>

<footer>
    <p>© 2025 EASY CONSULTING — Cabinet comptable et fiscal</p>
    <p style="margin-top:6px;">📍 Douala - Nouvelle route cité SIC derrière la Saladère</p>
</footer>

<script>
const dynamicView = document.getElementById('dynamicView');
const contactNav = document.getElementById('contactLinkNav');
const ordersNav = document.getElementById('ordersLinkNav');

const successMessage = <?php echo json_encode($successMessage); ?>;
const errorMessage = <?php echo json_encode($errorMessage); ?>;

function renderContactView() {
    dynamicView.innerHTML = `
        <div class="contact-grid">
            <div class="info-card">
                <h3><i class="fas fa-map-marker-alt" style="color:#ffc107; margin-right:8px;"></i> Nous trouver</h3>
                <div class="contact-details">
                    <div class="contact-item">
                        <i class="fas fa-phone-alt"></i>
                        <div><strong>Téléphone :</strong><br> <a href="tel:+237683354495">683 35 44 95</a> / <a href="tel:+237655008356">655 00 83 56</a></div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <div><strong>Email :</strong><br> <a href="mailto:easyconsulting78@gmail.com">easyconsulting78@gmail.com</a><br> <span style="font-size:0.75rem;">(secondaire : easyconsulting73@gmail.com)</span></div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-location-dot"></i>
                        <div><strong>Adresse :</strong><br> Nouvelle route cité SIC, derrière la Saladère, Douala - Cameroun</div>
                    </div>
                    <div class="badge-rccm">
                        <i class="fas fa-building"></i> RCCM : CM/DLA/02/2025/A10/01427 | NIU : en cours d'immatriculation
                    </div>
                </div>

                <div class="map-placeholder">
    <iframe
        width="100%"
        height="220"
        style="border:0; display:block;"
        loading="lazy"
        allowfullscreen
        referrerpolicy="no-referrer-when-downgrade"
        src="https://www.google.com/maps?q=Nouvelle+route+cit%C3%A9+SIC+Douala+Cameroun&output=embed">
    </iframe>
    <div class="map-caption">
        <i class="fas fa-map-pin"></i> Accès : Nouvelle route cité SIC derrière la Saladère — à côté du rond-point principal
    </div>
</div>

                <div class="flex-badge">
                    <span class="service-tag"><i class="fas fa-check-circle"></i> Déclaration fiscale</span>
                    <span class="service-tag"><i class="fas fa-chart-line"></i> DSF & ACF</span>
                    <span class="service-tag"><i class="fas fa-graduation-cap"></i> Formation BTS-CGE</span>
                    <span class="service-tag"><i class="fas fa-hand-holding-usd"></i> Création entreprise</span>
                </div>
            </div>

            <div class="form-card" id="formSectionWrapper">
                <h3><i class="fas fa-paper-plane"></i> Contactez-nous</h3>
                <p class="form-sub">Remplissez le formulaire et nous vous répondrons rapidement.</p>

                ${successMessage ? `<div class="message-feedback success-msg"><i class="fas fa-check-circle"></i> ${successMessage}</div>` : ''}
                ${errorMessage ? `<div class="message-feedback error-msg"><i class="fas fa-exclamation-triangle"></i> ${errorMessage}</div>` : ''}

                <form id="contactForm" method="POST" action="">
                    <div class="form-group">
                        <label for="phone"><i class="fas fa-phone"></i> Numéro de téléphone *</label>
                        <input id="phone" type="tel" name="phone" placeholder="Ex: 683 35 44 95" required>
                    </div>

                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Adresse email *</label>
                        <input id="email" type="email" name="email" placeholder="exemple@domaine.com" required>
                    </div>

                    <div class="form-group">
                        <label for="message"><i class="fas fa-comment-dots"></i> Message *</label>
                        <textarea id="message" name="message" rows="4" required></textarea>
                    </div>

                    <button type="submit" class="btn-submit" onclick="sendMail()">
                        <i class="fas fa-share-square"></i> Envoyer la demande
                    </button>

                    <div class="small-note"><i class="fas fa-lock"></i> Vos informations restent confidentielles.</div>
                </form>
            </div>
        </div>
    `;
}

function renderOrdersView() {
    dynamicView.innerHTML = `
        <div style="background: white; border-radius: 32px; padding: 2rem; box-shadow: 0 20px 30px -10px rgba(0,0,0,0.05);">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; justify-content: space-between; border-bottom: 2px solid #ffc107; padding-bottom: 1rem;">
                <h1 style="font-size: 1.9rem; color: #0b2b3b;"><i class="fas fa-clipboard-list"></i> Nos ordres & services</h1>
                <span style="background:#ffc10720; padding: 0.5rem 1rem; border-radius: 40px;"><i class="fas fa-calendar-alt"></i> Mise à jour 2026</span>
            </div>
            <p style="margin: 1.5rem 0 0.5rem; font-size: 1.1rem;">✅ <strong>Easy Consulting</strong> vous accompagne dans toutes vos obligations comptables, fiscales et stratégiques. Découvrez nos prestations et passez commande via notre formulaire de contact.</p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px,1fr)); gap: 1.8rem; margin: 2rem 0;">
                <div style="background:#f8fafc; border-radius: 24px; padding: 1.4rem;">
                    <i class="fas fa-file-invoice-dollar" style="font-size: 2rem; color:#ffc107;"></i>
                    <h3 style="margin: 0.7rem 0 0.5rem;">Fiscalité & déclarations</h3>
                    <ul style="margin-left: 1.2rem; list-style: disc;">
                        <li>Immatriculation fiscale & NIU</li>
                        <li>Déclaration impôts / taxes (IR, IS, ACF)</li>
                        <li>Édition ACF (attestation conformité fiscale)</li>
                        <li>Montage DSF (système normal, minimal, banques, OBNL)</li>
                        <li>Assistance contrôle fiscal & suivi calendrier</li>
                    </ul>
                </div>
                <div style="background:#f8fafc; border-radius: 24px; padding: 1.4rem;">
                    <i class="fas fa-chart-pie" style="font-size: 2rem; color:#ffc107;"></i>
                    <h3 style="margin: 0.7rem 0 0.5rem;">Comptabilité & stratégie</h3>
                    <ul style="margin-left: 1.2rem; list-style: disc;">
                        <li>Établissement DSF & fichiers digitalisés</li>
                        <li>Gestion paie & ressources humaines</li>
                        <li>Management stratégique & manuels procédures</li>
                        <li>Montage dossiers crédits & business plans</li>
                        <li>Conseil fiscal personnalisé</li>
                    </ul>
                </div>
                <div style="background:#f8fafc; border-radius: 24px; padding: 1.4rem;">
                    <i class="fas fa-graduation-cap" style="font-size: 2rem; color:#ffc107;"></i>
                    <h3 style="margin: 0.7rem 0 0.5rem;">Formations & répétitions</h3>
                    <ul style="margin-left: 1.2rem; list-style: disc;">
                        <li>Formation Comptabilité (40k FCFA/mois, 2 mois)</li>
                        <li>Formation Fiscalité (40k FCFA/mois, 2 mois)</li>
                        <li>Pack complet 3 mois (40k/mois)</li>
                        <li>Répétition BTS-CGE : EPS, TQG, Économie & Droit</li>
                        <li>Inscription 3000 FCFA, planning flexible</li>
                    </ul>
                </div>
            </div>

            <div style="background: #eef3fc; border-radius: 24px; padding: 1.5rem; margin-top: 1rem;">
                <h3><i class="fas fa-shopping-cart"></i> Comment passer une commande ou obtenir un devis ?</h3>
                <p>📌 Rendez-vous sur l'onglet <strong>“Contact”</strong> et remplissez le formulaire avec vos coordonnées et votre demande (type de service, besoin spécifique). Nos experts vous répondent sous 24h pour établir un ordre de mission ou un devis personnalisé.</p>
                <p>📞 Appel direct : <strong>683 35 44 95 / 655 00 83 56</strong> | 📧 easyconsulting78@gmail.com</p>
                <div style="margin-top: 1rem; background: white; border-radius: 40px; padding: 0.8rem 1rem; border-left: 5px solid #ffc107;">
                    <i class="fas fa-gavel"></i> <strong>Alerte fiscale 2026 :</strong> selon l'article L104 du CGI, toute entreprise doit présenter l'ACF sous peine d'amende 25 000 FCFA. Easy Consulting vous sécurise !
                </div>
            </div>
            <div style="margin-top: 1.8rem; text-align: center;">
                <button id="backToContactBtn" style="background:#0b2b3b; border: none; color: white; padding: 0.8rem 2rem; border-radius: 50px; font-weight: bold; cursor: pointer;"><i class="fas fa-arrow-left"></i> Retour à la page contact</button>
            </div>
        </div>
    `;

    const backBtn = document.getElementById('backToContactBtn');
    if (backBtn) {
        backBtn.addEventListener('click', () => {
            renderContactView();
            setActiveLink('contact');
        });
    }
}

function setActiveLink(active) {
    if (active === 'contact') {
        contactNav.classList.add('active');
        ordersNav.classList.remove('active');
    } else {
        ordersNav.classList.add('active');
        contactNav.classList.remove('active');
    }
}

function goToContact() {
    renderContactView();
    setActiveLink('contact');
}

function goToOrders() {
    renderOrdersView();
    setActiveLink('orders');
}

contactNav.addEventListener('click', (e) => {
    e.preventDefault();
    goToContact();
});

ordersNav.addEventListener('click', (e) => {
    e.preventDefault();
    goToOrders();
});

renderContactView();
setActiveLink('contact');
</script>
</body>
</html>
