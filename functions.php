<?php
require_once 'config.php';

class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Datenbankverbindung fehlgeschlagen: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // Verhindere Klonen
    private function __clone() {}
    
    // Verhindere Unserialisierung
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Konstanten für Kapazitätsberechnung
define('MANAGED_SLOTS_COUNT', 3); // Anzahl der verwalteten Slots (1, 3, 5)
define('DEFAULT_CAPACITY_DIVISOR', 3); // Standard-Divisor für Raumkapazität

// Hilfsfunktionen
function getDB() {
    return Database::getInstance()->getConnection();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isTeacher() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'teacher';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }

    // Enforce password change if required by DB flag
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT must_change_password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $res = $stmt->fetch();
        if ($res && $res['must_change_password']) {
            $currentScript = basename($_SERVER['PHP_SELF']);
            // Allow the user to access only the password change page
            if ($currentScript !== 'change-password.php') {
                $_SESSION['force_password_change'] = true;
                header('Location: ' . BASE_URL . 'change-password.php');
                exit();
            }
        }
    } catch (Exception $e) {
        // If DB is temporarily unavailable, do not block access but log
        error_log('requireLogin DB check failed: ' . $e->getMessage());
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

function requireTeacherOrAdmin() {
    requireLogin();
    if (!isTeacher() && !isAdmin()) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    return date('d.m.Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('d.m.Y H:i', strtotime($datetime));
}

function getSetting($key, $default = null) {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : $default;
}

function updateSetting($key, $value) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                          ON DUPLICATE KEY UPDATE setting_value = ?");
    return $stmt->execute([$key, $value, $value]);
}

function isRegistrationOpen() {
    $start = getSetting('registration_start');
    $end = getSetting('registration_end');
    $now = date('Y-m-d H:i:s');
    
    return ($now >= $start && $now <= $end);
}

function getRegistrationStatus() {
    $start = getSetting('registration_start');
    $end = getSetting('registration_end');
    $now = date('Y-m-d H:i:s');
    
    if ($now < $start) {
        return 'upcoming';
    } elseif ($now > $end) {
        return 'closed';
    } else {
        return 'open';
    }
}

function uploadFile($file, $exhibitorId) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Fehler beim Upload'];
    }
    
    // Dateigröße prüfen
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Datei zu groß (max. 10 MB)'];
    }
    
    // Dateityp prüfen
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_FILE_TYPES)) {
        return ['success' => false, 'message' => 'Dateityp nicht erlaubt'];
    }
    
    // Einzigartigen Dateinamen generieren
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = UPLOAD_DIR . $filename;
    
    // Datei verschieben
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'message' => 'Fehler beim Speichern der Datei'];
    }
    
    // In Datenbank eintragen
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO exhibitor_documents (exhibitor_id, filename, original_name, file_type, file_size) 
                          VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $exhibitorId,
        $filename,
        $file['name'],
        $extension,
        $file['size']
    ]);
    
    return ['success' => true, 'filename' => $filename];
}

function deleteFile($documentId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT filename FROM exhibitor_documents WHERE id = ?");
    $stmt->execute([$documentId]);
    $doc = $stmt->fetch();
    
    if ($doc) {
        $filepath = UPLOAD_DIR . $doc['filename'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        
        $stmt = $db->prepare("DELETE FROM exhibitor_documents WHERE id = ?");
        return $stmt->execute([$documentId]);
    }
    
    return false;
}

// Helper-Funktion für Raumkapazität pro Slot (Issue #4)
function getRoomSlotCapacity($roomId, $timeslotId) {
    $db = getDB();
    
    // Erst prüfen ob spezifische Kapazität definiert ist
    $stmt = $db->prepare("SELECT capacity FROM room_slot_capacities WHERE room_id = ? AND timeslot_id = ?");
    $stmt->execute([$roomId, $timeslotId]);
    $result = $stmt->fetch();
    
    if ($result) {
        return intval($result['capacity']);
    }
    
    // Fallback: Standard-Kapazität (Raumkapazität / DEFAULT_CAPACITY_DIVISOR)
    $stmt = $db->prepare("SELECT capacity FROM rooms WHERE id = ?");
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
    
    if ($room && $room['capacity']) {
        return floor(intval($room['capacity']) / DEFAULT_CAPACITY_DIVISOR);
    }
    
    return 0;
}

// Helper-Funktion für Gesamt-Kapazität eines Ausstellers (über alle Slots)
function getExhibitorTotalCapacity($exhibitorId) {
    $db = getDB();
    
    // Raum des Ausstellers ermitteln
    $stmt = $db->prepare("SELECT room_id FROM exhibitors WHERE id = ?");
    $stmt->execute([$exhibitorId]);
    $exhibitor = $stmt->fetch();
    
    if (!$exhibitor || !$exhibitor['room_id']) {
        return 0;
    }
    
    // Alle verwalteten Zeitslots (1, 3, 5)
    $stmt = $db->query("SELECT id FROM timeslots WHERE slot_number IN (1, 3, 5)");
    $timeslots = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $totalCapacity = 0;
    foreach ($timeslots as $timeslotId) {
        $totalCapacity += getRoomSlotCapacity($exhibitor['room_id'], $timeslotId);
    }
    
    return $totalCapacity;
}

// Berechtigungssystem (Issue #10)
function hasPermission($permission) {
    // Admins haben immer alle Berechtigungen
    if (isAdmin()) {
        return true;
    }
    
    if (!isLoggedIn()) {
        return false;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM user_permissions WHERE user_id = ? AND permission = ?");
    $stmt->execute([$_SESSION['user_id'], $permission]);
    return $stmt->fetchColumn() > 0;
}

function requirePermission($permission) {
    if (!hasPermission($permission)) {
        die('Keine Berechtigung für diese Aktion');
    }
}

function getUserPermissions($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT permission FROM user_permissions WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function grantPermission($userId, $permission) {
    if (!isAdmin()) {
        return false;
    }
    
    $db = getDB();
    $stmt = $db->prepare("INSERT IGNORE INTO user_permissions (user_id, permission, granted_by) VALUES (?, ?, ?)");
    return $stmt->execute([$userId, $permission, $_SESSION['user_id']]);
}

function revokePermission($userId, $permission) {
    if (!isAdmin()) {
        return false;
    }
    
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM user_permissions WHERE user_id = ? AND permission = ?");
    return $stmt->execute([$userId, $permission]);
}

// Verfügbare Berechtigungen
function getAvailablePermissions() {
    return [
        'manage_exhibitors' => 'Aussteller verwalten (erstellen/bearbeiten/löschen, Räume zuordnen)',
        'manage_rooms' => 'Räume verwalten',
        'manage_settings' => 'Einstellungen verwalten (Einschreibezeiten, Event-Datum)',
        'manage_users' => 'Benutzer verwalten (Passwörter zurücksetzen, Accounts erstellen/löschen)',
        'view_reports' => 'Druckzentrale nutzen (Druckzentrale ansehen und drucken)',
        'auto_assign' => 'Automatische Zuteilung durchführen'
    ];
}

// ============================================
// MPA-ABGABE FUNCTIONS
// ============================================

// Check if user is a teacher
function isTeacherRole() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'teacher';
}

// Check if topic submission is open
function isSubmissionOpen() {
    $start = getSetting('submission_start');
    $end = getSetting('submission_end');
    $now = date('Y-m-d H:i:s');
    
    return ($now >= $start && $now <= $end);
}

// Get submission status
function getSubmissionStatus() {
    $start = getSetting('submission_start');
    $end = getSetting('submission_end');
    $now = date('Y-m-d H:i:s');
    
    if ($now < $start) {
        return 'upcoming';
    } elseif ($now > $end) {
        return 'closed';
    } else {
        return 'open';
    }
}

// Check if teacher selection is enabled
function isTeacherSelectionEnabled() {
    return getSetting('enable_teacher_selection', '0') === '1';
}

// Get user's MPA topics
function getUserTopics($userId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT t.*, s.name as subject_name, s.short_description as subject_description,
               u.firstname as teacher_firstname, u.lastname as teacher_lastname
        FROM mpa_topics t
        JOIN subjects s ON t.subject_id = s.id
        LEFT JOIN users u ON t.teacher_id = u.id
        WHERE t.user_id = ?
        ORDER BY t.topic_number ASC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Get topics count for a user
function getUserTopicsCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM mpa_topics WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch()['count'];
}

// Get all active subjects
function getActiveSubjects() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM subjects WHERE active = 1 ORDER BY name ASC");
    return $stmt->fetchAll();
}

// Get all teachers
function getTeachers() {
    $db = getDB();
    $stmt = $db->query("SELECT id, firstname, lastname, username FROM users WHERE role = 'teacher' ORDER BY lastname, firstname ASC");
    return $stmt->fetchAll();
}

// Submit a new MPA topic
function submitTopic($userId, $topicNumber, $subjectId, $teacherId, $topicTitle, $topicDescription) {
    $db = getDB();
    
    // Check if topic number is valid (1-3)
    if ($topicNumber < 1 || $topicNumber > 3) {
        return ['success' => false, 'message' => 'Ungültige Themennummer.'];
    }
    
    // Check if user already has a topic with this number
    $stmt = $db->prepare("SELECT id FROM mpa_topics WHERE user_id = ? AND topic_number = ?");
    $stmt->execute([$userId, $topicNumber]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Sie haben bereits ein Thema mit dieser Nummer eingereicht.'];
    }
    
    // If teacher selection is not enabled, set teacher_id to NULL
    if (!isTeacherSelectionEnabled()) {
        $teacherId = null;
    }
    
    try {
        $stmt = $db->prepare("
            INSERT INTO mpa_topics (user_id, subject_id, teacher_id, topic_number, topic_title, topic_description, status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$userId, $subjectId, $teacherId, $topicNumber, $topicTitle, $topicDescription]);
        return ['success' => true, 'message' => 'Thema erfolgreich eingereicht!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Einreichen des Themas: ' . $e->getMessage()];
    }
}

// Update an existing MPA topic
function updateTopic($topicId, $userId, $subjectId, $teacherId, $topicTitle, $topicDescription) {
    $db = getDB();
    
    // Verify the topic belongs to the user
    $stmt = $db->prepare("SELECT user_id, status FROM mpa_topics WHERE id = ?");
    $stmt->execute([$topicId]);
    $topic = $stmt->fetch();
    
    if (!$topic || $topic['user_id'] != $userId) {
        return ['success' => false, 'message' => 'Thema nicht gefunden oder keine Berechtigung.'];
    }
    
    // Don't allow editing approved topics
    if ($topic['status'] === 'approved') {
        return ['success' => false, 'message' => 'Genehmigte Themen können nicht mehr bearbeitet werden.'];
    }
    
    // If teacher selection is not enabled, set teacher_id to NULL
    if (!isTeacherSelectionEnabled()) {
        $teacherId = null;
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE mpa_topics 
            SET subject_id = ?, teacher_id = ?, topic_title = ?, topic_description = ?, status = 'pending'
            WHERE id = ?
        ");
        $stmt->execute([$subjectId, $teacherId, $topicTitle, $topicDescription, $topicId]);
        return ['success' => true, 'message' => 'Thema erfolgreich aktualisiert!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Aktualisieren des Themas: ' . $e->getMessage()];
    }
}

// Delete a topic (only if pending or rejected)
function deleteTopic($topicId, $userId) {
    $db = getDB();
    
    // Verify the topic belongs to the user
    $stmt = $db->prepare("SELECT user_id, status FROM mpa_topics WHERE id = ?");
    $stmt->execute([$topicId]);
    $topic = $stmt->fetch();
    
    if (!$topic || $topic['user_id'] != $userId) {
        return ['success' => false, 'message' => 'Thema nicht gefunden oder keine Berechtigung.'];
    }
    
    // Don't allow deleting approved topics
    if ($topic['status'] === 'approved') {
        return ['success' => false, 'message' => 'Genehmigte Themen können nicht gelöscht werden.'];
    }
    
    try {
        $stmt = $db->prepare("DELETE FROM mpa_topics WHERE id = ?");
        $stmt->execute([$topicId]);
        return ['success' => true, 'message' => 'Thema erfolgreich gelöscht!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Löschen des Themas: ' . $e->getMessage()];
    }
}

// Get topics assigned to a teacher
function getTeacherTopics($teacherId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT t.*, s.name as subject_name,
               u.firstname as student_firstname, u.lastname as student_lastname, u.class as student_class
        FROM mpa_topics t
        JOIN subjects s ON t.subject_id = s.id
        JOIN users u ON t.user_id = u.id
        WHERE t.teacher_id = ?
        ORDER BY t.status ASC, t.submitted_at DESC
    ");
    $stmt->execute([$teacherId]);
    return $stmt->fetchAll();
}

// Approve a topic (teacher action)
function approveTopic($topicId, $teacherId) {
    $db = getDB();
    
    // Verify the topic is assigned to this teacher
    $stmt = $db->prepare("SELECT teacher_id FROM mpa_topics WHERE id = ?");
    $stmt->execute([$topicId]);
    $topic = $stmt->fetch();
    
    if (!$topic || $topic['teacher_id'] != $teacherId) {
        return ['success' => false, 'message' => 'Thema nicht gefunden oder keine Berechtigung.'];
    }
    
    try {
        $stmt = $db->prepare("UPDATE mpa_topics SET status = 'approved', rejection_reason = NULL WHERE id = ?");
        $stmt->execute([$topicId]);
        return ['success' => true, 'message' => 'Thema genehmigt!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Genehmigen: ' . $e->getMessage()];
    }
}

// Reject a topic (teacher action)
function rejectTopic($topicId, $teacherId, $reason) {
    $db = getDB();
    
    // Verify the topic is assigned to this teacher
    $stmt = $db->prepare("SELECT teacher_id FROM mpa_topics WHERE id = ?");
    $stmt->execute([$topicId]);
    $topic = $stmt->fetch();
    
    if (!$topic || $topic['teacher_id'] != $teacherId) {
        return ['success' => false, 'message' => 'Thema nicht gefunden oder keine Berechtigung.'];
    }
    
    try {
        $stmt = $db->prepare("UPDATE mpa_topics SET status = 'rejected', rejection_reason = ? WHERE id = ?");
        $stmt->execute([$reason, $topicId]);
        return ['success' => true, 'message' => 'Thema abgelehnt!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Ablehnen: ' . $e->getMessage()];
    }
}

// Admin: Add a new subject
function addSubject($name, $description, $shortDescription) {
    if (!isAdmin()) {
        return ['success' => false, 'message' => 'Keine Berechtigung.'];
    }
    
    $db = getDB();
    try {
        $stmt = $db->prepare("
            INSERT INTO subjects (name, description, short_description, active)
            VALUES (?, ?, ?, 1)
        ");
        $stmt->execute([$name, $description, $shortDescription]);
        return ['success' => true, 'message' => 'Fach erfolgreich hinzugefügt!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Hinzufügen: ' . $e->getMessage()];
    }
}

// Admin: Update a subject
function updateSubject($subjectId, $name, $description, $shortDescription, $active) {
    if (!isAdmin()) {
        return ['success' => false, 'message' => 'Keine Berechtigung.'];
    }
    
    $db = getDB();
    try {
        $stmt = $db->prepare("
            UPDATE subjects 
            SET name = ?, description = ?, short_description = ?, active = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $description, $shortDescription, $active, $subjectId]);
        return ['success' => true, 'message' => 'Fach erfolgreich aktualisiert!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Aktualisieren: ' . $e->getMessage()];
    }
}

// Admin: Delete a subject
function deleteSubject($subjectId) {
    if (!isAdmin()) {
        return ['success' => false, 'message' => 'Keine Berechtigung.'];
    }
    
    $db = getDB();
    
    // Check if there are topics with this subject
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM mpa_topics WHERE subject_id = ?");
    $stmt->execute([$subjectId]);
    $count = $stmt->fetch()['count'];
    
    if ($count > 0) {
        return ['success' => false, 'message' => 'Fach kann nicht gelöscht werden, da es bereits Themen enthält.'];
    }
    
    try {
        $stmt = $db->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->execute([$subjectId]);
        return ['success' => true, 'message' => 'Fach erfolgreich gelöscht!'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Fehler beim Löschen: ' . $e->getMessage()];
    }
}

// Get all subjects (for admin)
function getAllSubjects() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM subjects ORDER BY active DESC, name ASC");
    return $stmt->fetchAll();
}
?>
