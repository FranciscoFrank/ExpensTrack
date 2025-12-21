<?php
// php/expenses/delete_expense.php - Delete expense
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../database/config.php';

checkAuth();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /');
    exit();
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    $_SESSION['error'] = 'Invalid CSRF token';
    header('Location: /');
    exit();
}

$expense_id = intval($_POST['id'] ?? 0);
$user_id = getCurrentUserId();

// Safe redirect URL validation
$allowed_redirects = ['/', '/expenses/add', '/expenses'];
$redirect = $_POST['redirect'] ?? '/';
if (!in_array($redirect, $allowed_redirects)) {
    $redirect = '/';
}

if ($expense_id > 0) {
    try {
        $pdo = getDBConnection();

        $stmt = $pdo->prepare("SELECT id FROM expenses WHERE id = ? AND user_id = ?");
        $stmt->execute([$expense_id, $user_id]);

        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
            $stmt->execute([$expense_id, $user_id]);

            $_SESSION['success'] = 'Expense deleted successfully';
            header('Location: ' . $redirect);
            exit();
        } else {
            $_SESSION['error'] = 'Expense not found';
            header('Location: ' . $redirect);
            exit();
        }

    } catch (PDOException $e) {
        error_log("Delete expense error: " . $e->getMessage());
        $_SESSION['error'] = 'Error deleting expense';
        header('Location: ' . $redirect);
        exit();
    }
} else {
    header('Location: /');
    exit();
}
?>
