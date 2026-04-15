<?php
require_once __DIR__ . '/stage_shared.php';

$settings = get_stage_settings($conn);
$isExpired = is_stage_expired($settings);
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isExpired) {
        $errorMessage = 'Cette offre de stage est expiree. Vous ne pouvez plus postuler.';
    } else {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');

        if ($nom === '' || $prenom === '' || $email === '' || $telephone === '') {
            $errorMessage = 'Veuillez remplir tous les champs.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Veuillez entrer une adresse email valide.';
        } elseif (!isset($_FILES['cv'], $_FILES['lettre'])) {
            $errorMessage = 'Veuillez telecharger votre CV et votre lettre de motivation.';
        } else {
            $uploadedFiles = [];

            try {
                $cvUpload = upload_stage_file($_FILES['cv'], 'cv');
                $uploadedFiles[] = $cvUpload['path'];

                $lettreUpload = upload_stage_file($_FILES['lettre'], 'lettres');
                $uploadedFiles[] = $lettreUpload['path'];

                $stmt = $conn->prepare("
                    INSERT INTO stage_applications
                    (nom, prenom, email, telephone, cv_original_name, cv_path, lettre_original_name, lettre_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                if (!$stmt) {
                    throw new RuntimeException('Impossible de preparer l\'enregistrement.');
                }

                $stmt->bind_param(
                    'ssssssss',
                    $nom,
                    $prenom,
                    $email,
                    $telephone,
                    $cvUpload['original_name'],
                    $cvUpload['path'],
                    $lettreUpload['original_name'],
                    $lettreUpload['path']
                );

                if (!$stmt->execute()) {
                    throw new RuntimeException('Impossible d\'enregistrer votre candidature.');
                }

                $stmt->close();
                header('Location: stage.php?success=1');
                exit();
            } catch (Throwable $exception) {
                foreach ($uploadedFiles as $relativePath) {
                    $absolutePath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                    if (is_file($absolutePath)) {
                        unlink($absolutePath);
                    }
                }

                $errorMessage = $exception->getMessage();
            }
        }
    }
}

if (isset($_GET['success']) && $_GET['success'] === '1') {
    $successMessage = 'Votre candidature a ete envoyee avec succes. Nous vous contacterons bientot.';
}

$deadlineText = get_stage_deadline_text($settings);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Formulaire Stage Professionnel</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{
    --bg:#f2f5fa;
    --card:#ffffff;
    --text:#162033;
    --muted:#5d6b82;
    --line:#dbe3ef;
    --primary:#1463ff;
    --hero-overlay:rgba(8,16,34,0.62);
}

*{
    box-sizing:border-box;
}

body{
    margin:0;
    font-family:'Inter',sans-serif;
    background:radial-gradient(circle at top left,#e8f0ff 0,#f2f5fa 42%,#eef2f7 100%);
    color:var(--text);
}

a{
    color:inherit;
}

/* Hero Bar */
.hero-bar{
    position:relative;
    min-height:240px;
    padding:2.4rem 2.5rem;
    color:#fff;
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap:1.5rem;
    overflow:hidden;
}

.hero-bar::before{
    content:"";
    position:absolute;
    inset:0;
    background:url("https://images.unsplash.com/photo-1554224155-6726b3ff858f") center/cover no-repeat;
}

.hero-bar::after{
    content:"";
    position:absolute;
    inset:0;
    background:linear-gradient(135deg,var(--hero-overlay),rgba(20,99,255,0.38));
}

.hero-bar > *{
    position:relative;
    z-index:1;
}

.hero-copy h2{
    margin:0 0 0.4rem;
    font-size:2rem;
}

.hero-copy p{
    margin:0;
    max-width:640px;
    color:rgba(255,255,255,0.88);
}

.badge-row{
    display:flex;
    flex-wrap:wrap;
    gap:0.8rem;
    margin-top:1rem;
}

.badge{
    background:rgba(255,255,255,0.14);
    border:1px solid rgba(255,255,255,0.2);
    backdrop-filter:blur(6px);
    border-radius:999px;
    padding:0.65rem 1rem;
    font-size:0.86rem;
    font-weight:600;
}

.hero-link{
    color:#cfe5ff;
    text-decoration:none;
    font-weight:600;
}

/* Page Layout */
.page{
    max-width:1120px;
    margin:-48px auto 2rem;
    padding:0 1rem;
    position:relative;
    z-index:2;
}

.grid{
    display:grid;
    grid-template-columns:340px 1fr;
    gap:1.2rem;
    align-items:start;
}

.panel,
.container{
    background:var(--card);
    border-radius:22px;
    box-shadow:0 18px 50px rgba(17,31,66,0.08);
    border:1px solid rgba(219,227,239,0.9);
}

.panel{
    padding:1.4rem;
}

.info-list{
    display:grid;
    gap:0.9rem;
    margin-top:1rem;
}

.info-item{
    padding:1rem;
    border-radius:16px;
    background:#f7faff;
    border:1px solid var(--line);
}

.info-item span{
    display:block;
    color:var(--muted);
    font-size:0.88rem;
    margin-bottom:0.35rem;
}

.container{
    padding:1.7rem;
}

.lead{
    color:var(--muted);
    line-height:1.6;
}

.alert{
    border-radius:14px;
    padding:0.95rem 1rem;
    margin:1rem 0;
    font-weight:600;
}

.alert.error{
    background:#ffe9e9;
    color:#8e1d1d;
    border:1px solid #f5c5c5;
}

.alert.success{
    background:#e9f9ef;
    color:#136534;
    border:1px solid #bfe4c8;
}

.alert.expired{
    background:#fff3dc;
    color:#8d5c07;
    border:1px solid #efd08f;
}

form{
    display:grid;
    gap:1rem;
}

.form-grid{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:1rem;
}

.field{
    display:flex;
    flex-direction:column;
}

.field.full{
    grid-column:1 / -1;
}

label{
    font-weight:700;
    margin-bottom:0.45rem;
}

input[type="text"],
input[type="email"],
input[type="file"]{
    width:100%;
    padding:0.9rem 1rem;
    border-radius:14px;
    border:1px solid var(--line);
    font:inherit;
    background:#fff;
}

.file-hint{
    margin-top:0.45rem;
    color:var(--muted);
    font-size:0.88rem;
}

button{
    margin-top:0.4rem;
    border:none;
    border-radius:14px;
    background:linear-gradient(135deg,var(--primary),#2c85ff);
    color:#fff;
    font:inherit;
    font-weight:700;
    padding:0.95rem 1.1rem;
    cursor:pointer;
}

button:disabled{
    background:#9aa9c1;
    cursor:not-allowed;
}

footer{
    background:#09111f;
    text-align:center;
    padding:1.2rem;
    font-size:0.82rem;
    color:#f5f8ff;
    margin-top:2rem;
}

@media (max-width: 900px){
    .grid{
        grid-template-columns:1fr;
    }
}

@media (max-width: 640px){
    .hero-bar{
        padding:2rem 1.2rem;
        align-items:flex-start;
        min-height:260px;
    }

    .form-grid{
        grid-template-columns:1fr;
    }
}
</style>
</head>
<body>
<div class="hero-bar">
    <div class="hero-copy">
        <h2>EASY CONSULTING</h2>
        <p>Postulez a notre stage professionnel et deposez votre candidature en ligne en quelques minutes.</p>
        <div class="badge-row">
            <div class="badge"><i class="fas fa-shield-alt"></i> Donnees protegees et dossier securise</div>
            <div class="badge"><i class="fas fa-calendar-alt"></i> Delais: <?php echo htmlspecialchars($deadlineText); ?></div>
        </div>
    </div>
    <a class="hero-link" href="home.html">Accueil &gt; Stage</a>
</div>

<div class="page">
    <div class="grid">
        <aside class="panel">
            <h3>Informations du stage</h3>
            <div class="info-list">
                <div class="info-item">
                    <span>Duree</span>
                    <strong><?php echo htmlspecialchars($settings['duration']); ?></strong>
                </div>
                <div class="info-item">
                    <span>Remuneration</span>
                    <strong><?php echo htmlspecialchars($settings['remuneration']); ?></strong>
                </div>
                <div class="info-item">
                    <span>Periode d'essai</span>
                    <strong><?php echo htmlspecialchars($settings['trial_period']); ?></strong>
                </div>
                <div class="info-item">
                    <span>Delais</span>
                    <strong><?php echo htmlspecialchars($deadlineText); ?></strong>
                </div>
            </div>
        </aside>

        <div class="container">
            <h1>Stage Professionnel</h1>
            <p class="lead">Veuillez remplir le formulaire ci-dessous et telecharger votre CV ainsi que votre lettre de motivation.</p>

            <?php if ($successMessage !== ''): ?>
                <div class="alert success"><?php echo htmlspecialchars($successMessage); ?></div>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <?php if ($isExpired): ?>
                <div class="alert expired">Cette offre est actuellement expiree. Les candidatures sont desactivees jusqu'a une nouvelle mise a jour par l'administration.</div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="field">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" required value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                    </div>

                    <div class="field">
                        <label for="prenom">Prenom</label>
                        <input type="text" id="prenom" name="prenom" required value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>">
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="field">
                        <label for="telephone">Telephone</label>
                        <input type="text" id="telephone" name="telephone" required value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                    </div>

                    <div class="field full">
                        <label for="cv">Telecharger CV</label>
                        <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx" required <?php echo $isExpired ? 'disabled' : ''; ?>>
                        <div class="file-hint">Formats acceptes: PDF, DOC, DOCX. Taille maximale: 5 Mo.</div>
                    </div>

                    <div class="field full">
                        <label for="lettre">Telecharger Lettre de motivation</label>
                        <input type="file" id="lettre" name="lettre" accept=".pdf,.doc,.docx" required <?php echo $isExpired ? 'disabled' : ''; ?>>
                        <div class="file-hint">Formats acceptes: PDF, DOC, DOCX. Taille maximale: 5 Mo.</div>
                    </div>
                </div>

                <button type="submit" <?php echo $isExpired ? 'disabled' : ''; ?>>Envoyer la candidature</button>
            </form>
        </div>
    </div>
</div>

<footer>
    <i class="far fa-copyright"></i> 2026 EASY CONSULTING - Cabinet d'expertise comptable et fiscale - La qualite du service qui fait la difference
</footer>
</body>
</html>
<?php $conn->close(); ?>