<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "easy";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);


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

// ── Handle all POST actions ───────────────────────────────────────────────────
$flash = '';

// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'save_settings') {
        $fields = ['hero_title','hero_subtitle','hero_badge','hero_image_url','alert_text','order_intro','phone1','phone2','email','address','footer_text'];
        $vals   = array_map(fn($f) => trim($_POST[$f] ?? ''), $fields);
        $sql    = "UPDATE ec_settings SET " . implode(', ', array_map(fn($f) => "$f=?", $fields)) . " WHERE id=1";
        $st = $conn->prepare($sql);
        $types = str_repeat('s', count($fields));
        $st->bind_param($types, ...$vals);
        $st->execute(); $st->close();
        $flash = 'success|Paramètres sauvegardés avec succès.';
    }

    if ($action === 'add_service') {
        $icon  = trim($_POST['sv_icon']  ?? 'fas fa-cogs');
        $title = trim($_POST['sv_title'] ?? '');
        $items = trim($_POST['sv_items'] ?? '');
        $sort  = intval($_POST['sv_sort'] ?? 0);
        if ($title) {
            $st = $conn->prepare("INSERT INTO ec_services (icon,title,items,sort_order) VALUES (?,?,?,?)");
            $st->bind_param("sssi",$icon,$title,$items,$sort);
            $st->execute(); $st->close();
            $flash = 'success|Service ajouté.';
        } else { $flash = 'error|Le titre est requis.'; }
    }

    if ($action === 'edit_service') {
        $id    = intval($_POST['sv_id']);
        $icon  = trim($_POST['sv_icon']  ?? '');
        $title = trim($_POST['sv_title'] ?? '');
        $items = trim($_POST['sv_items'] ?? '');
        $sort  = intval($_POST['sv_sort'] ?? 0);
        $st = $conn->prepare("UPDATE ec_services SET icon=?,title=?,items=?,sort_order=? WHERE id=?");
        $st->bind_param("sssii",$icon,$title,$items,$sort,$id);
        $st->execute(); $st->close();
        $flash = 'success|Service mis à jour.';
    }

    if ($action === 'delete_service') {
        $id = intval($_POST['sv_id']);
        $conn->query("DELETE FROM ec_services WHERE id=$id");
        $flash = 'success|Service supprimé.';
    }

    if ($action === 'delete_message') {
        $id = intval($_POST['msg_id']);
        $conn->query("DELETE FROM contact_messages WHERE id=$id");
        $flash = 'success|Message supprimé.';
    }
}

// ── Fetch data ────────────────────────────────────────────────────────────────
$settings  = $conn->query("SELECT * FROM ec_settings WHERE id=1 LIMIT 1")->fetch_assoc();
$services  = $conn->query("SELECT * FROM ec_services ORDER BY sort_order ASC");
$svList    = [];
while ($r = $services->fetch_assoc()) $svList[] = $r;

$messages  = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
$msgList   = [];
while ($r = $messages->fetch_assoc()) $msgList[] = $r;
$msgCount  = count($msgList);

$activeTab = $_GET['tab'] ?? 'hero';

[$flashType, $flashMsg] = $flash ? explode('|', $flash, 2) : ['',''];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — Easy Consulting</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
  --bg: #0b0f1a;
  --surface: #111827;
  --surface2: #1a2236;
  --border: #1e2d45;
  --accent: #f59e0b;
  --accent2: #3b82f6;
  --danger: #ef4444;
  --success: #10b981;
  --text: #e2e8f0;
  --muted: #64748b;
  --purple: #8b5cf6;
}

* { margin:0; padding:0; box-sizing:border-box; }

body {
  font-family: 'Sora', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
}

/* ─── LAYOUT ─── */
.shell { display:flex; min-height:100vh; }

/* ─── SIDEBAR ─── */
.sidebar {
  width: 270px;
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  padding: 0;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
}

.sidebar-brand {
  padding: 28px 22px 20px;
  border-bottom: 1px solid var(--border);
}

.sidebar-brand .logo {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 4px;
}

.sidebar-brand .logo-icon {
  width: 38px; height: 38px;
  background: linear-gradient(135deg, var(--accent), #d97706);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; color: #000;
  font-weight: 800;
}

.sidebar-brand h2 { font-size: 15px; font-weight: 700; color: #fff; }
.sidebar-brand p  { font-size: 11px; color: var(--muted); margin-top: 2px; }

.sidebar-section { padding: 18px 14px 8px; }
.sidebar-section-label {
  font-size: 10px; font-weight: 700; color: var(--muted);
  text-transform: uppercase; letter-spacing: 1.5px;
  padding: 0 8px; margin-bottom: 6px;
}

.nav-item {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 14px;
  border-radius: 10px;
  cursor: pointer;
  color: var(--muted);
  font-size: 14px; font-weight: 500;
  transition: all .2s;
  margin-bottom: 3px;
  text-decoration: none;
  border: none; background: none; width: 100%; text-align: left;
}
.nav-item i { width: 18px; text-align: center; font-size: 14px; }
.nav-item:hover { background: var(--surface2); color: var(--text); }
.nav-item.active { background: linear-gradient(90deg,rgba(245,158,11,.15),transparent); color: var(--accent); border-left: 3px solid var(--accent); }
.nav-item .badge-count {
  margin-left: auto;
  background: var(--danger);
  color: #fff;
  font-size: 10px; font-weight: 700;
  padding: 2px 7px; border-radius: 20px;
}

.sidebar-footer {
  margin-top: auto;
  padding: 16px 22px;
  border-top: 1px solid var(--border);
  font-size: 12px; color: var(--muted);
}

/* ─── MAIN ─── */
.main {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.topbar {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 18px 30px;
  display: flex; align-items: center; justify-content: space-between;
}
.topbar-left h1 { font-size: 20px; font-weight: 700; }
.topbar-left p  { font-size: 12px; color: var(--muted); margin-top: 2px; }

.topbar-actions { display: flex; gap: 10px; align-items: center; }
.topbar-btn {
  padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600;
  border: 1px solid var(--border); background: var(--surface2); color: var(--text);
  cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
}
.topbar-btn:hover { border-color: var(--accent); color: var(--accent); }

/* ─── CONTENT ─── */
.content { flex: 1; padding: 30px; overflow-y: auto; }

/* ─── FLASH ─── */
.flash {
  padding: 13px 18px; border-radius: 10px; margin-bottom: 22px;
  font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px;
}
.flash.success { background: rgba(16,185,129,.12); border: 1px solid rgba(16,185,129,.3); color: var(--success); }
.flash.error   { background: rgba(239,68,68,.12);  border: 1px solid rgba(239,68,68,.3);  color: var(--danger); }

/* ─── STAT CARDS ─── */
.stats { display: grid; grid-template-columns: repeat(auto-fit,minmax(180px,1fr)); gap: 16px; margin-bottom: 28px; }
.stat-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 20px;
}
.stat-card .label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; margin-bottom: 8px; }
.stat-card .value { font-size: 30px; font-weight: 800; }
.stat-card .sub   { font-size: 11px; color: var(--muted); margin-top: 4px; }
.stat-card.accent .value  { color: var(--accent); }
.stat-card.blue   .value  { color: var(--accent2); }
.stat-card.purple .value  { color: var(--purple); }
.stat-card.green  .value  { color: var(--success); }

/* ─── SECTION CARD ─── */
.section-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
  margin-bottom: 24px;
}
.section-card-header {
  padding: 18px 22px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
}
.section-card-header h3 { font-size: 15px; font-weight: 700; display:flex; align-items:center; gap:8px; }
.section-card-header h3 i { color: var(--accent); }
.section-card-body { padding: 22px; }

/* ─── FORM ELEMENTS ─── */
.form-grid { display: grid; grid-template-columns: repeat(2,1fr); gap: 16px; }
.form-grid.cols-3 { grid-template-columns: repeat(3,1fr); }
.full { grid-column: 1/-1; }

.field { display: flex; flex-direction: column; gap: 6px; }
.field label { font-size: 12px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .7px; }
.field input, .field textarea, .field select {
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: 9px;
  color: var(--text);
  padding: 10px 13px;
  font-family: inherit;
  font-size: 14px;
  transition: border .2s;
  width: 100%;
}
.field input:focus, .field textarea:focus, .field select:focus {
  outline: none; border-color: var(--accent);
}
.field textarea { resize: vertical; min-height: 90px; }
.field small { font-size: 11px; color: var(--muted); }

/* ─── BUTTONS ─── */
.btn-primary {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 10px 20px; border-radius: 9px;
  background: linear-gradient(135deg, var(--accent), #d97706);
  color: #000; font-weight: 700; font-size: 13px;
  border: none; cursor: pointer;
  transition: opacity .2s;
}
.btn-primary:hover { opacity: .88; }

.btn-blue {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 9px 18px; border-radius: 9px;
  background: var(--accent2); color: #fff;
  font-weight: 600; font-size: 13px; border: none; cursor: pointer;
}
.btn-danger {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 13px; border-radius: 8px;
  background: rgba(239,68,68,.15); color: var(--danger);
  border: 1px solid rgba(239,68,68,.3); font-size: 12px;
  font-weight: 600; cursor: pointer;
}
.btn-edit {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 13px; border-radius: 8px;
  background: rgba(59,130,246,.15); color: var(--accent2);
  border: 1px solid rgba(59,130,246,.3); font-size: 12px;
  font-weight: 600; cursor: pointer;
}
.btn-danger:hover { background: rgba(239,68,68,.25); }
.btn-edit:hover   { background: rgba(59,130,246,.25); }

/* ─── SERVICE TABLE ─── */
.sv-table { width: 100%; border-collapse: collapse; }
.sv-table th {
  background: var(--surface2); color: var(--muted);
  font-size: 11px; text-transform: uppercase; letter-spacing: .7px;
  padding: 11px 14px; text-align: left; border-bottom: 1px solid var(--border);
}
.sv-table td { padding: 14px; border-bottom: 1px solid var(--border); font-size: 13px; vertical-align: middle; }
.sv-table tr:last-child td { border-bottom: none; }
.sv-table tr:hover td { background: rgba(255,255,255,.02); }
.sv-table .icon-cell { font-size: 20px; width: 44px; text-align: center; }
.sv-table .items-preview { color: var(--muted); font-size: 12px; max-width: 320px; }
.sv-table .action-cell { display: flex; gap: 8px; }

/* ─── MESSAGES ─── */
.msg-card {
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 18px 20px;
  margin-bottom: 14px;
  display: flex; gap: 16px; align-items: flex-start;
}
.msg-avatar {
  width: 42px; height: 42px; border-radius: 12px;
  background: linear-gradient(135deg, var(--accent2), var(--purple));
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; font-weight: 700; color: #fff;
  flex-shrink: 0;
}
.msg-body { flex: 1; }
.msg-meta { font-size: 11px; color: var(--muted); margin-bottom: 4px; }
.msg-phone { font-family: 'JetBrains Mono', monospace; font-size: 12px; color: var(--accent); }
.msg-text  { font-size: 13px; margin-top: 8px; line-height: 1.6; }
.msg-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }

/* ─── MODAL ─── */
.modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.7); z-index: 999;
  justify-content: center; align-items: center;
}
.modal-overlay.open { display: flex; }
.modal-box {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 28px;
  width: 90%; max-width: 560px;
  box-shadow: 0 30px 80px rgba(0,0,0,.5);
  max-height: 90vh; overflow-y: auto;
}
.modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
.modal-header h3 { font-size: 16px; font-weight: 700; }
.modal-close { background: var(--surface2); border: 1px solid var(--border); color: var(--muted); width: 32px; height: 32px; border-radius: 8px; cursor: pointer; font-size: 15px; display:flex; align-items:center; justify-content:center; }

/* ─── ICON PICKER ─── */
.icon-options { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
.icon-opt {
  padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border);
  background: var(--surface2); cursor: pointer; font-size: 18px;
  transition: all .15s;
}
.icon-opt:hover, .icon-opt.selected { border-color: var(--accent); background: rgba(245,158,11,.1); }

/* ─── TAB PANEL ─── */
.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* ─── HERO PREVIEW ─── */
.hero-preview {
  border-radius: 12px; overflow: hidden; position: relative;
  height: 140px; margin-bottom: 16px;
  background: url('https://images.unsplash.com/photo-1556740749-887f6717d7e4') center/cover;
}
.hero-preview-overlay {
  position: absolute; inset: 0;
  background: rgba(0,0,0,.6);
  display: flex; flex-direction: column; justify-content: center; padding: 20px;
  gap: 4px;
}
.hero-preview h2 { font-size: 18px; font-weight: 800; color: #fff; }
.hero-preview p  { font-size: 12px; color: rgba(255,255,255,.8); }
.hero-preview .badge-p {
  display: inline-block; padding: 4px 10px;
  background: rgba(255,255,255,.2); border-radius: 20px;
  font-size: 10px; border: 1px solid rgba(255,255,255,.2); color: #fff;
  width: fit-content; margin-top: 4px;
}

@media(max-width:900px) {
  .sidebar { width: 220px; }
  .form-grid { grid-template-columns: 1fr; }
  .form-grid.cols-3 { grid-template-columns: 1fr; }
}
@media(max-width:680px) {
  .shell { flex-direction: column; }
  .sidebar { width: 100%; height: auto; position: static; }
  .content { padding: 16px; }
}
</style>
</head>
<body>
<div class="shell">

<!-- ═══ SIDEBAR ════════════════════════════════════════════════════════════ -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="logo">
      <div class="logo-icon">EC</div>
      <div>
        <h2>Easy Consulting</h2>
        <p>Panneau d'administration</p>
      </div>
    </div>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Contenu</div>
    <button class="nav-item <?= $activeTab==='hero' ?'active':'' ?>" onclick="goTab('hero')"><i class="fas fa-image"></i> Hero & Bannière</button>
    <button class="nav-item <?= $activeTab==='alert'?'active':'' ?>" onclick="goTab('alert')"><i class="fas fa-exclamation-triangle"></i> Alerte</button>
    <button class="nav-item <?= $activeTab==='services'?'active':'' ?>" onclick="goTab('services')"><i class="fas fa-th-large"></i> Services</button>
    <button class="nav-item <?= $activeTab==='contact'?'active':'' ?>" onclick="goTab('contact')"><i class="fas fa-address-card"></i> Contact & Pied</button>
    
  </div>


</aside>

<!-- ═══ MAIN ════════════════════════════════════════════════════════════════ -->
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div class="topbar-left">
      <h1 id="topbar-title">Administration</h1>
      <p id="topbar-sub">Gérez le contenu de votre site Easy Consulting</p>
    </div>
   
  </div>

  <div class="content">

    <!-- Flash -->
    <?php if ($flashMsg): ?>
    <div class="flash <?= $flashType ?>">
      <i class="fas fa-<?= $flashType==='success'?'check-circle':'exclamation-circle' ?>"></i>
      <?= htmlspecialchars($flashMsg) ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats">
      <div class="stat-card accent"><div class="label">Services</div><div class="value"><?= count($svList) ?></div><div class="sub">Catégories actives</div></div>

    </div>

    <!-- ══ TAB: HERO ══════════════════════════════════════════════════════ -->
    <div class="tab-panel <?= $activeTab==='hero'?'active':'' ?>" id="tab-hero">

      <div class="section-card">
        <div class="section-card-header">
          <h3><i class="fas fa-image"></i> Hero & Bannière</h3>
        </div>
        <div class="section-card-body">

          <!-- Live preview -->
          <div class="hero-preview" id="prev-hero-wrap" style="background-image:url('<?= htmlspecialchars($settings['hero_image_url']??'https://images.unsplash.com/photo-1556740749-887f6717d7e4') ?>')">
            <div class="hero-preview-overlay">
              <h2 id="prev-title"><?= htmlspecialchars($settings['hero_title']) ?></h2>
              <p id="prev-sub"><?= htmlspecialchars($settings['hero_subtitle']) ?></p>
              <div class="badge-p" id="prev-badge"><?= htmlspecialchars($settings['hero_badge']) ?></div>
            </div>
          </div>

          <form method="POST">
            <input type="hidden" name="action" value="save_settings">
            <div class="form-grid">
              <div class="field">
                <label>Titre principal</label>
                <input type="text" name="hero_title" value="<?= htmlspecialchars($settings['hero_title']) ?>"
                       oninput="document.getElementById('prev-title').textContent=this.value">
              </div>
              <div class="field">
                <label>Sous-titre</label>
                <input type="text" name="hero_subtitle" value="<?= htmlspecialchars($settings['hero_subtitle']) ?>"
                       oninput="document.getElementById('prev-sub').textContent=this.value">
              </div>
              <div class="field full">
                <label>Badge (texte de la pastille)</label>
                <input type="text" name="hero_badge" value="<?= htmlspecialchars($settings['hero_badge']) ?>"
                       oninput="document.getElementById('prev-badge').textContent=this.value">
              </div>
              <div class="field full">
                <label>URL image de fond</label>
                <input type="text" name="hero_image_url" id="heroImgUrl"
                       value="<?= htmlspecialchars($settings['hero_image_url'] ?? '') ?>"
                       placeholder="https://... (laisser vide pour défaut)">
                <small>URL d'une image depuis Unsplash ou votre hébergeur.</small>
              </div>

              <!-- Hidden fields for other settings so they're not wiped on hero-save -->
              <input type="hidden" name="alert_text"   value="<?= htmlspecialchars($settings['alert_text']  ??'') ?>">
              <input type="hidden" name="order_intro"  value="<?= htmlspecialchars($settings['order_intro'] ??'') ?>">
              <input type="hidden" name="phone1"       value="<?= htmlspecialchars($settings['phone1']      ??'') ?>">
              <input type="hidden" name="phone2"       value="<?= htmlspecialchars($settings['phone2']      ??'') ?>">
              <input type="hidden" name="email"        value="<?= htmlspecialchars($settings['email']       ??'') ?>">
              <input type="hidden" name="address"      value="<?= htmlspecialchars($settings['address']     ??'') ?>">
              <input type="hidden" name="footer_text"  value="<?= htmlspecialchars($settings['footer_text'] ??'') ?>">
            </div>
            <button type="submit" class="btn-primary" style="margin-top:20px;"><i class="fas fa-save"></i> Enregistrer le hero</button>
          </form>
        </div>
      </div>
    </div>

    <!-- ══ TAB: ALERT ═════════════════════════════════════════════════════ -->
    <div class="tab-panel <?= $activeTab==='alert'?'active':'' ?>" id="tab-alert">
      <div class="section-card">
        <div class="section-card-header"><h3><i class="fas fa-exclamation-triangle"></i> Bandeau d'alerte</h3></div>
        <div class="section-card-body">
          <!-- Preview -->
          <div style="background:#fff3cd;border-left:5px solid #ffc107;padding:14px;border-radius:10px;margin-bottom:20px;color:#7c5a00;font-size:13px;" id="prev-alert">
            <?= nl2br(htmlspecialchars($settings['alert_text'] ?? '')) ?>
          </div>
          <form method="POST">
            <input type="hidden" name="action" value="save_settings">
            <div class="field">
              <label>Texte de l'alerte</label>
              <textarea name="alert_text" oninput="document.getElementById('prev-alert').innerHTML=this.value.replace(/\n/g,'<br>')"><?= htmlspecialchars($settings['alert_text'] ?? '') ?></textarea>
            </div>
            <div class="field" style="margin-top:16px;">
              <label>Introduction des services (texte intro grande carte)</label>
              <textarea name="order_intro"><?= htmlspecialchars($settings['order_intro'] ?? '') ?></textarea>
            </div>
            <!-- Hidden -->
            <input type="hidden" name="hero_title"    value="<?= htmlspecialchars($settings['hero_title']    ??'') ?>">
            <input type="hidden" name="hero_subtitle" value="<?= htmlspecialchars($settings['hero_subtitle'] ??'') ?>">
            <input type="hidden" name="hero_badge"    value="<?= htmlspecialchars($settings['hero_badge']    ??'') ?>">
            <input type="hidden" name="hero_image_url"value="<?= htmlspecialchars($settings['hero_image_url']??'') ?>">
            <input type="hidden" name="phone1"        value="<?= htmlspecialchars($settings['phone1']        ??'') ?>">
            <input type="hidden" name="phone2"        value="<?= htmlspecialchars($settings['phone2']        ??'') ?>">
            <input type="hidden" name="email"         value="<?= htmlspecialchars($settings['email']         ??'') ?>">
            <input type="hidden" name="address"       value="<?= htmlspecialchars($settings['address']       ??'') ?>">
            <input type="hidden" name="footer_text"   value="<?= htmlspecialchars($settings['footer_text']   ??'') ?>">
            <button type="submit" class="btn-primary" style="margin-top:20px;"><i class="fas fa-save"></i> Enregistrer</button>
          </form>
        </div>
      </div>
    </div>

    <!-- ══ TAB: SERVICES ══════════════════════════════════════════════════ -->
    <div class="tab-panel <?= $activeTab==='services'?'active':'' ?>" id="tab-services">
      <div class="section-card">
        <div class="section-card-header">
          <h3><i class="fas fa-th-large"></i> Gestion des services</h3>
          <button class="btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Ajouter</button>
        </div>
        <div class="section-card-body" style="padding:0;">
          <table class="sv-table">
            <tr>
              <th>Icône</th>
              <th>Titre</th>
              <th>Éléments</th>
              <th>Ordre</th>
              <th>Actions</th>
            </tr>
            <?php foreach ($svList as $sv): ?>
            <tr>
              <td class="icon-cell"><i class="<?= htmlspecialchars($sv['icon']) ?>" style="color:var(--accent);"></i></td>
              <td><strong><?= htmlspecialchars($sv['title']) ?></strong></td>
              <td class="items-preview"><?= htmlspecialchars(mb_strimwidth(str_replace("\n",', ',$sv['items']),0,80,'…')) ?></td>
              <td><?= (int)$sv['sort_order'] ?></td>
              <td>
                <div class="action-cell">
                  <button class="btn-edit" onclick='openEditModal(<?= json_encode($sv, JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'><i class="fas fa-pencil-alt"></i> Éditer</button>
                  <form method="POST" onsubmit="return confirm('Supprimer ce service ?')">
                    <input type="hidden" name="action" value="delete_service">
                    <input type="hidden" name="sv_id" value="<?= (int)$sv['id'] ?>">
                    <button type="submit" class="btn-danger"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($svList)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:30px;">Aucun service.</td></tr>
            <?php endif; ?>
          </table>
        </div>
      </div>
    </div>

    <!-- ══ TAB: CONTACT ═══════════════════════════════════════════════════ -->
    <div class="tab-panel <?= $activeTab==='contact'?'active':'' ?>" id="tab-contact">
      <div class="section-card">
        <div class="section-card-header"><h3><i class="fas fa-address-card"></i> Informations de contact & Pied de page</h3></div>
        <div class="section-card-body">
          <form method="POST">
            <input type="hidden" name="action" value="save_settings">
            <div class="form-grid">
              <div class="field">
                <label>Téléphone 1</label>
                <input type="text" name="phone1" value="<?= htmlspecialchars($settings['phone1']??'') ?>">
              </div>
              <div class="field">
                <label>Téléphone 2</label>
                <input type="text" name="phone2" value="<?= htmlspecialchars($settings['phone2']??'') ?>">
              </div>
              <div class="field full">
                <label>Adresse email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($settings['email']??'') ?>">
              </div>
              <div class="field full">
                <label>Adresse physique</label>
                <input type="text" name="address" value="<?= htmlspecialchars($settings['address']??'') ?>">
              </div>
              <div class="field full">
                <label>Texte du pied de page</label>
                <input type="text" name="footer_text" value="<?= htmlspecialchars($settings['footer_text']??'') ?>">
              </div>
            </div>
            <!-- Hidden -->
            <input type="hidden" name="hero_title"    value="<?= htmlspecialchars($settings['hero_title']    ??'') ?>">
            <input type="hidden" name="hero_subtitle" value="<?= htmlspecialchars($settings['hero_subtitle'] ??'') ?>">
            <input type="hidden" name="hero_badge"    value="<?= htmlspecialchars($settings['hero_badge']    ??'') ?>">
            <input type="hidden" name="hero_image_url"value="<?= htmlspecialchars($settings['hero_image_url']??'') ?>">
            <input type="hidden" name="alert_text"    value="<?= htmlspecialchars($settings['alert_text']    ??'') ?>">
            <input type="hidden" name="order_intro"   value="<?= htmlspecialchars($settings['order_intro']   ??'') ?>">
            <button type="submit" class="btn-primary" style="margin-top:20px;"><i class="fas fa-save"></i> Enregistrer</button>
          </form>
        </div>
      </div>
    </div>
  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /shell -->

<!-- ═══ MODAL: ADD SERVICE ═══════════════════════════════════════════════════ -->
<div class="modal-overlay" id="addModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3><i class="fas fa-plus" style="color:var(--accent);"></i> Nouveau service</h3>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_service">
      <div class="field" style="margin-bottom:14px;">
        <label>Icône Font Awesome</label>
        <input type="text" name="sv_icon" id="add_icon" value="fas fa-cogs" placeholder="fas fa-cogs">
        <small>Exemples : fas fa-file-invoice-dollar · fas fa-chart-pie · fas fa-graduation-cap</small>
        <div class="icon-options">
          <?php foreach(['fas fa-file-invoice-dollar','fas fa-chart-pie','fas fa-graduation-cap','fas fa-briefcase','fas fa-handshake','fas fa-calculator','fas fa-balance-scale','fas fa-cogs','fas fa-users','fas fa-landmark'] as $ic): ?>
          <span class="icon-opt" title="<?= $ic ?>" onclick="pickIcon('add_icon','<?= $ic ?>',this)"><i class="<?= $ic ?>"></i></span>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="field" style="margin-bottom:14px;">
        <label>Titre du service</label>
        <input type="text" name="sv_title" placeholder="Ex: Fiscalité & déclarations" required>
      </div>
      <div class="field" style="margin-bottom:14px;">
        <label>Éléments (un par ligne)</label>
        <textarea name="sv_items" style="min-height:120px;" placeholder="Déclarations fiscales&#10;Montage DSF&#10;..."></textarea>
      </div>
      <div class="field" style="margin-bottom:20px;">
        <label>Ordre d'affichage</label>
        <input type="number" name="sv_sort" value="0" min="0">
      </div>
      <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Ajouter le service</button>
    </form>
  </div>
</div>

<!-- ═══ MODAL: EDIT SERVICE ══════════════════════════════════════════════════ -->
<div class="modal-overlay" id="editModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3><i class="fas fa-pencil-alt" style="color:var(--accent2);"></i> Modifier le service</h3>
      <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit_service">
      <input type="hidden" name="sv_id" id="edit_sv_id">
      <div class="field" style="margin-bottom:14px;">
        <label>Icône Font Awesome</label>
        <input type="text" name="sv_icon" id="edit_icon" placeholder="fas fa-cogs">
        <div class="icon-options">
          <?php foreach(['fas fa-file-invoice-dollar','fas fa-chart-pie','fas fa-graduation-cap','fas fa-briefcase','fas fa-handshake','fas fa-calculator','fas fa-balance-scale','fas fa-cogs','fas fa-users','fas fa-landmark'] as $ic): ?>
          <span class="icon-opt" title="<?= $ic ?>" onclick="pickIcon('edit_icon','<?= $ic ?>',this)"><i class="<?= $ic ?>"></i></span>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="field" style="margin-bottom:14px;">
        <label>Titre</label>
        <input type="text" name="sv_title" id="edit_title" required>
      </div>
      <div class="field" style="margin-bottom:14px;">
        <label>Éléments (un par ligne)</label>
        <textarea name="sv_items" id="edit_items" style="min-height:120px;"></textarea>
      </div>
      <div class="field" style="margin-bottom:20px;">
        <label>Ordre</label>
        <input type="number" name="sv_sort" id="edit_sort" min="0">
      </div>
      <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer les modifications</button>
    </form>
  </div>
</div>

<script>
// ── Tab navigation ───────────────────────────────────────────────────────────
const tabTitles = {
  hero:     ['Hero & Bannière', 'Modifiez le titre, sous-titre et image de fond'],
  alert:    ['Alerte & Intro', 'Gérez le bandeau d\'avertissement'],
  services: ['Services', 'Ajoutez, modifiez ou supprimez des services'],
  contact:  ['Contact & Pied de page', 'Mettez à jour vos coordonnées'],
  messages: ['Messages reçus', 'Consultez les demandes de contact'],
};

function goTab(name) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  document.querySelector(`.nav-item[onclick="goTab('${name}')"]`).classList.add('active');
  document.getElementById('topbar-title').textContent = tabTitles[name][0];
  document.getElementById('topbar-sub').textContent   = tabTitles[name][1];
  // Update URL without reload
  history.replaceState(null,'','?tab='+name);
}

// ── Modals ───────────────────────────────────────────────────────────────────
function openAddModal() {
  document.getElementById('addModal').classList.add('open');
  document.querySelectorAll('#addModal .icon-opt').forEach(o => o.classList.remove('selected'));
}

function openEditModal(data) {
  document.getElementById('edit_sv_id').value  = data.id;
  document.getElementById('edit_icon').value   = data.icon;
  document.getElementById('edit_title').value  = data.title;
  document.getElementById('edit_items').value  = data.items;
  document.getElementById('edit_sort').value   = data.sort_order;
  // Mark selected icon
  document.querySelectorAll('#editModal .icon-opt').forEach(o => {
    o.classList.toggle('selected', o.title === data.icon);
  });
  document.getElementById('editModal').classList.add('open');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('open');
}

window.addEventListener('click', e => {
  ['addModal','editModal'].forEach(id => {
    const el = document.getElementById(id);
    if (e.target === el) closeModal(id);
  });
});

// ── Icon picker ──────────────────────────────────────────────────────────────
function pickIcon(inputId, iconClass, el) {
  document.getElementById(inputId).value = iconClass;
  el.closest('.icon-options').querySelectorAll('.icon-opt').forEach(o => o.classList.remove('selected'));
  el.classList.add('selected');
}

// ── Init topbar title ────────────────────────────────────────────────────────
const initTab = new URLSearchParams(location.search).get('tab') || 'hero';
if (tabTitles[initTab]) {
  document.getElementById('topbar-title').textContent = tabTitles[initTab][0];
  document.getElementById('topbar-sub').textContent   = tabTitles[initTab][1];
}
</script>
</body>
</html>
<?php $conn->close(); ?>
