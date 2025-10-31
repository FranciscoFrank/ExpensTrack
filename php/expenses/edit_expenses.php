<?php
// php/expenses/edit_expense.php - Edit expense
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/../helpers/categories.php';

checkAuth();

$error = '';
$success = '';
$expense = null;

// Get categories from database
$categories = getCategoryNames();

$expense_id = intval($_GET['id'] ?? 0);
$user_id = getCurrentUserId();

// Load expense
if ($expense_id > 0) {
    try {
        $pdo = getDBConnection();

        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
        $stmt->execute([$expense_id, $user_id]);
        $expense = $stmt->fetch();

        if (!$expense) {
            header('Location: ../../index.php?error=notfound');
            exit();
        }
    } catch (PDOException $e) {
        header('Location: ../../index.php?error=db');
        exit();
    }
} else {
    header('Location: ../../index.php');
    exit();
}

// Handle edit form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid CSRF token. Please try again.';
    } else {
        $amount = floatval($_POST['amount'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $expense_date = $_POST['expense_date'] ?? '';

        if ($amount <= 0) {
            $error = 'Amount must be greater than 0';
        } elseif (empty($category)) {
            $error = 'Please select a category';
        } elseif (empty($expense_date)) {
            $error = 'Please select expense date';
        } else {
        try {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare("
                UPDATE expenses
                SET amount = ?, category = ?, description = ?, expense_date = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$amount, $category, $description, $expense_date, $expense_id, $user_id]);

            $success = 'Expense updated successfully!';

            // Reload expense data
            $stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
            $stmt->execute([$expense_id, $user_id]);
            $expense = $stmt->fetch();

        } catch (PDOException $e) {
            error_log("Edit expense error: " . $e->getMessage());
            $error = 'Error updating expense. Please try later.';
        }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense - Expense Tracker</title>
    <link rel="stylesheet" href="../../css/styles.min.css">
</head>
<body>
<div class="container">
    <header class="header">
        <h1>Edit Expense</h1>
        <nav>
            <a href="../../index.php" class="btn btn-secondary">Home</a>
            <a href="../categories/manage_categories.php" class="btn btn-secondary">Categories</a>
            <a href="all_expenses.php" class="btn btn-primary">All Expenses</a>
            <a href="add_expenses.php" class="btn btn-primary">Add Expense</a>
            <a href="../login/logout.php" class="btn btn-danger">Logout</a>
        </nav>
    </header>

    <div class="content">
        <div class="form-container">
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="edit_expenses.php?id=<?= $expense_id ?>" class="expense-form">
                <?= getCSRFField() ?>

                <div class="form-group">
                    <label for="amount">Amount (₴):</label>
                    <input type="number" id="amount" name="amount"
                           step="0.01" min="0.01"
                           value="<?= htmlspecialchars($expense['amount']) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="category">Category:</label>
                    <select id="category" name="category" required>
                        <option value="">Select category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>"
                                <?= ($expense['category'] === $cat) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="expense_date">Date:</label>
                    <input type="date" id="expense_date" name="expense_date"
                           value="<?= htmlspecialchars($expense['expense_date']) ?>"
                           max="<?= date('Y-m-d') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="description">Description (optional):</label>
                    <textarea id="description" name="description"
                              rows="3" maxlength="500"><?= htmlspecialchars($expense['description']) ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="../../index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <div class="expense-details">
            <h3>Expense Information</h3>
            <p><strong>Created:</strong> <?= date('d.m.Y H:i', strtotime($expense['created_at'])) ?></p>
            <p><strong>ID:</strong> #<?= $expense['id'] ?></p>
        </div>
    </div>
</div>
</body>
</html>
