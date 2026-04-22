<?php
// quiz/admin/result.php
require_once 'database.php';
include 'heather.php';

$message = '';
$error = '';

// Handle Delete result
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM quiz_results WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = "Result deleted successfully!";
    } else {
        $error = "Delete failed!";
    }
}

// Handle Bulk Delete
if (isset($_POST['bulk_delete']) && isset($_POST['selected_ids'])) {
    $selected_ids = $_POST['selected_ids'];
    if (count($selected_ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM quiz_results WHERE id IN ($placeholders)");
        if ($stmt->execute($selected_ids)) {
            $message = count($selected_ids) . " results deleted successfully!";
        } else {
            $error = "Bulk delete failed!";
        }
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$sort_order = isset($_GET['order']) && $_GET['order'] == 'ASC' ? 'ASC' : 'DESC';

// Build query
$query = "SELECT r.*, u.username, u.phonenumber 
          FROM quiz_results r 
          JOIN quiz_users u ON r.user_id = u.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.phonenumber LIKE ? OR r.category_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($category_filter > 0) {
    $query .= " AND r.category_id = ?";
    $params[] = $category_filter;
}

// Add sorting
$allowed_sort = ['id', 'username', 'category_name', 'obtained_marks', 'total_marks', 'created_at'];
if (in_array($sort_by, $allowed_sort)) {
    if ($sort_by == 'username') {
        $query .= " ORDER BY u.username $sort_order";
    } else {
        $query .= " ORDER BY r.$sort_by $sort_order";
    }
} else {
    $query .= " ORDER BY r.id DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all categories for filter dropdown
$categories = $pdo->query("SELECT id, title FROM categories ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary statistics
$total_results = count($results);
$total_obtained = 0;
$total_possible = 0;
$total_correct = 0;
$total_wrong = 0;

foreach ($results as $r) {
    $total_obtained += $r['obtained_marks'];
    $total_possible += $r['total_marks'];
    $total_correct += $r['correct_answers'];
    $total_wrong += $r['wrong_answers'];
}
$overall_percentage = $total_possible > 0 ? ($total_obtained / $total_possible) * 100 : 0;
?>
<div class="content-card">
    <h1 class="page-title">📊 Quiz Results Management</h1>
    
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
                <h3><?php echo $total_results; ?></h3>
                <p>Total Results</p>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">⭐</div>
            <div class="summary-info">
                <h3><?php echo round($total_obtained, 2); ?></h3>
                <p>Total Marks Obtained</p>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">🎯</div>
            <div class="summary-info">
                <h3><?php echo round($overall_percentage, 1); ?>%</h3>
                <p>Overall Average</p>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">✅</div>
            <div class="summary-info">
                <h3><?php echo $total_correct; ?></h3>
                <p>Total Correct</p>
            </div>
        </div>
    </div>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="" class="filter-form">
            <div class="filter-group">
                <input type="text" name="search" placeholder="Search by user or category..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="filter-group">
                <select name="category">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <select name="sort">
                    <option value="id" <?php echo $sort_by == 'id' ? 'selected' : ''; ?>>Sort by ID</option>
                    <option value="username" <?php echo $sort_by == 'username' ? 'selected' : ''; ?>>Sort by User</option>
                    <option value="category_name" <?php echo $sort_by == 'category_name' ? 'selected' : ''; ?>>Sort by Category</option>
                    <option value="obtained_marks" <?php echo $sort_by == 'obtained_marks' ? 'selected' : ''; ?>>Sort by Score</option>
                    <option value="created_at" <?php echo $sort_by == 'created_at' ? 'selected' : ''; ?>>Sort by Date</option>
                </select>
            </div>
            <div class="filter-group">
                <select name="order">
                    <option value="DESC" <?php echo $sort_order == 'DESC' ? 'selected' : ''; ?>>Descending</option>
                    <option value="ASC" <?php echo $sort_order == 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                </select>
            </div>
            <button type="submit" class="btn-filter">🔍 Filter</button>
            <a href="result.php" class="btn-reset">🔄 Reset</a>
        </form>
    </div>
    
    <!-- Bulk Delete Form -->
    <form method="POST" action="" id="bulkDeleteForm" onsubmit="return confirm('Are you sure you want to delete selected results?')">
        <div class="bulk-actions">
            <button type="submit" name="bulk_delete" class="btn-bulk-delete" id="bulkDeleteBtn" style="display: none;">🗑️ Delete Selected</button>
            <button type="button" class="btn-select-all" onclick="selectAll()">✅ Select All</button>
            <button type="button" class="btn-deselect-all" onclick="deselectAll()">❌ Deselect All</button>
        </div>
        
        <div class="table-responsive">
            <table class="data-table full-width">
                <thead>
                    <tr>
                        <th width="40"><input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll()"></th>
                        <th>ID</th>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Category</th>
                        <th>Questions</th>
                        <th>Attempted</th>
                        <th>Correct</th>
                        <th>Wrong</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Time</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($results) > 0): ?>
                        <?php foreach ($results as $result): 
                            $percentage = ($result['obtained_marks'] / $result['total_marks']) * 100;
                            $percentage_class = '';
                            if ($percentage >= 70) {
                                $percentage_class = 'high';
                            } elseif ($percentage >= 40) {
                                $percentage_class = 'medium';
                            } else {
                                $percentage_class = 'low';
                            }
                            
                            // Format time
                            $minutes = floor($result['total_time'] / 60);
                            $seconds = $result['total_time'] % 60;
                            $time_taken = sprintf("%02d:%02d", $minutes, $seconds);
                        ?>
                            <tr>
                                <td><input type="checkbox" name="selected_ids[]" value="<?php echo $result['id']; ?>" class="result-checkbox"></td>
                                <td><?php echo $result['id']; ?></td>
                                <td><?php echo htmlspecialchars($result['username']); ?></td>
                                <td><?php echo htmlspecialchars($result['phonenumber']); ?></td>
                                <td><?php echo htmlspecialchars($result['category_name']); ?></td>
                                <td><?php echo $result['total_questions']; ?></td>
                                <td><?php echo $result['attempted_questions']; ?></td>
                                <td class="correct-text"><?php echo $result['correct_answers']; ?></td>
                                <td class="wrong-text"><?php echo $result['wrong_answers']; ?></td>
                                <td><?php echo $result['obtained_marks']; ?> / <?php echo $result['total_marks']; ?></td>
                                <td>
                                    <span class="percentage-badge <?php echo $percentage_class; ?>">
                                        <?php echo round($percentage, 1); ?>%
                                    </span>
                                </td>
                                <td><?php echo $time_taken; ?></td>
                                <td><?php echo date('d M Y, H:i', strtotime($result['created_at'])); ?></td>
                                <td class="action-buttons">
                                    <a href="?delete=<?php echo $result['id']; ?>" class="btn-delete" onclick="return confirm('Delete this result?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="14" style="text-align:center;">No results found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
    
    <!-- Export Button -->
    <div class="export-section">
        <button onclick="exportToCSV()" class="btn-export">📥 Export to CSV</button>
    </div>
</div>

<style>
/* Summary Cards */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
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
.summary-info p {
    color: #64748b;
    font-size: 0.8rem;
}

/* Filter Bar */
.filter-bar {
    background: white;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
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
.filter-group label {
    display: block;
    font-size: 0.75rem;
    color: #64748b;
    margin-bottom: 5px;
}
.filter-group input, .filter-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    font-size: 0.9rem;
}
.btn-filter, .btn-reset {
    padding: 10px 20px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    font-weight: 500;
}
.btn-filter {
    background: #6366f1;
    color: white;
}
.btn-reset {
    background: #f1f5f9;
    color: #64748b;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

/* Bulk Actions */
.bulk-actions {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    align-items: center;
}
.btn-bulk-delete {
    background: #dc2626;
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
}
.btn-select-all, .btn-deselect-all {
    background: #f1f5f9;
    color: #1e293b;
    border: none;
    padding: 8px 20px;
    border-radius: 8px;
    cursor: pointer;
}

/* Table Styles */
.data-table th, .data-table td {
    padding: 12px 10px;
    font-size: 0.85rem;
}
.correct-text {
    color: #10b981;
    font-weight: 600;
}
.wrong-text {
    color: #ef4444;
    font-weight: 600;
}
.percentage-badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-block;
}
.percentage-badge.high {
    background: #dcfce7;
    color: #15803d;
}
.percentage-badge.medium {
    background: #fed7aa;
    color: #9a3412;
}
.percentage-badge.low {
    background: #fee2e2;
    color: #b91c1c;
}

/* Export Section */
.export-section {
    margin-top: 25px;
    text-align: right;
}
.btn-export {
    background: #10b981;
    color: white;
    border: none;
    padding: 10px 25px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 500;
}

/* Responsive */
@media (max-width: 1200px) {
    .data-table {
        font-size: 0.75rem;
    }
    .data-table th, .data-table td {
        padding: 8px 6px;
    }
}
@media (max-width: 768px) {
    .filter-form {
        flex-direction: column;
    }
    .filter-group {
        width: 100%;
    }
    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<script>
// Select All functionality
function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const checkboxes = document.querySelectorAll('.result-checkbox');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    if (selectAllCheckbox.checked) {
        bulkDeleteBtn.style.display = 'inline-block';
    } else {
        bulkDeleteBtn.style.display = 'none';
    }
}

function selectAll() {
    const checkboxes = document.querySelectorAll('.result-checkbox');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    if (selectAllCheckbox) selectAllCheckbox.checked = true;
    if (bulkDeleteBtn) bulkDeleteBtn.style.display = 'inline-block';
}

function deselectAll() {
    const checkboxes = document.querySelectorAll('.result-checkbox');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    if (selectAllCheckbox) selectAllCheckbox.checked = false;
    if (bulkDeleteBtn) bulkDeleteBtn.style.display = 'none';
}

// Show/hide bulk delete button based on checkbox selection
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.result-checkbox');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    
    if (checkboxes.length > 0 && bulkDeleteBtn) {
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                let anyChecked = false;
                checkboxes.forEach(cb => {
                    if (cb.checked) anyChecked = true;
                });
                bulkDeleteBtn.style.display = anyChecked ? 'inline-block' : 'none';
            });
        });
    }
});

// Export to CSV
function exportToCSV() {
    const table = document.querySelector('.data-table');
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    // Get headers (skip checkbox column)
    const headers = [];
    const headerCells = rows[0].querySelectorAll('th');
    for (let i = 1; i < headerCells.length; i++) {
        headers.push(headerCells[i].innerText);
    }
    csv.push(headers.join(','));
    
    // Get data rows
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.querySelectorAll('td');
        if (cells.length > 0) {
            const rowData = [];
            // Skip checkbox column (index 0)
            for (let j = 1; j < cells.length; j++) {
                let text = cells[j].innerText;
                // Remove percentage badge span text if exists
                text = text.replace(/\n/g, ' ').trim();
                rowData.push('"' + text + '"');
            }
            csv.push(rowData.join(','));
        }
    }
    
    // Download CSV
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'quiz_results_' + new Date().toISOString().slice(0,19) + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>

<?php include 'footer.php'; ?>