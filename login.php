<?php
// quiz/admin/index.php (Dashboard)
require_once 'database.php';
include 'heather.php';

// Get statistics
$totalCategories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalBanners = $pdo->query("SELECT COUNT(*) FROM banners")->fetchColumn();
$publicCategories = $pdo->query("SELECT COUNT(*) FROM categories WHERE status = 'Public'")->fetchColumn();
$privateCategories = $pdo->query("SELECT COUNT(*) FROM categories WHERE status = 'Private'")->fetchColumn();
?>
<div class="dashboard-container">
    <h1 class="page-title">Dashboard</h1>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <div class="stat-info">
                <h3><?php echo $totalCategories; ?></h3>
                <p>Total Categories</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🖼️</div>
            <div class="stat-info">
                <h3><?php echo $totalBanners; ?></h3>
                <p>Total Banners</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🌍</div>
            <div class="stat-info">
                <h3><?php echo $publicCategories; ?></h3>
                <p>Public Categories</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🔒</div>
            <div class="stat-info">
                <h3><?php echo $privateCategories; ?></h3>
                <p>Private Categories</p>
            </div>
        </div>
    </div>
    <div class="recent-section">
        <h2>Recent Categories</h2>
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Category Title</th><th>Status</th><th>Positive Mark</th><th>Negative Mark</th></tr>
            </thead>
            <tbody>
                <?php
                $recent = $pdo->query("SELECT id, title, status, positive_mark, negative_mark FROM categories ORDER BY id DESC LIMIT 5");
                while($row = $recent->fetch(PDO::FETCH_ASSOC)):
                ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                    <td><span class="badge <?php echo $row['status'] == 'Public' ? 'badge-public' : 'badge-private'; ?>"><?php echo $row['status']; ?></span></td>
                    <td><?php echo $row['positive_mark']; ?></td>
                    <td><?php echo $row['negative_mark']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'footer.php'; ?>