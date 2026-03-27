<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_post_request();

if (!validate_csrf_request()) {
    http_response_code(400);
    exit('Invalid CSRF token.');
}

logout_current_user();
start_secure_session();

redirect('index.php');
