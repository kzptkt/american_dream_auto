<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/profile-services.php';

requireLogin();

$flashMessages = consume_flash_messages();
$profileErrors = [];
$reviewErrors = [];

$userId = (int) ($_SESSION['user_id'] ?? 0);
$user = current_authenticated_user_profile();

if ($user === null) {
    logout_current_user();
    start_secure_session();
    redirect('login.php');
}

sync_authenticated_user_session($user);

$profileFormData = profile_form_defaults($user);
$reviewFormData = review_form_defaults();
$reviewsAvailable = reviews_enabled();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitizeInput($_POST['profile_action'] ?? '');

    if (!validate_csrf_request()) {
        if ($action === 'submit_review') {
            $reviewErrors[] = 'Невалидна заявка. Моля, опитайте отново.';
        } else {
            $profileErrors[] = 'Невалидна заявка. Моля, опитайте отново.';
        }
    } elseif ($action === 'update_profile') {
        $profileFormData = normalize_profile_form_input($_POST, $user);
        $profileErrors = validate_profile_form_input($profileFormData);

        if (empty($profileErrors)) {
            $updatedUser = update_user_profile($userId, $profileFormData, $_FILES['profile_image'] ?? [], $profileErrors);

            if ($updatedUser !== null && empty($profileErrors)) {
                set_flash_message('success', 'Профилът беше обновен успешно.');
                redirect('profile.php');
            }
        }
    } elseif ($action === 'submit_review') {
        $reviewFormData = normalize_review_form_input($_POST);
        $reviewErrors = validate_review_form_input($reviewFormData);

        if (!$reviewsAvailable) {
            $reviewErrors[] = 'Секцията за отзиви все още не е активирана.';
        }

        if (empty($reviewErrors)) {
            if (save_user_review($userId, $reviewFormData)) {
                set_flash_message('success', 'Отзивът беше изпратен за одобрение от администратор.');
                redirect('profile.php');
            }

            $reviewErrors[] = 'Възникна грешка при изпращането на отзива.';
        }
    }
}

$conn = getDBConnection();
$inquiryStatusLabels = inquiry_status_labels();
$inquiryStatusSelect = inquiries_status_enabled() ? 'i.status' : "'new' AS status";
$inquiriesSql = 'SELECT i.created_at, i.message, i.car_id, ' . $inquiryStatusSelect . ', c.brand, c.model
    FROM inquiries i
    LEFT JOIN cars c ON i.car_id = c.id
    WHERE i.user_id = ?
    ORDER BY i.created_at DESC';
$stmt = $conn->prepare($inquiriesSql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

$userInquiries = [];
while ($inquiry = $result->fetch_assoc()) {
    $userInquiries[] = $inquiry;
}
$stmt->close();

$userRequests = [];
$requestStatusLabels = [];
if (custom_requests_enabled()) {
    $requestStatusLabels = custom_request_status_labels();
    $requestStmt = $conn->prepare('SELECT request_id, created_at, preferred_brand, model, request_status FROM custom_car_requests WHERE email = ? ORDER BY created_at DESC LIMIT 6');
    $requestStmt->bind_param('s', $user['email']);
    $requestStmt->execute();
    $requestResult = $requestStmt->get_result();
    while ($request = $requestResult->fetch_assoc()) {
        $userRequests[] = $request;
    }
    $requestStmt->close();
}

$userReviews = $reviewsAvailable ? fetch_user_reviews($userId, 6) : [];

$pageTitle = 'Моят профил | ' . APP_NAME;
$metaDescription = 'Управлявайте личната си информация, изпращайте отзиви и следете историята на вашите запитвания и персонализирани заявки.';
$metaRobots = 'noindex,nofollow';
$profileImageUrl = profile_image_url($user['profile_image'] ?? null);
$profileInitial = user_avatar_initial($user['full_name'] ?? '');
$preferredContactLabels = profile_preferred_contact_options();
require_once __DIR__ . '/includes/header.php';
?>

<section class="profile-page">
    <div class="container">
        <div class="page-hero">
            <span class="section-kicker">Профил</span>
            <h1>Здравейте, <?php echo e($user['full_name']); ?></h1>
            <p>Оттук управлявате личните си данни, профилната снимка, клиентските си отзиви и историята на комуникацията си с екипа.</p>
        </div>

        <?php foreach ($flashMessages as $flashMessage): ?>
            <div class="status-card <?php echo ($flashMessage['type'] ?? '') === 'success' ? 'success' : 'error'; ?>">
                <i class="fas <?php echo ($flashMessage['type'] ?? '') === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <p><?php echo e($flashMessage['message'] ?? ''); ?></p>
            </div>
        <?php endforeach; ?>

        <div class="profile-grid">
            <aside class="profile-card profile-summary-card">
                <div class="profile-avatar-block">
                    <div class="profile-avatar">
                        <?php if ($profileImageUrl): ?>
                            <img src="<?php echo e($profileImageUrl); ?>" alt="<?php echo e($user['full_name']); ?>">
                        <?php else: ?>
                            <span><?php echo e($profileInitial); ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h2><?php echo e($user['full_name']); ?></h2>
                        <p><?php echo e($user['role'] === 'admin' ? 'Администратор' : 'Потребител'); ?></p>
                    </div>
                </div>

                <div class="profile-stack">
                    <div class="profile-kpi">
                        <span>Регистрация</span>
                        <strong><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></strong>
                    </div>
                    <div class="profile-kpi">
                        <span>Общо запитвания</span>
                        <strong><?php echo count($userInquiries); ?></strong>
                    </div>
                    <div class="profile-kpi">
                        <span>Персонални заявки</span>
                        <strong><?php echo count($userRequests); ?></strong>
                    </div>
                    <div class="profile-kpi">
                        <span>Отзиви</span>
                        <strong><?php echo count($userReviews); ?></strong>
                    </div>
                </div>

                <div class="profile-list">
                    <div class="profile-list-item">
                        <span>Имейл</span>
                        <strong><?php echo e($user['email']); ?></strong>
                    </div>
                    <div class="profile-list-item">
                        <span>Телефон</span>
                        <strong><?php echo e($user['phone'] ?: 'Няма добавен телефон'); ?></strong>
                    </div>
                    <div class="profile-list-item">
                        <span>Град / държава</span>
                        <strong><?php echo e($user['city_country'] ?: 'Няма добавена локация'); ?></strong>
                    </div>
                    <div class="profile-list-item">
                        <span>Предпочитан контакт</span>
                        <strong><?php echo e($preferredContactLabels[$user['preferred_contact'] ?? 'email'] ?? 'Имейл'); ?></strong>
                    </div>
                </div>
            </aside>

            <div class="profile-card">
                <div class="section-heading">
                    <span class="section-kicker">Лични данни</span>
                    <h2>Попълнете данните, които искате да използваме по подразбиране</h2>
                    <p>Тази информация ще се използва за по-бързо попълване на бъдещи персонализирани заявки и комуникация.</p>
                </div>

                <?php if (!empty($profileErrors)): ?>
                    <div class="status-card error">
                        <i class="fas fa-circle-exclamation"></i>
                        <div>
                            <strong>Коригирайте данните по-долу.</strong>
                            <ul>
                                <?php foreach ($profileErrors as $error): ?>
                                    <li><?php echo e($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(base_url('profile.php')); ?>" enctype="multipart/form-data" class="profile-form-grid">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="profile_action" value="update_profile">

                    <div class="field">
                        <label for="full_name">Име и фамилия *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo e($profileFormData['full_name']); ?>" maxlength="255" required>
                    </div>

                    <div class="field">
                        <label for="phone">Телефон</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo e($profileFormData['phone']); ?>" maxlength="50" pattern="[0-9+\s\-()]+">
                    </div>

                    <div class="field field-full">
                        <label for="city_country">Град / държава</label>
                        <input type="text" id="city_country" name="city_country" value="<?php echo e($profileFormData['city_country']); ?>" maxlength="255" placeholder="Напр. Варна, България">
                    </div>

                    <div class="field">
                        <label for="preferred_contact">Предпочитан контакт</label>
                        <select id="preferred_contact" name="preferred_contact">
                            <?php foreach ($preferredContactLabels as $value => $label): ?>
                                <option value="<?php echo e($value); ?>" <?php echo $profileFormData['preferred_contact'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="shipping_destination">Предпочитана дестинация за доставка</label>
                        <input type="text" id="shipping_destination" name="shipping_destination" value="<?php echo e($profileFormData['shipping_destination']); ?>" maxlength="255" placeholder="Напр. София, България">
                    </div>

                    <div class="field field-full">
                        <label for="bio">Кратко представяне / бележки</label>
                        <textarea id="bio" name="bio" rows="4" maxlength="2000" placeholder="Може да добавите контекст за начина, по който предпочитате да се свързваме с вас или какъв автомобил търсите по принцип."><?php echo e($profileFormData['bio']); ?></textarea>
                    </div>

                    <div class="field field-full">
                        <label for="profile_image">Профилна снимка</label>
                        <input type="file" id="profile_image" name="profile_image" accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="help-text">Позволени формати: JPG, PNG, GIF, WEBP. Максимален размер: 3MB.</small>
                    </div>

                    <div class="stack-actions">
                        <button type="submit" class="btn">Запази профила</button>
                        <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn btn-secondary">Нова персонализирана поръчка</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="profile-grid profile-grid-secondary">
            <div class="profile-card">
                <div class="section-heading">
                    <span class="section-kicker">Моите отзиви</span>
                    <h2>Споделете впечатленията си</h2>
                    <p>Всеки отзив се преглежда от администратор преди да бъде показан на началната страница.</p>
                </div>

                <?php if ($reviewsAvailable): ?>
                    <?php if (!empty($reviewErrors)): ?>
                        <div class="status-card error">
                            <i class="fas fa-circle-exclamation"></i>
                            <div>
                                <strong>Отзивът не беше изпратен.</strong>
                                <ul>
                                    <?php foreach ($reviewErrors as $error): ?>
                                        <li><?php echo e($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?php echo e(base_url('profile.php')); ?>" class="profile-form-grid">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="profile_action" value="submit_review">

                        <div class="field">
                            <label for="rating">Оценка</label>
                            <select id="rating" name="rating">
                                <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                                    <option value="<?php echo $rating; ?>" <?php echo (int) $reviewFormData['rating'] === $rating ? 'selected' : ''; ?>>
                                        <?php echo $rating; ?> звезди
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="field field-full">
                            <label for="title">Заглавие</label>
                            <input type="text" id="title" name="title" value="<?php echo e($reviewFormData['title']); ?>" maxlength="120" placeholder="Напр. Коректно обслужване и ясна комуникация">
                        </div>

                        <div class="field field-full">
                            <label for="content">Отзив</label>
                            <textarea id="content" name="content" rows="5" maxlength="1500" placeholder="Разкажете как е преминала комуникацията, какво ви е помогнало и какво впечатление ви е оставил процесът."><?php echo e($reviewFormData['content']); ?></textarea>
                        </div>

                        <div class="stack-actions">
                            <button type="submit" class="btn">Изпрати отзив</button>
                        </div>
                    </form>

                    <?php if (empty($userReviews)): ?>
                        <div class="empty-state profile-inline-empty">
                            <i class="fas fa-star-half-stroke"></i>
                            <h3>Все още нямате изпратени отзиви.</h3>
                            <p>Първият ви отзив ще се появи тук и ще чака одобрение от администратор.</p>
                        </div>
                    <?php else: ?>
                        <div class="review-list">
                            <?php foreach ($userReviews as $review): ?>
                                <?php
                                $reviewStatus = $review['status'] ?? 'pending';
                                $reviewTone = $reviewStatus === 'approved' ? 'is-success' : ($reviewStatus === 'rejected' ? 'is-muted' : 'is-review');
                                ?>
                                <article class="review-card">
                                    <div class="review-card-head">
                                        <div>
                                            <strong><?php echo e($review['title']); ?></strong>
                                            <div class="review-stars" aria-label="<?php echo (int) $review['rating']; ?> звезди"><?php echo str_repeat('★', (int) $review['rating']); ?></div>
                                        </div>
                                        <span class="status-badge <?php echo e($reviewTone); ?>">
                                            <?php echo e(review_status_labels()[$reviewStatus] ?? $reviewStatus); ?>
                                        </span>
                                    </div>
                                    <p><?php echo nl2br(e($review['content'])); ?></p>
                                    <time datetime="<?php echo e($review['created_at']); ?>"><?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?></time>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state profile-inline-empty">
                        <i class="fas fa-star"></i>
                        <h3>Секцията за отзиви още не е активирана.</h3>
                        <p>След като таблицата за отзиви бъде създадена, ще можете да изпращате мнения и те ще се показват тук.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="profile-card">
                <div class="section-heading">
                    <span class="section-kicker">Моите запитвания</span>
                    <h2>История на изпратените съобщения</h2>
                    <p>Виждате последните изпратени запитвания и текущия им статус.</p>
                </div>

                <?php if (empty($userInquiries)): ?>
                    <div class="empty-state">
                        <i class="fas fa-envelope-open-text"></i>
                        <h3>Все още нямате изпратени запитвания.</h3>
                        <p>Разгледайте каталога или задайте въпрос директно към екипа.</p>
                        <div class="stack-actions">
                            <a href="<?php echo e(base_url('catalog.php')); ?>" class="btn">Към каталога</a>
                            <a href="<?php echo e(base_url('contact.php')); ?>" class="btn btn-secondary">Контакт</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="inquiry-list">
                        <?php foreach ($userInquiries as $inquiry): ?>
                            <?php $inquiryStatus = $inquiry['status'] ?? 'new'; ?>
                            <article class="inquiry-card">
                                <div class="inquiry-card-head">
                                    <time datetime="<?php echo e($inquiry['created_at']); ?>">
                                        <?php echo date('d.m.Y H:i', strtotime($inquiry['created_at'])); ?>
                                    </time>
                                    <div class="inquiry-card-tags">
                                        <?php if (!empty($inquiry['car_id']) && !empty($inquiry['brand']) && !empty($inquiry['model'])): ?>
                                            <span class="inquiry-card-tag"><?php echo e($inquiry['brand'] . ' ' . $inquiry['model']); ?></span>
                                        <?php else: ?>
                                            <span class="inquiry-card-tag">Общо запитване</span>
                                        <?php endif; ?>
                                        <span class="status-badge <?php echo e(status_tone_class($inquiryStatus)); ?>">
                                            <?php echo e($inquiryStatusLabels[$inquiryStatus] ?? $inquiryStatus); ?>
                                        </span>
                                    </div>
                                </div>
                                <p><?php echo nl2br(e(text_excerpt($inquiry['message'], 180))); ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (custom_requests_enabled()): ?>
            <div class="profile-card profile-requests-card">
                <div class="section-heading">
                    <span class="section-kicker">Персонални заявки</span>
                    <h2>Статус на заявките за автомобил по поръчка</h2>
                    <p>Тук следите прогреса на вашите персонализирани заявки.</p>
                </div>

                <?php if (empty($userRequests)): ?>
                    <div class="empty-state">
                        <i class="fas fa-car-on"></i>
                        <h3>Нямате изпратени персонални заявки.</h3>
                        <p>Когато изпратите заявка, тя ще се появи тук заедно със статуса си.</p>
                        <div class="stack-actions">
                            <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn">Нова персонална заявка</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="inquiry-list">
                        <?php foreach ($userRequests as $request): ?>
                            <?php
                            $requestName = trim((string) ($request['preferred_brand'] ?? '') . ' ' . (string) ($request['model'] ?? ''));
                            $requestStatus = $request['request_status'] ?? 'new';
                            ?>
                            <article class="inquiry-card">
                                <div class="inquiry-card-head">
                                    <time datetime="<?php echo e($request['created_at']); ?>">
                                        <?php echo date('d.m.Y H:i', strtotime($request['created_at'])); ?>
                                    </time>
                                    <div class="inquiry-card-tags">
                                        <span class="inquiry-card-tag">
                                            <?php echo e($requestName !== '' ? $requestName : 'Заявка без посочен модел'); ?>
                                        </span>
                                        <span class="status-badge <?php echo e(status_tone_class($requestStatus)); ?>">
                                            <?php echo e($requestStatusLabels[$requestStatus] ?? $requestStatus); ?>
                                        </span>
                                    </div>
                                </div>
                                <p>Заявка #<?php echo (int) $request['request_id']; ?> се обработва според текущия статус, който виждате тук.</p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
