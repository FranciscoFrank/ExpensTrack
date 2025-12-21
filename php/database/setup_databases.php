    <?php
    define('SETUP_KEY', 'mY_s3cR3t_K3y_x9z2024!');

    if (!isset($_GET['key']) || $_GET['key'] !== SETUP_KEY) {
        die('Invalid setup key');
    }

    if (file_exists(__DIR__ . '/.db_installed')) {
        die('Database already installed! Delete .db_installed file to reinstall.');
    }

    $host = 'localhost';
    $db_user = 'expense_user';
    $db_pass = 'B2}bM#D9ntm4';
    $db_name = 'expense_tracker';

    

    try {
        $pdo = new PDO(
            "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
            $db_user,
            $db_pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]
        );

        $pdo = new PDO("mysql:host=$host", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "✓ База даних '$db_name' створена<br>";

        $pdo->exec("USE `$db_name`");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_username (username),
                INDEX idx_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Таблиця 'users' створена<br>";

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(50) UNIQUE NOT NULL,
                color VARCHAR(7) NOT NULL,
                icon VARCHAR(50) DEFAULT NULL,
                sort_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_name (name),
                INDEX idx_sort_order (sort_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Таблиця 'categories' створена<br>";

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS expenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                amount DECIMAL(10, 2) NOT NULL,
                category VARCHAR(50) NOT NULL,
                description TEXT,
                expense_date DATE NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user_id (user_id),
                INDEX idx_expense_date (expense_date),
                INDEX idx_category (category)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Таблиця 'expenses' створена<br>";

        // Insert default categories with colors
        $defaultCategories = [
            ['Food', '#667eea', 'utensils', 1],
            ['Transport', '#764ba2', 'car', 2],
            ['Utilities', '#f093fb', 'house', 3],
            ['Entertainment', '#4facfe', 'gamepad', 4],
            ['Clothing', '#43e97b', 'shirt', 5],
            ['Health', '#fa709a', 'heart-pulse', 6],
            ['Education', '#fee140', 'book', 7],
            ['Other', '#30cfd0', 'ellipsis', 8]
        ];

        $stmt = $pdo->prepare("
            INSERT IGNORE INTO categories (name, color, icon, sort_order)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($defaultCategories as $category) {
            $stmt->execute($category);
        }

        echo "✓ Стандартні категорії додані<br>";

        file_put_contents(__DIR__ . '/.db_installed', date('Y-m-d H:i:s'));

        echo "<br><strong>✓✓✓ База даних успішно налаштована!</strong><br>";
        echo "<br>ВАЖЛИВО: Видали цей файл (setup_database.php) або захисти його!";

    } catch (PDOException $e) {
        die("Помилка: " . $e->getMessage());
    }
    ?>