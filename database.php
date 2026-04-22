<?php
// quiz/admin/category.php
require_once 'database.php';
include 'heather.php';

$message = '';
$error = '';

// Create uploads directory if not exists
$upload_dir = __DIR__ . '/uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Delete category and its image
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get image filename before deleting
    $stmt = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($category && $category['image']) {
        $image_path = $upload_dir . $category['image'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = "Category deleted successfully!";
    } else {
        $error = "Delete failed!";
    }
}

// Handle form submit (Add/Edit)
$editData = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle image upload function
function uploadCategoryImage($file, $upload_dir, $old_image = null) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return $old_image;
    }
    
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $positive_mark = (float)$_POST['positive_mark'];
    $negative_mark = (float)$_POST['negative_mark'];
    $status = $_POST['status'];
    $old_image = $_POST['old_image'] ?? null;
    
    // Handle image upload
    $image_filename = uploadCategoryImage($_FILES['category_image'], $upload_dir, $old_image);
    
    if ($image_filename === false && isset($_FILES['category_image']['error']) && $_FILES['category_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error = "Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP, SVG";
    } else {
        if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
            // Update
            $id = (int)$_POST['edit_id'];
            if ($image_filename) {
                $stmt = $pdo->prepare("UPDATE categories SET title = ?, image = ?, positive_mark = ?, negative_mark = ?, status = ? WHERE id = ?");
                $stmt->execute([$title, $image_filename, $positive_mark, $negative_mark, $status, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE categories SET title = ?, positive_mark = ?, negative_mark = ?, status = ? WHERE id = ?");
                $stmt->execute([$title, $positive_mark, $negative_mark, $status, $id]);
            }
            $message = "Category updated successfully!";
            $editData = null;
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO categories (title, image, positive_mark, negative_mark, status) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$title, $image_filename ?: null, $positive_mark, $negative_mark, $status])) {
                $message = "Category added successfully!";
            } else {
                $error = "Add failed!";
            }
        }
    }
}

// Fetch all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="content-card">
    <h1 class="page-title">Quiz Category Management</h1>
    
    <?php if ($message): ?>
        <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <div class="form-card">
        <h3><?php echo $editData ? 'Edit Category' : 'Add New Category'; ?></h3>
        <form method="POST" action="" class="category-form" enctype="multipart/form-data">
            <?php if ($editData): ?>
                <input type="hidden" name="edit_id" value="<?php echo $editData['id']; ?>">
                <input type="hidden" name="old_image" value="<?php echo $editData['image']; ?>">
            <?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Category Title *</label>
                    <input type="text" name="title" value="<?php echo $editData ? htmlspecialchars($editData['title']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Category Image</label>
                    <input type="file" name="category_image" accept="image/*">
                    <?php if ($editData && $editData['image']): ?>
                        <div class="current-image">
                            <p>Current Image:</p>
                            <img src="uploads/<?php echo htmlspecialchars($editData['image']); ?>" width="80" height="80" style="object-fit: cover; border-radius: 50%;">
                            <small>Leave empty to keep current image</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Positive Mark</label>
                    <input type="number" step="0.25" name="positive_mark" value="<?php echo $editData ? $editData['positive_mark'] : '1'; ?>" required>
                </div>
                <div class="form-group">
                    <label>Negative Mark</label>
                    <input type="number" step="0.25" name="negative_mark" value="<?php echo $editData ? $editData['negative_mark'] : '0'; ?>" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Public" <?php echo ($editData && $editData['status'] == 'Public') ? 'selected' : ''; ?>>Public</option>
                        <option value="Private" <?php echo ($editData && $editData['status'] == 'Private') ? 'selected' : ''; ?>>Private</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?php echo $editData ? 'Update Category' : 'Add Category'; ?></button>
                <?php if ($editData): ?>
                    <a href="category.php" class="btn-secondary">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <div class="table-responsive">
        <table class="data-table full-width">
            <thead>
                <tr><th>SI NO</th><th>Category Title</th><th>Category image</th><th>positive mark</th><th>negative mark</th><th>status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php $sn = 1; foreach ($categories as $cat): ?>
                <tr>
                    <td><?php echo $sn++; ?></td>
                    <td><?php echo htmlspecialchars($cat['title']); ?></td>
                    <td class="image-cell">
                        <?php if ($cat['image']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($cat['image']); ?>" width="50" height="50" style="object-fit: cover; border-radius: 50%;">
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td><?php echo $cat['positive_mark']; ?></td>
                    <td><?php echo $cat['negative_mark']; ?></td>
                    <td><span class="badge <?php echo $cat['status'] == 'Public' ? 'badge-public' : 'badge-private'; ?>"><?php echo $cat['status']; ?></span></td>
                    <td class="action-buttons">
                        <a href="?edit=<?php echo $cat['id']; ?>" class="btn-edit">Edit</a>
                        <a href="?delete=<?php echo $cat['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($categories) == 0): ?>
                <tr><td colspan="7" style="text-align:center;">No categories found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'footer.php'; ?>