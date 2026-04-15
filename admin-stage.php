<?php
require_once __DIR__ . '/stage_shared.php';

$message = '';
$error = '';

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $row = null;
    $stmt = $conn->prepare("SELECT cv_path, lettre_path FROM stage_applications WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->bind_result($cvPath, $lettrePath);
        if ($stmt->fetch()) {
            $row = ['cv_path' => $cvPath, 'lettre_path' => $lettrePath];
        }
        $stmt->close();

        $deleteStmt = $conn->prepare("DELETE FROM stage_applications WHERE id = ?");
        if ($deleteStmt) {
            $deleteStmt->bind_param('i', $id);
            $deleteStmt->execute();
            $deleteStmt->close();
        }

        if ($row) {
            foreach (['cv_path', 'lettre_path'] as $pathKey) {
                if (!empty($row[$pathKey])) {
                    $abs = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $row[$pathKey]);
                    if (is_file($abs)) unlink($abs);
                }
            }
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?deleted=1&tab=candidatures');
    exit();
}

/* ================= SAVE SETTINGS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $duration      = trim($_POST['duration'] ?? '');
    $remuneration  = trim($_POST['remuneration'] ?? '');
    $trialPeriod   = trim($_POST['trial_period'] ?? '');
    $deadlineMode  = trim($_POST['deadline_mode'] ?? 'open');
    $deadlineLabel = trim($_POST['deadline_label'] ?? '');
    $deadlineStart = trim($_POST['deadline_start'] ?? '');
    $deadlineEnd   = trim($_POST['deadline_end'] ?? '');

    if ($duration === '' || $remuneration === '' || $trialPeriod === '') {
        $error = "Veuillez remplir la durée, la rémunération et la période d'essai.";
    } elseif (!in_array($deadlineMode, ['range', 'open', 'expired'], true)) {
        $error = 'Le type de délai choisi est invalide.';
    } else {
        $stmt = $conn->prepare("
            UPDATE stage_settings
            SET duration=?, remuneration=?, trial_period=?, deadline_mode=?, deadline_label=?,
                deadline_start=NULLIF(?,''), deadline_end=NULLIF(?,'')
            WHERE id=1
        ");
        if ($stmt) {
            $stmt->bind_param('sssssss', $duration, $remuneration, $trialPeriod, $deadlineMode, $deadlineLabel, $deadlineStart, $deadlineEnd);
            $stmt->execute();
            $stmt->close();
            header('Location: ' . $_SERVER['PHP_SELF'] . '?saved=1&tab=parametres');
            exit();
        }
        $error = 'Impossible de sauvegarder les paramètres du stage.';
    }
}

/* ================= FLASH MESSAGES ================= */
if (isset($_GET['saved']) && $_GET['saved'] === '1')   $message = 'Les paramètres du stage ont été mis à jour.';
if (isset($_GET['deleted']) && $_GET['deleted'] === '1') $message = 'La candidature a été supprimée.';

/* ================= DATA ================= */
$settings = get_stage_settings($conn);
$applicationsResult = $conn->query("SELECT * FROM stage_applications ORDER BY created_at DESC, id DESC");
$applications = [];
$todayCount = $monthCount = 0;

if ($applicationsResult) {
    while ($row = $applicationsResult->fetch_assoc()) {
        $applications[] = $row;
        if (date('Y-m-d', strtotime($row['created_at'])) === date('Y-m-d')) $todayCount++;
        if (date('Y-m',   strtotime($row['created_at'])) === date('Y-m'))   $monthCount++;
    }
}

$totalApplications = count($applications);
$offerExpired = is_stage_expired($settings);
$deadlineText = get_stage_deadline_text($settings);

$activeTab = $_GET['tab'] ?? 'candidatures';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Stage</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{
  --bg:#f4f6f9;
  --card:#ffffff;
  --text:#111;
  --primary:#3b82f6;
  --muted:#64748b;
  --line:#dce5f1;
}
body.dark{
  --bg:#0f172a;--card:#1e293b;--text:#fff;--muted:#cbd5e1;--line:rgba(255,255,255,0.12);
}
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif;}
body{background:var(--bg);color:var(--text);transition:0.3s;}
a{text-decoration:none;color:inherit;}

.container{display:flex;min-height:100vh;}

.sidebar{
  width:260px;background:linear-gradient(180deg,#1e293b,#0f172a);color:#fff;
  padding:13px;position:sticky;top:0;height:100vh;overflow-y:auto;
}
.profile{text-align:center;margin-bottom:25px;}
.profile img{width:80px;height:80px;border-radius:50%;border:3px solid var(--primary);object-fit:cover;}
.menu-item{
  display:flex;gap:15px;padding:15px;margin:6px 0;color:#cbd5e1;
  border-radius:8px;transition:0.2s;
}
.menu-item:hover,.menu-item.active{background:#334155;transform:translateX(5px);}

.main{flex:1;padding:20px;overflow:auto;}

.topbar{
  display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;
  margin-bottom:15px;background:var(--card);padding:15px;border-radius:10px;
}
.topbar-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;}

.btn{
  padding:8px 12px;border:none;border-radius:6px;cursor:pointer;
  transition:all 0.3s;display:inline-flex;align-items:center;gap:8px;
}
.blue{background:#3b82f6;color:#fff;}
.darkbtn{background:#111;color:#fff;}

/* ---- TAB BAR ---- */
.tab-bar{
  display:flex;gap:6px;margin-bottom:22px;
  border-bottom:2px solid var(--line);padding-bottom:0;
}
.tab-btn{
  padding:11px 22px;border:none;background:none;font-size:14px;
  font-weight:700;color:var(--muted);cursor:pointer;
  border-bottom:3px solid transparent;margin-bottom:-2px;
  border-radius:0;transition:all .2s;display:flex;align-items:center;gap:7px;
}
.tab-btn.active{color:#3b82f6;border-bottom-color:#3b82f6;}
.tab-btn:hover:not(.active){color:var(--text);}
.tab-panel{display:none;}
.tab-panel.active{display:block;}

/* ---- STATS ---- */
.stats-box{
  display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
  gap:15px;margin-bottom:18px;
}
.stat-card{background:var(--card);border-radius:12px;padding:18px;box-shadow:0 2px 10px rgba(0,0,0,0.05);}
.stat-card h3{font-size:14px;color:var(--muted);margin-bottom:10px;}
.stat-card p{font-size:28px;font-weight:bold;}
.status-pill{
  display:inline-flex;align-items:center;gap:6px;padding:6px 10px;
  border-radius:999px;background:rgba(59,130,246,0.12);color:#1d4ed8;
  font-weight:700;font-size:12px;
}
.status-pill.expired{background:rgba(239,68,68,0.12);color:#b91c1c;}
.helper{color:var(--muted);font-size:13px;line-height:1.5;}

/* ---- NOTICE ---- */
.notice{border-radius:10px;padding:12px 14px;margin-bottom:16px;font-weight:600;}
.notice.success{background:#e8f7ee;color:#166534;border:1px solid #86efac;}
.notice.error{background:#feeaea;color:#991b1b;border:1px solid #fca5a5;}

/* ---- TABLE ---- */
.table-box{
  background:var(--card);border-radius:12px;
  box-shadow:0 2px 10px rgba(0,0,0,0.05);padding:15px;overflow-x:auto;
}
table{width:100%;border-collapse:collapse;}
th{background:var(--primary);color:#fff;padding:12px;text-align:left;}
td{padding:12px;border-bottom:1px solid var(--line);vertical-align:top;}
tr:hover td{background:rgba(59,130,246,0.04);}
.file-link{display:inline-flex;align-items:center;gap:6px;color:#2563eb;font-weight:600;}
.action-buttons{display:flex;gap:8px;flex-wrap:wrap;}
.action-btn{
  display:inline-flex;align-items:center;gap:6px;padding:6px 12px;
  border-radius:6px;font-size:13px;font-weight:500;cursor:pointer;border:none;
}
.view-btn{background:#10b981;color:#fff;}
.delete-btn{background:#ef4444;color:#fff;}
.empty-row{text-align:center;color:var(--muted);padding:30px;}

/* ---- SETTINGS LAYOUT ---- */
.settings-grid{
  display:grid;grid-template-columns:repeat(2,1fr);gap:18px;
}
.settings-card{
  background:var(--card);border-radius:16px;padding:22px;
  box-shadow:0 2px 10px rgba(0,0,0,0.05);
}
.settings-card.full{grid-column:1/-1;}
.settings-card h4{
  font-size:15px;font-weight:700;color:var(--text);
  margin-bottom:16px;padding-bottom:10px;border-bottom:2px solid var(--line);
  display:flex;align-items:center;gap:8px;
}
.settings-card h4 i{color:#3b82f6;}
.field{display:flex;flex-direction:column;gap:6px;margin-bottom:14px;}
.field:last-child{margin-bottom:0;}
.field label{font-weight:700;font-size:13px;}
.field input[type="text"],
.field input[type="date"],
.field select{
  padding:10px 12px;border-radius:8px;border:1px solid var(--line);
  background:transparent;color:var(--text);font:inherit;font-size:14px;
}
.field small{color:var(--muted);font-size:12px;}

.save-btn{
  display:inline-flex;align-items:center;gap:8px;padding:12px 28px;
  background:linear-gradient(135deg,#3b82f6,#2563eb);color:#fff;
  border:none;border-radius:10px;font-size:15px;font-weight:700;
  cursor:pointer;margin-top:6px;
}
.save-btn:hover{background:linear-gradient(135deg,#2563eb,#1d4ed8);}

/* PREVIEW */
.preview-box{
  background:linear-gradient(135deg,#eff6ff,#dbeafe);
  border:1px solid #bfdbfe;border-radius:14px;padding:20px;margin-top:24px;
}
.preview-box h4{font-size:14px;color:#1e40af;margin-bottom:14px;display:flex;align-items:center;gap:8px;}
.preview-inner{background:#fff;border-radius:12px;padding:16px;border:1px solid #e5e7eb;}
.pi-item{
  padding:10px;border-radius:10px;background:#f7faff;
  border:1px solid #e5e7eb;margin-bottom:10px;font-size:13px;
}
.pi-item span{display:block;color:#6b7280;font-size:12px;margin-bottom:3px;}
.pi-item strong{color:#111827;}

/* ---- MODAL ---- */
.modal{
  display:none;position:fixed;z-index:1000;inset:0;
  background:rgba(0,0,0,0.6);backdrop-filter:blur(5px);
}
.modal.active{display:flex;justify-content:center;align-items:center;}
.modal-content{
  background:var(--card);border-radius:15px;max-width:700px;width:92%;
  max-height:84vh;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.3);
}
.modal-header{
  background:linear-gradient(135deg,#3b82f6,#2563eb);color:#fff;
  padding:20px 25px;display:flex;justify-content:space-between;align-items:center;
}
.modal-header h2{font-size:1.3rem;display:flex;align-items:center;gap:10px;}
.close-modal{
  background:rgba(255,255,255,0.2);border:none;color:#fff;font-size:24px;
  cursor:pointer;width:35px;height:35px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
}
.modal-body{padding:25px;max-height:64vh;overflow-y:auto;}
.info-group{margin-bottom:20px;padding-bottom:15px;border-bottom:1px solid var(--line);}
.info-group:last-child{border-bottom:none;}
.info-label{font-weight:700;color:#3b82f6;margin-bottom:8px;display:flex;align-items:center;gap:8px;}

footer{
  text-align:center;padding:15px;margin-top:20px;
  background:var(--card);border-radius:10px;
}

@media(max-width:900px){.settings-grid{grid-template-columns:1fr;}.settings-card.full{grid-column:auto;}}
@media(max-width:768px){.container{flex-direction:column;}.sidebar{width:100%;height:auto;position:static;}}
</style>
</head>
<body>
<div class="container">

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
    <a href="admin-stage.php"       class="menu-item active"><i class="fa fa-user-graduate"></i> Stage Professionnel</a>
    <a href="admin-stage1.php"      class="menu-item"><i class="fa fa-book-open"></i> Stage Académique</a>
    <a href="admin-certificate.html" class="menu-item"><i class="fa fa-certificate"></i> <span data-key="cert">Certificat</span></a>
  </aside>

  <!-- MAIN -->
  <div class="main">

    <div class="topbar">
      <div>
        <h2>Administration — <span style="color:red;">Stage Professionnel</span></h2>
        <div class="helper">Consultez toutes les candidatures et mettez à jour les paramètres de l'offre.</div>
      </div>
      <div class="topbar-actions">
        <button class="btn" onclick="toggleLang()">FR/EN</button>
        <button class="btn darkbtn" onclick="toggleDark()">🌙</button>
        <input type="text" id="search"
               data-i18n-placeholder="searchPlaceholder"
               placeholder="Recherche..."
               style="padding:8px 12px;border-radius:6px;border:1px solid var(--line);background:transparent;color:var(--text);">
      </div>
    </div>

    <?php if ($message !== ''): ?>
      <div class="notice success"><i class="fa fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="notice error"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- STATS (always visible) -->
    <div class="stats-box">
      <div class="stat-card"><h3>Total candidatures</h3><p><?= $totalApplications ?></p></div>
      <div class="stat-card"><h3>Aujourd'hui</h3><p><?= $todayCount ?></p></div>
      <div class="stat-card"><h3>Ce mois</h3><p><?= $monthCount ?></p></div>
      <div class="stat-card">
        <h3>État de l'offre</h3>
        <p style="font-size:18px;">
          <span class="status-pill <?= $offerExpired ? 'expired' : '' ?>">
            <i class="fa <?= $offerExpired ? 'fa-circle-xmark' : 'fa-circle-check' ?>"></i>
            <?= $offerExpired ? 'Expirée' : 'Active' ?>
          </span>
        </p>
        <div class="helper" style="margin-top:10px;">Délai : <?= htmlspecialchars($deadlineText) ?></div>
      </div>
    </div>

    <!-- TAB BAR -->
    <div class="tab-bar">
      <button class="tab-btn <?= $activeTab === 'candidatures' ? 'active' : '' ?>"
              onclick="switchTab('candidatures', this)">
        <i class="fa fa-list"></i> Candidatures
      </button>
      <button class="tab-btn <?= $activeTab === 'parametres' ? 'active' : '' ?>"
              onclick="switchTab('parametres', this)">
        <i class="fa fa-cog"></i> Paramètres du panneau
      </button>
    </div>

    <!-- ===== TAB 1 : CANDIDATURES ===== -->
    <div id="tab-candidatures" class="tab-panel <?= $activeTab === 'candidatures' ? 'active' : '' ?>">
      <div class="table-box">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Nom complet</th>
              <th>CV</th>
              <th>Lettre</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($applications)): ?>
              <?php foreach ($applications as $app): ?>
              <tr>
                <td><?= (int)$app['id'] ?></td>
                <td><?= htmlspecialchars($app['nom'] . ' ' . $app['prenom']) ?></td>
                <td>
                  <a class="file-link" href="<?= htmlspecialchars($app['cv_path']) ?>" target="_blank">
                    <i class="fa fa-file-arrow-down"></i> <?= htmlspecialchars($app['cv_original_name']) ?>
                  </a>
                </td>
                <td>
                  <a class="file-link" href="<?= htmlspecialchars($app['lettre_path']) ?>" target="_blank">
                    <i class="fa fa-file-arrow-down"></i> <?= htmlspecialchars($app['lettre_original_name']) ?>
                  </a>
                </td>
                <td>
                  <div class="action-buttons">
                    <button class="action-btn view-btn"
                      onclick='showApplication(<?= json_encode($app, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                      <i class="fa fa-eye"></i> Voir
                    </button>
                    <a class="action-btn delete-btn"
                       href="?delete=<?= (int)$app['id'] ?>&tab=candidatures"
                       onclick="return confirm('Supprimer cette candidature ?')">
                      <i class="fa fa-trash"></i> Supprimer
                    </a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="5" class="empty-row">Aucune candidature pour le moment.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ===== TAB 2 : PARAMÈTRES ===== -->
    <div id="tab-parametres" class="tab-panel <?= $activeTab === 'parametres' ? 'active' : '' ?>">

      <form method="POST" action="?tab=parametres">
        <input type="hidden" name="save_settings" value="1">

        <div class="settings-grid">

          <!-- DURÉE & RÉMUNÉRATION -->
          <div class="settings-card">
            <h4><i class="fa fa-briefcase"></i> Conditions du stage</h4>
            <div class="field">
              <label for="duration">Durée</label>
              <input type="text" id="duration" name="duration"
                     value="<?= htmlspecialchars($settings['duration']) ?>"
                     placeholder="Ex: 3 mois" required>
            </div>
            <div class="field">
              <label for="remuneration">Rémunération</label>
              <select id="remuneration" name="remuneration" required>
                <option value="Stage payant"     <?= $settings['remuneration'] === 'Stage payant'     ? 'selected' : '' ?>>Stage payant</option>
                <option value="Stage non payant" <?= $settings['remuneration'] === 'Stage non payant' ? 'selected' : '' ?>>Stage non payant</option>
              </select>
            </div>
            <div class="field">
              <label for="trial_period">Période d'essai</label>
              <input type="text" id="trial_period" name="trial_period"
                     value="<?= htmlspecialchars($settings['trial_period']) ?>"
                     placeholder="Ex: 2 semaines" required>
            </div>
          </div>

          <!-- DÉLAI -->
          <div class="settings-card">
            <h4><i class="fa fa-calendar-alt"></i> Délai de candidature</h4>
            <div class="field">
              <label for="deadline_mode">Mode de délai</label>
              <select id="deadline_mode" name="deadline_mode" required onchange="toggleDeadlineFields(this.value)">
                <option value="range"   <?= $settings['deadline_mode'] === 'range'   ? 'selected' : '' ?>>Intervalle de dates</option>
                <option value="open"    <?= $settings['deadline_mode'] === 'open'    ? 'selected' : '' ?>>Texte libre / ouvert</option>
                <option value="expired" <?= $settings['deadline_mode'] === 'expired' ? 'selected' : '' ?>>Expiré</option>
              </select>
            </div>
            <div class="field">
              <label for="deadline_label">Texte du délai</label>
              <input type="text" id="deadline_label" name="deadline_label"
                     value="<?= htmlspecialchars($settings['deadline_label']) ?>"
                     placeholder="Ex: Du 4 avril au 4 mai">
              <small>Affiché publiquement sur la page stage.</small>
            </div>
            <div id="date-range-fields">
              <div class="field">
                <label for="deadline_start">Date de début</label>
                <input type="date" id="deadline_start" name="deadline_start"
                       value="<?= htmlspecialchars((string)($settings['deadline_start'] ?? '')) ?>">
              </div>
              <div class="field">
                <label for="deadline_end">Date de fin</label>
                <input type="date" id="deadline_end" name="deadline_end"
                       value="<?= htmlspecialchars((string)($settings['deadline_end'] ?? '')) ?>">
              </div>
            </div>
            <div class="helper" style="margin-top:6px;">
              Choisissez "Expiré" pour fermer automatiquement les candidatures.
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
        <div class="preview-inner">
          <div class="pi-item"><span>Durée</span><strong id="prev-duration"><?= htmlspecialchars($settings['duration']) ?></strong></div>
          <div class="pi-item"><span>Rémunération</span><strong id="prev-remuneration"><?= htmlspecialchars($settings['remuneration']) ?></strong></div>
          <div class="pi-item"><span>Période d'essai</span><strong id="prev-trial"><?= htmlspecialchars($settings['trial_period']) ?></strong></div>
          <div class="pi-item"><span>Délai</span><strong id="prev-deadline"><?= htmlspecialchars($deadlineText) ?></strong></div>
          <div class="pi-item"><span>Mode</span><strong id="prev-mode"><?= htmlspecialchars($settings['deadline_mode']) ?></strong></div>
        </div>
      </div>

    </div><!-- end tab-parametres -->

    <footer>© 2026 Admin Dashboard — Easy Consulting</footer>
  </div>
</div>

<!-- MODAL -->
<div id="applicationModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2><i class="fa fa-file-lines"></i> Détails de la candidature</h2>
      <button class="close-modal" onclick="closeModal()">&times;</button>
    </div>
    <div class="modal-body">
      <div class="info-group"><div class="info-label"><i class="fa fa-user"></i> Nom complet</div><div id="modal-name"></div></div>
      <div class="info-group"><div class="info-label"><i class="fa fa-envelope"></i> Email</div><div id="modal-email"></div></div>
      <div class="info-group"><div class="info-label"><i class="fa fa-phone"></i> Téléphone</div><div id="modal-phone"></div></div>
      <div class="info-group"><div class="info-label"><i class="fa fa-calendar"></i> Date</div><div id="modal-date"></div></div>
      <div class="info-group"><div class="info-label"><i class="fa fa-file"></i> CV</div><div id="modal-cv"></div></div>
      <div class="info-group"><div class="info-label"><i class="fa fa-file-signature"></i> Lettre</div><div id="modal-letter"></div></div>
    </div>
  </div>
</div>

<script>
/* ---- DARK MODE ---- */
function toggleDark() {
  document.body.classList.toggle('dark');
  localStorage.setItem('darkMode', document.body.classList.contains('dark') ? '1' : '0');
}
if (localStorage.getItem('darkMode') === '1') document.body.classList.add('dark');

/* ---- TABS ---- */
function switchTab(name, btn) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  btn.classList.add('active');
}

/* ---- DEADLINE FIELDS TOGGLE ---- */
function toggleDeadlineFields(mode) {
  const rangeFields = document.getElementById('date-range-fields');
  rangeFields.style.display = (mode === 'range') ? 'block' : 'none';
}
toggleDeadlineFields(document.getElementById('deadline_mode').value);

/* ---- MODAL ---- */
function showApplication(data) {
  document.getElementById('modal-name').textContent   = (data.nom || '') + ' ' + (data.prenom || '');
  document.getElementById('modal-email').textContent  = data.email || '';
  document.getElementById('modal-phone').textContent  = data.telephone || '';
  document.getElementById('modal-date').textContent   = data.created_at || '';
  document.getElementById('modal-cv').innerHTML       = '<a class="file-link" target="_blank" href="' + (data.cv_path || '#') + '"><i class="fa fa-file-arrow-down"></i> ' + (data.cv_original_name || 'CV') + '</a>';
  document.getElementById('modal-letter').innerHTML   = '<a class="file-link" target="_blank" href="' + (data.lettre_path || '#') + '"><i class="fa fa-file-arrow-down"></i> ' + (data.lettre_original_name || 'Lettre') + '</a>';
  document.getElementById('applicationModal').classList.add('active');
}
function closeModal() {
  document.getElementById('applicationModal').classList.remove('active');
}
window.onclick = e => { if (e.target.id === 'applicationModal') closeModal(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

/* ---- SEARCH ---- */
document.getElementById('search').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('table tbody tr').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});

/* ---- LANG ---- */
const translations = {
  en: { searchPlaceholder: 'Search...' },
  fr: { searchPlaceholder: 'Recherche...' }
};
function applyTranslations(lang) {
  document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
    const key = el.getAttribute('data-i18n-placeholder');
    if (translations[lang]?.[key]) el.placeholder = translations[lang][key];
  });
}
function toggleLang() {
  const cur = localStorage.getItem('lang') || 'fr';
  const next = cur === 'fr' ? 'en' : 'fr';
  localStorage.setItem('lang', next);
  applyTranslations(next);
}
applyTranslations(localStorage.getItem('lang') || 'fr');

/* ---- LIVE PREVIEW ---- */
function bindPreview(inputId, previewId, transform) {
  const el = document.getElementById(inputId);
  const pr = document.getElementById(previewId);
  if (!el || !pr) return;
  el.addEventListener('input', () => { pr.textContent = transform ? transform(el.value) : el.value; });
  el.addEventListener('change', () => { pr.textContent = transform ? transform(el.value) : el.value; });
}
bindPreview('duration',       'prev-duration');
bindPreview('remuneration',   'prev-remuneration');
bindPreview('trial_period',   'prev-trial');
bindPreview('deadline_label', 'prev-deadline');
bindPreview('deadline_mode',  'prev-mode');
</script>
</body>
</html>
<?php $conn->close(); ?>
