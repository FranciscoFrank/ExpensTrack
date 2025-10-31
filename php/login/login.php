<?php
// login.php - Авторизація користувача
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../database/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Невірний CSRF токен. Спробуйте ще раз.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Введіть ім\'я користувача та пароль';
        } else {
        try {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];

                // Regenerate CSRF token after login
                unset($_SESSION['csrf_token']);

                header('Location: ../../index.php');
                exit();
            } else {
                $error = 'Невірне ім\'я користувача або пароль';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = 'Помилка авторизації. Спробуйте пізніше.';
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
    <title>Вхід - Трекер витрат</title>
    <link rel="stylesheet" href="../../css/styles.min.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-box">
        <h1>Вхід</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <?= getCSRFField() ?>

            <div class="form-group">
                <label for="username">Ім'я користувача або Email:</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="password">Пароль:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary">Увійти</button>
        </form>

        <p class="auth-link">
            Немає акаунту? <a href="../register/register.php">Зареєструватися</a>
        </p>
    </div>
</div>
</body>
</html>