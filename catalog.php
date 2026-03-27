<?php
require_once __DIR__ . '/includes/bootstrap.php';

$conn = getDBConnection();

$search = trim((string) ($_GET['search'] ?? ''));
$brand = trim((string) ($_GET['brand'] ?? ''));
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
$fuelType = trim((string) ($_GET['fuel_type'] ?? ''));
$transmission = trim((string) ($_GET['transmission'] ?? ''));
$featuredFilter = (string) ($_GET['featured'] ?? '');
$minPrice = filter_input(INPUT_GET, 'min_price', FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
$maxPrice = filter_input(INPUT_GET, 'max_price', FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
$sort = trim((string) ($_GET['sort'] ?? 'newest'));
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$perPage = 9;

if ($minPrice !== false && $maxPrice !== false && $minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
}

$allowedSorts = [
    'newest' => [
        'label' => 'Най-нови',
        'sql' => 'is_featured DESC, created_at DESC',
    ],
    'price_asc' => [
        'label' => 'Цена: ниска към висока',
        'sql' => 'price ASC, created_at DESC',
    ],
    'price_desc' => [
        'label' => 'Цена: висока към ниска',
        'sql' => 'price DESC, created_at DESC',
    ],
    'year_desc' => [
        'label' => 'Година: най-нови',
        'sql' => 'year DESC, created_at DESC',
    ],
    'mileage_asc' => [
        'label' => 'Пробег: най-нисък',
        'sql' => 'mileage ASC, created_at DESC',
    ],
];

if (!isset($allowedSorts[$sort])) {
    $sort = 'newest';
}

$filters = [
    'search' => $search,
    'brand' => $brand,
    'year' => $year ?: '',
    'fuel_type' => $fuelType,
    'transmission' => $transmission,
    'featured' => $featuredFilter,
    'min_price' => ($minPrice !== false && $minPrice !== null) ? $minPrice : '',
    'max_price' => ($maxPrice !== false && $maxPrice !== null) ? $maxPrice : '',
    'sort' => $sort,
];

$where = ['1=1'];
$params = [];
$types = '';

if ($search !== '') {
    $searchLike = '%' . $search . '%';
    $where[] = '(brand LIKE ? OR model LIKE ? OR engine LIKE ? OR description LIKE ?)';
    array_push($params, $searchLike, $searchLike, $searchLike, $searchLike);
    $types .= 'ssss';
}

if ($brand !== '') {
    $where[] = 'brand = ?';
    $params[] = $brand;
    $types .= 's';
}

if ($year) {
    $where[] = 'year = ?';
    $params[] = $year;
    $types .= 'i';
}

if ($fuelType !== '') {
    $where[] = 'fuel_type = ?';
    $params[] = $fuelType;
    $types .= 's';
}

if ($transmission !== '') {
    $where[] = 'transmission = ?';
    $params[] = $transmission;
    $types .= 's';
}

if ($featuredFilter === '1') {
    $where[] = 'is_featured = 1';
}

if ($minPrice !== false && $minPrice !== null) {
    $where[] = 'price >= ?';
    $params[] = $minPrice;
    $types .= 'd';
}

if ($maxPrice !== false && $maxPrice !== null) {
    $where[] = 'price <= ?';
    $params[] = $maxPrice;
    $types .= 'd';
}

$whereSql = implode(' AND ', $where);

$countSql = 'SELECT COUNT(*) AS total FROM cars WHERE ' . $whereSql;
$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalCars = (int) $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

$pagination = pagination_data($totalCars, $perPage, $page);
$page = $pagination['current_page'];

$carsSql = 'SELECT id, brand, model, year, mileage, fuel_type, transmission, engine, price, is_featured FROM cars WHERE ' . $whereSql .
    ' ORDER BY ' . $allowedSorts[$sort]['sql'] . ' LIMIT ? OFFSET ?';
$carsParams = $params;
$carsTypes = $types . 'ii';
$carsParams[] = $pagination['per_page'];
$carsParams[] = $pagination['offset'];

$stmt = $conn->prepare($carsSql);
$stmt->bind_param($carsTypes, ...$carsParams);
$stmt->execute();
$result = $stmt->get_result();

$cars = [];
while ($car = $result->fetch_assoc()) {
    $cars[] = $car;
}
$stmt->close();

$brands = [];
$years = [];
$fuelTypes = [];
$transmissions = [];

$stmt = $conn->prepare('SELECT DISTINCT brand FROM cars ORDER BY brand');
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $brands[] = $row['brand'];
}
$stmt->close();

$stmt = $conn->prepare('SELECT DISTINCT year FROM cars ORDER BY year DESC');
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $years[] = (int) $row['year'];
}
$stmt->close();

$stmt = $conn->prepare('SELECT DISTINCT fuel_type FROM cars ORDER BY fuel_type');
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $fuelTypes[] = $row['fuel_type'];
}
$stmt->close();

$stmt = $conn->prepare('SELECT DISTINCT transmission FROM cars ORDER BY transmission');
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $transmissions[] = $row['transmission'];
}
$stmt->close();
$conn->close();

$activeFilterCount = 0;
foreach ($filters as $key => $value) {
    if ($key === 'sort') {
        continue;
    }

    if ($value !== '' && $value !== null) {
        $activeFilterCount++;
    }
}

$hasResults = !empty($cars);
$resultsStart = $totalCars > 0 ? $pagination['offset'] + 1 : 0;
$resultsEnd = $totalCars > 0 ? $pagination['offset'] + count($cars) : 0;
$queryState = filter_query_params([
    'search' => $search,
    'brand' => $brand,
    'year' => $filters['year'],
    'fuel_type' => $fuelType,
    'transmission' => $transmission,
    'featured' => $featuredFilter,
    'min_price' => $filters['min_price'],
    'max_price' => $filters['max_price'],
    'sort' => $sort !== 'newest' ? $sort : null,
]);

$pageTitle = $search !== ''
    ? 'Търсене за "' . $search . '" | ' . APP_NAME
    : 'Каталог автомобили | ' . APP_NAME;
$metaDescription = $search !== ''
    ? 'Резултати за "' . $search . '" в каталога на American Dream Auto. Филтрирайте по марка, година, цена и сортиране.'
    : 'Разгледайте каталога на American Dream Auto с филтри по марка, година, цена, гориво, скоростна кутия и подредба по най-важните критерии.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="catalog-page">
    <div class="container">
        <div class="page-hero">
            <span class="section-kicker">Каталог</span>
            <h1>Подбрани автомобили с по-ясна ориентация още от първия поглед.</h1>
            <p>Търсете по ключова дума, филтрирайте по основни параметри и подредете резултатите така, че най-подходящите предложения да излязат отпред.</p>
        </div>

        <div class="catalog-toolbar">
            <div class="cta-band">
                <div>
                    <span class="section-kicker">Няма точен резултат?</span>
                    <h2>Изпратете персонализирана заявка и ще търсим по вашите критерии.</h2>
                    <p>Това е най-бързият начин да получите по-релевантни предложения, ако търсите специфична конфигурация или конкретен модел.</p>
                </div>
                <div class="stack-actions">
                    <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn">Персонализирана поръчка</a>
                </div>
            </div>

            <div class="catalog-filters">
                <form method="GET" action="<?php echo e(base_url('catalog.php')); ?>" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="search">Търсене</label>
                            <input type="search" id="search" name="search" value="<?php echo e($search); ?>" placeholder="Марка, модел, двигател, описание">
                        </div>

                        <div class="filter-group">
                            <label for="brand">Марка</label>
                            <select name="brand" id="brand">
                                <option value="">Всички марки</option>
                                <?php foreach ($brands as $optionBrand): ?>
                                    <option value="<?php echo e($optionBrand); ?>" <?php echo $brand === $optionBrand ? 'selected' : ''; ?>>
                                        <?php echo e($optionBrand); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="year">Година</label>
                            <select name="year" id="year">
                                <option value="">Всички години</option>
                                <?php foreach ($years as $optionYear): ?>
                                    <option value="<?php echo (int) $optionYear; ?>" <?php echo (string) $filters['year'] === (string) $optionYear ? 'selected' : ''; ?>>
                                        <?php echo (int) $optionYear; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="fuel_type">Гориво</label>
                            <select name="fuel_type" id="fuel_type">
                                <option value="">Всички видове</option>
                                <?php foreach ($fuelTypes as $optionFuelType): ?>
                                    <option value="<?php echo e($optionFuelType); ?>" <?php echo $fuelType === $optionFuelType ? 'selected' : ''; ?>>
                                        <?php echo e($optionFuelType); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="transmission">Скоростна кутия</label>
                            <select name="transmission" id="transmission">
                                <option value="">Всички видове</option>
                                <?php foreach ($transmissions as $optionTransmission): ?>
                                    <option value="<?php echo e($optionTransmission); ?>" <?php echo $transmission === $optionTransmission ? 'selected' : ''; ?>>
                                        <?php echo e($optionTransmission); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="featured">Подбор</label>
                            <select name="featured" id="featured">
                                <option value="">Всички</option>
                                <option value="1" <?php echo $featuredFilter === '1' ? 'selected' : ''; ?>>Само топ предложения</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="min_price">Цена от</label>
                            <input type="number" name="min_price" id="min_price" value="<?php echo e((string) $filters['min_price']); ?>" min="0" step="0.01" placeholder="0">
                        </div>

                        <div class="filter-group">
                            <label for="max_price">Цена до</label>
                            <input type="number" name="max_price" id="max_price" value="<?php echo e((string) $filters['max_price']); ?>" min="0" step="0.01" placeholder="100000">
                        </div>
                    </div>

                    <div class="filter-row filter-row-compact">
                        <div class="filter-group">
                            <label for="sort">Подреди по</label>
                            <select name="sort" id="sort">
                                <?php foreach ($allowedSorts as $sortKey => $sortOption): ?>
                                    <option value="<?php echo e($sortKey); ?>" <?php echo $sort === $sortKey ? 'selected' : ''; ?>>
                                        <?php echo e($sortOption['label']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="results-summary-line">
                            <?php if ($totalCars > 0): ?>
                                Показани <?php echo $resultsStart; ?>-<?php echo $resultsEnd; ?> от <?php echo $totalCars; ?> автомобила
                            <?php else: ?>
                                Няма намерени автомобили
                            <?php endif; ?>
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="btn">Филтрирай</button>
                            <a href="<?php echo e(base_url('catalog.php')); ?>" class="btn btn-secondary">Изчисти</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="catalog-summary">
                <article class="summary-card">
                    <h3><?php echo $totalCars; ?></h3>
                    <p>общо намерени автомобила</p>
                </article>
                <article class="summary-card">
                    <h3><?php echo $activeFilterCount; ?></h3>
                    <p>активни филтъра</p>
                </article>
                <article class="summary-card">
                    <h3><?php echo e($allowedSorts[$sort]['label']); ?></h3>
                    <p>текущо сортиране</p>
                </article>
            </div>

            <?php if (!empty($queryState)): ?>
                <div class="active-filters">
                    <?php if ($search !== ''): ?>
                        <span class="meta-pill">Търсене: <?php echo e($search); ?></span>
                    <?php endif; ?>
                    <?php if ($brand !== ''): ?>
                        <span class="meta-pill">Марка: <?php echo e($brand); ?></span>
                    <?php endif; ?>
                    <?php if ($filters['year'] !== ''): ?>
                        <span class="meta-pill">Година: <?php echo e($filters['year']); ?></span>
                    <?php endif; ?>
                    <?php if ($fuelType !== ''): ?>
                        <span class="meta-pill">Гориво: <?php echo e($fuelType); ?></span>
                    <?php endif; ?>
                    <?php if ($transmission !== ''): ?>
                        <span class="meta-pill">Трансмисия: <?php echo e($transmission); ?></span>
                    <?php endif; ?>
                    <?php if ($featuredFilter === '1'): ?>
                        <span class="meta-pill">Само топ предложения</span>
                    <?php endif; ?>
                    <?php if ($filters['min_price'] !== ''): ?>
                        <span class="meta-pill">Цена от: <?php echo e(number_format((float) $filters['min_price'], 0, ',', ' ')); ?> лв.</span>
                    <?php endif; ?>
                    <?php if ($filters['max_price'] !== ''): ?>
                        <span class="meta-pill">Цена до: <?php echo e(number_format((float) $filters['max_price'], 0, ',', ' ')); ?> лв.</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!$hasResults): ?>
                <div class="empty-state">
                    <i class="fas fa-filter-circle-xmark"></i>
                    <h3>Не открихме автомобили по зададените критерии.</h3>
                    <p>Опитайте с по-широко търсене, изчистете част от филтрите или ни изпратете заявка за конкретния модел, който търсите.</p>
                    <div class="empty-state-list">
                        <span>Проверете ключовата дума и правописа</span>
                        <span>Разширете диапазона на цената</span>
                        <span>Премахнете филтрите за година или трансмисия</span>
                    </div>
                    <div class="stack-actions">
                        <a href="<?php echo e(base_url('catalog.php')); ?>" class="btn">Виж всички автомобили</a>
                        <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn btn-secondary">Изпрати заявка</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="results-grid">
                    <?php foreach ($cars as $car): ?>
                        <article class="car-card">
                            <div class="car-card-media">
                                <img src="<?php echo e(url_with_query('image.php', ['id' => $car['id']])); ?>" alt="<?php echo e($car['brand'] . ' ' . $car['model']); ?>" loading="lazy">
                                <?php if (!empty($car['is_featured'])): ?>
                                    <span class="car-card-badge">Топ избор</span>
                                <?php endif; ?>
                            </div>
                            <div class="car-card-content">
                                <div class="car-card-head">
                                    <div>
                                        <h3><?php echo e($car['brand'] . ' ' . $car['model']); ?></h3>
                                        <p><?php echo e($car['engine']); ?></p>
                                    </div>
                                    <span class="car-price"><?php echo number_format((float) $car['price'], 0, ',', ' '); ?> лв.</span>
                                </div>

                                <div class="car-meta">
                                    <span class="meta-pill"><?php echo e($car['year']); ?></span>
                                    <span class="meta-pill"><?php echo e($car['fuel_type']); ?></span>
                                    <span class="meta-pill"><?php echo e($car['transmission']); ?></span>
                                    <span class="meta-pill"><?php echo number_format((int) $car['mileage'], 0, ',', ' '); ?> км</span>
                                </div>

                                <div class="car-card-footer">
                                    <span class="car-card-description">Прегледайте снимки, описание и форма за запитване към конкретния автомобил.</span>
                                    <a href="<?php echo e(url_with_query('car-details.php', ['id' => $car['id']])); ?>" class="btn btn-sm">Виж повече</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav class="pagination-nav" aria-label="Навигация между страниците">
                        <?php for ($pageNumber = 1; $pageNumber <= $pagination['total_pages']; $pageNumber++): ?>
                            <a
                                href="<?php echo e(url_with_query('catalog.php', array_merge($queryState, ['page' => $pageNumber]))); ?>"
                                class="pagination-link<?php echo $pageNumber === $pagination['current_page'] ? ' is-active' : ''; ?>"
                            >
                                <?php echo $pageNumber; ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
