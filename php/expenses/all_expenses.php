<?php
require_once __DIR__ . '/../init.php';
// php/expenses/all_expenses.php - Full expenses list

require_once '../database/config.php';
require_once '../helpers/categories.php';

checkAuth();

$user_id = getCurrentUserId();
$username = $_SESSION['username'] ?? 'User';

// Filters
$category_filter = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = trim($_GET['search'] ?? '');

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 50;
$offset = ($page - 1) * $per_page;

try {
    $pdo = getDBConnection();

    // Get all categories for filter
    $stmt = $pdo->prepare("
        SELECT DISTINCT category
        FROM expenses
        WHERE user_id = ?
        ORDER BY category
    ");
    $stmt->execute([$user_id]);
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Build WHERE condition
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

    // Total number of expenses
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM expenses WHERE $where_clause");
    $stmt->execute($params);
    $total_expenses = $stmt->fetch()['count'];
    $total_pages = ceil($total_expenses / $per_page);

    // Get expenses with pagination
    $stmt = $pdo->prepare("
        SELECT * FROM expenses
        WHERE $where_clause
        ORDER BY expense_date DESC, created_at DESC
        LIMIT ? OFFSET ?
    ");
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $expenses = $stmt->fetchAll();

    // Total amount for current filter
    $stmt = $pdo->prepare("
        SELECT SUM(amount) as total
        FROM expenses
        WHERE $where_clause
    ");
    $stmt->execute(array_slice($params, 0, -2)); // Without LIMIT/OFFSET
    $total_amount = $stmt->fetch()['total'] ?? 0;

} catch (PDOException $e) {
    $expenses = [];
    $total_expenses = 0;
    $total_pages = 0;
    $total_amount = 0;
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Expenses - Expense Tracker</title>
    <link rel="stylesheet" href="../../css/styles.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
<div class="container">
    <header class="header">
        <div>
            <h1>All Expenses</h1>
            <p class="header-subtitle">Hello, <?= htmlspecialchars($username) ?>!</p>
        </div>
        <nav>
            <a href="../../index.php" class="btn btn-secondary">Home</a>
            <a href="../categories/manage_categories.php" class="btn btn-secondary">Categories</a>
            <a href="add_expenses.php" class="btn btn-primary">Add Expense</a>
            <a href="../login/logout.php" class="btn btn-danger">Logout</a>
        </nav>
    </header>

    <!-- Filters and search -->
    <div class="filters-section">
        <form method="GET" action="all_expenses.php" class="filters-form">
            <div class="filters-row">
                <div class="form-group">
                    <label for="search">Search:</label>
                    <input type="text" id="search" name="search"
                           placeholder="Search by description or category..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>

                <div class="form-group">
                    <label for="category">Category:</label>
                    <select id="category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>"
                                <?= $category_filter === $cat ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="date_from">From:</label>
                    <input type="date" id="date_from" name="date_from"
                           value="<?= htmlspecialchars($date_from) ?>">
                </div>

                <div class="form-group">
                    <label for="date_to">To:</label>
                    <input type="date" id="date_to" name="date_to"
                           value="<?= htmlspecialchars($date_to) ?>">
                </div>

                <div class="form-actions-inline">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="all_expenses.php" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>

        <?php if ($total_expenses > 0): ?>
            <div class="export-section">
                <a href="export_expenses.php?<?= http_build_query($_GET) ?>&format=csv"
                   class="btn btn-success">
                    <i class="fa-solid fa-file-csv"></i> Export CSV
                </a>
                <a href="export_expenses.php?<?= http_build_query($_GET) ?>&format=excel"
                   class="btn btn-success">
                    <i class="fa-solid fa-file-excel"></i> Export Excel
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Statistics -->
    <div class="stats-summary">
        <div class="stat-item">
            <span class="stat-label">Expenses found:</span>
            <span class="stat-value"><?= $total_expenses ?></span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Total amount:</span>
            <span class="stat-value"><?= number_format($total_amount, 2) ?> ₴</span>
        </div>
        <?php if ($total_expenses > 0): ?>
            <div class="stat-item">
                <span class="stat-label">Average expense:</span>
                <span class="stat-value"><?= number_format($total_amount / $total_expenses, 2) ?> ₴</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Expenses list -->
    <?php if (!empty($expenses)): ?>
        <?php
        // Get category colors
        $categoryColors = getCategoryColors();
        ?>
        <div class="all-expenses-section">
            <div class="expenses-table">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $expense): ?>
                            <tr>
                                <td data-label="Date">
                                    <?= date('d.m.Y', strtotime($expense['expense_date'])) ?>
                                </td>
                                <td data-label="Category">
                                    <span class="category-badge" style="background-color: <?= $categoryColors[$expense['category']] ?? '#667eea' ?>">
                                        <?= htmlspecialchars($expense['category']) ?>
                                    </span>
                                </td>
                                <td data-label="Description">
                                    <?= $expense['description'] ? htmlspecialchars($expense['description']) : '-' ?>
                                </td>
                                <td data-label="Amount" class="amount-cell">
                                    <?= number_format($expense['amount'], 2) ?> ₴
                                </td>
                                <td data-label="Actions" class="actions-cell">
                                    <a href="edit_expenses.php?id=<?= $expense['id'] ?>"
                                       class="btn btn-small btn-secondary"
                                       title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <form method="POST" action="delete_expenses.php" style="display: inline;">
                                        <?= getCSRFField() ?>
                                        <input type="hidden" name="id" value="<?= $expense['id'] ?>">
                                        <input type="hidden" name="redirect" value="all_expenses.php">
                                        <button type="submit" class="btn btn-small btn-danger"
                                                title="Delete"
                                                onclick="return confirm('Delete this expense?')">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php
                    $query_params = $_GET;
                    unset($query_params['page']);
                    $base_query = http_build_query($query_params);
                    $base_url = 'all_expenses.php?' . ($base_query ? $base_query . '&' : '');
                    ?>

                    <?php if ($page > 1): ?>
                        <a href="<?= $base_url ?>page=<?= $page - 1 ?>" class="pagination-btn">
                            <i class="fa-solid fa-chevron-left"></i> Back
                        </a>
                    <?php endif; ?>

                    <span class="pagination-info">
                        Page <?= $page ?> of <?= $total_pages ?>
                    </span>

                    <?php if ($page < $total_pages): ?>
                        <a href="<?= $base_url ?>page=<?= $page + 1 ?>" class="pagination-btn">
                            Forward <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No expenses found</p>
            <a href="add_expenses.php" class="btn btn-primary">Add Expense</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
