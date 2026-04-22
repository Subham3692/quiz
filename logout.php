<?php
// quiz/admin/feedback.php
require_once 'database.php';
include 'heather.php';

$message = '';
$error = '';

// Handle status update
if (isset($_POST['update_status']) && isset($_POST['feedback_id']) && isset($_POST['status'])) {
    $feedback_id = (int)$_POST['feedback_id'];
    $status = $_POST['status'];
    $admin_reply = trim($_POST['admin_reply'] ?? '');
    
    $stmt = $pdo->prepare("UPDATE feedback SET status = ?, admin_reply = ? WHERE id = ?");
    if ($stmt->execute([$status, $admin_reply, $feedback_id])) {
        $message = "Feedback status updated successfully!";
    } else {
        $error = "Update failed!";
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM feedback WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = "Feedback deleted successfully!";
    } else {
        $error = "Delete failed!";
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Build query
$query = "SELECT * FROM feedback ORDER BY 
    CASE status 
        WHEN 'pending' THEN 1 
        WHEN 'read' THEN 2 
        WHEN 'replied' THEN 3 
        WHEN 'resolved' THEN 4 
    END, id DESC";
$params = [];

if ($status_filter) {
    $query = "SELECT * FROM feedback WHERE status = ? ORDER BY id DESC";
    $params = [$status_filter];
}
if ($type_filter) {
    $query = "SELECT * FROM feedback WHERE type = ? ORDER BY id DESC";
    $params = [$type_filter];
}
if ($status_filter && $type_filter) {
    $query = "SELECT * FROM feedback WHERE status = ? AND type = ? ORDER BY id DESC";
    $params = [$status_filter, $type_filter];
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_feedback = $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
$pending_feedback = $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'pending'")->fetchColumn();
$avg_rating = $pdo->query("SELECT AVG(rating) FROM feedback WHERE rating IS NOT NULL")->fetchColumn();
?>
<div class="content-card">
    <h1 class="page-title">💬 Feedback Management</h1>
    
    <?php if ($message): ?>
        <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <!-- Summary Cards -->
    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-icon">📋</div>
            <div class="summary-info">
                <h3><?php echo $total_feedback; ?></h3>
                <p>Total Feedback</p>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">⏳</div>
            <div class="summary-info">
                <h3><?php echo $pending_feedback; ?></h3>
                <p>Pending</p>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">⭐</div>
            <div class="summary-info">
                <h3><?php echo round($avg_rating, 1); ?></h3>
                <p>Avg Rating</p>
            </div>
        </div>
    </div>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="" class="filter-form">
            <div class="filter-group">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="read" <?php echo $status_filter == 'read' ? 'selected' : ''; ?>>Read</option>
                    <option value="replied" <?php echo $status_filter == 'replied' ? 'selected' : ''; ?>>Replied</option>
                    <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                </select>
            </div>
            <div class="filter-group">
                <select name="type">
                    <option value="">All Types</option>
                    <option value="feedback" <?php echo $type_filter == 'feedback' ? 'selected' : ''; ?>>Feedback</option>
                    <option value="complaint" <?php echo $type_filter == 'complaint' ? 'selected' : ''; ?>>Complaint</option>
                    <option value="suggestion" <?php echo $type_filter == 'suggestion' ? 'selected' : ''; ?>>Suggestion</option>
                    <option value="bug" <?php echo $type_filter == 'bug' ? 'selected' : ''; ?>>Bug Report</option>
                </select>
            </div>
            <button type="submit" class="btn-filter">🔍 Filter</button>
            <a href="feedback.php" class="btn-reset">🔄 Reset</a>
        </form>
    </div>
    
    <!-- Feedback Table -->
    <div class="table-responsive">
        <table class="data-table full-width">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Phone</th>
                    <th>Type</th>
                    <th>Subject</th>
                    <th>Rating</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($feedbacks) > 0): ?>
                    <?php foreach ($feedbacks as $fb): ?>
                        <tr>
                            <td><?php echo $fb['id']; ?></td>
                            <td><?php echo htmlspecialchars($fb['username']); ?></td>
                            <td><?php echo htmlspecialchars($fb['phonenumber']); ?></td>
                            <td>
                                <?php 
                                    $type_icons = ['feedback' => '💬', 'complaint' => '⚠️', 'suggestion' => '💡', 'bug' => '🐛'];
                                    echo $type_icons[$fb['type']] . ' ' . ucfirst($fb['type']);
                                ?>
                            </td>
                            <td class="subject-cell"><?php echo htmlspecialchars(substr($fb['subject'], 0, 40)) . (strlen($fb['subject']) > 40 ? '...' : ''); ?></td>
                            <td>
                                <?php if ($fb['rating']): ?>
                                    <?php echo str_repeat('⭐', $fb['rating']); ?>
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $fb['status']; ?>">
                                    <?php echo ucfirst($fb['status']); ?>
                                </span>
                             </span>
                            <td><?php echo date('d M Y', strtotime($fb['created_at'])); ?></td>
                            <td class="action-buttons">
                                <button onclick="viewFeedback(<?php echo $fb['id']; ?>, '<?php echo addslashes($fb['subject']); ?>', '<?php echo addslashes($fb['message']); ?>', '<?php echo addslashes($fb['admin_reply']); ?>', '<?php echo $fb['status']; ?>', '<?php echo $fb['username']; ?>', '<?php echo $fb['phonenumber']; ?>', '<?php echo $fb['type']; ?>', <?php echo $fb['rating'] ?? 0; ?>)" class="btn-view">👁️ View</button>
                                <a href="?delete=<?php echo $fb['id']; ?>" class="btn-delete" onclick="return confirm('Delete this feedback?')">🗑️ Delete</a>
                            </span>
                        </span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align:center;">No feedback found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View/Reply Modal -->
<div id="feedbackModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <span class="modal-close" onclick="closeModal()">&times;</span>
        <div class="modal-body">
            <h2>📋 Feedback Details</h2>
            <div id="modalContent"></div>
        </div>
    </div>
</div>

<style>
.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}
.summary-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}
.summary-icon {
    font-size: 2rem;
    background: #eef2ff;
    width: 55px;
    height: 55px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}
.summary-info h3 {
    font-size: 1.5rem;
    color: #1e293b;
    margin-bottom: 5px;
}
.filter-bar {
    background: white;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 25px;
}
.filter-form {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: flex-end;
}
.filter-group {
    flex: 1;
    min-width: 150px;
}
.filter-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}
.btn-view {
    background: #6366f1;
    color: white;
    padding: 5px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.75rem;
}
.status-badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
}
.status-pending { background: #fef3c7; color: #92400e; }
.status-read { background: #dbeafe; color: #1e40af; }
.status-replied { background: #dcfce7; color: #15803d; }
.status-resolved { background: #d1fae5; color: #065f46; }
.subject-cell {
    max-width: 200px;
    word-wrap: break-word;
}
.feedback-detail {
    margin-bottom: 15px;
    padding: 10px;
    background: #f8fafc;
    border-radius: 10px;
}
.feedback-detail label {
    font-weight: 600;
    color: #64748b;
    font-size: 0.75rem;
    display: block;
    margin-bottom: 5px;
}
.feedback-detail p {
    color: #1e293b;
    margin: 0;
}
.status-select {
    padding: 8px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    width: 100%;
    margin-bottom: 10px;
}
.admin-reply-textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    font-family: inherit;
    resize: vertical;
    margin-bottom: 15px;
}
.btn-update {
    background: #10b981;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    cursor: pointer;
    width: 100%;
}
</style>

<script>
function viewFeedback(id, subject, message, adminReply, status, username, phone, type, rating) {
    const modal = document.getElementById('feedbackModal');
    const modalContent = document.getElementById('modalContent');
    
    const typeLabels = {
        'feedback': '💬 Feedback',
        'complaint': '⚠️ Complaint',
        'suggestion': '💡 Suggestion',
        'bug': '🐛 Bug Report'
    };
    
    let ratingHtml = '';
    if (rating > 0) {
        ratingHtml = `<div class="feedback-detail"><label>⭐ Rating</label><p>${'⭐'.repeat(rating)}</p></div>`;
    }
    
    modalContent.innerHTML = `
        <div class="feedback-detail">
            <label>👤 User</label>
            <p>${escapeHtml(username)} (${escapeHtml(phone)})</p>
        </div>
        <div class="feedback-detail">
            <label>📋 Type</label>
            <p>${typeLabels[type] || type}</p>
        </div>
        <div class="feedback-detail">
            <label>📝 Subject</label>
            <p>${escapeHtml(subject)}</p>
        </div>
        <div class="feedback-detail">
            <label>💬 Message</label>
            <p>${escapeHtml(message).replace(/\n/g, '<br>')}</p>
        </div>
        ${ratingHtml}
        <form method="POST" action="">
            <input type="hidden" name="feedback_id" value="${id}">
            <div class="feedback-detail">
                <label>📊 Status</label>
                <select name="status" class="status-select">
                    <option value="pending" ${status === 'pending' ? 'selected' : ''}>Pending</option>
                    <option value="read" ${status === 'read' ? 'selected' : ''}>Read</option>
                    <option value="replied" ${status === 'replied' ? 'selected' : ''}>Replied</option>
                    <option value="resolved" ${status === 'resolved' ? 'selected' : ''}>Resolved</option>
                </select>
            </div>
            <div class="feedback-detail">
                <label>✏️ Admin Reply</label>
                <textarea name="admin_reply" class="admin-reply-textarea" rows="4" placeholder="Type your reply here...">${escapeHtml(adminReply || '')}</textarea>
            </div>
            <button type="submit" name="update_status" class="btn-update">💾 Update & Save Reply</button>
        </form>
    `;
    
    modal.style.display = 'flex';
}

function closeModal() {
    const modal = document.getElementById('feedbackModal');
    modal.style.display = 'none';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('feedbackModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php include 'footer.php'; ?>