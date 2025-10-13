<?php
// php/expenses/delete_expense.php - Видалення витрати
session_start();
require_once '../database/config.php';

checkAuth();

$expense_id = intval($_GET['id'] ?? 0);
$user_id = getCurrentUserId();

if ($expense_id > 0) {
    try {
        $pdo = getDBConnection();

        $stmt = $pdo->prepare("SELECT id FROM expenses WHERE id = ? AND user_id = ?");
        $stmt->execute([$expense_id, $user_id]);

        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
            $stmt->execute([$expense_id, $user_id]);

            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'add_expenses.php') . '?deleted=1');
            exit();
        } else {
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'add_expenses.php') . '?error=notfound');
            exit();
        }

    } catch (PDOException $e) {
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'add_expenses.php') . '?error=db');
        exit();
    }
} else {
    header('Location: add_expenses.php');
    exit();
}
?>