<?php
require_once __DIR__ . '/../init.php';
// php/categories/manage_categories.php - Manage categories

require_once '../database/config.php';
require_once '../helpers/categories.php';

checkAuth();

$error = '';
$success = '';

// Handle category addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid CSRF token. Please try again.';
    } elseif ($_POST['action'] === 'add') {
        $name = trim($_POST['name'] ?? '');
        $color = trim($_POST['color'] ?? '#667eea');
        $icon = trim($_POST['icon'] ?? '');

        if (empty($name)) {
            $error = 'Category name is required';
        } else {
            if (addCategory($name, $color, $icon)) {
                $success = 'Category added successfully!';
            } else {
                $error = 'Failed to add category. It may already exist.';
            }
        }
    } elseif ($_POST['action'] === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $color = trim($_POST['color'] ?? '#667eea');
        $icon = trim($_POST['icon'] ?? '');

        if (empty($name) || $id === 0) {
            $error = 'Invalid data';
        } else {
            if (updateCategory($id, $name, $color, $icon)) {
                $success = 'Category updated successfully!';
            } else {
                $error = 'Failed to update category';
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);

        if ($id === 0) {
            $error = 'Invalid category ID';
        } else {
            if (deleteCategory($id)) {
                $success = 'Category deleted successfully!';
            } else {
                $error = 'Failed to delete category';
            }
        }
    }
}

$categories = getCategories();
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Expense Tracker</title>
    <link rel="stylesheet" href="../../css/styles.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
<div class="container">
    <header class="header">
        <div>
            <h1>Manage Categories</h1>
            <p class="header-subtitle">Hello, <?= htmlspecialchars($username) ?>!</p>
        </div>
        <nav>
            <a href="../../index.php" class="btn btn-secondary">Home</a>
            <a href="../expenses/all_expenses.php" class="btn btn-primary">All Expenses</a>
            <a href="../expenses/add_expenses.php" class="btn btn-primary">Add Expense</a>
            <a href="../login/logout.php" class="btn btn-danger">Logout</a>
        </nav>
    </header>

    <div class="content">
        <!-- Add New Category Form -->
        <div class="form-container">
            <h2>Add New Category</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="manage_categories.php" class="expense-form">
                <?= getCSRFField() ?>
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="name">Category Name:</label>
                    <input type="text" id="name" name="name" required maxlength="50">
                </div>

                <div class="form-group">
                    <label for="color">Color:</label>
                    <div class="color-picker-wrapper">
                        <input type="color" id="color" name="color" value="#667eea" class="color-picker">
                        <span id="color-value">#667eea</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="icon">Icon (Font Awesome class):</label>
                    <input type="text" id="icon" name="icon" placeholder="e.g., utensils, car, house" maxlength="50">
                    <small>Leave empty for default icon</small>
                </div>

                <button type="submit" class="btn btn-primary">Add Category</button>
            </form>
        </div>

        <!-- Existing Categories -->
        <div class="recent-expenses">
            <h2>Existing Categories</h2>

            <?php if (empty($categories)): ?>
                <p>No categories found. Add your first category!</p>
            <?php else: ?>
                <div class="category-table">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-row">
                            <div>
                                <span class="category-preview" style="background: <?= htmlspecialchars($category['color']) ?>"></span>
                            </div>
                            <div>
                                <strong><?= htmlspecialchars($category['name']) ?></strong>
                                <?php if ($category['icon']): ?>
                                    <i class="fa-solid fa-<?= htmlspecialchars($category['icon']) ?>"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <input type="color" value="<?= htmlspecialchars($category['color']) ?>"
                                       class="color-picker"
                                       data-id="<?= $category['id'] ?>"
                                       data-name="<?= htmlspecialchars($category['name']) ?>"
                                       data-icon="<?= htmlspecialchars($category['icon'] ?? '') ?>"
                                       onchange="updateCategoryColor(this)">
                            </div>
                            <div>
                                <code><?= htmlspecialchars($category['color']) ?></code>
                            </div>
                            <div class="category-actions">
                                <form method="POST" action="manage_categories.php" onsubmit="return confirm('Delete this category? All expenses will be moved to \'Інше\'')">
                                    <?= getCSRFField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $category['id'] ?>">
                                    <button type="submit" class="btn btn-small btn-danger">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Update color value display
document.getElementById('color').addEventListener('input', function() {
    document.getElementById('color-value').textContent = this.value;
});

// Update category color on change
function updateCategoryColor(input) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'manage_categories.php';

    const fields = {
        csrf_token: '<?= generateCSRFToken() ?>',
        action: 'update',
        id: input.dataset.id,
        name: input.dataset.name,
        color: input.value,
        icon: input.dataset.icon
    };

    for (const [key, value] of Object.entries(fields)) {
        const hiddenField = document.createElement('input');
        hiddenField.type = 'hidden';
        hiddenField.name = key;
        hiddenField.value = value;
        form.appendChild(hiddenField);
    }

    document.body.appendChild(form);
    form.submit();
}
</script>
</body>
</html>
