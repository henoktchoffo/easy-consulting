<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "easy";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$conn->query("
    CREATE TABLE IF NOT EXISTS stage_settings (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        duration VARCHAR(100) NOT NULL DEFAULT '3 a 6 mois',
        remuneration VARCHAR(50) NOT NULL DEFAULT 'Stage payant',
        trial_period VARCHAR(120) NOT NULL DEFAULT 'Periode d''essai a definir',
        deadline_mode ENUM('range','open','expired') NOT NULL DEFAULT 'range',
        deadline_label VARCHAR(255) NOT NULL DEFAULT 'Du 04/04/2026 au 04/05/2026',
        deadline_start DATE DEFAULT NULL,
        deadline_end DATE DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$conn->query("
    CREATE TABLE IF NOT EXISTS stage_applications (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(120) NOT NULL,
        prenom VARCHAR(120) NOT NULL,
        email VARCHAR(180) NOT NULL,
        telephone VARCHAR(60) NOT NULL,
        cv_original_name VARCHAR(255) NOT NULL,
        cv_path VARCHAR(255) NOT NULL,
        lettre_original_name VARCHAR(255) NOT NULL,
        lettre_path VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$conn->query("INSERT INTO stage_settings (id) VALUES (1) ON DUPLICATE KEY UPDATE id = id");

function get_stage_settings(mysqli $conn): array
{
    $settings = [
        'id' => 1,
        'duration' => '3 a 6 mois',
        'remuneration' => 'Stage payant',
        'trial_period' => 'Periode d\'essai a definir',
        'deadline_mode' => 'range',
        'deadline_label' => 'Du 04/04/2026 au 04/05/2026',
        'deadline_start' => null,
        'deadline_end' => null,
    ];

    $result = $conn->query("SELECT * FROM stage_settings WHERE id = 1 LIMIT 1");
    if ($result && $result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if ($row) {
            $settings = array_merge($settings, $row);
        }
    }

    return $settings;
}

function is_stage_expired(array $settings): bool
{
    if (($settings['deadline_mode'] ?? '') === 'expired') {
        return true;
    }

    if (($settings['deadline_mode'] ?? '') === 'range' && !empty($settings['deadline_end'])) {
        return strtotime($settings['deadline_end'] . ' 23:59:59') < time();
    }

    return false;
}

function get_stage_deadline_text(array $settings): string
{
    if (is_stage_expired($settings)) {
        return 'Expire';
    }

    $mode = $settings['deadline_mode'] ?? 'open';
    $label = trim((string)($settings['deadline_label'] ?? ''));
    $start = $settings['deadline_start'] ?? '';
    $end = $settings['deadline_end'] ?? '';

    if ($mode === 'range') {
        if ($label !== '') {
            return $label;
        }

        if ($start && $end) {
            return 'Du ' . date('d/m/Y', strtotime($start)) . ' au ' . date('d/m/Y', strtotime($end));
        }
    }

    if ($mode === 'open') {
        return $label !== '' ? $label : 'Ouvert';
    }

    return 'Expire';
}

function ensure_stage_upload_dirs(): void
{
    $directories = [
        __DIR__ . DIRECTORY_SEPARATOR . 'uploads',
        __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'stage',
        __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'stage' . DIRECTORY_SEPARATOR . 'cv',
        __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'stage' . DIRECTORY_SEPARATOR . 'lettres',
    ];

    foreach ($directories as $directory) {
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
    }
}

function upload_stage_file(array $file, string $subDirectory): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Fichier invalide.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Le telechargement du fichier a echoue.');
    }

    $allowedExtensions = ['pdf', 'doc', 'docx'];
    $originalName = basename((string)$file['name']);
    $extension = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        throw new RuntimeException('Formats autorises: PDF, DOC, DOCX.');
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Chaque fichier doit faire moins de 5 Mo.');
    }

    ensure_stage_upload_dirs();

    $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)pathinfo($originalName, PATHINFO_FILENAME));
    $fileName = uniqid($subDirectory . '_', true) . '_' . $safeName . '.' . $extension;

    $relativePath = 'uploads/stage/' . $subDirectory . '/' . $fileName;
    $destination = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Impossible d\'enregistrer le fichier.');
    }

    return [
        'original_name' => $originalName,
        'path' => $relativePath,
    ];
}
