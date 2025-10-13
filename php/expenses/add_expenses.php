<?php
// php/expenses/add_expense.php - Додавання нової витрати
session_start();
require_once '../database/config.php';

checkAuth();

$error = '';
$success = '';

$categories = [
    'Їжа',
    'Транспорт',
    'Комунальні',
    'Розваги',
    'Одяг',
    'Здоров\'я',
    'Освіта',
    'Інше'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $expense_date = $_POST['expense_date'] ?? '';
    $user_id = getCurrentUserId();

    if ($amount <= 0) {
        $error = 'Сума повинна бути більше 0';
    } elseif (empty($category)) {
        $error = 'Оберіть категорію';
    } elseif (empty($expense_date)) {
        $error = 'Оберіть дату витрати';
    } else {
        try {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare("
                INSERT INTO expenses (user_id, amount, category, description, expense_date) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $amount, $category, $description, $expense_date]);

            $success = 'Витрату успішно додано!';

            $_POST = [];

        } catch (PDOException $e) {
            $error = 'Помилка додавання витрати: ' . $e->getMessage();
        }
    }
}

try {
    $pdo = getDBConnection();
    $user_id = getCurrentUserId();

    $stmt = $pdo->prepare("
        SELECT * FROM expenses 
        WHERE user_id = ? 
        ORDER BY expense_date DESC, created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $recent_expenses = $stmt->fetchAll();

} catch (PDOException $e) {
    $recent_expenses = [];
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Додати витрату - Трекер витрат</title>
    <link rel="stylesheet" href="../../css/styles.min.css">
</head>
<body>
<div class="container">
    <header class="header">
        <h1>Додати витрату</h1>
        <nav>
            <a href="../../index.php" class="btn btn-secondary">Головна</a>
            <a href="../login/logout.php" class="btn btn-danger">Вийти</a>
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

            <form method="POST" action="add_expenses.php" class="expense-form">
                <div class="form-group">
                    <label for="amount">Сума (₴):</label>
                    <input type="number" id="amount" name="amount"
                           step="0.01" min="0.01"
                           value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="category">Категорія:</label>
                    <select id="category" name="category" required>
                        <option value="">Оберіть категорію</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>"
                                <?= (isset($_POST['category']) && $_POST['category'] === $cat) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="expense_date">Дата:</label>
                    <input type="date" id="expense_date" name="expense_date"
                           value="<?= htmlspecialchars($_POST['expense_date'] ?? date('Y-m-d')) ?>"
                           max="<?= date('Y-m-d') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="description">Опис (необов'язково):</label>
                    <textarea id="description" name="description"
                              rows="3" maxlength="500"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Додати витрату</button>
            </form>
        </div>

        <?php if (!empty($recent_expenses)): ?>
            <div class="recent-expenses">
                <h2>Останні витрати</h2>
                <div class="expenses-list">
                    <?php foreach ($recent_expenses as $expense): ?>
                        <div class="expense-item">
                            <div class="expense-info">
                                <span class="expense-category"><?= htmlspecialchars($expense['category']) ?></span>
                                <span class="expense-date"><?= date('d.m.Y', strtotime($expense['expense_date'])) ?></span>
                            </div>
                            <div class="expense-details">
                                <?php if ($expense['description']): ?>
                                    <p class="expense-description"><?= htmlspecialchars($expense['description']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="expense-amount">
                                <?= number_format($expense['amount'], 2) ?> ₴
                            </div>
                            <div class="expense-actions">
                                <a href="delete_expenses.php?id=<?= $expense['id'] ?>"
                                   class="btn btn-small btn-danger"
                                   onclick="return confirm('Видалити цю витрату?')">Видалити</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>