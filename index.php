<?php
// quiz/admin/banner.php
require_once 'database.php';
include 'heather.php';

$message = '';
$error = '';

// Create uploads directory if not exists
$upload_dir = __DIR__ . '/uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Delete banner and its image
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get image filename before deleting
    $stmt = $pdo->prepare("SELECT image FROM banners WHERE id = ?");
    $stmt->execute([$id]);
    $banner = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($banner && $banner['image']) {
        $image_path = $upload_dir . $banner['image'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM banners WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = "Banner deleted successfully!";
    } else {
        $error = "Delete failed!";
    }
}

// Edit fetch
$editBanner = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE id = ?");
    $stmt->execute([$id]);
    $editBanner = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle image upload function
function uploadImage($file, $upload_dir, $old_image = null) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return $old_image;
    }
    
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        return false;
    }
    
    // Delete old image if exists
    if ($old_image && file_exists($upload_dir . $old_image)) {
        unlink($upload_dir . $old_image);
    }
    
    $new_filename = time() . '_' . uniqid() . '.' . $ext;
    $destination = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $new_filename;
    }
    
    return false;
}

// Add/Update with image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $link = trim($_POST['link']);
    $old_image = $_POST['old_image'] ?? null;
    
    // Handle image upload
    $image_filename = uploadImage($_FILES['banner_image'], $upload_dir, $old_image);
    
    if ($image_filename === false && isset($_FILES['banner_image']['error']) && $_FILES['banner_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error = "Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP";
    } else {
        if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
            // Update
            $id = (int)$_POST['edit_id'];
            if ($image_filename) {
                $stmt = $pdo->prepare("UPDATE banners SET title = ?, image = ?, link = ? WHERE id = ?");
                $stmt->execute([$title, $image_filename, $link, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE banners SET title = ?, link = ? WHERE id = ?");
                $stmt->execute([$title, $link, $id]);
            }
            $message = "Banner updated successfully!";
            $editBanner = null;
        } else {
            // Insert
            if (!$image_filename) {
                $error = "Please select an image for the banner!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO banners (title, image, link) VALUES (?, ?, ?)");
                if ($stmt->execute([$title, $image_filename, $link])) {
                    $message = "Banner added successfully!";
                } else {
                    $error = "Add failed!";
                }
            }
        }
    }
}

$banners = $pdo->query("SELECT * FROM banners ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="content-card">
    <h1 class="page-title">Banner Management</h1>
    <?php if ($message): ?>
        <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <div class="form-card">
        <h3><?php echo $editBanner ? 'Edit Banner' : 'Add New Banner'; ?></h3>
        <form method="POST" action="" class="banner-form" enctype="multipart/form-data">
            <?php if ($editBanner): ?>
                <input type="hidden" name="edit_id" value="<?php echo $editBanner['id']; ?>">
                <input type="hidden" name="old_image" value="<?php echo $editBanner['image']; ?>">
            <?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Banner Title *</label>
                    <input type="text" name="title" value="<?php echo $editBanner ? htmlspecialchars($editBanner['title']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Banner Image *</label>
                    <input type="file" name="banner_image" accept="image/*" <?php echo !$editBanner ? 'required' : ''; ?>>
                    <?php if ($editBanner && $editBanner['image']): ?>
                        <div class="current-image">
                            <p>Current Image:</p>
                            <img src="uploads/<?php echo htmlspecialchars($editBanner['image']); ?>" width="100" style="border-radius: 8px;">
                            <small>Leave empty to keep current image</small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Banner Link (optional)</label>
                    <input type="url" name="link" value="<?php echo $editBanner ? htmlspecialchars($editBanner['link']) : ''; ?>" placeholder="https://example.com">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?php echo $editBanner ? 'Update Banner' : 'Add Banner'; ?></button>
                <?php if ($editBanner): ?>
                    <a href="banner.php" class="btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <div class="table-responsive">
        <table class="data-table full-width">
            <thead>
                <tr><th>SI NO</th><th>Banner title</th><th>Banner image</th><th>Banner link</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php $sn = 1; foreach ($banners as $banner): ?>
                <tr>
                    <td><?php echo $sn++; ?></td>
                    <td><?php echo htmlspecialchars($banner['title']); ?></td>
                    <td class="image-cell">
                        <?php if ($banner['image']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($banner['image']); ?>" width="60" height="40" style="object-fit: cover; border-radius: 6px;">
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($banner['link'] ?: 'N/A'); ?></td>
                    <td class="action-buttons">
                        <a href="?edit=<?php echo $banner['id']; ?>" class="btn-edit">Edit</a>
                        <a href="?delete=<?php echo $banner['id']; ?>" class="btn-delete" onclick="return confirm('Delete this banner?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($banners) == 0): ?>
                <tr><td colspan="5" style="text-align:center;">No banners added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'footer.php'; ?>