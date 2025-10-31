<?php
require_once __DIR__ . '/../init.php';
// php/expenses/export_expenses.php - Експорт витрат в CSV/Excel

require_once '../database/config.php';

checkAuth();

$user_id = getCurrentUserId();
$format = $_GET['format'] ?? 'csv';

// Фільтри (такі ж як в all_expenses.php)
$category_filter = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = trim($_GET['search'] ?? '');

try {
    $pdo = getDBConnection();

    // Будуємо WHERE умову
    $where_conditions = ["user_id = ?"];
    $params = [$user_id];

    if ($category_filter) {
        $where_conditions[] = "category = ?";
        $params[] = $category_filter;
    }

    if ($date_from) {
        $where_conditions[] = "expense_date >= ?";
        $params[] = $date_from;
    }

    if ($date_to) {
        $where_conditions[] = "expense_date <= ?";
        $params[] = $date_to;
    }

    if ($search) {
        $where_conditions[] = "(description LIKE ? OR category LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $where_clause = implode(" AND ", $where_conditions);

    // Отримуємо всі витрати (без ліміту)
    $stmt = $pdo->prepare("
        SELECT id, expense_date, category, description, amount, created_at
        FROM expenses
        WHERE $where_clause
        ORDER BY expense_date DESC, created_at DESC
    ");
    $stmt->execute($params);
    $expenses = $stmt->fetchAll();

    if (empty($expenses)) {
        header('Location: all_expenses.php?error=nodata');
        exit();
    }

    // Експорт в CSV
    if ($format === 'csv') {
        $filename = 'expenses_' . date('Y-m-d_H-i-s') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // BOM для правильного відображення UTF-8 в Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // Заголовки
        fputcsv($output, ['ID', 'Дата', 'Категорія', 'Опис', 'Сума (₴)', 'Створено']);

        // Дані
        foreach ($expenses as $expense) {
            fputcsv($output, [
                $expense['id'],
                date('d.m.Y', strtotime($expense['expense_date'])),
                $expense['category'],
                $expense['description'] ?: '-',
                number_format($expense['amount'], 2, '.', ''),
                date('d.m.Y H:i:s', strtotime($expense['created_at']))
            ]);
        }

        // Додаємо підсумкову інформацію
        fputcsv($output, []);
        fputcsv($output, ['', '', '', 'Всього витрат:', count($expenses)]);
        fputcsv($output, ['', '', '', 'Загальна сума:', number_format(array_sum(array_column($expenses, 'amount')), 2, '.', '')]);

        fclose($output);
        exit();
    }

    // Експорт в Excel (HTML таблиця з MIME типом для Excel)
    if ($format === 'excel') {
        $filename = 'expenses_' . date('Y-m-d_H-i-s') . '.xls';

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
        echo '<head>';
        echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
        echo '<style>';
        echo 'table { border-collapse: collapse; width: 100%; }';
        echo 'th, td { border: 1px solid #000; padding: 8px; text-align: left; }';
        echo 'th { background-color: #4CAF50; color: white; font-weight: bold; }';
        echo '.amount { text-align: right; }';
        echo '.date { text-align: center; }';
        echo '.summary { background-color: #f0f0f0; font-weight: bold; }';
        echo '</style>';
        echo '</head>';
        echo '<body>';

        echo '<table>';
        echo '<thead>';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Дата</th>';
        echo '<th>Категорія</th>';
        echo '<th>Опис</th>';
        echo '<th>Сума (₴)</th>';
        echo '<th>Створено</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

        $total_amount = 0;
        foreach ($expenses as $expense) {
            $total_amount += $expense['amount'];
            echo '<tr>';
            echo '<td>' . htmlspecialchars($expense['id']) . '</td>';
            echo '<td class="date">' . date('d.m.Y', strtotime($expense['expense_date'])) . '</td>';
            echo '<td>' . htmlspecialchars($expense['category']) . '</td>';
            echo '<td>' . htmlspecialchars($expense['description'] ?: '-') . '</td>';
            echo '<td class="amount">' . number_format($expense['amount'], 2) . '</td>';
            echo '<td class="date">' . date('d.m.Y H:i:s', strtotime($expense['created_at'])) . '</td>';
            echo '</tr>';
        }

        // Підсумкова інформація
        echo '<tr class="summary">';
        echo '<td colspan="4" style="text-align: right;">Всього витрат:</td>';
        echo '<td colspan="2">' . count($expenses) . '</td>';
        echo '</tr>';
        echo '<tr class="summary">';
        echo '<td colspan="4" style="text-align: right;">Загальна сума:</td>';
        echo '<td class="amount">' . number_format($total_amount, 2) . ' ₴</td>';
        echo '<td></td>';
        echo '</tr>';

        echo '</tbody>';
        echo '</table>';

        echo '</body>';
        echo '</html>';
        exit();
    }

    // Якщо формат не підтримується
    header('Location: all_expenses.php?error=invalidformat');
    exit();

} catch (PDOException $e) {
    header('Location: all_expenses.php?error=export');
    exit();
}
?>
