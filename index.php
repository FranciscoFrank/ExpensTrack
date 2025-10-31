<?php
// index.php - Home page with expense charts
require_once __DIR__ . '/php/init.php';
require_once __DIR__ . '/php/database/config.php';
require_once __DIR__ . '/php/helpers/categories.php';

checkAuth();

$user_id = getCurrentUserId();
$username = $_SESSION['username'] ?? 'User';

$period = $_GET['period'] ?? 'month';

// Whitelist for period values to prevent SQL injection
$allowed_periods = ['week', 'month', 'year', 'all'];
if (!in_array($period, $allowed_periods)) {
    $period = 'month';
}

// Build date filter safely
$date_filter_sql = '';
$date_params = [];

switch ($period) {
    case 'week':
        $date_filter_sql = "AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'month':
        $date_filter_sql = "AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        break;
    case 'year':
        $date_filter_sql = "AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
        break;
    case 'all':
    default:
        $date_filter_sql = "";
        break;
}

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        SELECT category, SUM(amount) as total
        FROM expenses
        WHERE user_id = ? $date_filter_sql
        GROUP BY category
        ORDER BY total DESC
    ");
    $stmt->execute([$user_id]);
    $expenses_by_category = $stmt->fetchAll();

    // Total expenses amount
    $total_expenses = array_sum(array_column($expenses_by_category, 'total'));

    // Expenses count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM expenses
        WHERE user_id = ? $date_filter_sql
    ");
    $stmt->execute([$user_id]);
    $expenses_count = $stmt->fetch()['count'];

    $stmt = $pdo->prepare("
        SELECT * FROM expenses
        WHERE user_id = ? $date_filter_sql
        ORDER BY expense_date DESC, created_at DESC
    ");
    $stmt->execute([$user_id]);
    $recent_expenses = $stmt->fetchAll();

    // Get category colors from database
    $categoryColors = getCategoryColors();

    $chart_labels = [];
    $chart_data = [];
    $chart_colors = [];

    foreach ($expenses_by_category as $expense) {
        $chart_labels[] = $expense['category'];
        $chart_data[] = $expense['total'];
        $chart_colors[] = $categoryColors[$expense['category']] ?? '#667eea';
    }

} catch (PDOException $e) {
    $expenses_by_category = [];
    $total_expenses = 0;
    $expenses_count = 0;
    $recent_expenses = [];
}

$period_names = [
        'week' => 'For a week',
        'month' => 'For a month',
        'year' => 'For a year',
        'all' => 'All time'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker - Home</title>
    <link rel="stylesheet" href="css/styles.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/regular.min.css" integrity="sha512-x3gns+l9p4mIK7vYLOCUoFS2P1gavFvnO9Its8sr0AkUk46bgf9R51D8xeRUwCSk+W93YbXWi19BYzXDNBH5SA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="./js/chart.js" defer></script>
</head>
<body>
<div class="container">
    <header class="header">
        <div>
            <h1>Expense Tracker</h1>
            <p class="header-subtitle">Hello, <?= htmlspecialchars($username) ?>!</p>
        </div>
        <nav>
            <a href="php/categories/manage_categories.php" class="btn btn-secondary">Categories</a>
            <a href="php/expenses/all_expenses.php" class="btn btn-primary">All Expenses</a>
            <a href="php/expenses/add_expenses.php" class="btn btn-primary">Add Expense</a>
            <a href="php/login/logout.php" class="btn btn-danger">Logout</a>
        </nav>
    </header>

    <!-- Period filter -->
    <div class="period-filter">
        <a href="?period=week" class="filter-btn <?= $period === 'week' ? 'active' : '' ?>">Week</a>
        <a href="?period=month" class="filter-btn <?= $period === 'month' ? 'active' : '' ?>">Month</a>
        <a href="?period=year" class="filter-btn <?= $period === 'year' ? 'active' : '' ?>">Year</a>
        <a href="?period=all" class="filter-btn <?= $period === 'all' ? 'active' : '' ?>">All time</a>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Amount</h3>
            <p class="stat-value"><?= number_format($total_expenses, 2) ?> ₴</p>
            <span class="stat-label"><?= $period_names[$period] ?></span>
        </div>
        <div class="stat-card">
            <h3>Number of Expenses</h3>
            <p class="stat-value"><?= $expenses_count ?></p>
            <span class="stat-label"><?= $period_names[$period] ?></span>
        </div>
        <div class="stat-card">
            <h3>Average Expense</h3>
            <p class="stat-value">
                <?= $expenses_count > 0 ? number_format($total_expenses / $expenses_count, 2) : '0.00' ?> ₴
            </p>
            <span class="stat-label"><?= $period_names[$period] ?></span>
        </div>
    </div>

    <div class="dashboard-grid">
        <!-- Chart -->
        <div class="chart-container">
            <h2>Expenses by Categories</h2>
            <?php if (!empty($expenses_by_category)): ?>
                <canvas id="expensesChart"></canvas>
            <?php else: ?>
                <div class="empty-state">
                    <p>No expenses for the selected period</p>
                    <a href="php/expenses/add_expenses.php" class="btn btn-primary">Add first expense</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Category details -->
        <?php if (!empty($expenses_by_category)): ?>
            <div class="categories-list">
                <h2>Category Details</h2>
                <?php foreach ($expenses_by_category as $index => $expense): ?>
                    <div class="category-item">
                        <div class="category-info">
                            <span class="category-color" style="background-color: <?= $chart_colors[$index] ?>"></span>
                            <span class="category-name"><?= htmlspecialchars($expense['category']) ?></span>
                        </div>
                        <div class="category-stats">
                            <span class="category-amount"><?= number_format($expense['total'], 2) ?> ₴</span>
                            <span class="category-percent">
                                <?= $total_expenses > 0 ? round(($expense['total'] / $total_expenses) * 100, 1) : 0 ?>%
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent expenses -->
    <?php if (!empty($recent_expenses)): ?>
        <div class="recent-section">
            <div class="section-header">
                <h2>Recent Expenses</h2>
            </div>
            <div class="expenses-list">
                <?php foreach ($recent_expenses as $expense): ?>
                    <div class="expense-item">
                        <div class="expense-info">
                            <span class="expense-category"><?= htmlspecialchars($expense['category']) ?></span>
                            <span class="expense-date"><?= date('d.m.Y', strtotime($expense['expense_date'])) ?></span>
                            <?php if ($expense['description']): ?>
                                <p class="expense-description"><?= htmlspecialchars($expense['description']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="expense-amount">
                            <?= number_format($expense['amount'], 2) ?> ₴
                        </div>
                        <div class="expense-edit">
                            <a href="./php/expenses/edit_expenses.php?id=<?= $expense['id'] ?>" 
                                class="btn btn-small btn-secondary">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                        </div>
                        <div class="expense-delete">
                            <form method="POST" action="./php/expenses/delete_expenses.php" style="display: inline;">
                                <?= getCSRFField() ?>
                                <input type="hidden" name="id" value="<?= $expense['id'] ?>">
                                <input type="hidden" name="redirect" value="../../index.php">
                                <button type="submit" class="btn btn-small btn-danger"
                                        onclick="return confirm('Delete this expense?')">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($expenses_by_category)): ?>
    <script>
        const ctx = document.getElementById('expensesChart');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    data: <?= json_encode($chart_data) ?>.map(Number),
                    backgroundColor: <?= json_encode(array_slice($chart_colors, 0, count($chart_labels))) ?>,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: {
                                size: 14
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.parsed || 0;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = ((value / total) * 100).toFixed(1);
                                return label + ': ' + value.toFixed(2) + ' ₴ (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    </script>
<?php endif; ?>

</body>
</html>