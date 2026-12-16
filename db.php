<?php
// Database configuration.
// Local XAMPP defaults are kept for development; on Render set these
// environment variables in the service dashboard.
$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'online_shop';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$port = getenv('DB_PORT') ?: '3306';
$isHostedDb = getenv('DB_HOST') !== false && getenv('DB_HOST') !== '';
$sslCa = getenv('DB_SSL_CA') ?: ($isHostedDb ? '/etc/ssl/certs/ca-certificates.crt' : '');

const UPLOAD_DIR = __DIR__ . '/uploads/';
const PER_PAGE   = 8;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // Managed MySQL-compatible providers such as TiDB Cloud require TLS.
    // Set DB_SSL_CA to the mounted CA certificate path to enable verified TLS.
    if ($sslCa !== '') {
        if (!is_file($sslCa) || !defined('PDO::MYSQL_ATTR_SSL_CA')) {
            throw new RuntimeException('Database SSL CA certificate is missing or PDO MySQL SSL support is unavailable.');
        }
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }

    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $ex) {
    error_log('Database connection failed: ' . $ex->getMessage());
    http_response_code(503);
    die('Database connection failed. Please check the database environment variables in the hosting settings.');
}

$_SESSION['cart'] = $_SESSION['cart'] ?? [];   // [product_id => qty]

// ---------- Helpers ----------
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '₹' . number_format((float)$n, 2); }
function flash($msg) { $_SESSION['flash'] = $msg; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_verify() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Invalid or expired form token. Please go back, refresh and try again.');
    }
}

function current_user() { return $_SESSION['user'] ?? null; }
function is_admin() { return (current_user()['role'] ?? '') === 'admin'; }
function require_login() {
    if (!current_user()) {
        $_SESSION['after_login'] = basename($_SERVER['PHP_SELF']);
        flash('Please login to continue.');
        header('Location: login.php');
        exit;
    }
}

function category_emoji($name) {
    $map = ['Electronics' => '📱', 'Fashion' => '👕', 'Home & Kitchen' => '🍳', 'Books' => '📚', 'Sports' => '⚽'];
    return $map[$name] ?? '🛍️';
}
// $base = '' for root pages, '../' for admin pages
function product_image($p, $base = '') {
    if (!empty($p['image']) && is_file(UPLOAD_DIR . $p['image'])) {
        return '<img src="' . $base . 'uploads/' . e($p['image']) . '" alt="' . e($p['name']) . '">';
    }
    return '<span class="emoji">' . category_emoji($p['category'] ?? '') . '</span>';
}
function get_product($pdo, $id) {
    $s = $pdo->prepare('SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?');
    $s->execute([$id]);
    return $s->fetch(PDO::FETCH_ASSOC);
}

// Cancel an order and put its items back into stock (transaction).
// $userId = null for admin, or the customer's id (customers can only cancel their own Pending orders).
function cancel_order(PDO $pdo, int $orderId, ?int $userId = null): bool {
    $pdo->beginTransaction();
    try {
        $sql = 'SELECT * FROM orders WHERE id = ?' . ($userId !== null ? ' AND user_id = ?' : '') . ' FOR UPDATE';
        $s = $pdo->prepare($sql);
        $s->execute($userId !== null ? [$orderId, $userId] : [$orderId]);
        $o = $s->fetch(PDO::FETCH_ASSOC);

        if (!$o || in_array($o['status'], ['Cancelled', 'Delivered'], true)
            || ($userId !== null && $o['status'] !== 'Pending')) {
            $pdo->rollBack();
            return false;
        }

        $items = $pdo->prepare('SELECT product_id, qty FROM order_items WHERE order_id = ?');
        $items->execute([$orderId]);
        $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $i) {
            $restock->execute([$i['qty'], $i['product_id']]);
        }
        $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?")->execute([$orderId]);
        $pdo->commit();
        return true;
    } catch (Exception $ex) {
        $pdo->rollBack();
        return false;
    }
}
