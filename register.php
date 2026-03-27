<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$success = false;
$formData = [
    'full_name' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_request()) {
        $errors[] = 'Невалидна заявка. Моля, опитайте отново.';
    }

    $formData['full_name'] = sanitizeInput($_POST['full_name'] ?? '');
    $formData['email'] = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($formData['full_name'] === '') {
        $errors[] = 'Моля, въведете вашето име.';
    } elseif (text_length($formData['full_name']) < 2 || text_length($formData['full_name']) > 255) {
        $errors[] = 'Името трябва да бъде между 2 и 255 символа.';
    }

    if ($formData['email'] === '') {
        $errors[] = 'Моля, въведете имейл адрес.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Моля, въведете валиден имейл адрес.';
    } elseif (strlen($formData['email']) > 255) {
        $errors[] = 'Имейл адресът е твърде дълъг.';
    }

    if ($password === '') {
        $errors[] = 'Моля, въведете парола.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Паролата трябва да бъде поне 8 символа.';
    }

    if ($confirmPassword === '') {
        $errors[] = 'Моля, потвърдете паролата.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $errors[] = 'Паролите не съвпадат.';
    }

    if (empty($errors)) {
        $conn = getDBConnection();

        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $formData['email']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $errors[] = 'Този имейл адрес вече е регистриран.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insertStmt = $conn->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)');
            $insertStmt->bind_param('sss', $formData['full_name'], $formData['email'], $hashedPassword);

            if ($insertStmt->execute()) {
                $success = true;
                $formData = ['full_name' => '', 'email' => ''];
            } else {
                $errors[] = 'Грешка при регистрацията. Моля, опитайте отново.';
            }

            $insertStmt->close();
        }

        $stmt->close();
        $conn->close();
    }
}

$pageTitle = 'Регистрация | ' . APP_NAME;
$pageClass = 'auth-page';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container auth-container">
        <div class="auth-card auth-card-wide">
            <div class="auth-card-header">
                <h1>Създаване на профил</h1>
                <p>Регистрацията използва същата обща структура, навигация и footer като останалите страници.</p>
            </div>

            <?php if ($success): ?>
                <div class="auth-alert auth-alert-success">
                    Регистрацията е успешна. Можете да <a href="<?php echo e(base_url('login.php')); ?>">влезете</a> в профила си.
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

            <form method="POST" action="<?php echo e(base_url('register.php')); ?>" class="auth-form" novalidate>
                <?php echo csrf_input(); ?>

                <div class="auth-form-group">
                    <label for="full_name">Име</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-user"></i>
                        <input type="text" id="full_name" name="full_name" value="<?php echo e($formData['full_name']); ?>" placeholder="Иван Петров" maxlength="255" required>
                    </div>
                </div>

                <div class="auth-form-group">
                    <label for="email">Имейл</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" value="<?php echo e($formData['email']); ?>" placeholder="ivan.petrov@example.com" maxlength="255" required>
                    </div>
                </div>

                <div class="auth-form-group">
                    <label for="password">Парола</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Минимум 8 символа" minlength="8" required>
                    </div>
                </div>

                <div class="auth-form-group">
                    <label for="confirm_password">Потвърдете паролата</label>
                    <div class="auth-input-wrap">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Повторете паролата" minlength="8" required>
                    </div>
                </div>

                <button type="submit" class="btn auth-submit">Регистрация</button>
            </form>

            <div class="auth-links">
                <p>Вече имате профил? <a href="<?php echo e(base_url('login.php')); ?>">Влезте</a></p>
                <a href="<?php echo e(base_url('index.php')); ?>" class="auth-back-link">Назад към сайта</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
