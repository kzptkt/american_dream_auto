<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/form-services.php';

$errors = [];
$flashMessages = consume_flash_messages();
$formData = prefill_contact_form_data(contact_form_defaults());
$carId = resolve_contact_car_id(filter_input(INPUT_GET, 'car_id', FILTER_VALIDATE_INT));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_request()) {
        $errors[] = 'Невалидна заявка. Моля, опитайте отново.';
    }

    $formData = normalize_contact_form_input($_POST);
    $carId = resolve_contact_car_id(filter_input(INPUT_POST, 'car_id', FILTER_VALIDATE_INT));
    $errors = array_merge($errors, validate_contact_form_input($formData));

    if (empty($errors)) {
        $userId = isLoggedIn() ? (int) $_SESSION['user_id'] : null;

        try {
            if (!save_contact_inquiry($formData, $carId, $userId)) {
                $errors[] = 'Грешка при изпращане на запитването. Моля, опитайте отново.';
            }
        } catch (Throwable $exception) {
            $errors[] = 'Грешка при изпращане на запитването. Моля, опитайте отново.';
        }

        if (empty($errors)) {
            set_flash_message(
                'success',
                $carId
                    ? 'Запитването за избрания автомобил беше изпратено успешно. Ще се свържем с вас възможно най-скоро.'
                    : 'Запитването беше изпратено успешно. Ще се свържем с вас възможно най-скоро.'
            );

            redirect('contact.php', $carId ? ['car_id' => $carId] : []);
        }
    }
}

$pageTitle = 'Контакти - Американски автомобили';
$metaDescription = $carId
    ? 'Изпратете запитване за избрания автомобил и получете бърз отговор от екипа на American Dream Auto.'
    : 'Свържете се с American Dream Auto за налични автомобили, персонализирани поръчки и общи въпроси.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="contact-page">
    <div class="container">
        <div class="page-hero">
            <span class="section-kicker">Контакт</span>
            <h1>Разкажете ни какво търсите и ще ви насочим по-ясно.</h1>
            <p>Можете да зададете общ въпрос, да попитате за конкретен автомобил или директно да преминете към персонализирана поръчка.</p>
        </div>

        <div class="contact-layout">
            <div class="contact-card">
                <?php foreach ($flashMessages as $flashMessage): ?>
                    <?php if (($flashMessage['type'] ?? '') === 'success'): ?>
                        <div class="status-card success">
                            <i class="fas fa-circle-check"></i>
                            <p><?php echo e($flashMessage['message'] ?? ''); ?></p>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if (!empty($errors)): ?>
                    <div class="status-card error">
                        <i class="fas fa-circle-exclamation"></i>
                        <div>
                            <strong>Коригирайте полетата по-долу и опитайте отново.</strong>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo e($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="section-heading">
                    <span class="section-kicker">Форма за контакт</span>
                    <h2>Ще ви отговорим възможно най-скоро.</h2>
                    <p>Колкото по-конкретно е съобщението, толкова по-точно ще бъде и нашият отговор.</p>
                </div>

                <form method="POST" action="<?php echo e(url_with_query('contact.php', $carId ? ['car_id' => $carId] : [])); ?>" class="filter-form" novalidate>
                    <?php echo csrf_input(); ?>

                    <div class="field-grid">
                        <div class="field">
                            <label for="name">Вашето име *</label>
                            <input type="text" id="name" name="name" value="<?php echo e($formData['name']); ?>" maxlength="255" placeholder="Иван Петров" required>
                        </div>

                        <div class="field">
                            <label for="phone">Телефон *</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo e($formData['phone']); ?>" maxlength="50" pattern="[0-9+\s\-()]+" placeholder="+359 888 123 456" required>
                        </div>

                        <div class="field field-full">
                            <label for="email">Имейл адрес *</label>
                            <input type="email" id="email" name="email" value="<?php echo e($formData['email']); ?>" maxlength="255" placeholder="ivan.petrov@example.com" required>
                        </div>

                        <div class="field field-full">
                            <label for="message">Съобщение *</label>
                            <textarea id="message" name="message" minlength="10" maxlength="5000" placeholder="Опишете накратко какво ви интересува, за да отговорим по-бързо и точно." required><?php echo e($formData['message']); ?></textarea>
                        </div>
                    </div>

                    <?php if ($carId): ?>
                        <input type="hidden" name="car_id" value="<?php echo (int) $carId; ?>">
                        <div class="summary-card">
                            <h3>Запитване за конкретен автомобил</h3>
                            <p>Това съобщение ще бъде свързано с избран автомобил от каталога.</p>
                        </div>
                    <?php endif; ?>

                    <div class="stack-actions">
                        <button type="submit" class="btn">
                            <i class="fas fa-paper-plane"></i>
                            Изпрати запитване
                        </button>
                        <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn btn-secondary">Персонализирана поръчка</a>
                    </div>
                </form>
            </div>

            <aside class="contact-aside">
                <div class="contact-point">
                    <i class="fas fa-phone"></i>
                    <div>
                        <span>Телефон</span>
                        <strong><a href="tel:+359888123456">+359 888 123 456</a></strong>
                    </div>
                </div>

                <div class="contact-point">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <span>Имейл</span>
                        <strong><a href="mailto:info@autousa.bg">info@autousa.bg</a></strong>
                    </div>
                </div>

                <div class="contact-point">
                    <i class="fas fa-location-dot"></i>
                    <div>
                        <span>Локация</span>
                        <strong><a href="https://www.google.com/maps?q=%D0%92%D0%B0%D1%80%D0%BD%D0%B0,+%D0%B1%D1%83%D0%BB.+%D0%A1%D0%BB%D0%B8%D0%B2%D0%BD%D0%B8%D1%86%D0%B0+50" target="_blank" rel="noopener noreferrer">Варна, бул. Сливница №50</a></strong>
                    </div>
                </div>

                <div class="story-card">
                    <i class="fas fa-car-rear"></i>
                    <h3>Търсите нещо по-специфично?</h3>
                    <p>Използвайте формата за персонализирана поръчка, ако вече имате конкретни изисквания за модел, бюджет, екстри и срок.</p>
                    <div class="stack-actions">
                        <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn btn-sm">Отвори формата</a>
                    </div>
                </div>

                <div class="story-card">
                    <i class="fas fa-shield-halved"></i>
                    <h3>По-ясно общуване</h3>
                    <p>Пишете ни спокойно и конкретно. Ще се върнем към вас с насоки, а не с объркващи общи отговори.</p>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
