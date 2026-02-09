<?php
/**
 * Teacher Dashboard for MPA Topic Review
 * Teachers can view, approve, or reject topics assigned to them
 */

requireLogin();

if (!isTeacherRole() && !isAdmin()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit();
}

$teacherId = $_SESSION['user_id'];

// Handle topic approval/rejection
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_topic'])) {
        $topicId = intval($_POST['topic_id']);
        $result = approveTopic($topicId, $teacherId);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
    } elseif (isset($_POST['reject_topic'])) {
        $topicId = intval($_POST['topic_id']);
        $reason = sanitize($_POST['rejection_reason']);
        $result = rejectTopic($topicId, $teacherId, $reason);
        $message = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
    }
}

// Get topics assigned to this teacher
$assignedTopics = getTeacherTopics($teacherId);

// Organize topics by status
$pendingTopics = array_filter($assignedTopics, fn($t) => $t['status'] === 'pending');
$approvedTopics = array_filter($assignedTopics, fn($t) => $t['status'] === 'approved');
$rejectedTopics = array_filter($assignedTopics, fn($t) => $t['status'] === 'rejected');

// Statistics
$stats = [
    'total' => count($assignedTopics),
    'pending' => count($pendingTopics),
    'approved' => count($approvedTopics),
    'rejected' => count($rejectedTopics)
];
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-purple-500 to-indigo-600 rounded-xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold mb-2">
                    <i class="fas fa-chalkboard-teacher mr-2"></i>
                    Lehrkraft Dashboard - MPA Themen
                </h1>
                <p class="text-purple-100">Überprüfen und bewerten Sie eingereichte MPA-Themen</p>
            </div>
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

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm mb-1">Gesamt</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total']; ?></p>
                </div>
                <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-gray-500 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm mb-1">Ausstehend</p>
                    <p class="text-2xl font-bold text-amber-600"><?php echo $stats['pending']; ?></p>
                </div>
                <div class="w-12 h-12 bg-amber-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-clock text-amber-500 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm mb-1">Genehmigt</p>
                    <p class="text-2xl font-bold text-green-600"><?php echo $stats['approved']; ?></p>
                </div>
                <div class="w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm mb-1">Abgelehnt</p>
                    <p class="text-2xl font-bold text-red-600"><?php echo $stats['rejected']; ?></p>
                </div>
                <div class="w-12 h-12 bg-red-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-times-circle text-red-500 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="border-b border-gray-100">
            <nav class="flex -mb-px">
                <button onclick="switchTab('pending')" id="tab-pending" class="tab-button active px-6 py-4 text-sm font-medium border-b-2 border-amber-500 text-amber-600">
                    <i class="fas fa-clock mr-2"></i>Ausstehend (<?php echo $stats['pending']; ?>)
                </button>
                <button onclick="switchTab('approved')" id="tab-approved" class="tab-button px-6 py-4 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                    <i class="fas fa-check-circle mr-2"></i>Genehmigt (<?php echo $stats['approved']; ?>)
                </button>
                <button onclick="switchTab('rejected')" id="tab-rejected" class="tab-button px-6 py-4 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times-circle mr-2"></i>Abgelehnt (<?php echo $stats['rejected']; ?>)
                </button>
            </nav>
        </div>

        <!-- Pending Topics -->
        <div id="tab-content-pending" class="tab-content p-6">
            <?php if (empty($pendingTopics)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Keine ausstehenden Themen</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($pendingTopics as $topic): ?>
                    <div class="border border-amber-200 bg-amber-50 rounded-xl p-5">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($topic['topic_title']); ?></h3>
                                    <span class="px-2 py-1 bg-amber-100 text-amber-700 rounded-full text-xs font-semibold">
                                        Thema <?php echo $topic['topic_number']; ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-4 text-sm text-gray-600 mb-3">
                                    <span><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($topic['student_firstname'] . ' ' . $topic['student_lastname']); ?></span>
                                    <?php if ($topic['student_class']): ?>
                                    <span><i class="fas fa-users mr-1"></i><?php echo htmlspecialchars($topic['student_class']); ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-book mr-1"></i><?php echo htmlspecialchars($topic['subject_name']); ?></span>
                                    <span><i class="fas fa-calendar mr-1"></i><?php echo formatDateTime($topic['submitted_at']); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white rounded-lg p-4 mb-4">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2">Beschreibung:</h4>
                            <p class="text-gray-700 text-sm whitespace-pre-line"><?php echo htmlspecialchars($topic['topic_description']); ?></p>
                        </div>

                        <div class="flex gap-3">
                            <form method="POST" class="inline">
                                <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                                <button type="submit" name="approve_topic" 
                                        class="btn btn-sm bg-green-500 hover:bg-green-600 text-white"
                                        onclick="return confirm('Thema genehmigen?')">
                                    <i class="fas fa-check mr-1"></i>Genehmigen
                                </button>
                            </form>
                            <button onclick="showRejectModal(<?php echo $topic['id']; ?>, '<?php echo htmlspecialchars($topic['topic_title'], ENT_QUOTES); ?>')" 
                                    class="btn btn-sm bg-red-500 hover:bg-red-600 text-white">
                                <i class="fas fa-times mr-1"></i>Ablehnen
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Approved Topics -->
        <div id="tab-content-approved" class="tab-content p-6 hidden">
            <?php if (empty($approvedTopics)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Keine genehmigten Themen</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($approvedTopics as $topic): ?>
                    <div class="border border-green-200 bg-green-50 rounded-xl p-5">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($topic['topic_title']); ?></h3>
                                    <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">
                                        <i class="fas fa-check mr-1"></i>Genehmigt
                                    </span>
                                </div>
                                <div class="flex items-center gap-4 text-sm text-gray-600 mb-3">
                                    <span><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($topic['student_firstname'] . ' ' . $topic['student_lastname']); ?></span>
                                    <?php if ($topic['student_class']): ?>
                                    <span><i class="fas fa-users mr-1"></i><?php echo htmlspecialchars($topic['student_class']); ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-book mr-1"></i><?php echo htmlspecialchars($topic['subject_name']); ?></span>
                                </div>
                                <div class="bg-white rounded-lg p-3">
                                    <p class="text-gray-700 text-sm whitespace-pre-line"><?php echo htmlspecialchars($topic['topic_description']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Rejected Topics -->
        <div id="tab-content-rejected" class="tab-content p-6 hidden">
            <?php if (empty($rejectedTopics)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Keine abgelehnten Themen</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($rejectedTopics as $topic): ?>
                    <div class="border border-red-200 bg-red-50 rounded-xl p-5">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($topic['topic_title']); ?></h3>
                                    <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs font-semibold">
                                        <i class="fas fa-times mr-1"></i>Abgelehnt
                                    </span>
                                </div>
                                <div class="flex items-center gap-4 text-sm text-gray-600 mb-3">
                                    <span><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($topic['student_firstname'] . ' ' . $topic['student_lastname']); ?></span>
                                    <?php if ($topic['student_class']): ?>
                                    <span><i class="fas fa-users mr-1"></i><?php echo htmlspecialchars($topic['student_class']); ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-book mr-1"></i><?php echo htmlspecialchars($topic['subject_name']); ?></span>
                                </div>
                                <div class="bg-white rounded-lg p-3 mb-3">
                                    <p class="text-gray-700 text-sm whitespace-pre-line"><?php echo htmlspecialchars($topic['topic_description']); ?></p>
                                </div>
                                <?php if ($topic['rejection_reason']): ?>
                                <div class="bg-red-100 border border-red-200 rounded-lg p-3">
                                    <h4 class="text-sm font-semibold text-red-800 mb-1">Ablehnungsgrund:</h4>
                                    <p class="text-red-700 text-sm whitespace-pre-line"><?php echo htmlspecialchars($topic['rejection_reason']); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div id="rejectModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Thema ablehnen</h3>
        <p class="text-sm text-gray-600 mb-4">Thema: <span id="rejectTopicTitle" class="font-semibold"></span></p>
        
        <form method="POST">
            <input type="hidden" name="topic_id" id="rejectTopicId">
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Grund der Ablehnung *</label>
                <textarea name="rejection_reason" required rows="4" 
                          placeholder="Bitte erläutern Sie, warum das Thema abgelehnt wird..."
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"></textarea>
            </div>
            
            <div class="flex gap-3">
                <button type="submit" name="reject_topic" class="btn btn-sm bg-red-500 hover:bg-red-600 text-white flex-1">
                    <i class="fas fa-times mr-1"></i>Ablehnen
                </button>
                <button type="button" onclick="closeRejectModal()" class="btn btn-secondary btn-sm flex-1">
                    Abbrechen
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function switchTab(tabName) {
    // Update buttons
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active', 'border-amber-500', 'text-amber-600', 'border-green-500', 'text-green-600', 'border-red-500', 'text-red-600');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    
    const btn = document.getElementById('tab-' + tabName);
    btn.classList.add('active');
    btn.classList.remove('border-transparent', 'text-gray-500');
    
    if (tabName === 'pending') {
        btn.classList.add('border-amber-500', 'text-amber-600');
    } else if (tabName === 'approved') {
        btn.classList.add('border-green-500', 'text-green-600');
    } else if (tabName === 'rejected') {
        btn.classList.add('border-red-500', 'text-red-600');
    }
    
    // Update content
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    
    document.getElementById('tab-content-' + tabName).classList.remove('hidden');
}

function showRejectModal(topicId, topicTitle) {
    document.getElementById('rejectTopicId').value = topicId;
    document.getElementById('rejectTopicTitle').textContent = topicTitle;
    document.getElementById('rejectModal').classList.remove('hidden');
    document.getElementById('rejectModal').classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
    document.getElementById('rejectModal').classList.remove('flex');
    document.body.style.overflow = 'auto';
}

// Close modal on backdrop click
document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRejectModal();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRejectModal();
    }
});
</script>
