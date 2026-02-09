<?php
/**
 * Admin Subject Management
 * Page for admins to add, edit, and delete subjects for MPA
 */

requireAdmin();

$message = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_subject'])) {
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        $shortDescription = sanitize($_POST['short_description']);
        
        $result = addSubject($name, $description, $shortDescription);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
    } elseif (isset($_POST['update_subject'])) {
        $subjectId = intval($_POST['subject_id']);
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        $shortDescription = sanitize($_POST['short_description']);
        $active = isset($_POST['active']) ? 1 : 0;
        
        $result = updateSubject($subjectId, $name, $description, $shortDescription, $active);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
    } elseif (isset($_POST['delete_subject'])) {
        $subjectId = intval($_POST['subject_id']);
        $result = deleteSubject($subjectId);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
    } elseif (isset($_POST['toggle_teacher_selection'])) {
        $enabled = isset($_POST['enable_teacher_selection']) ? '1' : '0';
        updateSetting('enable_teacher_selection', $enabled);
        $message = ['type' => 'success', 'text' => 'Einstellung gespeichert!'];
    }
}

// Get all subjects
$subjects = getAllSubjects();

// Get current settings
$teacherSelectionEnabled = isTeacherSelectionEnabled();

// Count topics per subject
$db = getDB();
$stmt = $db->query("
    SELECT subject_id, COUNT(*) as count 
    FROM mpa_topics 
    GROUP BY subject_id
");
$topicCounts = [];
while ($row = $stmt->fetch()) {
    $topicCounts[$row['subject_id']] = $row['count'];
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-xl p-6 text-white">
        <h1 class="text-2xl font-bold mb-2">
            <i class="fas fa-book mr-2"></i>
            Fächerverwaltung - MPA
        </h1>
        <p class="text-indigo-100">Verwalten Sie die verfügbaren Fächer für MPA-Einreichungen</p>
    </div>

    <?php if ($message): ?>
    <div class="animate-pulse">
        <?php if ($message['type'] === 'success'): ?>
            <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-emerald-500 mr-3"></i>
                    <p class="text-emerald-700 text-sm"><?php echo $message['text']; ?></p>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-red-50 border border-red-200 p-4 rounded-xl">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                    <p class="text-red-700 text-sm"><?php echo $message['text']; ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Settings Section -->
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4">
            <i class="fas fa-cog text-gray-500 mr-2"></i>
            Einstellungen
        </h2>
        
        <form method="POST" class="space-y-4">
            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                <div class="flex-1">
                    <h3 class="font-semibold text-gray-800">Lehrkraftauswahl aktivieren</h3>
                    <p class="text-sm text-gray-600">Erlaubt Schülern, eine Lehrkraft bei der Themeneinreichung auszuwählen</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="enable_teacher_selection" class="sr-only peer" 
                           <?php echo $teacherSelectionEnabled ? 'checked' : ''; ?>>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                </label>
            </div>
            
            <button type="submit" name="toggle_teacher_selection" class="btn btn-primary btn-sm">
                <i class="fas fa-save mr-1"></i>Einstellungen speichern
            </button>
        </form>
    </div>

    <!-- Add New Subject Form -->
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4">
            <i class="fas fa-plus-circle text-green-500 mr-2"></i>
            Neues Fach hinzufügen
        </h2>
        
        <form method="POST" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Fachname *</label>
                    <input type="text" name="name" required maxlength="255" 
                           placeholder="z.B. Mathematik"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Kurzbeschreibung *</label>
                    <input type="text" name="short_description" required maxlength="500" 
                           placeholder="z.B. Zahlen, Formeln und logisches Denken"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Beschreibung</label>
                <textarea name="description" rows="3" 
                          placeholder="Ausführliche Beschreibung des Fachs..."
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            
            <button type="submit" name="add_subject" class="btn btn-primary">
                <i class="fas fa-plus mr-2"></i>Fach hinzufügen
            </button>
        </form>
    </div>

    <!-- Subjects List -->
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4">
            <i class="fas fa-list text-blue-500 mr-2"></i>
            Alle Fächer (<?php echo count($subjects); ?>)
        </h2>
        
        <?php if (empty($subjects)): ?>
            <div class="text-center py-12">
                <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">Keine Fächer vorhanden</p>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($subjects as $subject): 
                    $topicCount = $topicCounts[$subject['id']] ?? 0;
                ?>
                <div class="border border-gray-200 rounded-xl p-4 hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="font-bold text-gray-800"><?php echo htmlspecialchars($subject['name']); ?></h3>
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    <?php echo $subject['active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'; ?>">
                                    <?php echo $subject['active'] ? 'Aktiv' : 'Inaktiv'; ?>
                                </span>
                                <?php if ($topicCount > 0): ?>
                                <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-semibold">
                                    <i class="fas fa-clipboard-list mr-1"></i><?php echo $topicCount; ?> Themen
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <p class="text-sm text-gray-600 mb-1"><?php echo htmlspecialchars($subject['short_description']); ?></p>
                            
                            <?php if ($subject['description']): ?>
                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($subject['description']); ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex gap-2 ml-4">
                            <button onclick="editSubject(<?php echo $subject['id']; ?>)" 
                                    class="btn btn-secondary btn-sm">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($topicCount === 0): ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Fach wirklich löschen?')">
                                <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                <button type="submit" name="delete_subject" class="btn btn-sm bg-red-100 text-red-700 hover:bg-red-200">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <button disabled class="btn btn-sm bg-gray-100 text-gray-400 cursor-not-allowed" 
                                    title="Kann nicht gelöscht werden (hat Themen)">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Edit Form (hidden by default) -->
                    <div id="edit-form-<?php echo $subject['id']; ?>" class="hidden mt-4 pt-4 border-t border-gray-200">
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Fachname *</label>
                                    <input type="text" name="name" required maxlength="255" 
                                           value="<?php echo htmlspecialchars($subject['name']); ?>"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Kurzbeschreibung *</label>
                                    <input type="text" name="short_description" required maxlength="500" 
                                           value="<?php echo htmlspecialchars($subject['short_description']); ?>"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Beschreibung</label>
                                <textarea name="description" rows="3" 
                                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($subject['description']); ?></textarea>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" name="active" id="active-<?php echo $subject['id']; ?>" 
                                       <?php echo $subject['active'] ? 'checked' : ''; ?>
                                       class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500">
                                <label for="active-<?php echo $subject['id']; ?>" class="ml-2 text-sm text-gray-700">
                                    Fach ist aktiv (für Schüler sichtbar)
                                </label>
                            </div>
                            
                            <div class="flex gap-2">
                                <button type="submit" name="update_subject" class="btn btn-primary btn-sm">
                                    <i class="fas fa-save mr-1"></i>Speichern
                                </button>
                                <button type="button" onclick="cancelEdit(<?php echo $subject['id']; ?>)" 
                                        class="btn btn-secondary btn-sm">
                                    Abbrechen
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Info Box -->
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-5">
        <h4 class="font-semibold text-blue-900 mb-3 flex items-center">
            <i class="fas fa-info-circle mr-2"></i>
            Hinweise zur Fächerverwaltung
        </h4>
        <ul class="space-y-2 text-sm text-blue-800">
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Nur aktive Fächer werden Schülern bei der Themeneinreichung angezeigt.</span>
            </li>
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Fächer mit bereits eingereichten Themen können nicht gelöscht werden.</span>
            </li>
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Sie können Fächer deaktivieren, um sie für neue Einreichungen zu sperren.</span>
            </li>
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Die Lehrkraftauswahl ist optional und kann jederzeit aktiviert/deaktiviert werden.</span>
            </li>
        </ul>
    </div>
</div>

<script>
function editSubject(subjectId) {
    const form = document.getElementById('edit-form-' + subjectId);
    if (form) {
        form.classList.remove('hidden');
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function cancelEdit(subjectId) {
    const form = document.getElementById('edit-form-' + subjectId);
    if (form) {
        form.classList.add('hidden');
    }
}
</script>
