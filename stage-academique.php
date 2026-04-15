<?php
$conn = new mysqli("localhost", "root", "", "easy");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function get_academic_settings(mysqli $conn): array
{
    $default = [
        'title' => 'Stage Académique',
        'description' => 'Déposez votre candidature pour un stage académique.',
        'periode_1_label' => 'Juin - Juillet',
        'periode_1_value' => 'juin-juillet',
        'periode_2_label' => 'Juillet - Août',
        'periode_2_value' => 'juillet-aout',
        'deadline_date' => null,
        'is_active' => 1,
    ];

    $res = $conn->query("SELECT * FROM stage_academique_settings WHERE id = 1 LIMIT 1");
    if ($res && $row = $res->fetch_assoc()) {
        return array_merge($default, $row);
    }

    return $default;
}

function is_academic_expired(array $settings): bool
{
    if ((int)$settings['is_active'] !== 1) {
        return true;
    }

    if (!empty($settings['deadline_date'])) {
        $today = new DateTimeImmutable('today');
        $deadline = new DateTimeImmutable($settings['deadline_date']);
        if ($deadline < $today) {
            return true;
        }
    }

    return false;
}

function get_deadline_text(array $settings): string
{
    if (empty($settings['deadline_date'])) {
        return 'Aucune date limite définie';
    }
    return (new DateTimeImmutable($settings['deadline_date']))->format('d/m/Y');
}

function upload_academic_file(array $file, string $subfolder): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException("Fichier invalide.");
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Erreur lors du téléversement du fichier.");
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException("Le fichier dépasse la taille maximale de 5 Mo.");
    }

    $allowedExtensions = ['pdf', 'doc', 'docx'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExtensions, true)) {
        throw new RuntimeException("Format de fichier non autorisé. PDF, DOC ou DOCX uniquement.");
    }

    $baseDir = __DIR__ . "/uploads/stage-academique/" . $subfolder;
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0775, true);
    }

    $safeBaseName = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $newName = $safeBaseName . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $absolutePath = $baseDir . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        throw new RuntimeException("Impossible d'enregistrer le fichier.");
    }

    return [
        'original_name' => $file['name'],
        'path' => "uploads/stage-academique/" . $subfolder . "/" . $newName
    ];
}

$settings = get_academic_settings($conn);
$isExpired = is_academic_expired($settings);
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isExpired) {
        $errorMessage = "Cette offre de stage académique est expirée ou désactivée.";
    } else {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $institut = trim($_POST['institut'] ?? '');
        $periode = trim($_POST['periode'] ?? '');

        $allowedPeriods = [
            $settings['periode_1_value'],
            $settings['periode_2_value']
        ];

        if ($nom === '' || $prenom === '' || $email === '' || $telephone === '' || $institut === '' || $periode === '') {
            $errorMessage = "Veuillez remplir tous les champs.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Veuillez entrer une adresse email valide.";
        } elseif (!in_array($periode, $allowedPeriods, true)) {
            $errorMessage = "Veuillez choisir une période valide.";
        } elseif (!isset($_FILES['lettre'])) {
            $errorMessage = "Veuillez téléverser votre lettre de motivation.";
        } else {
            $uploadedFiles = [];

            try {
                $lettreUpload = upload_academic_file($_FILES['lettre'], 'lettres');
                $uploadedFiles[] = $lettreUpload['path'];

                $stmt = $conn->prepare("
                    INSERT INTO stage_academique_applications
                    (nom, prenom, email, telephone, institut, periode, lettre_original_name, lettre_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                if (!$stmt) {
                    throw new RuntimeException("Impossible de préparer l'enregistrement.");
                }

                $stmt->bind_param(
                    'ssssssss',
                    $nom,
                    $prenom,
                    $email,
                    $telephone,
                    $institut,
                    $periode,
                    $lettreUpload['original_name'],
                    $lettreUpload['path']
                );

                if (!$stmt->execute()) {
                    throw new RuntimeException("Impossible d'enregistrer votre candidature.");
                }

                $stmt->close();
                header("Location: stage-academique.php?success=1");
                exit();
            } catch (Throwable $e) {
                foreach ($uploadedFiles as $relativePath) {
                    $absolutePath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                    if (is_file($absolutePath)) {
                        unlink($absolutePath);
                    }
                }
                $errorMessage = $e->getMessage();
            }
        }
    }
}

if (isset($_GET['success']) && $_GET['success'] === '1') {
    $successMessage = "Votre candidature a été envoyée avec succès. Nous vous contacterons bientôt.";
}

$deadlineText = get_deadline_text($settings);

$periodOptions = [
    [
        'label' => $settings['periode_1_label'],
        'value' => $settings['periode_1_value']
    ],
    [
        'label' => $settings['periode_2_label'],
        'value' => $settings['periode_2_value']
    ],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Formulaire Stage Académique</title>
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

*{box-sizing:border-box;}
body{
    margin:0;
    font-family:'Inter',sans-serif;
    background:radial-gradient(circle at top left,#e8f0ff 0,#f2f5fa 42%,#eef2f7 100%);
    color:var(--text);
}
a{color:inherit;}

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
    background:url("https://images.unsplash.com/photo-1523050854058-8df90110c9f1") center/cover no-repeat;
}
.hero-bar::after{
    content:"";
    position:absolute;
    inset:0;
    background:linear-gradient(135deg,var(--hero-overlay),rgba(20,99,255,0.38));
}
.hero-bar > *{position:relative; z-index:1;}
.hero-copy h2{
    margin:0 0 0.4rem;
    font-size:2rem;
}
.hero-copy p{
    margin:0;
    max-width:680px;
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
.panel{padding:1.4rem;}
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
.container{padding:1.7rem;}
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
.field{display:flex; flex-direction:column;}
.field.full{grid-column:1 / -1;}
label{
    font-weight:700;
    margin-bottom:0.45rem;
}
input[type="text"],
input[type="email"],
input[type="file"],
select{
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
    .grid{grid-template-columns:1fr;}
}
@media (max-width: 640px){
    .hero-bar{
        padding:2rem 1.2rem;
        align-items:flex-start;
        min-height:260px;
    }
    .form-grid{grid-template-columns:1fr;}
}
</style>
</head>
<body>

<div class="hero-bar">
    <div class="hero-copy">
        <h2>EASY CONSULTING</h2>
        <p>Postulez à notre stage académique et déposez votre candidature en ligne en quelques minutes.</p>
        <div class="badge-row">
            <div class="badge"><i class="fas fa-shield-alt"></i> Données protégées et dossier sécurisé</div>
            <div class="badge"><i class="fas fa-calendar-alt"></i> Date limite : <?php echo htmlspecialchars($deadlineText); ?></div>
        </div>
    </div>
    <a class="hero-link" href="home.html">Accueil &gt; Stage Académique</a>
</div>

<div class="page">
    <div class="grid">
        <aside class="panel">
            <h3>Informations du stage</h3>
            <div class="info-list">
                <div class="info-item">
                    <span>Titre</span>
                    <strong><?php echo htmlspecialchars($settings['title']); ?></strong>
                </div>
                <div class="info-item">
                    <span>Description</span>
                    <strong><?php echo htmlspecialchars($settings['description']); ?></strong>
                </div>
                <div class="info-item">
                    <span>Première période</span>
                    <strong><?php echo htmlspecialchars($settings['periode_1_label']); ?></strong>
                </div>
                <div class="info-item">
                    <span>Deuxième période</span>
                    <strong><?php echo htmlspecialchars($settings['periode_2_label']); ?></strong>
                </div>
                <div class="info-item">
                    <span>Date limite</span>
                    <strong><?php echo htmlspecialchars($deadlineText); ?></strong>
                </div>
            </div>
        </aside>

        <div class="container">
            <h1>Stage Académique</h1>
            <p class="lead">Veuillez remplir le formulaire ci-dessous et téléverser votre lettre de motivation.</p>

            <?php if ($successMessage !== ''): ?>
                <div class="alert success"><?php echo htmlspecialchars($successMessage); ?></div>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <?php if ($isExpired): ?>
                <div class="alert expired">Cette offre est actuellement désactivée ou expirée. Les candidatures sont fermées.</div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="field">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" required value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                    </div>

                    <div class="field">
                        <label for="prenom">Prénom</label>
                        <input type="text" id="prenom" name="prenom" required value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>">
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="field">
                        <label for="telephone">Téléphone</label>
                        <input type="text" id="telephone" name="telephone" required value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                    </div>

                    <div class="field full">
                        <label for="institut">Institut / Université</label>
                        <input type="text" id="institut" name="institut" required value="<?php echo htmlspecialchars($_POST['institut'] ?? ''); ?>">
                    </div>

                    <div class="field full">
                        <label for="periode">Période de stage</label>
                        <select id="periode" name="periode" required <?php echo $isExpired ? 'disabled' : ''; ?>>
                            <option value="">-- Sélectionnez --</option>
                            <?php foreach ($periodOptions as $period): ?>
                                <?php if (!empty($period['value']) && !empty($period['label'])): ?>
                                    <option value="<?php echo htmlspecialchars($period['value']); ?>" <?php echo (($_POST['periode'] ?? '') === $period['value']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($period['label']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field full">
                        <label for="lettre">Télécharger Lettre de motivation</label>
                        <input type="file" id="lettre" name="lettre" accept=".pdf,.doc,.docx" required <?php echo $isExpired ? 'disabled' : ''; ?>>
                        <div class="file-hint">Formats acceptés: PDF, DOC, DOCX. Taille maximale: 5 Mo.</div>
                    </div>
                </div>

                <button type="submit" <?php echo $isExpired ? 'disabled' : ''; ?>>Envoyer la candidature</button>
            </form>
        </div>
    </div>
</div>

<footer>
    <i class="far fa-copyright"></i> 2026 EASY CONSULTING - Cabinet d'expertise comptable et fiscale
</footer>

</body>
</html>

<?php $conn->close(); ?>