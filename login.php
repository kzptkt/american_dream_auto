<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$email = '';
$ipAddress = request_ip_address();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_request()) {
        $errors[] = 'Невалидна заявка. Моля, опитайте отново.';
    }

    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors[] = 'Моля, въведете имейл адрес.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Моля, въведете валиден имейл адрес.';
    }

    if ($password === '') {
        $errors[] = 'Моля, въведете парола.';
    }

    if (empty($errors)) {
        $rateLimit = login_rate_limit_status($email, $ipAddress);
        if ($rateLimit['is_locked']) {
            $waitMinutes = (int) ceil($rateLimit['retry_after'] / 60);
            $errors[] = 'Твърде много неуспешни опити за вход. Опитайте отново след ' . max(1, $waitMinutes) . ' мин.';
        }
    }

    if (empty($errors)) {
        $conn = getDBConnection();
        $profileImageSelect = db_column_exists('users', 'profile_image') ? ', profile_image' : '';
        $stmt = $conn->prepare('SELECT id, full_name, email, password, role' . $profileImageSelect . ' FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->num_rows === 1 ? $result->fetch_assoc() : null;

        if ($user && password_verify($password, $user['password'])) {
            complete_login_session($user);
            clear_login_failures($email, $ipAddress);

            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                if ($updateStmt) {
                    $updateStmt->bind_param('si', $newHash, $user['id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                }
            }

            $stmt->close();
            $conn->close();
            redirect('index.php');
        }

        record_login_failure($email, $ipAddress);
        $errors[] = 'Невалиден имейл или парола.';

        $stmt->close();
        $conn->close();
    }
}

$pageTitle = 'Вход | ' . APP_NAME;
$pageClass = 'auth-page';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container auth-container">
        <div class="auth-card">
            <div class="auth-card-header">
                <h1>Вход в профила</h1>
                <p>Използвайте същата навигация и оформление като останалата част от сайта.</p>
            </div>

            <?php if (!empty($_GET['session']) && $_GET['session'] === 'expired'): ?>
                <div class="auth-alert auth-alert-error">
                    Сесията ви изтече. Моля, влезте отново.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="auth-alert auth-alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(base_url('login.php')); ?>" class="auth-form" novalidate>
                <?php echo csrf_input(); ?>

                <div class="auth-form-group">
                    <label for="email">Имейл</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" value="<?php echo e($email); ?>" placeholder="ivan.petrov@example.com" maxlength="255" required>
                    </div>
                </div>

                <div class="auth-form-group">
                    <label for="password">Парола</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Въведете парола" required>
                    </div>
                </div>

                <button type="submit" class="btn auth-submit">Вход</button>
            </form>

            <div class="auth-links">
                <p>Нямате профил? <a href="<?php echo e(base_url('register.php')); ?>">Регистрирайте се</a></p>
                <a href="<?php echo e(base_url('index.php')); ?>" class="auth-back-link">Назад към сайта</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
