<?php
require_once __DIR__ . '/includes/bootstrap.php';

$setupSuccessful = false;
$setupMessage = '';

try {
    $conn = getDBConnection();
    $sql = file_get_contents(__DIR__ . '/custom_order_schema.sql');

    if ($sql === false) {
        throw new RuntimeException('Unable to read custom_order_schema.sql.');
    }

    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $sql = trim((string) $sql);

    if ($sql === '') {
        throw new RuntimeException('The custom order schema is empty.');
    }

    if (!$conn->multi_query($sql)) {
        throw new RuntimeException('Schema execution failed: ' . $conn->error);
    }

    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());

    if ($conn->errno) {
        throw new RuntimeException('Schema execution failed: ' . $conn->error);
    }

    $setupSuccessful = custom_requests_enabled();
    $setupMessage = $setupSuccessful
        ? 'Таблицата custom_car_requests беше създадена успешно.'
        : 'Схемата беше изпълнена, но таблицата все още не се открива.';
} catch (Throwable $e) {
    error_log('Custom order setup error: ' . $e->getMessage());
    $setupMessage = 'Възникна проблем при създаването на custom order таблицата. Проверете дали MySQL работи и дали базата е импортирана.';
}

$pageTitle = 'Custom Order Setup | ' . APP_NAME;
$metaRobots = 'noindex,nofollow';
require_once __DIR__ . '/includes/header.php';
?>

<section class="contact-page">
    <div class="container">
        <div class="page-hero">
            <span class="section-kicker">Setup</span>
            <h1>Custom order setup</h1>
            <p>Тази помощна страница създава таблицата за персонализирани заявки, ако тя липсва.</p>
        </div>

        <div class="contact-card">
            <div class="status-card <?php echo $setupSuccessful ? 'success' : 'error'; ?>">
                <i class="fas <?php echo $setupSuccessful ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <p><?php echo e($setupMessage); ?></p>
            </div>

            <div class="stack-actions">
                <a href="<?php echo e(base_url('custom-order.php')); ?>" class="btn">Към custom order формата</a>
                <a href="<?php echo e(base_url('admin/custom-requests.php')); ?>" class="btn btn-secondary">Към admin заявките</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
