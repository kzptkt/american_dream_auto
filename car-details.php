<?php
require_once __DIR__ . '/includes/bootstrap.php';

$carId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$carId) {
    render_not_found_page(
        'Автомобилът не беше намерен',
        'Линкът към този автомобил е невалиден или обявата вече не е налична.',
        [
            ['href' => base_url('catalog.php'), 'label' => 'Към каталога', 'class' => 'btn'],
            ['href' => base_url('index.php'), 'label' => 'Начална страница', 'class' => 'btn btn-secondary'],
        ]
    );
}

$conn = getDBConnection();
$stmt = $conn->prepare('SELECT id, brand, model, year, mileage, fuel_type, transmission, engine, price, description, is_featured FROM cars WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $carId);
$stmt->execute();
$result = $stmt->get_result();
$car = $result->num_rows === 1 ? $result->fetch_assoc() : null;
$stmt->close();

if ($car === null) {
    $conn->close();
    render_not_found_page(
        'Автомобилът не беше намерен',
        'Тази обява вече не е налична или е премахната от каталога.',
        [
            ['href' => base_url('catalog.php'), 'label' => 'Към каталога', 'class' => 'btn'],
            ['href' => base_url('custom-order.php'), 'label' => 'Персонализирана поръчка', 'class' => 'btn btn-secondary'],
        ]
    );
}

$relatedCars = [];
$relatedStmt = $conn->prepare('SELECT id, brand, model, year, fuel_type, transmission, price FROM cars WHERE id != ? AND brand = ? ORDER BY is_featured DESC, created_at DESC LIMIT 3');
$relatedStmt->bind_param('is', $car['id'], $car['brand']);
$relatedStmt->execute();
$relatedResult = $relatedStmt->get_result();
while ($relatedCar = $relatedResult->fetch_assoc()) {
    $relatedCars[] = $relatedCar;
}
$relatedStmt->close();

if (empty($relatedCars)) {
    $fallbackStmt = $conn->prepare('SELECT id, brand, model, year, fuel_type, transmission, price FROM cars WHERE id != ? ORDER BY is_featured DESC, created_at DESC LIMIT 3');
    $fallbackStmt->bind_param('i', $car['id']);
    $fallbackStmt->execute();
    $fallbackResult = $fallbackStmt->get_result();
    while ($relatedCar = $fallbackResult->fetch_assoc()) {
        $relatedCars[] = $relatedCar;
    }
    $fallbackStmt->close();
}

$conn->close();

$pageTitle = $car['brand'] . ' ' . $car['model'] . ' | ' . APP_NAME;
$metaDescription = text_excerpt(
    $car['brand'] . ' ' . $car['model'] . ' ' . $car['year'] . ', ' . $car['engine'] . ', ' . $car['fuel_type'] . ', цена ' . number_format((float) $car['price'], 0, ',', ' ') . ' лв. ' . trim((string) ($car['description'] ?? '')),
    160
);
require_once __DIR__ . '/includes/header.php';
?>

<section class="details-page">
    <div class="container">
        <div class="page-hero">
            <span class="section-kicker">Детайли за автомобил</span>
            <h1><?php echo e($car['brand'] . ' ' . $car['model']); ?></h1>
            <p>Прегледайте основната информация, оборудването и подгответе запитване за този автомобил само с няколко клика.</p>
        </div>

        <div class="details-layout">
            <article class="details-main">
                <div class="details-media">
                    <img src="<?php echo e(url_with_query('image.php', ['id' => $car['id']])); ?>" alt="<?php echo e($car['brand'] . ' ' . $car['model']); ?>">
                </div>

                <div class="details-body">
                    <div class="details-topline">
                        <span class="detail-status"><?php echo !empty($car['is_featured']) ? 'Топ предложение' : 'Наличен автомобил'; ?></span>
                    </div>

                    <div>
                        <div class="details-price"><?php echo number_format((float) $car['price'], 0, ',', ' '); ?> лв.</div>
                    </div>

                    <div class="spec-grid">
                        <div class="spec-card">
                            <span>Година</span>
                            <strong><?php echo e($car['year']); ?></strong>
                        </div>
                        <div class="spec-card">
                            <span>Пробег</span>
                            <strong><?php echo number_format((int) $car['mileage'], 0, ',', ' '); ?> км</strong>
                        </div>
                        <div class="spec-card">
                            <span>Двигател</span>
                            <strong><?php echo e($car['engine']); ?></strong>
                        </div>
                        <div class="spec-card">
                            <span>Гориво</span>
                            <strong><?php echo e($car['fuel_type']); ?></strong>
                        </div>
                        <div class="spec-card">
                            <span>Трансмисия</span>
                            <strong><?php echo e($car['transmission']); ?></strong>
                        </div>
                        <div class="spec-card">
                            <span>Статус</span>
                            <strong><?php echo !empty($car['is_featured']) ? 'Приоритетно предложение' : 'Свободен за запитване'; ?></strong>
                        </div>
                    </div>

                    <div class="details-copy">
                        <h2>Описание</h2>
                        <p><?php echo nl2br(e($car['description'])); ?></p>
                    </div>

                    <div class="details-actions">
                        <a href="<?php echo e(url_with_query('contact.php', ['car_id' => $car['id']])); ?>" class="btn">
                            <i class="fas fa-envelope"></i>
                            Изпрати запитване
                        </a>
                        <a href="<?php echo e(base_url('catalog.php')); ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Обратно към каталога
                        </a>
                    </div>
                </div>
            </article>

            <aside class="details-aside">
                <div>
                    <span class="section-kicker">Бърза ориентация</span>
                    <h2>Подходящ, ако търсите уверено и добре оборудвано предложение.</h2>
                </div>

                <div class="aside-list">
                    <div class="aside-item">
                        <span>Марка и модел</span>
                        <strong><?php echo e($car['brand'] . ' ' . $car['model']); ?></strong>
                    </div>
                    <div class="aside-item">
                        <span>Цена</span>
                        <strong><?php echo number_format((float) $car['price'], 0, ',', ' '); ?> лв.</strong>
                    </div>
                    <div class="aside-item">
                        <span>Състояние в каталога</span>
                        <strong><?php echo !empty($car['is_featured']) ? 'Топ предложение' : 'Стандартна обява'; ?></strong>
                    </div>
                </div>

                <div class="story-card">
                    <i class="fas fa-circle-info"></i>
                    <h3>Искате още детайли?</h3>
                    <p>Използвайте формата за контакт и задайте конкретни въпроси за история, състояние, доставка или регистрация.</p>
                </div>

                <div class="stack-actions">
                    <a href="<?php echo e(url_with_query('contact.php', ['car_id' => $car['id']])); ?>" class="btn">Питай за тази кола</a>
                    <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn btn-secondary">Търси сходен модел</a>
                </div>
            </aside>
        </div>

        <?php if (!empty($relatedCars)): ?>
            <div class="related-section">
                <div class="section-heading">
                    <span class="section-kicker">Още предложения</span>
                    <h2>Подобни автомобили, които си струва да разгледате</h2>
                    <p>Ако този модел е близо до това, което търсите, тези предложения може също да ви допаднат.</p>
                </div>

                <div class="results-grid">
                    <?php foreach ($relatedCars as $relatedCar): ?>
                        <article class="car-card">
                            <div class="car-card-media">
                                <img src="<?php echo e(url_with_query('image.php', ['id' => $relatedCar['id']])); ?>" alt="<?php echo e($relatedCar['brand'] . ' ' . $relatedCar['model']); ?>" loading="lazy">
                                <span class="car-card-badge"><?php echo e((string) $relatedCar['year']); ?></span>
                            </div>
                            <div class="car-card-content">
                                <div class="car-card-head">
                                    <div>
                                        <h3><?php echo e($relatedCar['brand'] . ' ' . $relatedCar['model']); ?></h3>
                                        <p><?php echo e($relatedCar['fuel_type'] . ' • ' . $relatedCar['transmission']); ?></p>
                                    </div>
                                    <span class="car-price"><?php echo number_format((float) $relatedCar['price'], 0, ',', ' '); ?> лв.</span>
                                </div>

                                <div class="car-card-footer">
                                    <span class="car-card-description">Отворете детайлите и сравнете оборудването, цената и общата конфигурация.</span>
                                    <a href="<?php echo e(url_with_query('car-details.php', ['id' => $relatedCar['id']])); ?>" class="btn btn-sm">Виж повече</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
