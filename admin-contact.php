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
    $conn->query("DELETE FROM contact_messages WHERE id = $id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

/* EXPORT CSV */
if (isset($_GET['export']) && $_GET['export'] === "csv") {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="contact_messages.csv"');

    $out = fopen("php://output", "w");
    fputcsv($out, ["ID", "Telephone", "Email", "Message", "Date"]);

    $res = $conn->query("SELECT id, phone, email, message, created_at FROM contact_messages ORDER BY created_at DESC, id DESC");

    while ($row = $res->fetch_assoc()) {
        fputcsv($out, $row);
    }

    fclose($out);
    exit();
}

$result = $conn->query("SELECT id, phone, email, message, created_at FROM contact_messages ORDER BY created_at DESC, id DESC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Messages Contact</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root{
  --bg:#f4f6f9;
  --card:#ffffff;
  --text:#111;
  --primary:#3b82f6;
  --muted:#64748b;
}

body.dark{
  --bg:#0f172a;
  --card:#1e293b;
  --text:#fff;
  --muted:#cbd5e1;
}

*{
  margin:0;
  padding:0;
  box-sizing:border-box;
  font-family:Arial, sans-serif;
}

body{
  background:var(--bg);
  color:var(--text);
  transition:0.3s;
}

.container{
  display:flex;
  min-height:100vh;
}

.sidebar{
  width:260px;
  background:linear-gradient(180deg,#1e293b,#0f172a);
  color:#fff;
  padding:13px;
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
  object-fit:cover;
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

.menu-item:hover,
.menu-item.active{
  background:#334155;
  transform:translateX(5px);
}

.main{
  flex:1;
  padding:20px;
  overflow:auto;
}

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

.topbar input,
.topbar select{
  padding:8px 10px;
  border-radius:6px;
  border:1px solid #ccc;
  min-width:140px;
}

.btn{
  padding:8px 12px;
  border:none;
  border-radius:6px;
  cursor:pointer;
  transition: all 0.3s ease;
  text-decoration:none;
  display:inline-flex;
  align-items:center;
  gap:8px;
}

.btn:hover{
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.green{background:#16a34a;color:#fff;}
.blue{background:#3b82f6;color:#fff;}
.darkbtn{background:#111;color:#fff;}
.langbtn{background:#f59e0b;color:#fff;}

.stats-box{
  display:grid;
  grid-template-columns:repeat(auto-fit, minmax(220px,1fr));
  gap:15px;
  margin-bottom:18px;
}

.stat-card{
  background:var(--card);
  border-radius:12px;
  padding:18px;
  box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.stat-card h3{
  font-size:14px;
  color:var(--muted);
  margin-bottom:10px;
}

.stat-card p{
  font-size:28px;
  font-weight:bold;
}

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
  text-align:left;
}

td{
  padding:12px;
  border-bottom:1px solid #ddd;
  vertical-align:top;
}

tr:hover{
  background:rgba(0,0,0,0.04);
}

.message-preview{
  max-width:320px;
  color:var(--text);
}

.date-badge{
  background:rgba(59,130,246,0.1);
  color:#2563eb;
  padding:6px 10px;
  border-radius:999px;
  font-size:12px;
  font-weight:bold;
  display:inline-block;
}

.action-buttons {
  display:flex;
  gap:8px;
  flex-wrap:wrap;
}

.action-btn {
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 12px;
  border-radius:6px;
  text-decoration:none;
  font-size:13px;
  font-weight:500;
  transition:all 0.2s ease;
  cursor:pointer;
  border:none;
}

.view-btn {
  background:#10b981;
  color:#fff;
}

.view-btn:hover {
  background:#059669;
  transform:translateY(-2px);
  box-shadow:0 4px 8px rgba(16,185,129,0.3);
}

.delete-btn {
  background:#ef4444;
  color:#fff;
}

.delete-btn:hover {
  background:#dc2626;
  transform:translateY(-2px);
  box-shadow:0 4px 8px rgba(239,68,68,0.3);
}

.modal {
  display:none;
  position:fixed;
  z-index:1000;
  left:0;
  top:0;
  width:100%;
  height:100%;
  background:rgba(0,0,0,0.6);
  backdrop-filter:blur(5px);
}

.modal.active {
  display:flex;
  justify-content:center;
  align-items:center;
}

.modal-content {
  background:var(--card);
  border-radius:15px;
  max-width:600px;
  width:90%;
  max-height:80vh;
  overflow:hidden;
  box-shadow:0 20px 60px rgba(0,0,0,0.3);
}

.modal-header {
  background:linear-gradient(135deg, #3b82f6, #2563eb);
  color:white;
  padding:20px 25px;
  display:flex;
  justify-content:space-between;
  align-items:center;
}

.modal-header h2 {
  font-size:1.4rem;
  display:flex;
  align-items:center;
  gap:10px;
}

.close-modal {
  background:rgba(255,255,255,0.2);
  border:none;
  color:white;
  font-size:24px;
  cursor:pointer;
  width:35px;
  height:35px;
  border-radius:50%;
  display:flex;
  align-items:center;
  justify-content:center;
}

.modal-body {
  padding:25px;
  max-height:60vh;
  overflow-y:auto;
}

.info-group {
  margin-bottom:20px;
  padding-bottom:15px;
  border-bottom:1px solid rgba(0,0,0,0.1);
}

.info-group:last-child {
  border-bottom:none;
  margin-bottom:0;
}

.info-label {
  font-weight:600;
  color:#3b82f6;
  font-size:0.9rem;
  text-transform:uppercase;
  letter-spacing:0.5px;
  margin-bottom:8px;
  display:flex;
  align-items:center;
  gap:8px;
}

.info-value {
  font-size:1rem;
  color:var(--text);
  line-height:1.6;
  word-break:break-word;
}

.message-box {
  background:rgba(59,130,246,0.05);
  border-left:4px solid #3b82f6;
  padding:15px;
  border-radius:8px;
  margin-top:10px;
  white-space:pre-wrap;
}

.modal-footer {
  padding:20px 25px;
  background:rgba(0,0,0,0.02);
  display:flex;
  justify-content:flex-end;
}

.cancel-btn {
  background:#ef4444;
  color:white;
  padding:10px 25px;
  border:none;
  border-radius:8px;
  cursor:pointer;
  font-size:14px;
  font-weight:500;
}

footer{
  text-align:center;
  padding:15px;
  margin-top:20px;
  background:var(--card);
  border-radius:10px;
}

.empty-row{
  text-align:center;
  color:var(--muted);
  padding:30px;
}

@media (max-width: 768px) {
  .container {
    flex-direction:column;
  }

  .sidebar {
    width:100%;
  }

  .modal-content {
    width:95%;
    max-height:90vh;
  }

  .action-buttons {
    flex-direction:column;
  }

  .topbar{
    flex-direction:column;
    align-items:flex-start;
  }
}
</style>
</head>

<body>

<div class="container">

<aside class="sidebar">
  <div class="profile">
    <img src="image/1.jpeg" alt="Profil">
    <h3>Henok</h3>
  </div>

  <a href="admin-accueil.html" class="menu-item"><i class="fa fa-home"></i> <span data-i18n="home">Accueil</span></a>
  <a href="admin-user.html" class="menu-item"><i class="fa fa-user"></i> <span data-i18n="users">Utilisateur</span></a>
  <a href="admin-contact.php" class="menu-item active"><i class="fa fa-envelope"></i> <span data-i18n="messages">Message</span></a>
  <a href="admin-admin.html" class="menu-item"><i class="fa fa-user-shield"></i> <span data-i18n="admin">Admin</span></a>
  <a href="admin-service.html" class="menu-item"><i class="fa fa-cogs"></i> <span data-i18n="services">Service</span></a>
  <a href="admin-partenariat.php" class="menu-item"><i class="fa fa-handshake"></i> <span data-i18n="partner">Partenariat</span></a>
  <a href="admin-formation.html" class="menu-item"><i class="fa fa-graduation-cap"></i> <span data-i18n="training">Formation</span></a>
  <a href="admin-stage.php" class="menu-item"><i class="fa fa-user-graduate"></i> Stage Professionel</a>
  <a href="admin-stage1.php" class="menu-item">
  <i class="fa fa-book-open"></i> Stage Académique
</a>
  <a href="admin-certificate.html" class="menu-item"><i class="fa fa-certificate"></i> <span data-i18n="cert">Certificat</span></a>
</aside>

<div class="main">

  <div class="topbar">
    <h2 data-i18n="title">Messages de Contact</h2>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <button class="btn langbtn" id="langToggleBtn" onclick="toggleLang()">FR/EN</button>
      <button class="btn darkbtn" onclick="toggleDark()">🌙</button>

      <input type="text" id="search" data-i18n-placeholder="searchPlaceholder" placeholder="Recherche...">

      <input type="date" id="filterDate">

      <select id="sortDate">
        <option value="desc" data-i18n="sortNewest">Plus récent</option>
        <option value="asc" data-i18n="sortOldest">Plus ancien</option>
      </select>

      <a class="btn green" href="?export=csv"><i class="fa fa-file-csv"></i> <span data-i18n="excel">Excel</span></a>
      <button class="btn blue" onclick="window.print()"><i class="fa fa-file-pdf"></i> <span data-i18n="pdf">PDF</span></button>
    </div>
  </div>

  <div class="stats-box">
    <div class="stat-card">
      <h3 data-i18n="totalMessages">Total messages</h3>
      <p id="totalMessages"><?php echo $result ? $result->num_rows : 0; ?></p>
    </div>
    <div class="stat-card">
      <h3 data-i18n="currentSort">Tri actuel</h3>
      <p id="sortLabel" data-sort-label="desc">Récent</p>
    </div>
  </div>

  <div class="table-box">
    <table id="table">
      <thead>
        <tr>
          <th data-i18n="id">ID</th>
          <th data-i18n="phone">Téléphone</th>
          <th data-i18n="email">Email</th>
          <th data-i18n="message">Message</th>
          <th data-i18n="date">Date</th>
          <th data-i18n="action">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
          <?php while($row = $result->fetch_assoc()): ?>
            <tr data-date="<?php echo htmlspecialchars(date('Y-m-d', strtotime($row['created_at']))); ?>">
              <td><?php echo htmlspecialchars($row['id']); ?></td>
              <td><?php echo htmlspecialchars($row['phone']); ?></td>
              <td><?php echo htmlspecialchars($row['email']); ?></td>
              <td class="message-preview"><?php echo htmlspecialchars(mb_strimwidth($row['message'], 0, 45, '...')); ?></td>
              <td>
                <span class="date-badge"><?php echo htmlspecialchars($row['created_at']); ?></span>
              </td>
              <td>
                <div class="action-buttons">
                  <button class="action-btn view-btn" onclick='showMessage(<?php echo json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                    <i class="fa fa-eye"></i> <span data-i18n="view">Voir</span>
                  </button>

                  <button class="action-btn delete-btn" onclick="confirmDelete(<?php echo (int)$row['id']; ?>)">
                    <i class="fa fa-trash"></i> <span data-i18n="delete">Supprimer</span>
                  </button>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" class="empty-row" data-i18n="empty">Aucun message trouvé.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <footer data-i18n="footer">
    © 2026 Admin Dashboard - Tous droits réservés
  </footer>

</div>
</div>

<div id="messageModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2><i class="fa fa-envelope-open"></i> <span data-i18n="messageDetails">Détails du message</span></h2>
      <button class="close-modal" onclick="closeModal()">&times;</button>
    </div>

    <div class="modal-body">
      <div class="info-group">
        <div class="info-label"><i class="fa fa-phone"></i> <span data-i18n="phone">Téléphone</span></div>
        <div class="info-value" id="modal-phone"></div>
      </div>

      <div class="info-group">
        <div class="info-label"><i class="fa fa-envelope"></i> <span data-i18n="email">Email</span></div>
        <div class="info-value" id="modal-email"></div>
      </div>

      <div class="info-group">
        <div class="info-label"><i class="fa fa-calendar"></i> <span data-i18n="date">Date</span></div>
        <div class="info-value" id="modal-date"></div>
      </div>

      <div class="info-group">
        <div class="info-label"><i class="fa fa-comment"></i> <span data-i18n="message">Message</span></div>
        <div class="message-box" id="modal-message"></div>
      </div>
    </div>

    <div class="modal-footer">
      <button class="cancel-btn" onclick="closeModal()">
        <i class="fa fa-times"></i> <span data-i18n="close">Fermer</span>
      </button>
    </div>
  </div>
</div>

<script>
const translations = {
  fr: {
    home: "Accueil",
    users: "Utilisateur",
    messages: "Message",
    admin: "Admin",
    services: "Service",
    partner: "Partenariat",
    training: "Formation",
    career: "Carriere",
    cert: "Certificat",
    title: "Messages de Contact",
    searchPlaceholder: "Recherche...",
    excel: "Excel",
    pdf: "PDF",
    totalMessages: "Total messages",
    currentSort: "Tri actuel",
    recent: "Recent",
    oldest: "Ancien",
    newest: "Recent",
    sortNewest: "Plus recent",
    sortOldest: "Plus ancien",
    id: "ID",
    phone: "Telephone",
    email: "Email",
    message: "Message",
    date: "Date",
    action: "Action",
    view: "Voir",
    delete: "Supprimer",
    empty: "Aucun message trouve.",
    footer: "© 2026 Admin Dashboard - Tous droits reserves",
    messageDetails: "Details du message",
    close: "Fermer",
    confirmDelete: "Voulez-vous vraiment supprimer ce message ?"
  },
  en: {
    home: "Home",
    users: "Users",
    messages: "Messages",
    admin: "Admin",
    services: "Services",
    partner: "Partnership",
    training: "Training",
    career: "Career",
    cert: "Certificate",
    title: "Contact Messages",
    searchPlaceholder: "Search...",
    excel: "Excel",
    pdf: "PDF",
    totalMessages: "Total messages",
    currentSort: "Current sort",
    recent: "Newest",
    oldest: "Oldest",
    newest: "Newest",
    sortNewest: "Newest first",
    sortOldest: "Oldest first",
    id: "ID",
    phone: "Phone",
    email: "Email",
    message: "Message",
    date: "Date",
    action: "Action",
    view: "View",
    delete: "Delete",
    empty: "No messages found.",
    footer: "© 2026 Admin Dashboard - All Rights Reserved",
    messageDetails: "Message details",
    close: "Close",
    confirmDelete: "Do you really want to delete this message?"
  }
};

let lang = "fr";

function applyTranslations() {
  document.documentElement.lang = lang;

  document.querySelectorAll("[data-i18n]").forEach((el) => {
    const key = el.dataset.i18n;
    if (translations[lang][key]) {
      el.textContent = translations[lang][key];
    }
  });

  document.querySelectorAll("[data-i18n-placeholder]").forEach((el) => {
    const key = el.dataset.i18nPlaceholder;
    if (translations[lang][key]) {
      el.placeholder = translations[lang][key];
    }
  });

  const sortLabel = document.getElementById("sortLabel");
  if (sortLabel) {
    const order = sortLabel.dataset.sortLabel || "desc";
    sortLabel.textContent = order === "asc" ? translations[lang].oldest : translations[lang].recent;
  }

  const sortDate = document.getElementById("sortDate");
  if (sortDate) {
    Array.from(sortDate.options).forEach((option) => {
      const key = option.dataset.i18n;
      if (key && translations[lang][key]) {
        option.textContent = translations[lang][key];
      }
    });
  }
}

function showMessage(data) {
  document.getElementById("modal-phone").textContent = data.phone || "";
  document.getElementById("modal-email").textContent = data.email || "";
  document.getElementById("modal-date").textContent = data.created_at || "";
  document.getElementById("modal-message").textContent = data.message || "";
  document.getElementById("messageModal").classList.add("active");
}

function closeModal() {
  document.getElementById("messageModal").classList.remove("active");
}

function confirmDelete(id) {
  if (confirm(translations[lang].confirmDelete)) {
    window.location.href = "?delete=" + id;
  }
}

window.onclick = function(event) {
  const modal = document.getElementById("messageModal");
  if (event.target === modal) {
    closeModal();
  }
};

document.addEventListener("keydown", function(event) {
  if (event.key === "Escape") {
    closeModal();
  }
});

function applyFilters() {
  const searchValue = document.getElementById("search").value.toLowerCase();
  const filterDate = document.getElementById("filterDate").value;
  const tbody = document.querySelector("#table tbody");
  const rows = Array.from(tbody.querySelectorAll("tr"));

  rows.forEach((row) => {
    if (row.children.length < 6) return;

    const text = row.innerText.toLowerCase();
    const rowDate = row.getAttribute("data-date") || "";

    const matchesSearch = text.includes(searchValue);
    const matchesDate = !filterDate || rowDate === filterDate;

    row.style.display = matchesSearch && matchesDate ? "" : "none";
  });
}

function sortRowsByDate(order) {
  const tbody = document.querySelector("#table tbody");
  const rows = Array.from(tbody.querySelectorAll("tr")).filter((row) => row.children.length >= 6);

  rows.sort((a, b) => {
    const dateA = new Date(a.getAttribute("data-date"));
    const dateB = new Date(b.getAttribute("data-date"));
    return order === "asc" ? dateA - dateB : dateB - dateA;
  });

  rows.forEach((row) => tbody.appendChild(row));

  const sortLabel = document.getElementById("sortLabel");
  sortLabel.dataset.sortLabel = order;
  sortLabel.textContent = order === "asc" ? translations[lang].oldest : translations[lang].recent;
}

function toggleDark() {
  document.body.classList.toggle("dark");
}

function toggleLang() {
  lang = lang === "fr" ? "en" : "fr";
  applyTranslations();
}

document.getElementById("search").addEventListener("keyup", applyFilters);
document.getElementById("filterDate").addEventListener("change", applyFilters);
document.getElementById("sortDate").addEventListener("change", function() {
  sortRowsByDate(this.value);
  applyFilters();
});

document.getElementById("sortDate").value = "desc";
sortRowsByDate("desc");
applyTranslations();
</script>

</body>
</html>

<?php $conn->close(); ?>