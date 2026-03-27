<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = $pageTitle ?? ('404 | ' . APP_NAME);
$metaDescription = $metaDescription ?? 'Страницата не беше намерена. Върнете се към каталога или началната страница.';
$notFoundHeading = $notFoundHeading ?? 'Страницата не е намерена';
$notFoundMessage = $notFoundMessage ?? 'Потърсеното съдържание не съществува, преместено е или адресът е въведен неправилно.';
$notFoundActions = $notFoundActions ?? [
    [
        'href' => base_url('catalog.php'),
        'label' => 'Към каталога',
        'class' => 'btn',
    ],
    [
        'href' => base_url('index.php'),
        'label' => 'Начална страница',
        'class' => 'btn btn-secondary',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="catalog-page">
    <div class="container">
        <div class="page-hero">
            <span class="section-kicker">404</span>
            <h1><?php echo e($notFoundHeading); ?></h1>
            <p><?php echo e($notFoundMessage); ?></p>
        </div>

        <div class="empty-state not-found-state">
            <i class="fas fa-triangle-exclamation"></i>
            <h3>Нека ви върнем към работещите страници.</h3>
            <p>Можете да разгледате наличните автомобили, да се върнете на началната страница или да изпратите персонализирана заявка.</p>
            <div class="stack-actions">
                <?php foreach ($notFoundActions as $action): ?>
                    <a href="<?php echo e($action['href'] ?? '#'); ?>" class="<?php echo e($action['class'] ?? 'btn'); ?>">
                        <?php echo e($action['label'] ?? 'Назад'); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
