<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "easy";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

/* ================= ENSURE SETTINGS ROW EXISTS ================= */
$conn->query("
    CREATE TABLE IF NOT EXISTS stage_academique_settings (
        id INT PRIMARY KEY DEFAULT 1,
        title VARCHAR(255) DEFAULT 'Stage Académique',
        description TEXT,
        periode_1_label VARCHAR(100) DEFAULT 'Juin - Juillet',
        periode_1_value VARCHAR(100) DEFAULT 'juin-juillet',
        periode_2_label VARCHAR(100) DEFAULT 'Juillet - Août',
        periode_2_value VARCHAR(100) DEFAULT 'juillet-aout',
        deadline_date DATE NULL,
        is_active TINYINT(1) DEFAULT 1
    )
");
$conn->query("INSERT IGNORE INTO stage_academique_settings (id) VALUES (1)");

/* ================= SAVE SETTINGS ================= */
$settingsSaved = false;
$settingsError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $title         = trim($_POST['s_title'] ?? '');
    $description   = trim($_POST['s_description'] ?? '');
    $p1_label      = trim($_POST['s_periode_1_label'] ?? '');
    $p1_value      = trim($_POST['s_periode_1_value'] ?? '');
    $p2_label      = trim($_POST['s_periode_2_label'] ?? '');
    $p2_value      = trim($_POST['s_periode_2_value'] ?? '');
    $deadline      = trim($_POST['s_deadline_date'] ?? '');
    $is_active     = isset($_POST['s_is_active']) ? 1 : 0;

    $deadline_val  = $deadline !== '' ? $deadline : null;

    $stmt = $conn->prepare("
        UPDATE stage_academique_settings SET
            title=?, description=?,
            periode_1_label=?, periode_1_value=?,
            periode_2_label=?, periode_2_value=?,
            deadline_date=?, is_active=?
        WHERE id=1
    ");
    $stmt->bind_param('sssssssi',
        $title, $description,
        $p1_label, $p1_value,
        $p2_label, $p2_value,
        $deadline_val, $is_active
    );

    if ($stmt->execute()) {
        $settingsSaved = true;
    } else {
        $settingsError = "Erreur lors de la sauvegarde.";
    }
    $stmt->close();
}

/* ================= DELETE APPLICATION ================= */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM stage_academique_applications WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: admin-academique.php?deleted=1&tab=candidatures");
    exit();
}

/* ================= FETCH SETTINGS ================= */
$sRes = $conn->query("SELECT * FROM stage_academique_settings WHERE id=1 LIMIT 1");
$settings = $sRes->fetch_assoc();

/* ================= FETCH APPLICATIONS ================= */
$result = $conn->query("SELECT * FROM stage_academique_applications ORDER BY created_at DESC");
$applications = [];
$total = $todayCount = $monthCount = 0;
$today = date('Y-m-d');
$month = date('Y-m');

while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
    $total++;
    if (date('Y-m-d', strtotime($row['created_at'])) === $today) $todayCount++;
    if (date('Y-m', strtotime($row['created_at'])) === $month) $monthCount++;
}

/* Active tab */
$activeTab = $_GET['tab'] ?? 'candidatures';

/* Helper: build a viewable URL for the uploaded letter */
function lettreUrl($filename) {
    if (!$filename) return null;
    // Adjust the path below to match where you store uploaded files
    return 'uploads/lettres/' . rawurlencode($filename);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Stage Académique</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:Arial,sans-serif;background:#f4f6f9;color:#1a2535;}
a{color:inherit;text-decoration:none;}

.layout{display:flex;min-height:100vh;}

/* SIDEBAR */
.sidebar{
  width:260px;background:linear-gradient(180deg,#1e293b,#0f172a);color:#fff;
  padding:13px;position:sticky;top:0;height:100vh;overflow-y:auto;
}
.sidebar h3{
    font-size:15px;
    color:#9ca3af;
    text-transform:uppercase;
    letter-spacing:1px;
    margin-bottom:12px;
    padding-bottom:10px;
    border-bottom:1px solid #374151;
}
.menu-item{
  display:flex;gap:15px;padding:15px;margin:6px 0;color:#cbd5e1;
  border-radius:8px;transition:0.2s;
}
.menu-item:hover,.menu-item.active{background:#1f2937;color:#fff;}
.menu-item i{width:18px;text-align:center;}

/* MAIN */
.main{flex:1;padding:28px 24px;}

/* TABS */
.tab-bar{
    display:flex;
    gap:6px;
    margin-bottom:24px;
    border-bottom:2px solid #e5e7eb;
    padding-bottom:0;
}
.tab-btn{
    padding:10px 20px;
    border:none;
    background:none;
    font-size:14px;
    font-weight:600;
    color:#6b7280;
    cursor:pointer;
    border-bottom:3px solid transparent;
    margin-bottom:-2px;
    border-radius:0;
    transition:all .2s;
}
.tab-btn.active{color:#3b82f6;border-bottom-color:#3b82f6;}
.tab-btn:hover:not(.active){color:#374151;}

.tab-panel{display:none;}
.tab-panel.active{display:block;}

/* CARDS */
.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
    gap:14px;
    margin-bottom:24px;
}
.card{
    background:#fff;
    padding:16px;
    border-radius:12px;
    box-shadow:0 2px 8px rgba(0,0,0,0.06);
}
.card h3{font-size:13px;color:#6b7280;margin-bottom:6px;}
.card p{font-size:26px;font-weight:700;color:#111827;}

/* SEARCH */
.search-box input{
    width:100%;
    padding:10px 14px;
    margin-bottom:16px;
    border-radius:8px;
    border:1px solid #d1d5db;
    font-size:14px;
}

/* TABLE */
table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.06);}
th{background:#3b82f6;color:#fff;padding:13px 14px;text-align:left;font-size:13px;}
td{padding:12px 14px;border-bottom:1px solid #f3f4f6;font-size:14px;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#f9fafb;}

/* Lettre badge in table */
.lettre-badge{
    display:inline-flex;
    align-items:center;
    gap:5px;
    padding:4px 10px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
    cursor:pointer;
    border:none;
    transition:all .15s;
}
.lettre-badge.has-file{
    background:#eff6ff;
    color:#2563eb;
    border:1px solid #bfdbfe;
}
.lettre-badge.has-file:hover{
    background:#dbeafe;
}
.lettre-badge.no-file{
    background:#f3f4f6;
    color:#9ca3af;
    border:1px solid #e5e7eb;
    cursor:default;
}

/* BUTTONS */
.action-btn{
    display:inline-flex;
    align-items:center;
    gap:5px;
    padding:6px 12px;
    border-radius:7px;
    border:none;
    cursor:pointer;
    color:#fff;
    font-size:13px;
    font-weight:600;
    text-decoration:none;
}
.view-btn{background:#10b981;}
.delete-btn{background:#ef4444;}

/* ALERT */
.alert{padding:12px 16px;border-radius:10px;font-weight:600;margin-bottom:18px;font-size:14px;}
.alert.success{background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;}
.alert.error{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}

/* SETTINGS FORM */
.settings-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:18px;
}
.settings-card{
    background:#fff;
    border-radius:16px;
    padding:24px;
    box-shadow:0 2px 8px rgba(0,0,0,0.06);
}
.settings-card.full{grid-column:1/-1;}
.settings-card h4{
    font-size:15px;
    font-weight:700;
    color:#111827;
    margin-bottom:18px;
    padding-bottom:10px;
    border-bottom:2px solid #e5e7eb;
    display:flex;
    align-items:center;
    gap:8px;
}
.settings-card h4 i{color:#3b82f6;}

.field{display:flex;flex-direction:column;margin-bottom:14px;}
.field:last-child{margin-bottom:0;}
.field label{font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;}
.field input[type="text"],
.field input[type="date"],
.field textarea{
    padding:10px 12px;
    border:1px solid #d1d5db;
    border-radius:8px;
    font:inherit;
    font-size:14px;
    width:100%;
}
.field textarea{resize:vertical;min-height:80px;}

.toggle-row{
    display:flex;
    align-items:center;
    gap:14px;
    padding:14px;
    background:#f8faff;
    border-radius:10px;
    border:1px solid #dbeafe;
}
.toggle-row label{font-size:14px;font-weight:600;color:#1e40af;cursor:pointer;}
input[type="checkbox"]{width:18px;height:18px;cursor:pointer;accent-color:#3b82f6;}

.save-btn{
    display:flex;
    align-items:center;
    gap:8px;
    padding:12px 28px;
    background:linear-gradient(135deg,#3b82f6,#2563eb);
    color:#fff;
    border:none;
    border-radius:10px;
    font-size:15px;
    font-weight:700;
    cursor:pointer;
    margin-top:20px;
}
.save-btn:hover{background:linear-gradient(135deg,#2563eb,#1d4ed8);}

/* PREVIEW BOX */
.preview-box{
    background:linear-gradient(135deg,#eff6ff,#dbeafe);
    border:1px solid #bfdbfe;
    border-radius:14px;
    padding:20px;
    margin-top:24px;
}
.preview-box h4{font-size:14px;color:#1e40af;margin-bottom:14px;display:flex;align-items:center;gap:8px;}
.preview-panel{
    background:#fff;
    border-radius:12px;
    padding:16px;
    border:1px solid #e5e7eb;
}
.preview-panel .info-item{
    padding:10px;
    border-radius:10px;
    background:#f7faff;
    border:1px solid #e5e7eb;
    margin-bottom:10px;
    font-size:13px;
}
.preview-panel .info-item span{display:block;color:#6b7280;font-size:12px;margin-bottom:3px;}
.preview-panel .info-item strong{color:#111827;}

/* MODAL */
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.55);
    justify-content:center;
    align-items:center;
    z-index:999;
}
.modal-content{
    background:#fff;
    padding:28px;
    border-radius:16px;
    width:90%;
    max-width:520px;
    box-shadow:0 20px 60px rgba(0,0,0,0.25);
}
.modal-content h3{margin-bottom:16px;font-size:17px;}
.modal-row{display:flex;gap:10px;margin-bottom:10px;font-size:14px;align-items:flex-start;}
.modal-row strong{min-width:90px;color:#6b7280;flex-shrink:0;}
.close-btn{
    background:#ef4444;
    color:#fff;
    border:none;
    padding:9px 18px;
    border-radius:8px;
    cursor:pointer;
    font-weight:700;
    margin-top:14px;
}

/* Lettre viewer inside modal */
.lettre-view-btn{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:7px 14px;
    background:#2563eb;
    color:#fff;
    border-radius:8px;
    font-size:13px;
    font-weight:600;
    text-decoration:none;
    cursor:pointer;
    border:none;
    transition:background .15s;
}
.lettre-view-btn:hover{background:#1d4ed8;}
.lettre-view-btn.pdf-btn{background:#dc2626;}
.lettre-view-btn.pdf-btn:hover{background:#b91c1c;}
.lettre-none{color:#9ca3af;font-style:italic;font-size:13px;}

/* LETTRE IFRAME MODAL */
.iframe-modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.75);
    justify-content:center;
    align-items:center;
    z-index:1100;
}
.iframe-modal-inner{
    background:#fff;
    border-radius:14px;
    width:92%;
    max-width:860px;
    height:88vh;
    display:flex;
    flex-direction:column;
    overflow:hidden;
    box-shadow:0 24px 80px rgba(0,0,0,0.35);
}
.iframe-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:14px 18px;
    border-bottom:1px solid #e5e7eb;
    background:#f9fafb;
}
.iframe-header span{font-weight:700;font-size:14px;color:#111827;}
.iframe-close{
    background:#ef4444;
    color:#fff;
    border:none;
    padding:6px 14px;
    border-radius:7px;
    cursor:pointer;
    font-weight:700;
    font-size:13px;
}
.iframe-modal iframe{flex:1;border:none;width:100%;}

@media(max-width:900px){
    .settings-grid{grid-template-columns:1fr;}
    .settings-card.full{grid-column:auto;}
}
@media(max-width:700px){
    .layout{flex-direction:column;}
    .sidebar{width:100%;height:auto;position:static;flex-direction:row;flex-wrap:wrap;padding:12px;}
    .sidebar h3{display:none;}
}
.profile{text-align:center;margin-bottom:25px;}
.profile img{width:80px;height:80px;border-radius:50%;border:3px solid var(--primary);object-fit:cover;}
</style>
</head>
<body>

<div class="layout">

<!-- SIDEBAR -->
 <aside class="sidebar">
    <div class="profile">
      <img src="image/1.jpeg" alt="Profil">
      <h3>Henok</h3>
    </div>
    <a href="admin-accueil.html"    class="menu-item"><i class="fa fa-home"></i> Accueil</a>
    <a href="admin-user.html"       class="menu-item"><i class="fa fa-user"></i> Utilisateur</a>
    <a href="admin-contact.php"     class="menu-item"><i class="fa fa-envelope"></i> Message</a>
    <a href="admin-admin.html"      class="menu-item"><i class="fa fa-user-shield"></i> Admin</a>
    <a href="admin-service.html"    class="menu-item"><i class="fa fa-cogs"></i> Service</a>
    <a href="admin-partenariat.php" class="menu-item"><i class="fa fa-handshake"></i> Partenariat</a>
    <a href="admin-formation.html" class="menu-item"><i class="fa fa-graduation-cap"></i> <span data-i18n="training">Formation</span></a>
    <a href="admin-stage.php"       class="menu-item"><i class="fa fa-user-graduate"></i> Stage Professionnel</a>
    <a href="admin-stage1.php"      class="menu-item active"><i class="fa fa-book-open"></i> Stage Académique</a>
    <a href="admin-certificate.html" class="menu-item"><i class="fa fa-certificate"></i> <span data-key="cert">Certificat</span></a>
  </aside>

<!-- MAIN -->
<div class="main">
    <h2 style="font-size:20px;margin-bottom:20px;">
        <i class="fa fa-graduation-cap" style="color:#3b82f6;"></i>
        Dashboard —<span style="color:red;"> Stage Académique</span>
    </h2>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert success"><i class="fa fa-check-circle"></i> Candidature supprimée.</div>
    <?php endif; ?>

    <!-- TAB BAR -->
    <div class="tab-bar">
        <button class="tab-btn <?= $activeTab === 'candidatures' ? 'active' : '' ?>"
                onclick="switchTab('candidatures')">
            <i class="fa fa-list"></i> Candidatures
        </button>
        <button class="tab-btn <?= $activeTab === 'parametres' ? 'active' : '' ?>"
                onclick="switchTab('parametres')">
            <i class="fa fa-cog"></i> Paramètres du panneau
        </button>
    </div>

    <!-- ======= TAB 1 : CANDIDATURES ======= -->
    <div id="tab-candidatures" class="tab-panel <?= $activeTab === 'candidatures' ? 'active' : '' ?>">

        <div class="cards">
            <div class="card"><h3>Total</h3><p><?= $total ?></p></div>
            <div class="card"><h3>Aujourd'hui</h3><p><?= $todayCount ?></p></div>
            <div class="card"><h3>Ce mois</h3><p><?= $monthCount ?></p></div>
        </div>

        <div class="search-box">
            <input type="text" id="search" placeholder="🔍 Rechercher par nom, email, institut...">
        </div>

        <table id="table">
            <tr>
                <th>#</th>
                <th>Nom complet</th>
                <th>Email</th>
                <th>Institut</th>
                <th>Période</th>
                <th>Lettre de motivation</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($applications as $a): ?>
            <?php
                $lettreFile = $a['lettre_original_name'] ?? null;
                $lettreStoredPath = $a['lettre_path'] ?? ($lettreFile ? lettreUrl($lettreFile) : null);
                $isPdf = $lettreFile && strtolower(pathinfo($lettreFile, PATHINFO_EXTENSION)) === 'pdf';
                $appJson = json_encode($a, JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>
            <tr>
                <td><?= (int)$a['id'] ?></td>
                <td><?= htmlspecialchars($a['nom'] . ' ' . $a['prenom']) ?></td>
                <td><?= htmlspecialchars($a['email']) ?></td>
                <td><?= htmlspecialchars($a['institut']) ?></td>
                <td><?= htmlspecialchars($a['periode']) ?></td>
                <td>
                    <?php if ($lettreFile): ?>
                        <button class="lettre-badge has-file"
                                onclick='openLettre(<?= $appJson ?>)'>
                            <i class="fa fa-file-<?= $isPdf ? 'pdf' : 'alt' ?>"></i>
                            <?= htmlspecialchars(mb_strimwidth($lettreFile, 0, 22, '…')) ?>
                        </button>
                    <?php else: ?>
                        <span class="lettre-badge no-file"><i class="fa fa-minus-circle"></i> Aucune</span>
                    <?php endif; ?>
                </td>
                <td style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="action-btn view-btn"
                        onclick='showApp(<?= $appJson ?>)'>
                        <i class="fa fa-eye"></i> Voir
                    </button>
                    <a href="?delete=<?= (int)$a['id'] ?>&tab=candidatures"
                       class="action-btn delete-btn"
                       onclick="return confirm('Supprimer cette candidature ?')">
                        <i class="fa fa-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($applications)): ?>
            <tr><td colspan="7" style="text-align:center;color:#9ca3af;padding:30px;">Aucune candidature pour l'instant.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <!-- ======= TAB 2 : PARAMÈTRES ======= -->
    <div id="tab-parametres" class="tab-panel <?= $activeTab === 'parametres' ? 'active' : '' ?>">

        <?php if ($settingsSaved): ?>
            <div class="alert success"><i class="fa fa-check-circle"></i> Paramètres sauvegardés avec succès.</div>
        <?php endif; ?>
        <?php if ($settingsError !== ''): ?>
            <div class="alert error"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($settingsError) ?></div>
        <?php endif; ?>

        <form method="POST" action="?tab=parametres" id="settingsForm">
            <input type="hidden" name="save_settings" value="1">

            <div class="settings-grid">

                <!-- GENERAL INFO -->
                <div class="settings-card full">
                    <h4><i class="fa fa-info-circle"></i> Informations générales</h4>
                    <div class="field">
                        <label for="s_title">Titre du stage</label>
                        <input type="text" id="s_title" name="s_title"
                               value="<?= htmlspecialchars($settings['title'] ?? 'Stage Académique') ?>"
                               placeholder="Ex: Stage Académique Été 2026">
                    </div>
                    <div class="field">
                        <label for="s_description">Description</label>
                        <textarea id="s_description" name="s_description"
                                  placeholder="Description affichée dans le panneau latéral..."><?= htmlspecialchars($settings['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- PÉRIODE 1 -->
                <div class="settings-card">
                    <h4><i class="fa fa-calendar"></i> Première période</h4>
                    <div class="field">
                        <label for="s_periode_1_label">Label affiché</label>
                        <input type="text" id="s_periode_1_label" name="s_periode_1_label"
                               value="<?= htmlspecialchars($settings['periode_1_label'] ?? 'Juin - Juillet') ?>"
                               placeholder="Ex: Juin - Juillet">
                    </div>
                    <div class="field">
                        <label for="s_periode_1_value">Valeur interne (slug)</label>
                        <input type="text" id="s_periode_1_value" name="s_periode_1_value"
                               value="<?= htmlspecialchars($settings['periode_1_value'] ?? 'juin-juillet') ?>"
                               placeholder="Ex: juin-juillet">
                        <small style="color:#9ca3af;font-size:12px;margin-top:4px;">Sans espaces ni accents. Utilisé pour identifier la période en base de données.</small>
                    </div>
                </div>

                <!-- PÉRIODE 2 -->
                <div class="settings-card">
                    <h4><i class="fa fa-calendar-alt"></i> Deuxième période</h4>
                    <div class="field">
                        <label for="s_periode_2_label">Label affiché</label>
                        <input type="text" id="s_periode_2_label" name="s_periode_2_label"
                               value="<?= htmlspecialchars($settings['periode_2_label'] ?? 'Juillet - Août') ?>"
                               placeholder="Ex: Juillet - Août">
                    </div>
                    <div class="field">
                        <label for="s_periode_2_value">Valeur interne (slug)</label>
                        <input type="text" id="s_periode_2_value" name="s_periode_2_value"
                               value="<?= htmlspecialchars($settings['periode_2_value'] ?? 'juillet-aout') ?>"
                               placeholder="Ex: juillet-aout">
                        <small style="color:#9ca3af;font-size:12px;margin-top:4px;">Sans espaces ni accents.</small>
                    </div>
                </div>

                <!-- DEADLINE & ACTIVATION -->
                <div class="settings-card full">
                    <h4><i class="fa fa-sliders-h"></i> Contrôle & date limite</h4>

                    <div class="field">
                        <label for="s_deadline_date">Date limite de candidature</label>
                        <input type="date" id="s_deadline_date" name="s_deadline_date"
                               value="<?= htmlspecialchars($settings['deadline_date'] ?? '') ?>">
                        <small style="color:#9ca3af;font-size:12px;margin-top:4px;">Laisser vide pour pas de date limite. Passé cette date, le formulaire se désactive automatiquement.</small>
                    </div>

                    <div class="toggle-row">
                        <input type="checkbox" id="s_is_active" name="s_is_active"
                               <?= (!empty($settings['is_active'])) ? 'checked' : '' ?>>
                        <label for="s_is_active">
                            <i class="fa fa-toggle-on"></i>
                            Formulaire actif (les candidatures sont ouvertes)
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="save-btn">
                <i class="fa fa-save"></i> Enregistrer les paramètres
            </button>
        </form>

        <!-- LIVE PREVIEW -->
        <div class="preview-box">
            <h4><i class="fa fa-eye"></i> Aperçu du panneau latéral (page publique)</h4>
            <div class="preview-panel" id="previewPanel">
                <div class="info-item"><span>Titre</span><strong id="prev-title"><?= htmlspecialchars($settings['title'] ?? '') ?></strong></div>
                <div class="info-item"><span>Description</span><strong id="prev-desc"><?= htmlspecialchars($settings['description'] ?? '') ?></strong></div>
                <div class="info-item"><span>Première période</span><strong id="prev-p1"><?= htmlspecialchars($settings['periode_1_label'] ?? '') ?></strong></div>
                <div class="info-item"><span>Deuxième période</span><strong id="prev-p2"><?= htmlspecialchars($settings['periode_2_label'] ?? '') ?></strong></div>
                <div class="info-item"><span>Date limite</span><strong id="prev-deadline"><?= htmlspecialchars($settings['deadline_date'] ? date('d/m/Y', strtotime($settings['deadline_date'])) : 'Aucune date limite') ?></strong></div>
                <div class="info-item"><span>Statut</span><strong id="prev-active"><?= !empty($settings['is_active']) ? '✅ Actif' : '❌ Désactivé' ?></strong></div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- ===== DETAIL MODAL ===== -->
<div id="modal" class="modal">
    <div class="modal-content">
        <h3><i class="fa fa-user-graduate" style="color:#3b82f6;"></i> Détails de la candidature</h3>
        <div class="modal-row"><strong>Nom :</strong><span id="m-name"></span></div>
        <div class="modal-row"><strong>Email :</strong><span id="m-email"></span></div>
        <div class="modal-row"><strong>Téléphone :</strong><span id="m-phone"></span></div>
        <div class="modal-row"><strong>Institut :</strong><span id="m-institut"></span></div>
        <div class="modal-row"><strong>Période :</strong><span id="m-periode"></span></div>
        <div class="modal-row"><strong>Date :</strong><span id="m-date"></span></div>
        <div class="modal-row">
            <strong>Lettre :</strong>
            <span id="m-lettre-wrap"></span>
        </div>
        <button class="close-btn" onclick="closeModal()"><i class="fa fa-times"></i> Fermer</button>
    </div>
</div>

<!-- ===== LETTRE IFRAME MODAL ===== -->
<div id="iframeModal" class="iframe-modal">
    <div class="iframe-modal-inner">
        <div class="iframe-header">
            <span id="iframe-title"><i class="fa fa-file"></i> Lettre de motivation</span>
            <button class="iframe-close" onclick="closeIframe()"><i class="fa fa-times"></i> Fermer</button>
        </div>
        <iframe id="lettreFrame" src="" title="Lettre de motivation"></iframe>
    </div>
</div>

<script>
/* ---- TABS ---- */
function switchTab(name) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    event.currentTarget.classList.add('active');
}

/* ---- HELPERS ---- */
function lettreUrl(data) {
    // Priority: lettre_path stored in DB, else build from original name
    if (data.lettre_path) return data.lettre_path;
    if (data.lettre_original_name) return 'uploads/lettres/' + encodeURIComponent(data.lettre_original_name);
    return null;
}

function isPdf(filename) {
    return filename && filename.toLowerCase().endsWith('.pdf');
}

/* ---- DETAIL MODAL ---- */
function showApp(data) {
    document.getElementById('m-name').textContent    = data.nom + ' ' + data.prenom;
    document.getElementById('m-email').textContent   = data.email;
    document.getElementById('m-phone').textContent   = data.telephone || '-';
    document.getElementById('m-institut').textContent= data.institut;
    document.getElementById('m-periode').textContent = data.periode;
    document.getElementById('m-date').textContent    = data.created_at;

    const wrap = document.getElementById('m-lettre-wrap');
    const url  = lettreUrl(data);
    const name = data.lettre_original_name || null;

    if (url && name) {
        const pdf = isPdf(name);
        wrap.innerHTML = `
            <button class="lettre-view-btn ${pdf ? 'pdf-btn' : ''}"
                    onclick="openLettreDirect('${url.replace(/'/g,"\\'")}','${name.replace(/'/g,"\\'")}')">
                <i class="fa fa-${pdf ? 'file-pdf' : 'file-alt'}"></i>
                ${pdf ? 'Ouvrir le PDF' : 'Voir la lettre'}
            </button>
            &nbsp;
            <a class="lettre-view-btn" style="background:#6b7280;"
               href="${url}" download="${name}">
                <i class="fa fa-download"></i> Télécharger
            </a>`;
    } else {
        wrap.innerHTML = '<span class="lettre-none">Aucune lettre jointe</span>';
    }

    document.getElementById('modal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('modal').style.display = 'none';
}

/* ---- OPEN LETTRE FROM TABLE BADGE ---- */
function openLettre(data) {
    const url  = lettreUrl(data);
    const name = data.lettre_original_name || 'lettre';
    if (url) openLettreDirect(url, name);
}

/* ---- IFRAME VIEWER ---- */
function openLettreDirect(url, name) {
    document.getElementById('iframe-title').innerHTML = '<i class="fa fa-file"></i> ' + name;
    document.getElementById('lettreFrame').src = url;
    document.getElementById('iframeModal').style.display = 'flex';
}

function closeIframe() {
    document.getElementById('iframeModal').style.display = 'none';
    document.getElementById('lettreFrame').src = '';
}

/* Close modals on backdrop click */
window.onclick = function(e) {
    if (e.target.id === 'modal') closeModal();
    if (e.target.id === 'iframeModal') closeIframe();
};

/* ---- SEARCH ---- */
document.getElementById('search').addEventListener('keyup', function(){
    const v = this.value.toLowerCase();
    document.querySelectorAll('#table tr:not(:first-child)').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(v) ? '' : 'none';
    });
});

/* ---- LIVE PREVIEW ---- */
function bind(inputId, previewId, transform) {
    const input = document.getElementById(inputId);
    const prev  = document.getElementById(previewId);
    if (!input || !prev) return;
    input.addEventListener('input', () => {
        prev.textContent = transform ? transform(input.value) : input.value;
    });
}

bind('s_title',         'prev-title');
bind('s_description',   'prev-desc');
bind('s_periode_1_label','prev-p1');
bind('s_periode_2_label','prev-p2');
bind('s_deadline_date', 'prev-deadline', val => {
    if (!val) return 'Aucune date limite';
    const d = new Date(val);
    return d.toLocaleDateString('fr-FR');
});

document.getElementById('s_is_active').addEventListener('change', function(){
    document.getElementById('prev-active').textContent = this.checked ? '✅ Actif' : '❌ Désactivé';
});
</script>

</body>
</html>
<?php $conn->close(); ?>
