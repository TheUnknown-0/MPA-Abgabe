<?php
/**
 * MPA Themen Einreichung
 * Seite für Schüler zum Einreichen ihrer MPA-Themen
 */

requireLogin();

$submissionStatus = getSubmissionStatus();
$submissionStart = getSetting('submission_start');
$submissionEnd = getSetting('submission_end');
$maxTopics = intval(getSetting('max_topics_per_student', 3));
$teacherSelectionEnabled = isTeacherSelectionEnabled();

// Get user's existing topics
$userTopics = getUserTopics($_SESSION['user_id']);
$userTopicsCount = count($userTopics);

// Get available subjects and teachers
$subjects = getActiveSubjects();
$teachers = getTeachers();

// Handle form submission
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($submissionStatus !== 'open') {
        $message = ['type' => 'error', 'text' => 'Die Einreichung ist derzeit nicht möglich.'];
    } elseif (isset($_POST['submit_topic'])) {
        // Submit new topic
        $topicNumber = intval($_POST['topic_number']);
        $subjectId = intval($_POST['subject_id']);
        $teacherId = $teacherSelectionEnabled && !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : null;
        $topicTitle = sanitize($_POST['topic_title']);
        $topicDescription = sanitize($_POST['topic_description']);
        
        $result = submitTopic($_SESSION['user_id'], $topicNumber, $subjectId, $teacherId, $topicTitle, $topicDescription);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
        
        if ($result['success']) {
            // Refresh topics
            $userTopics = getUserTopics($_SESSION['user_id']);
            $userTopicsCount = count($userTopics);
        }
    } elseif (isset($_POST['update_topic'])) {
        // Update existing topic
        $topicId = intval($_POST['topic_id']);
        $subjectId = intval($_POST['subject_id']);
        $teacherId = $teacherSelectionEnabled && !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : null;
        $topicTitle = sanitize($_POST['topic_title']);
        $topicDescription = sanitize($_POST['topic_description']);
        
        $result = updateTopic($topicId, $_SESSION['user_id'], $subjectId, $teacherId, $topicTitle, $topicDescription);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
        
        if ($result['success']) {
            $userTopics = getUserTopics($_SESSION['user_id']);
        }
    } elseif (isset($_POST['delete_topic'])) {
        // Delete topic
        $topicId = intval($_POST['topic_id']);
        $result = deleteTopic($topicId, $_SESSION['user_id']);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
        
        if ($result['success']) {
            $userTopics = getUserTopics($_SESSION['user_id']);
            $userTopicsCount = count($userTopics);
        }
    }
}

// Organize topics by number
$topicsByNumber = [];
foreach ($userTopics as $topic) {
    $topicsByNumber[$topic['topic_number']] = $topic;
}
?>

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold mb-2">MPA Themen einreichen</h1>
                <p class="text-blue-100">Reichen Sie Ihre <?php echo $maxTopics; ?> MPA-Themen ein</p>
            </div>
            <?php if ($submissionStatus === 'open'): ?>
            <div class="bg-white bg-opacity-20 rounded-lg px-4 py-2">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                    <span class="text-sm font-semibold">Einreichung offen</span>
                </div>
                <p class="text-xs text-blue-100 mt-1">bis <?php echo formatDateTime($submissionEnd); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status Banner -->
    <?php if ($submissionStatus === 'upcoming'): ?>
        <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl">
            <div class="flex items-center">
                <i class="fas fa-clock text-amber-600 mr-3 text-xl"></i>
                <div>
                    <h3 class="font-semibold text-amber-800">Einreichung startet bald</h3>
                    <p class="text-sm text-amber-600">Ab <?php echo formatDateTime($submissionStart); ?></p>
                </div>
            </div>
        </div>
    <?php elseif ($submissionStatus === 'closed'): ?>
        <div class="bg-red-50 border border-red-200 p-4 rounded-xl">
            <div class="flex items-center">
                <i class="fas fa-lock text-red-600 mr-3 text-xl"></i>
                <div>
                    <h3 class="font-semibold text-red-800">Einreichung geschlossen</h3>
                    <p class="text-sm text-red-600">Endete am <?php echo formatDateTime($submissionEnd); ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Progress -->
    <div class="bg-white rounded-xl border border-gray-100 p-5">
        <h3 class="text-sm font-semibold text-gray-800 mb-3">Ihr Fortschritt</h3>
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs text-gray-500">Eingereichte Themen</span>
            <span class="text-xs font-semibold text-gray-700">
                <?php echo $userTopicsCount; ?> / <?php echo $maxTopics; ?>
            </span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-2">
            <?php $progress = ($maxTopics > 0) ? ($userTopicsCount / $maxTopics * 100) : 0; ?>
            <div class="bg-blue-500 h-2 rounded-full transition-all" 
                 style="width: <?php echo min($progress, 100); ?>%"></div>
        </div>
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

    <!-- Topics Grid -->
    <div class="grid grid-cols-1 gap-6">
        <?php for ($i = 1; $i <= $maxTopics; $i++): 
            $hasTopic = isset($topicsByNumber[$i]);
            $topic = $hasTopic ? $topicsByNumber[$i] : null;
        ?>
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-gray-800">Thema <?php echo $i; ?></h3>
                <?php if ($hasTopic): ?>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                        <?php 
                        if ($topic['status'] === 'approved') echo 'bg-green-100 text-green-700';
                        elseif ($topic['status'] === 'rejected') echo 'bg-red-100 text-red-700';
                        else echo 'bg-amber-100 text-amber-700';
                        ?>">
                        <i class="fas fa-<?php 
                            if ($topic['status'] === 'approved') echo 'check';
                            elseif ($topic['status'] === 'rejected') echo 'times';
                            else echo 'clock';
                        ?> mr-1"></i>
                        <?php 
                        if ($topic['status'] === 'approved') echo 'Genehmigt';
                        elseif ($topic['status'] === 'rejected') echo 'Abgelehnt';
                        else echo 'Ausstehend';
                        ?>
                    </span>
                <?php else: ?>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                        <i class="fas fa-circle mr-1"></i>Noch nicht eingereicht
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($hasTopic): ?>
                <!-- Existing Topic Display -->
                <div class="space-y-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-600 uppercase">Fach</label>
                        <p class="text-gray-800"><?php echo htmlspecialchars($topic['subject_name']); ?></p>
                    </div>
                    <?php if ($teacherSelectionEnabled && $topic['teacher_firstname']): ?>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 uppercase">Lehrkraft</label>
                        <p class="text-gray-800"><?php echo htmlspecialchars($topic['teacher_firstname'] . ' ' . $topic['teacher_lastname']); ?></p>
                    </div>
                    <?php endif; ?>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 uppercase">Titel</label>
                        <p class="text-gray-800 font-medium"><?php echo htmlspecialchars($topic['topic_title']); ?></p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-600 uppercase">Beschreibung</label>
                        <p class="text-gray-700 text-sm"><?php echo nl2br(htmlspecialchars($topic['topic_description'])); ?></p>
                    </div>
                    
                    <?php if ($topic['status'] === 'rejected' && $topic['rejection_reason']): ?>
                    <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                        <label class="text-xs font-semibold text-red-700 uppercase">Ablehnungsgrund</label>
                        <p class="text-red-700 text-sm mt-1"><?php echo nl2br(htmlspecialchars($topic['rejection_reason'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($submissionStatus === 'open' && $topic['status'] !== 'approved'): ?>
                    <div class="flex gap-2 pt-3 border-t border-gray-200">
                        <button onclick="editTopic(<?php echo $i; ?>)" class="btn btn-secondary btn-sm">
                            <i class="fas fa-edit mr-1"></i>Bearbeiten
                        </button>
                        <form method="POST" class="inline" onsubmit="return confirm('Thema wirklich löschen?')">
                            <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                            <button type="submit" name="delete_topic" class="btn btn-sm bg-red-100 text-red-700 hover:bg-red-200">
                                <i class="fas fa-trash mr-1"></i>Löschen
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Edit Form (hidden by default) -->
                <div id="edit-form-<?php echo $i; ?>" class="hidden space-y-4 pt-4 border-t border-gray-200 mt-4">
                    <form method="POST">
                        <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                        <input type="hidden" name="topic_number" value="<?php echo $i; ?>">
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Fach *</label>
                                <select name="subject_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Fach wählen...</option>
                                    <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo $subject['id'] == $topic['subject_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($subject['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <?php if ($teacherSelectionEnabled): ?>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Lehrkraft (Optional)</label>
                                <select name="teacher_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Keine Auswahl...</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>" <?php echo $teacher['id'] == $topic['teacher_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($teacher['firstname'] . ' ' . $teacher['lastname']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Thementitel *</label>
                                <input type="text" name="topic_title" required maxlength="500" 
                                       value="<?php echo htmlspecialchars($topic['topic_title']); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Beschreibung *</label>
                                <textarea name="topic_description" required rows="4" 
                                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($topic['topic_description']); ?></textarea>
                            </div>

                            <div class="flex gap-2">
                                <button type="submit" name="update_topic" class="btn btn-primary btn-sm">
                                    <i class="fas fa-save mr-1"></i>Speichern
                                </button>
                                <button type="button" onclick="cancelEdit(<?php echo $i; ?>)" class="btn btn-secondary btn-sm">
                                    Abbrechen
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

            <?php else: ?>
                <!-- New Topic Form -->
                <?php if ($submissionStatus === 'open'): ?>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="topic_number" value="<?php echo $i; ?>">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Fach *</label>
                        <select name="subject_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Fach wählen...</option>
                            <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>">
                                <?php echo htmlspecialchars($subject['name']); ?> - <?php echo htmlspecialchars($subject['short_description']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($teacherSelectionEnabled): ?>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Lehrkraft (Optional)</label>
                        <select name="teacher_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">Keine Auswahl...</option>
                            <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>">
                                <?php echo htmlspecialchars($teacher['firstname'] . ' ' . $teacher['lastname']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Sie können optional eine Lehrkraft für dieses Thema auswählen</p>
                    </div>
                    <?php endif; ?>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Thementitel *</label>
                        <input type="text" name="topic_title" required maxlength="500" 
                               placeholder="z.B. Die Auswirkungen des Klimawandels auf..."
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Beschreibung *</label>
                        <textarea name="topic_description" required rows="4" 
                                  placeholder="Beschreiben Sie Ihr Thema und Ihre geplante Vorgehensweise..."
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>

                    <button type="submit" name="submit_topic" class="btn btn-primary">
                        <i class="fas fa-paper-plane mr-2"></i>Thema einreichen
                    </button>
                </form>
                <?php else: ?>
                <div class="text-center py-8 text-gray-400">
                    <i class="fas fa-lock text-3xl mb-2"></i>
                    <p class="text-sm">Einreichung derzeit nicht möglich</p>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>

    <!-- Info Box -->
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-5">
        <h4 class="font-semibold text-blue-900 mb-3 flex items-center">
            <i class="fas fa-info-circle mr-2"></i>
            Hinweise zur MPA-Einreichung
        </h4>
        <ul class="space-y-2 text-sm text-blue-800">
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Sie müssen <?php echo $maxTopics; ?> verschiedene Themen für Ihre MPA einreichen.</span>
            </li>
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Wählen Sie für jedes Thema ein Fach aus, in dem Sie arbeiten möchten.</span>
            </li>
            <?php if ($teacherSelectionEnabled): ?>
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Die Auswahl einer Lehrkraft ist optional und kann später noch geändert werden.</span>
            </li>
            <?php endif; ?>
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Genehmigte Themen können nicht mehr bearbeitet oder gelöscht werden.</span>
            </li>
            <li class="flex items-start">
                <i class="fas fa-check text-blue-500 mr-2 mt-0.5"></i>
                <span>Bei Ablehnung erhalten Sie einen Grund und können das Thema überarbeiten.</span>
            </li>
        </ul>
    </div>
</div>

<script>
function editTopic(topicNumber) {
    // Hide display, show form
    const container = document.getElementById('edit-form-' + topicNumber);
    if (container) {
        container.classList.remove('hidden');
        // Scroll to form
        container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function cancelEdit(topicNumber) {
    const container = document.getElementById('edit-form-' + topicNumber);
    if (container) {
        container.classList.add('hidden');
    }
}
</script>
