<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/form-services.php';

$errors = [];
$flashMessages = consume_flash_messages();
$formData = prefill_custom_order_form_data(custom_order_form_defaults());
$currentYear = custom_order_form_current_year();
$currentStep = 1;
$customRequestsAvailable = custom_requests_enabled();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$customRequestsAvailable) {
        $errors[] = 'Custom order requests are not available until the custom request table is installed.';
    }

    if (!validate_csrf_request()) {
        $errors[] = 'Невалидна заявка. Моля, опитайте отново.';
    }

    $formData = normalize_custom_order_form_input($_POST);
    $currentStep = max(1, min(6, (int) ($_POST['current_step'] ?? 1)));
    $errors = array_merge($errors, validate_custom_order_form_input($formData));

    if (empty($errors)) {
        $referenceImagePayload = process_custom_order_reference_image_upload($_FILES['reference_image'] ?? [], $errors);

        if (empty($errors)) {
            try {
                if (!save_custom_order_request($formData, $referenceImagePayload)) {
                    $errors[] = 'Грешка при изпращане на заявката. Моля, опитайте отново.';
                }
            } catch (Throwable $exception) {
                $errors[] = 'Грешка при изпращане на заявката. Моля, опитайте отново.';
            }
        }
    }

    if (empty($errors)) {
        set_flash_message('success', 'Заявката беше изпратена успешно. Ще се свържем с вас след преглед на детайлите.');
        redirect('custom-order.php');
    }
}

$pageTitle = 'Персонализирана поръчка - American Dream Auto';
$metaDescription = 'Подайте персонализирана заявка за автомобил с предпочитана марка, бюджет, екстри и условия за доставка.';
require_once __DIR__ . '/includes/header.php';

$bodyTypes = [
    '' => 'Няма предпочитание',
    'sedan' => 'Седан',
    'coupe' => 'Купе',
    'suv' => 'SUV',
    'pickup' => 'Пикап',
    'hatchback' => 'Хечбек',
    'wagon' => 'Комби',
    'convertible' => 'Кабриолет',
];
$fuelTypes = ['' => 'Няма предпочитание', 'petrol' => 'Бензин', 'diesel' => 'Дизел', 'hybrid' => 'Хибрид', 'electric' => 'Електрически'];
$transmissions = ['' => 'Няма предпочитание', 'automatic' => 'Автоматична', 'manual' => 'Ръчна'];
$drivetrains = ['' => 'Няма предпочитание', 'fwd' => 'Предно (FWD)', 'rwd' => 'Задно (RWD)', 'awd' => '4x4 (AWD)'];
$aspirationTypes = ['' => 'Няма предпочитание', 'turbo' => 'Турбо', 'naturally_aspirated' => 'Атмосферен', 'either' => 'Без значение'];
$vehicleConditions = ['new' => 'Нов', 'used' => 'Употребяван', 'either' => 'Без значение'];
$importPreferences = ['no_preference' => 'Без предпочитание', 'usa' => 'САЩ', 'europe' => 'Европа', 'japan' => 'Япония'];
$seatMaterials = ['' => 'Изберете материал', 'cloth' => 'Плат', 'leather' => 'Кожа', 'alcantara' => 'Алкантара'];
$paymentMethods = ['' => 'Изберете начин', 'full_payment' => 'Пълно плащане', 'financing' => 'Финансиране', 'leasing' => 'Лизинг'];
$preferredContacts = ['email' => 'Имейл', 'phone' => 'Телефон', 'whatsapp' => 'WhatsApp'];
$exteriorColors = ['Черен', 'Бял', 'Сребърен', 'Сив', 'Червен', 'Син', 'Зелен', 'Жълт', 'Оранжев', 'Кафяв'];
$featureGroups = [
    'performance' => [
        'performance_sport_package' => 'Спортен пакет',
        'performance_brakes' => 'Подобрени спирачки',
        'performance_suspension' => 'Спортно окачване',
        'track_ready' => 'Подготвен за писта',
    ],
    'exterior' => [
        'exterior_sport_package' => 'Спортен екстериорен пакет',
        'exterior_black_package' => 'Черен пакет',
        'exterior_chrome_package' => 'Хром пакет',
        'exterior_offroad_package' => 'Офроуд пакет',
        'sunroof_required' => 'Изисква се панорамен покрив',
    ],
    'interior' => [
        'heated_seats_required' => 'Подгряване на седалките',
        'ventilated_seats_required' => 'Вентилирани седалки',
        'digital_dashboard_required' => 'Дигитален приборен панел',
        'ambient_lighting_required' => 'Амбиентно осветление',
        'premium_sound_required' => 'Премиум аудио система',
    ],
    'technology' => [
        'adaptive_cruise_control' => 'Адаптивен круиз контрол',
        'lane_assist' => 'Асистент за лентата',
        'parking_sensors' => 'Паркинг сензори',
        'camera_360' => '360° камера',
        'apple_carplay' => 'Apple CarPlay',
        'android_auto' => 'Android Auto',
        'navigation_system' => 'Навигация',
        'heads_up_display' => 'Head-up дисплей',
    ],
    'service' => [
        'history_report_required' => 'Изисква се доклад за история',
        'help_with_registration' => 'Нуждая се от помощ с регистрацията',
        'transport_service' => 'Нуждая се от транспортна услуга',
    ],
];
?>

<div class="custom-order-container">
    <div class="order-header">
        <h1><i class="fas fa-car"></i> Персонализирана поръчка</h1>
        <p>Опишете автомобила, който търсите, а ние ще подготвим по-точно и полезно предложение.</p>
    </div>

    <?php foreach ($flashMessages as $flashMessage): ?>
        <?php if (($flashMessage['type'] ?? '') === 'success'): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo e($flashMessage['message'] ?? ''); ?></span>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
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

    <?php if (!$customRequestsAvailable): ?>
        <div class="alert alert-error">
            <div>
                <strong>Custom order storage is not set up yet.</strong>
                <p>Run <code>setup-custom-order.php</code> once to create the required table, then refresh this page.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isLoggedIn()): ?>
        <div class="alert alert-success">
            <div>
                <strong>Профилните ви данни се използват автоматично.</strong>
                <p>Име, телефон, предпочитан контакт и локация се попълват от профила ви, ако вече сте ги запазили там.</p>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(base_url('custom-order.php')); ?>" enctype="multipart/form-data" class="custom-order-form">
        <?php echo csrf_input(); ?>
        <input type="hidden" name="current_step" id="current_step" value="<?php echo (int) $currentStep; ?>">

        <div class="progress-container">
            <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
            <div class="progress-steps">
                <span class="step" data-step="1">1</span>
                <span class="step" data-step="2">2</span>
                <span class="step" data-step="3">3</span>
                <span class="step" data-step="4">4</span>
                <span class="step" data-step="5">5</span>
                <span class="step" data-step="6">6</span>
            </div>
        </div>

        <section class="form-section" data-step="1">
            <div class="section-header">
                <i class="fas fa-user"></i>
                <div>
                    <h2>Контактни данни</h2>
                    <p>Попълнете как да се свържем с вас и основните детайли за търсения автомобил.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Име и фамилия *</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo e($formData['full_name']); ?>" maxlength="255" required>
                </div>
                <div class="form-group">
                    <label for="email">Имейл *</label>
                    <input type="email" id="email" name="email" value="<?php echo e($formData['email']); ?>" maxlength="255" required>
                </div>
                <div class="form-group">
                    <label for="phone">Телефон *</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo e($formData['phone']); ?>" maxlength="50" pattern="[0-9+\s\-()]+" required>
                </div>
                <div class="form-group">
                    <label>Предпочитан контакт</label>
                    <div class="choice-grid radio-grid">
                        <?php foreach ($preferredContacts as $value => $label): ?>
                            <label class="chip-option">
                                <input type="radio" name="preferred_contact" value="<?php echo e($value); ?>" <?php echo $formData['preferred_contact'] === $value ? 'checked' : ''; ?>>
                                <span><?php echo e($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="city_country">Град / държава</label>
                    <input type="text" id="city_country" name="city_country" value="<?php echo e($formData['city_country']); ?>" maxlength="255" placeholder="Напр. Варна, България">
                </div>
                <div class="form-group full-width">
                    <label for="contact_notes">Бележки за връзка</label>
                    <textarea id="contact_notes" name="contact_notes" rows="3" maxlength="2000" placeholder="Удобно време за обаждане, предпочитан канал за връзка и др."><?php echo e($formData['contact_notes']); ?></textarea>
                </div>
            </div>

            <div class="section-navigation">
                <div></div>
                <button type="button" class="btn-nav btn-next">Напред <i class="fas fa-arrow-right"></i></button>
            </div>
        </section>

        <section class="form-section" data-step="2">
            <div class="section-header">
                <i class="fas fa-list-check"></i>
                <div>
                    <h2>Основни изисквания</h2>
                    <p>Посочете марка, модел и базови параметри. Нужно е поне марка, модел или описание в последната стъпка.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="preferred_brand">Марка</label>
                    <input type="text" id="preferred_brand" name="preferred_brand" value="<?php echo e($formData['preferred_brand']); ?>" maxlength="100" placeholder="Напр. BMW">
                </div>
                <div class="form-group">
                    <label for="model">Модел</label>
                    <input type="text" id="model" name="model" value="<?php echo e($formData['model']); ?>" maxlength="100" placeholder="Напр. X5">
                </div>
                <div class="form-group">
                    <label for="generation_version">Поколение / версия</label>
                    <input type="text" id="generation_version" name="generation_version" value="<?php echo e($formData['generation_version']); ?>" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="year_from">Година от</label>
                    <input type="number" id="year_from" name="year_from" value="<?php echo e($formData['year_from']); ?>" min="1900" max="<?php echo (int) $currentYear; ?>">
                </div>
                <div class="form-group">
                    <label for="year_to">Година до</label>
                    <input type="number" id="year_to" name="year_to" value="<?php echo e($formData['year_to']); ?>" min="1900" max="<?php echo (int) $currentYear; ?>">
                </div>
                <div class="form-group">
                    <label for="body_type">Тип каросерия</label>
                    <select id="body_type" name="body_type">
                        <?php foreach ($bodyTypes as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['body_type'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="fuel_type">Тип гориво</label>
                    <select id="fuel_type" name="fuel_type">
                        <?php foreach ($fuelTypes as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['fuel_type'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="transmission">Скоростна кутия</label>
                    <select id="transmission" name="transmission">
                        <?php foreach ($transmissions as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['transmission'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="drivetrain">Задвижване</label>
                    <select id="drivetrain" name="drivetrain">
                        <?php foreach ($drivetrains as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['drivetrain'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="section-navigation">
                <button type="button" class="btn-nav btn-prev"><i class="fas fa-arrow-left"></i> Назад</button>
                <button type="button" class="btn-nav btn-next">Напред <i class="fas fa-arrow-right"></i></button>
            </div>
        </section>

        <section class="form-section" data-step="3">
            <div class="section-header">
                <i class="fas fa-gauge-high"></i>
                <div>
                    <h2>Състояние, двигател и екстериор</h2>
                    <p>Уточнете пробег, мощност, внос и предпочитани външни особености.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="vehicle_condition">Състояние</label>
                    <select id="vehicle_condition" name="vehicle_condition">
                        <?php foreach ($vehicleConditions as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['vehicle_condition'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="max_mileage">Максимален пробег (км)</label>
                    <input type="number" id="max_mileage" name="max_mileage" value="<?php echo e($formData['max_mileage']); ?>" min="0">
                </div>
                <div class="form-group">
                    <label for="import_preference">Предпочитание за внос</label>
                    <select id="import_preference" name="import_preference">
                        <?php foreach ($importPreferences as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['import_preference'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="engine_size">Обем на двигателя</label>
                    <input type="text" id="engine_size" name="engine_size" value="<?php echo e($formData['engine_size']); ?>" maxlength="50" placeholder="Напр. 3.0">
                </div>
                <div class="form-group">
                    <label for="min_horsepower">Минимална мощност (к.с.)</label>
                    <input type="number" id="min_horsepower" name="min_horsepower" value="<?php echo e($formData['min_horsepower']); ?>" min="0">
                </div>
                <div class="form-group">
                    <label for="max_horsepower">Максимална мощност (к.с.)</label>
                    <input type="number" id="max_horsepower" name="max_horsepower" value="<?php echo e($formData['max_horsepower']); ?>" min="0">
                </div>
                <div class="form-group">
                    <label for="aspiration">Наддуване</label>
                    <select id="aspiration" name="aspiration">
                        <?php foreach ($aspirationTypes as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['aspiration'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="wheel_size_preference">Размер на джантите</label>
                    <input type="text" id="wheel_size_preference" name="wheel_size_preference" value="<?php echo e($formData['wheel_size_preference']); ?>" maxlength="50" placeholder="Напр. 18-20 инча">
                </div>
                <div class="form-group full-width">
                    <label>Предпочитани цветове</label>
                    <div class="choice-grid">
                        <?php foreach ($exteriorColors as $color): ?>
                            <label class="chip-option">
                                <input type="checkbox" name="exterior_colors[]" value="<?php echo e($color); ?>" <?php echo in_array($color, $formData['exterior_colors'], true) ? 'checked' : ''; ?>>
                                <span><?php echo e($color); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="avoid_colors">Цветове за избягване</label>
                    <input type="text" id="avoid_colors" name="avoid_colors" value="<?php echo e($formData['avoid_colors']); ?>" maxlength="1000" placeholder="Напр. розов, лилав">
                </div>
                <div class="form-group full-width">
                    <label>Пакети и особености</label>
                    <div class="checkbox-grid">
                        <label class="checkbox-option">
                            <input type="checkbox" name="accident_history_allowed" <?php echo $formData['accident_history_allowed'] ? 'checked' : ''; ?>>
                            <span>Допустима история на катастрофи</span>
                        </label>
                        <?php foreach ($featureGroups['performance'] as $field => $label): ?>
                            <label class="checkbox-option">
                                <input type="checkbox" name="<?php echo e($field); ?>" <?php echo $formData[$field] ? 'checked' : ''; ?>>
                                <span><?php echo e($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                        <?php foreach ($featureGroups['exterior'] as $field => $label): ?>
                            <label class="checkbox-option">
                                <input type="checkbox" name="<?php echo e($field); ?>" <?php echo $formData[$field] ? 'checked' : ''; ?>>
                                <span><?php echo e($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="section-navigation">
                <button type="button" class="btn-nav btn-prev"><i class="fas fa-arrow-left"></i> Назад</button>
                <button type="button" class="btn-nav btn-next">Напред <i class="fas fa-arrow-right"></i></button>
            </div>
        </section>

        <section class="form-section" data-step="4">
            <div class="section-header">
                <i class="fas fa-couch"></i>
                <div>
                    <h2>Интериор и технологии</h2>
                    <p>Маркирайте оборудването и удобствата, които са важни за вас.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="interior_color">Цвят на интериора</label>
                    <input type="text" id="interior_color" name="interior_color" value="<?php echo e($formData['interior_color']); ?>" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="seat_material">Материал на седалките</label>
                    <select id="seat_material" name="seat_material">
                        <?php foreach ($seatMaterials as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['seat_material'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full-width">
                    <label>Интериорни екстри</label>
                    <div class="checkbox-grid">
                        <?php foreach ($featureGroups['interior'] as $field => $label): ?>
                            <label class="checkbox-option">
                                <input type="checkbox" name="<?php echo e($field); ?>" <?php echo $formData[$field] ? 'checked' : ''; ?>>
                                <span><?php echo e($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group full-width">
                    <label>Технологии и асистенти</label>
                    <div class="checkbox-grid">
                        <?php foreach ($featureGroups['technology'] as $field => $label): ?>
                            <label class="checkbox-option">
                                <input type="checkbox" name="<?php echo e($field); ?>" <?php echo $formData[$field] ? 'checked' : ''; ?>>
                                <span><?php echo e($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="section-navigation">
                <button type="button" class="btn-nav btn-prev"><i class="fas fa-arrow-left"></i> Назад</button>
                <button type="button" class="btn-nav btn-next">Напред <i class="fas fa-arrow-right"></i></button>
            </div>
        </section>

        <section class="form-section" data-step="5">
            <div class="section-header">
                <i class="fas fa-euro-sign"></i>
                <div>
                    <h2>Бюджет, доставка и услуги</h2>
                    <p>Тази информация ни помага да предложим реалистични и подходящи варианти.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="budget_min">Минимален бюджет</label>
                    <input type="number" id="budget_min" name="budget_min" value="<?php echo e($formData['budget_min']); ?>" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label for="budget_max">Максимален бюджет</label>
                    <input type="number" id="budget_max" name="budget_max" value="<?php echo e($formData['budget_max']); ?>" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label for="currency">Валута</label>
                    <select id="currency" name="currency">
                        <option value="eur" <?php echo $formData['currency'] === 'eur' ? 'selected' : ''; ?>>EUR</option>
                        <option value="usd" <?php echo $formData['currency'] === 'usd' ? 'selected' : ''; ?>>USD</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="payment_method">Предпочитан начин на плащане</label>
                    <select id="payment_method" name="payment_method">
                        <?php foreach ($paymentMethods as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $formData['payment_method'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="desired_delivery_time">Желано време за доставка</label>
                    <input type="text" id="desired_delivery_time" name="desired_delivery_time" value="<?php echo e($formData['desired_delivery_time']); ?>" maxlength="100" placeholder="Напр. 2-3 месеца">
                </div>
                <div class="form-group">
                    <label for="shipping_destination">Дестинация за доставка</label>
                    <input type="text" id="shipping_destination" name="shipping_destination" value="<?php echo e($formData['shipping_destination']); ?>" maxlength="255" placeholder="Напр. Варна, България">
                </div>
                <div class="form-group full-width">
                    <label>Допълнителни услуги</label>
                    <div class="checkbox-grid">
                        <?php foreach ($featureGroups['service'] as $field => $label): ?>
                            <label class="checkbox-option">
                                <input type="checkbox" name="<?php echo e($field); ?>" <?php echo $formData[$field] ? 'checked' : ''; ?>>
                                <span><?php echo e($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="section-navigation">
                <button type="button" class="btn-nav btn-prev"><i class="fas fa-arrow-left"></i> Назад</button>
                <button type="button" class="btn-nav btn-next">Напред <i class="fas fa-arrow-right"></i></button>
            </div>
        </section>

        <section class="form-section" data-step="6">
            <div class="section-header">
                <i class="fas fa-clipboard-list"></i>
                <div>
                    <h2>Финални детайли</h2>
                    <p>Добавете свободно описание и, ако желаете, една референтна снимка.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="additional_description">Подробно описание</label>
                    <textarea id="additional_description" name="additional_description" rows="6" maxlength="5000" placeholder="Опишете автомобила възможно най-подробно: оборудване, стил, как ще се ползва, какво е важно за вас и др."><?php echo e($formData['additional_description']); ?></textarea>
                    <small class="help-text">Ако не сте посочили марка или модел, тук добавете поне кратко описание на търсения автомобил.</small>
                </div>
                <div class="form-group full-width">
                    <label for="reference_image">Референтна снимка (по избор)</label>
                    <input type="file" id="reference_image" name="reference_image" accept="image/jpeg,image/png,image/gif,image/webp">
                    <small class="help-text">Поддържа се една снимка до 10MB. Разрешени формати: JPG, PNG, GIF, WEBP.</small>
                </div>
            </div>

            <div class="section-navigation">
                <button type="button" class="btn-nav btn-prev"><i class="fas fa-arrow-left"></i> Назад</button>
                <button type="submit" class="btn-nav btn-submit"><i class="fas fa-paper-plane"></i> Изпрати заявка</button>
            </div>
        </section>

        <!-- FORM_END -->
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sections = Array.from(document.querySelectorAll('.form-section'));
    const steps = Array.from(document.querySelectorAll('.step'));
    const progressFill = document.getElementById('progressFill');
    const currentStepInput = document.getElementById('current_step');
    let currentSection = 0;

    function updateProgress(index) {
        const progress = ((index + 1) / sections.length) * 100;
        progressFill.style.width = progress + '%';

        steps.forEach((step, stepIndex) => {
            step.classList.toggle('active', stepIndex <= index);
        });

        currentStepInput.value = String(index + 1);
    }

    function showSection(index) {
        currentSection = Math.max(0, Math.min(index, sections.length - 1));

        sections.forEach((section, sectionIndex) => {
            section.classList.toggle('active', sectionIndex === currentSection);
        });

        updateProgress(currentSection);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validateCurrentSection() {
        const fields = sections[currentSection].querySelectorAll('input, select, textarea');

        for (const field of fields) {
            if (field.type === 'hidden' || field.type === 'button' || field.disabled) {
                continue;
            }

            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }

        return true;
    }

    document.addEventListener('click', function(event) {
        const nextButton = event.target.closest('.btn-next');
        const prevButton = event.target.closest('.btn-prev');

        if (nextButton) {
            if (validateCurrentSection()) {
                showSection(currentSection + 1);
            }
        }

        if (prevButton) {
            showSection(currentSection - 1);
        }
    });

    showSection(<?php echo max(0, min(5, $currentStep - 1)); ?>);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
