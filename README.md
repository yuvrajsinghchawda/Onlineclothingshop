# ShopEasy - Online Shopping System (PHP + MySQL mini project)

## Run it (XAMPP)
1. Start Apache and MySQL in the XAMPP control panel.
2. Copy the `online_shop` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin > SQL tab > paste everything from `setup.sql` > Go.
4. Open http://localhost/online_shop/
5. Admin login: admin@shop.com / admin123  (then use the "Admin" link in the menu)

If your MySQL root user has a password, edit it in `db.php`.
The `uploads/` folder must be writable (default on XAMPP/Windows) for product images.

## Features
Customer: register/login, browse, search, category filter, sort, pagination, product details,
cart (add/update/remove), checkout (COD or demo online payment), order history, cancel pending order.
Admin: dashboard (counts, revenue, low stock), categories CRUD, products CRUD with image upload,
orders (update status, cancel with stock restore, delete), customer list.

## Database tables
users, categories, products, orders, order_items

## Security
Prepared statements (SQL injection), password_hash/password_verify, htmlspecialchars (XSS),
CSRF tokens on every POST form, session_regenerate_id on login, role check on admin pages,
image upload validation (type, size, random filename), scripts blocked in uploads/.


## Deploy on Render (PHP + MySQL)

The PHP web service and MySQL database must be separate services. Render does not provide a MySQL server inside this Docker container.

1. Create a MySQL database with a managed database provider.
2. Create/select the database and import the tables from `setup.sql`. If the provider already created a database for you, select that database in its SQL console and omit the first two lines (`CREATE DATABASE...` and `USE online_shop;`) from the import.
3. In the Render web service, open **Environment** and add these variables using the values shown by your MySQL provider:
   - `DB_HOST`: database host
   - `DB_PORT`: database port (usually 3306)
   - `DB_NAME`: database name
   - `DB_USER`: database username
   - `DB_PASSWORD`: database password
4. Save the environment changes and redeploy the web service.

Do not use `localhost` as the hosted database host. It refers to the web container itself, not your separate managed database.

**Important:** `setup.sql` currently contains DROP TABLE statements. Import it only into a new/empty database; running it again can delete existing shop data.
