-- Custom Car Requests Table Schema
CREATE TABLE custom_car_requests (
    request_id INT PRIMARY KEY AUTO_INCREMENT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Personal Information
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    preferred_contact ENUM('phone', 'email', 'whatsapp') DEFAULT 'email',
    city_country VARCHAR(255),
    contact_notes TEXT,

    -- Car Basic Information
    preferred_brand VARCHAR(100),
    model VARCHAR(100),
    generation_version VARCHAR(100),
    year_from INT,
    year_to INT,
    body_type ENUM('sedan', 'coupe', 'suv', 'pickup', 'hatchback', 'wagon', 'convertible'),
    fuel_type ENUM('petrol', 'diesel', 'hybrid', 'electric'),
    transmission ENUM('automatic', 'manual'),
    drivetrain ENUM('fwd', 'rwd', 'awd'),

    -- Engine and Performance
    engine_size VARCHAR(50),
    min_horsepower INT,
    max_horsepower INT,
    aspiration ENUM('turbo', 'naturally_aspirated', 'either'),
    performance_sport_package BOOLEAN DEFAULT FALSE,
    performance_brakes BOOLEAN DEFAULT FALSE,
    performance_suspension BOOLEAN DEFAULT FALSE,
    track_ready BOOLEAN DEFAULT FALSE,

    -- Vehicle Condition
    vehicle_condition ENUM('new', 'used', 'either') DEFAULT 'either',
    max_mileage INT,
    accident_history_allowed BOOLEAN DEFAULT FALSE,
    import_preference ENUM('usa', 'europe', 'japan', 'no_preference') DEFAULT 'no_preference',
    history_report_required BOOLEAN DEFAULT FALSE,

    -- Exterior Preferences
    exterior_colors TEXT, -- JSON array of selected colors
    avoid_colors TEXT,
    wheel_size_preference VARCHAR(50),
    exterior_sport_package BOOLEAN DEFAULT FALSE,
    exterior_black_package BOOLEAN DEFAULT FALSE,
    exterior_chrome_package BOOLEAN DEFAULT FALSE,
    exterior_offroad_package BOOLEAN DEFAULT FALSE,
    sunroof_required BOOLEAN DEFAULT FALSE,

    -- Interior Preferences
    interior_color VARCHAR(100),
    seat_material ENUM('cloth', 'leather', 'alcantara'),
    heated_seats_required BOOLEAN DEFAULT FALSE,
    ventilated_seats_required BOOLEAN DEFAULT FALSE,
    digital_dashboard_required BOOLEAN DEFAULT FALSE,
    ambient_lighting_required BOOLEAN DEFAULT FALSE,
    premium_sound_required BOOLEAN DEFAULT FALSE,

    -- Technology and Features
    adaptive_cruise_control BOOLEAN DEFAULT FALSE,
    lane_assist BOOLEAN DEFAULT FALSE,
    parking_sensors BOOLEAN DEFAULT FALSE,
    camera_360 BOOLEAN DEFAULT FALSE,
    apple_carplay BOOLEAN DEFAULT FALSE,
    android_auto BOOLEAN DEFAULT FALSE,
    navigation_system BOOLEAN DEFAULT FALSE,
    heads_up_display BOOLEAN DEFAULT FALSE,

    -- Budget and Purchase
    budget_min DECIMAL(10,2),
    budget_max DECIMAL(10,2),
    currency ENUM('eur', 'usd') DEFAULT 'eur',
    payment_method ENUM('full_payment', 'financing', 'leasing'),

    -- Delivery and Timeline
    desired_delivery_time VARCHAR(100),
    shipping_destination VARCHAR(255),
    help_with_registration BOOLEAN DEFAULT FALSE,
    transport_service BOOLEAN DEFAULT FALSE,

    -- Additional Requirements
    additional_description TEXT,
    reference_images LONGBLOB,
    reference_images_type VARCHAR(50),

    -- Admin fields
    request_status ENUM('new', 'in_review', 'contacted', 'completed') DEFAULT 'new'
);

-- Example INSERT query (simplified)
INSERT INTO custom_car_requests (
    full_name, email, phone, preferred_brand, model, vehicle_condition,
    budget_min, budget_max, currency, additional_description, request_status
) VALUES (
    'John Doe', 'john@example.com', '+359888123456', 'Ford', 'Mustang',
    'new', 50000.00, 70000.00, 'eur', 'Looking for a classic American muscle car',
    'new'
);