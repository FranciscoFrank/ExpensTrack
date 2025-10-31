<?php
// php/database/add_indexes.php - Додає додаткові індекси для оптимізації

if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1' && $_SERVER['REMOTE_ADDR'] !== '172.17.176.1') {
    die('Access denied');
}

define('MIGRATION_KEY', 'mY_s3cR3t_K3y_x9z2024!');

if (!isset($_GET['key']) || $_GET['key'] !== MIGRATION_KEY) {
    die('Invalid migration key');
}

require_once 'config.php';

try {
    $pdo = getDBConnection();

    echo "<h2>Додаємо індекси для оптимізації...</h2>";

    // Перевіряємо чи існують індекси і додаємо якщо немає

    // Складений індекс для запитів user_id + expense_date
    try {
        $pdo->exec("CREATE INDEX idx_user_expense_date ON expenses(user_id, expense_date)");
        echo "✓ Додано складений індекс idx_user_expense_date (user_id, expense_date)<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "- Індекс idx_user_expense_date вже існує<br>";
        } else {
            echo "✗ Помилка при створенні idx_user_expense_date: " . $e->getMessage() . "<br>";
        }
    }

    // Складений індекс для запитів user_id + category
    try {
        $pdo->exec("CREATE INDEX idx_user_category ON expenses(user_id, category)");
        echo "✓ Додано складений індекс idx_user_category (user_id, category)<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "- Індекс idx_user_category вже існує<br>";
        } else {
            echo "✗ Помилка при створенні idx_user_category: " . $e->getMessage() . "<br>";
        }
    }

    // Складений індекс для запитів user_id + expense_date + category (для all_expenses.php)
    try {
        $pdo->exec("CREATE INDEX idx_user_date_category ON expenses(user_id, expense_date, category)");
        echo "✓ Додано складений індекс idx_user_date_category (user_id, expense_date, category)<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "- Індекс idx_user_date_category вже існує<br>";
        } else {
            echo "✗ Помилка при створенні idx_user_date_category: " . $e->getMessage() . "<br>";
        }
    }

    // Індекс для сортування created_at
    try {
        $pdo->exec("CREATE INDEX idx_created_at ON expenses(created_at)");
        echo "✓ Додано індекс idx_created_at<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "- Індекс idx_created_at вже існує<br>";
        } else {
            echo "✗ Помилка при створенні idx_created_at: " . $e->getMessage() . "<br>";
        }
    }

    // FULLTEXT індекс для пошуку по description (для майбутньої функціональності)
    try {
        $pdo->exec("CREATE FULLTEXT INDEX idx_description_fulltext ON expenses(description)");
        echo "✓ Додано FULLTEXT індекс idx_description_fulltext для пошуку<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "- FULLTEXT індекс idx_description_fulltext вже існує<br>";
        } else {
            echo "✗ Помилка при створенні idx_description_fulltext: " . $e->getMessage() . "<br>";
        }
    }

    echo "<br><h3>✓✓✓ Міграція завершена!</h3>";
    echo "<p>Тепер можна видалити цей файл або заборонити доступ до нього.</p>";

    // Показуємо всі індекси таблиці expenses
    echo "<br><h3>Поточні індекси таблиці expenses:</h3>";
    $stmt = $pdo->query("SHOW INDEX FROM expenses");
    $indexes = $stmt->fetchAll();

    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Table</th><th>Key_name</th><th>Column_name</th><th>Index_type</th></tr>";
    foreach ($indexes as $index) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($index['Table']) . "</td>";
        echo "<td>" . htmlspecialchars($index['Key_name']) . "</td>";
        echo "<td>" . htmlspecialchars($index['Column_name']) . "</td>";
        echo "<td>" . htmlspecialchars($index['Index_type']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (PDOException $e) {
    die("Помилка: " . $e->getMessage());
}
?>
