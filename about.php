<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'За нас - American Dream Auto';
require_once __DIR__ . '/includes/header.php';
?>

<section class="about-page">
    <div class="container">
        <div class="page-hero">
            <span class="section-kicker">За нас</span>
            <h1>Партньор за избор на американски автомобил с по-ясен и подреден процес.</h1>
            <p>Работим така, че изборът, запитването и комуникацията да изглеждат уверени, а не объркващи още от първия контакт.</p>
        </div>

        <div class="about-layout">
            <article class="details-main">
                <div class="about-body">
                    <h2>Нашата история</h2>
                    <p>American Dream Auto е специализиран проект за внос и подбор на американски автомобили. Целта ни е да направим процеса по-спокоен, по-ясен и по-лесен за хората, които търсят не просто обява, а надеждно съдействие.</p>

                    <h2>Нашата мисия</h2>
                    <p>Искаме да съчетаем добро визуално представяне, удобен каталог и нормална човешка комуникация. Така клиентът може да вземе по-информирано решение без излишен шум и без да губи време.</p>

                    <h2>Как помагаме</h2>
                    <ul>
                        <li><i class="fas fa-check"></i><span>Подбор на автомобили и ясно подреден каталог</span></li>
                        <li><i class="fas fa-check"></i><span>Съдействие при запитване за конкретна налична обява</span></li>
                        <li><i class="fas fa-check"></i><span>Персонализирана поръчка при по-специфични изисквания</span></li>
                        <li><i class="fas fa-check"></i><span>Насоки за следващи стъпки около внос, транспорт и регистрация</span></li>
                    </ul>

                    <h2>Защо хората избират този подход</h2>
                    <div class="info-grid-3">
                        <article class="info-card">
                            <i class="fas fa-shield-halved"></i>
                            <h3>По-ясен процес</h3>
                            <p>Подреждаме информацията така, че да виждате най-важното още от първите секунди.</p>
                        </article>
                        <article class="info-card">
                            <i class="fas fa-eye"></i>
                            <h3>Повече прозрачност</h3>
                            <p>Стремим се комуникацията да е реалистична и конкретна, а не претрупана с обещания.</p>
                        </article>
                        <article class="info-card">
                            <i class="fas fa-headset"></i>
                            <h3>Лично отношение</h3>
                            <p>Имате бърз начин да зададете въпрос, да изпратите заявка и да получите насока.</p>
                        </article>
                    </div>
                </div>
            </article>

            <aside class="details-aside about-media">
                <img src="<?php echo e(asset_url('images/Screenshot (2).png')); ?>" alt="American Dream Auto">
                <div class="story-card">
                    <i class="fas fa-route"></i>
                    <h3>От каталог до контакт</h3>
                    <p>Сайтът е организиран така, че да преминавате логично от разглеждане, към запитване, към по-конкретна поръчка.</p>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
