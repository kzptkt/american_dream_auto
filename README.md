# American Dream Auto

PHP + MySQL student project for a car marketplace / import website, designed to run in XAMPP with phpMyAdmin.

## Stack

- PHP 7.4+
- MySQL / MariaDB
- XAMPP
- phpMyAdmin
- Plain HTML, CSS, and JavaScript

## Main Features

- Public catalog with search, filters, sorting, and pagination
- Car details pages with image fallback handling
- User registration, login, logout, and profile history
- Contact form and custom order form
- Admin dashboard for cars, inquiries, and custom requests
- Shared layout, path helpers, and reusable includes
- Basic security hardening: CSRF, session protection, role checks, rate limiting

## Project Structure

```text
config/
  config.php
includes/
  bootstrap.php
  helpers.php
  header.php
  footer.php
  form-services.php
  admin-panel.php
admin/
  index.php
  cars.php
  add-car.php
  edit-car.php
  inquiries.php
  custom-requests.php
images/
  uploads/cars/
index.php
catalog.php
car-details.php
contact.php
custom-order.php
profile.php
login.php
register.php
logout.php
image.php
reference-image.php
setup.php
setup-custom-order.php
migrate_images.php
database_schema.sql
custom_order_schema.sql
styles.css
```

## XAMPP Setup

1. Copy the project into your XAMPP `htdocs` folder.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Create a database named `american_dream_auto` in phpMyAdmin.
4. Import `database_schema.sql`.
5. Import `custom_order_schema.sql` if you want custom order requests available immediately.
6. Open the project in the browser:
   - Example: `http://localhost/emil/`
7. Register a normal user account.
8. Promote that account to admin manually in phpMyAdmin:

```sql
UPDATE users
SET role = 'admin'
WHERE email = 'your-email@example.com';
```

## Optional Upgrade For Older Databases

If your database was created before the final stabilization pass, run this migration so inquiry statuses work in admin/profile:

```sql
ALTER TABLE inquiries
ADD COLUMN status ENUM('new', 'in_review', 'answered', 'closed') NOT NULL DEFAULT 'new'
AFTER message;
```

## Helper Setup Scripts

- `setup.php`
  - Applies the main schema inside the configured database connection
- `setup-custom-order.php`
  - Creates the `custom_car_requests` table
- `migrate_images.php`
  - Normalizes older car image data to the current file-based image strategy

## Notes

- No default admin account is created.
- Car images use files on disk, while the database stores the relative image path.
- The project is path-safe and should work in localhost subdirectories without hardcoded folder names.
- Admin and profile routes are marked `noindex` by default in the shared header.
