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
  header("Location: " . $_SERVER['PHP_SELF']);
  exit();
}

/* EXPORT CSV */
if (isset($_GET['export']) && $_GET['export'] == "csv") {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="partner_requests.csv"');

  $out = fopen("php://output", "w");
  fputcsv($out, ["ID", "Nom", "Tel", "Email", "Profil", "Ville", "Message", "Date"]);

  $res = $conn->query("SELECT * FROM partner_requests ORDER BY id DESC");

  while ($row = $res->fetch_assoc()) {
    fputcsv($out, $row);
  }
  fclose($out);
  exit();
}

$result = $conn->query("SELECT * FROM partner_requests ORDER BY id DESC");
$totalRequests = $result ? $result->num_rows : 0;

$companyCount = 0;
$individualCount = 0;
$rows = [];

if ($result) {
  while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
    $profil = strtolower(trim($row['profil']));
    if ($profil === 'entreprise') {
      $companyCount++;
    } elseif ($profil === 'particulier') {
      $individualCount++;
    }
  }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Partenariat</title>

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
  grid-template-columns:repeat(auto-fit, minmax(200px,1fr));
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
  background:rgba(0,0,0,0.05);
}

.action-buttons{
  display:flex;
  gap:8px;
  flex-wrap:wrap;
}

.action-btn{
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

.view-btn{
  background:#3b82f6;
  color:#fff;
}

.view-btn:hover{
  background:#2563eb;
  transform:translateY(-2px);
  box-shadow:0 4px 8px rgba(59,130,246,0.3);
}

.delete-btn{
  background:#ef4444;
  color:#fff;
}

.delete-btn:hover{
  background:#dc2626;
  transform:translateY(-2px);
  box-shadow:0 4px 8px rgba(239,68,68,0.3);
}

.modal{
  display:none;
  position:fixed;
  z-index:1000;
  left:0;
  top:0;
  width:100%;
  height:100%;
  background:rgba(0,0,0,0.6);
  backdrop-filter:blur(5px);
  animation:fadeIn 0.3s ease;
}

@keyframes fadeIn{
  from{opacity:0;}
  to{opacity:1;}
}

.modal.active{
  display:flex;
  justify-content:center;
  align-items:center;
}

.modal-content{
  background:var(--card);
  padding:0;
  border-radius:15px;
  max-width:600px;
  width:90%;
  max-height:80vh;
  overflow:hidden;
  box-shadow:0 20px 60px rgba(0,0,0,0.3);
  animation:slideUp 0.3s ease;
}

@keyframes slideUp{
  from{
    transform:translateY(50px);
    opacity:0;
  }
  to{
    transform:translateY(0);
    opacity:1;
  }
}

.modal-header{
  background:linear-gradient(135deg,#3b82f6,#2563eb);
  color:white;
  padding:20px 25px;
  display:flex;
  justify-content:space-between;
  align-items:center;
}

.modal-header h2{
  margin:0;
  font-size:1.5rem;
  display:flex;
  align-items:center;
  gap:10px;
}

.close-modal{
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
  transition:all 0.3s ease;
}

.close-modal:hover{
  background:rgba(255,255,255,0.3);
  transform:rotate(90deg);
}

.modal-body{
  padding:25px;
  max-height:60vh;
  overflow-y:auto;
}

.info-group{
  margin-bottom:20px;
  padding-bottom:15px;
  border-bottom:1px solid rgba(0,0,0,0.1);
}

.info-group:last-child{
  border-bottom:none;
  margin-bottom:0;
}

.info-label{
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

.info-value{
  font-size:1rem;
  color:var(--text);
  line-height:1.6;
  padding-left:10px;
  word-break:break-word;
}

.message-box{
  background:rgba(59,130,246,0.05);
  border-left:4px solid #3b82f6;
  padding:15px;
  border-radius:8px;
  margin-top:10px;
  white-space:pre-wrap;
}

.modal-footer{
  padding:20px 25px;
  background:rgba(0,0,0,0.02);
  display:flex;
  justify-content:flex-end;
  gap:10px;
}

.cancel-btn{
  background:#f31d0a;
  color:white;
  padding:10px 25px;
  border:none;
  border-radius:8px;
  cursor:pointer;
  font-size:14px;
  font-weight:500;
  transition:all 0.3s ease;
}

.cancel-btn:hover{
  background:#41190f;
  transform:translateY(-2px);
  box-shadow:0 4px 8px rgba(0,0,0,0.2);
}

body.dark .modal{
  background:rgba(0,0,0,0.8);
}

body.dark .info-group{
  border-bottom:1px solid rgba(255,255,255,0.1);
}

body.dark .message-box{
  background:rgba(59,130,246,0.1);
}

body.dark .modal-footer{
  background:rgba(255,255,255,0.02);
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
  .container{
    flex-direction:column;
  }

  .sidebar{
    width:100%;
  }

  .modal-content{
    width:95%;
    max-height:90vh;
  }

  .action-buttons{
    flex-direction:column;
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
  <a href="admin-contact.php" class="menu-item"><i class="fa fa-envelope"></i> <span data-i18n="messages">Message</span></a>
  <a href="admin-admin.html" class="menu-item"><i class="fa fa-user-shield"></i> <span data-i18n="admin">Admin</span></a>
  <a href="admin-service.html" class="menu-item"><i class="fa fa-cogs"></i> <span data-i18n="services">Service</span></a>
  <a href="admin-partenariat.php" class="menu-item active"><i class="fa fa-handshake"></i> <span data-i18n="partner">Partenariat</span></a>
  <a href="admin-formation.html" class="menu-item"><i class="fa fa-graduation-cap"></i> <span data-i18n="training">Formation</span></a>
  <a href="admin-stage.php" class="menu-item"><i class="fa fa-user-graduate"></i> Stage Professionel</a>
  <a href="admin-stage1.php" class="menu-item">
  <i class="fa fa-book-open"></i> Stage Académique
</a>
  <a href="admin-certificate.html" class="menu-item"><i class="fa fa-certificate"></i> <span data-i18n="cert">Certificat</span></a>
</aside>

<div class="main">
  <div class="topbar">
    <h2 data-i18n="title">Partnership Messages</h2>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <button class="btn langbtn" onclick="toggleLang()">FR/EN</button>
      <button class="btn darkbtn" onclick="toggleDark()">🌙</button>

      <input type="text" id="search" data-i18n-placeholder="searchPlaceholder" placeholder="Recherche...">

      <select id="filterProfil">
        <option value="" data-i18n="allProfiles">Profil</option>
        <option value="entreprise" data-i18n="company">Entreprise</option>
        <option value="particulier" data-i18n="individual">Particulier</option>
      </select>

      <a class="btn green" href="?export=csv"><i class="fa fa-file-csv"></i> <span data-i18n="excel">Excel</span></a>
      <button class="btn blue" onclick="window.print()"><i class="fa fa-file-pdf"></i> <span data-i18n="pdf">PDF</span></button>
    </div>
  </div>

  <div class="stats-box">
    <div class="stat-card">
      <h3 data-i18n="totalRequests">Total demandes</h3>
      <p><?php echo $totalRequests; ?></p>
    </div>
    <div class="stat-card">
      <h3 data-i18n="companyRequests">Entreprises</h3>
      <p><?php echo $companyCount; ?></p>
    </div>
    <div class="stat-card">
      <h3 data-i18n="individualRequests">Particuliers</h3>
      <p><?php echo $individualCount; ?></p>
    </div>
  </div>

  <div class="table-box">
    <table id="table">
      <thead>
        <tr>
          <th data-i18n="name">Nom</th>
          <th data-i18n="phone">Tel</th>
          <th data-i18n="email">Email</th>
          <th data-i18n="profile">Profil</th>
          <th data-i18n="city">Ville</th>
          <th data-i18n="date">Date</th>
          <th data-i18n="actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($rows)): ?>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['nom']) ?></td>
              <td><?= htmlspecialchars($row['tel']) ?></td>
              <td><?= htmlspecialchars($row['email']) ?></td>
              <td><?= htmlspecialchars($row['profil']) ?></td>
              <td><?= htmlspecialchars($row['ville']) ?></td>
              <td><?= htmlspecialchars($row['created_at']) ?></td>
              <td>
                <div class="action-buttons">
                  <button
                    class="action-btn view-btn"
                    onclick='showMessage(<?= json_encode([
                      "nom" => $row["nom"],
                      "tel" => $row["tel"],
                      "email" => $row["email"],
                      "profil" => $row["profil"],
                      "ville" => $row["ville"],
                      "message" => $row["messageText"],
                      "date" => $row["created_at"]
                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                  >
                    <i class="fa fa-eye"></i> <span data-i18n="view">Voir</span>
                  </button>

                  <a
                    href="?delete=<?= (int)$row['id'] ?>"
                    class="action-btn delete-btn"
                    onclick="return confirmDelete()"
                  >
                    <i class="fa fa-trash"></i> <span data-i18n="delete">Supprimer</span>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="empty-row" data-i18n="empty">Aucune demande trouvee.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <footer data-i18n="footer">
    © 2026 Admin Dashboard - Tous droits reserves
  </footer>
</div>
</div>

<div id="messageModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2><i class="fa fa-envelope-open"></i> <span data-i18n="messageDetails">Details du message</span></h2>
      <button class="close-modal" onclick="closeModal()">&times;</button>
    </div>

    <div class="modal-body">
      <div class="info-group">
        <div class="info-label"><i class="fa fa-user"></i> <span data-i18n="name">Nom</span></div>
        <div class="info-value" id="modal-name"></div>
      </div>

      <div class="info-group">
        <div class="info-label"><i class="fa fa-phone"></i> <span data-i18n="phone">Tel</span></div>
        <div class="info-value" id="modal-phone"></div>
      </div>

      <div class="info-group">
        <div class="info-label"><i class="fa fa-envelope"></i> <span data-i18n="email">Email</span></div>
        <div class="info-value" id="modal-email"></div>
      </div>

      <div class="info-group">
        <div class="info-label"><i class="fa fa-briefcase"></i> <span data-i18n="profile">Profil</span></div>
        <div class="info-value" id="modal-profile"></div>
      </div>

      <div class="info-group">
        <div class="info-label"><i class="fa fa-map-marker-alt"></i> <span data-i18n="city">Ville</span></div>
        <div class="info-value" id="modal-ville"></div>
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
    title: "Messages Partenariat",
    searchPlaceholder: "Recherche...",
    allProfiles: "Profil",
    company: "Entreprise",
    individual: "Particulier",
    excel: "Excel",
    pdf: "PDF",
    totalRequests: "Total demandes",
    companyRequests: "Entreprises",
    individualRequests: "Particuliers",
    name: "Nom",
    phone: "Telephone",
    email: "Email",
    profile: "Profil",
    city: "Ville",
    date: "Date",
    actions: "Actions",
    view: "Voir",
    delete: "Supprimer",
    messageDetails: "Details du message",
    message: "Message",
    close: "Fermer",
    empty: "Aucune demande trouvee.",
    footer: "© 2026 Admin Dashboard - Tous droits reserves",
    confirmDelete: "Voulez-vous vraiment supprimer cette demande ?"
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
    title: "Partnership Messages",
    searchPlaceholder: "Search...",
    allProfiles: "Profile",
    company: "Company",
    individual: "Individual",
    excel: "Excel",
    pdf: "PDF",
    totalRequests: "Total requests",
    companyRequests: "Companies",
    individualRequests: "Individuals",
    name: "Name",
    phone: "Phone",
    email: "Email",
    profile: "Profile",
    city: "City",
    date: "Date",
    actions: "Actions",
    view: "View",
    delete: "Delete",
    messageDetails: "Message Details",
    message: "Message",
    close: "Close",
    empty: "No requests found.",
    footer: "© 2026 Admin Dashboard - All Rights Reserved",
    confirmDelete: "Are you sure you want to delete this request?"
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

  const filterProfil = document.getElementById("filterProfil");
  if (filterProfil) {
    Array.from(filterProfil.options).forEach((option) => {
      const key = option.dataset.i18n;
      if (key && translations[lang][key]) {
        option.textContent = translations[lang][key];
      }
    });
  }
}

function showMessage(data) {
  document.getElementById("modal-name").textContent = data.nom || "";
  document.getElementById("modal-phone").textContent = data.tel || "";
  document.getElementById("modal-email").textContent = data.email || "";
  document.getElementById("modal-profile").textContent = data.profil || "";
  document.getElementById("modal-ville").textContent = data.ville || "";
  document.getElementById("modal-date").textContent = data.date || "";
  document.getElementById("modal-message").textContent = data.message || "";
  document.getElementById("messageModal").classList.add("active");
}

function closeModal() {
  document.getElementById("messageModal").classList.remove("active");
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
  const profileValue = document.getElementById("filterProfil").value.toLowerCase();

  document.querySelectorAll("#table tbody tr").forEach((row) => {
    if (row.children.length < 7) {
      return;
    }

    const textMatch = row.innerText.toLowerCase().includes(searchValue);
    const profileText = row.children[3].innerText.toLowerCase();
    const profileMatch = !profileValue || profileText === profileValue;

    row.style.display = textMatch && profileMatch ? "" : "none";
  });
}

function confirmDelete() {
  return confirm(translations[lang].confirmDelete);
}

function toggleDark() {
  document.body.classList.toggle("dark");
}

function toggleLang() {
  lang = lang === "fr" ? "en" : "fr";
  applyTranslations();
}

document.getElementById("search").addEventListener("keyup", applyFilters);
document.getElementById("filterProfil").addEventListener("change", applyFilters);

applyTranslations();
</script>

</body>
</html>

<?php $conn->close(); ?>