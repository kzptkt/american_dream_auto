<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/profile-services.php';

$conn = getDBConnection();
$featuredCars = [];

$stmt = $conn->prepare('SELECT id, brand, model, year, fuel_type, transmission, price FROM cars ORDER BY is_featured DESC, created_at DESC LIMIT 3');
$stmt->execute();
$result = $stmt->get_result();

while ($car = $result->fetch_assoc()) {
    $featuredCars[] = $car;
}

$stmt->close();
$homepageReviews = fetch_homepage_reviews(3);
$conn->close();

$fallbackTestimonials = [
    [
        'rating' => 5,
        'title' => 'Спокойна и ясна комуникация',
        'content' => 'Колата пристигна в отлично състояние и целият процес беше много по-спокоен, отколкото очаквах. Комуникацията беше ясна от началото до края.',
        'author' => 'Иван Петров',
        'location' => 'Варна',
        'image' => asset_url('images/man-5519413_1280.jpg'),
    ],
    [
        'rating' => 5,
        'title' => 'Полезни реални насоки',
        'content' => 'Най-много ми хареса, че получих реалистични насоки и не ме притискаха с решение. Каталогът е лесен за разглеждане, а екипът е отзивчив.',
        'author' => 'Мария Георгиева',
        'location' => 'София',
        'image' => asset_url('images/images.jpg'),
    ],
    [
        'rating' => 5,
        'title' => 'Спести ми време в търсенето',
        'content' => 'Получих по-добра представа какво търся още след първия разговор. Персонализираната поръчка ми спести много време и безсмислено търсене.',
        'author' => 'Георги Иванов',
        'location' => 'Пловдив',
        'image' => asset_url('images/342A2865-kopi.jpg'),
    ],
];

$pageTitle = 'American Dream Auto - Американски автомобили';
$metaDescription = 'Каталог с американски автомобили, подбрани оферти и персонализирани заявки за внос чрез American Dream Auto.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="home-hero">
    <div class="container">
        <div class="hero-frame">
            <div class="hero-copy">
                <span class="section-kicker">Автомобили от САЩ без излишен риск</span>
                <h1>Намерете автомобил, който изглежда уверено още преди да запалите.</h1>
                <p>Подбрани предложения, ясна комуникация и персонално съдействие при избор, внос и финализиране на покупката.</p>

                <div class="hero-actions">
                    <a href="<?php echo e(base_url('catalog.php')); ?>" class="btn">Разгледай каталога</a>
                    <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn btn-secondary">Заяви търсене по поръчка</a>
                </div>

                <div class="hero-metrics">
                    <div class="metric-card">
                        <strong>500+</strong>
                        <span>доволни клиенти</span>
                    </div>
                    <div class="metric-card">
                        <strong>1000+</strong>
                        <span>внесени автомобила</span>
                    </div>
                    <div class="metric-card">
                        <strong>5 години</strong>
                        <span>опит в подбора и вноса</span>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <img src="<?php echo e(asset_url('images/OIP.jpg')); ?>" alt="Премиум автомобил от каталога">
                <div class="hero-badge">Проверени предложения</div>
                <div class="hero-floating-card">
                    <strong>Каталог + персонална поръчка</strong>
                    <p>Ако не виждате точния автомобил, изпратете заявка и ще търсим по вашите критерии.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="section-heading">
            <span class="section-kicker">Топ предложения</span>
            <h2>Автомобили, които си струва да разгледате първо</h2>
            <p>Избрани налични предложения от каталога, подредени така, че най-интересните автомобили да са отпред.</p>
        </div>

        <?php if (empty($featuredCars)): ?>
            <div class="empty-state">
                <i class="fas fa-car-side"></i>
                <h3>В момента няма публикувани предложения.</h3>
                <p>Разгледайте каталога по-късно или ни изпратете персонализирана заявка за автомобил.</p>
                <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn">Изпрати персонализирана поръчка</a>
            </div>
        <?php else: ?>
            <div class="featured-grid">
                <?php foreach ($featuredCars as $car): ?>
                    <article class="car-card">
                        <div class="car-card-media">
                            <img src="<?php echo e(url_with_query('image.php', ['id' => $car['id']])); ?>" alt="<?php echo e($car['brand'] . ' ' . $car['model']); ?>">
                            <span class="car-card-badge"><?php echo e((int) $car['year']); ?></span>
                        </div>
                        <div class="car-card-content">
                            <div class="car-card-head">
                                <div>
                                    <h3><?php echo e($car['brand'] . ' ' . $car['model']); ?></h3>
                                    <p>Подбран автомобил от нашата селекция</p>
                                </div>
                                <span class="car-price"><?php echo number_format((float) $car['price'], 0, ',', ' '); ?> лв.</span>
                            </div>

                            <div class="car-meta">
                                <span class="meta-pill"><?php echo e($car['fuel_type']); ?></span>
                                <span class="meta-pill"><?php echo e($car['transmission']); ?></span>
                            </div>

                            <div class="car-card-footer">
                                <span class="car-card-description">Вижте повече снимки, оборудване и описание на автомобила.</span>
                                <a href="<?php echo e(url_with_query('car-details.php', ['id' => $car['id']])); ?>" class="btn btn-sm">Детайли</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="story-grid">
            <article class="story-card">
                <i class="fas fa-magnifying-glass-chart"></i>
                <h3>Подбор с повече контекст</h3>
                <p>Не просто публикуваме обяви, а подреждаме автомобилите така, че да се ориентирате по-бързо кое си заслужава.</p>
            </article>
            <article class="story-card">
                <i class="fas fa-file-shield"></i>
                <h3>По-прозрачен процес</h3>
                <p>От първия въпрос до финалното решение държим комуникацията ясна и реалистична, без излишно объркване.</p>
            </article>
            <article class="story-card">
                <i class="fas fa-handshake-angle"></i>
                <h3>Помощ и след избора</h3>
                <p>Съдействаме не само с намирането на автомобил, а и с организацията около следващите стъпки.</p>
            </article>
        </div>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="cta-band">
            <div>
                <span class="section-kicker">Не намирате точния модел?</span>
                <h2>Опишете мечтания автомобил и ще търсим по вашите критерии.</h2>
                <p>Изпратете марка, бюджет, предпочитания и екстри, а ние ще подготвим по-точно предложение.</p>
            </div>
            <div class="stack-actions">
                <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn">Създай заявка</a>
                <a href="<?php echo e(base_url('contact.php')); ?>" class="btn btn-secondary">Задай въпрос</a>
            </div>
        </div>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="section-heading">
            <span class="section-kicker">Отзиви</span>
            <h2>Какво казват нашите клиенти</h2>
            <p>Реални впечатления от хора, които вече са минали през процеса с нас.</p>
        </div>

        <?php $testimonials = !empty($homepageReviews) ? $homepageReviews : $fallbackTestimonials; ?>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $testimonial): ?>
                <?php
                $rating = (int) ($testimonial['rating'] ?? 5);
                $authorName = $testimonial['full_name'] ?? $testimonial['author'] ?? 'Клиент';
                $authorLocation = trim((string) ($testimonial['city_country'] ?? $testimonial['location'] ?? ''));
                $authorImage = isset($testimonial['profile_image'])
                    ? profile_image_url($testimonial['profile_image'])
                    : ($testimonial['image'] ?? null);
                ?>
                <article class="testimonial-card">
                    <div class="testimonial-rating"><?php echo e(str_repeat('★', max(1, min(5, $rating)))); ?></div>
                    <?php if (!empty($testimonial['title'])): ?>
                        <h3><?php echo e($testimonial['title']); ?></h3>
                    <?php endif; ?>
                    <p>“<?php echo e($testimonial['content']); ?>”</p>
                    <div class="testimonial-author">
                        <?php if ($authorImage): ?>
                            <img src="<?php echo e($authorImage); ?>" alt="<?php echo e($authorName); ?>">
                        <?php else: ?>
                            <span class="testimonial-avatar-fallback"><?php echo e(user_avatar_initial($authorName)); ?></span>
                        <?php endif; ?>
                        <div>
                            <strong><?php echo e($authorName); ?></strong>
                            <span><?php echo e($authorLocation !== '' ? $authorLocation : 'Доволен клиент'); ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
