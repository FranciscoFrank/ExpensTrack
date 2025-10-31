<?php
// register.php - Реєстрація нового користувача
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../database/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Невірний CSRF токен. Спробуйте ще раз.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
            $error = 'Всі поля обов\'язкові для заповнення';
        } elseif (strlen($username) < 3) {
            $error = 'Ім\'я користувача має бути мінімум 3 символи';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Невірний формат email';
        } elseif (strlen($password) < 8) {
            $error = 'Пароль має бути мінімум 8 символів';
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', $password)) {
            $error = 'Пароль має містити мінімум одну велику літеру, одну малу літеру та одну цифру';
        } elseif ($password !== $confirm_password) {
            $error = 'Паролі не співпадають';
    } else {
        try {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->fetch()) {
                $error = 'Користувач з таким іменем або email вже існує';
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password]);

                $success = 'Реєстрація успішна! Тепер ви можете увійти.';

                // Regenerate session ID for new user
                session_regenerate_id(true);

                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['username'] = $username;

                // Regenerate CSRF token
                unset($_SESSION['csrf_token']);

                header('Location: ../../index.php');
                exit();
            }
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $error = 'Помилка реєстрації. Спробуйте пізніше.';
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
    <title>Реєстрація - Трекер витрат</title>
    <link rel="stylesheet" href="../../css/styles.min.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-box">
        <h1>Реєстрація</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <?= getCSRFField() ?>

            <div class="form-group">
                <label for="username">Ім'я користувача:</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required minlength="3" maxlength="50">
            </div>

            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required maxlength="100">
            </div>

            <div class="form-group">
                <label for="password">Пароль:</label>
                <input type="password" id="password" name="password"
                       required minlength="8" maxlength="255"
                       pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$"
                       title="Пароль має містити мінімум одну велику літеру, одну малу літеру та одну цифру">
                <small>Мінімум 8 символів, одна велика літера, одна мала літера та одна цифра</small>
            </div>

            <div class="form-group">
                <label for="confirm_password">Підтвердіть пароль:</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       required minlength="8" maxlength="255">
            </div>

            <button type="submit" class="btn btn-primary">Зареєструватися</button>
        </form>

        <p class="auth-link">
            Вже є акаунт? <a href="../login/login.php">Увійти</a>
        </p>
    </div>
</div>
</body>
</html>