<?php
/**
 * Repeatable integration suite. Requires PHP curl/pdo_mysql, a running MySQL
 * server, and an account allowed to CREATE/DROP a temporary test database.
 * Run: C:\xampp\php\php.exe tests/run_all.php
 * GF_DB_HOST/PORT/USER/PASS override connection defaults. GF_DB_NAME is ignored.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
error_reporting(E_ALL);
$root = dirname(__DIR__);
$passed = $failed = 0;
$server = null;
$connection = null;
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gf_suite_' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
mkdir($temp . '/sessions', 0700);
$database = 'grocery_finder_test_' . bin2hex(random_bytes(6));
$created = false;
$log = [];

function report(string $message): void {
    global $log;
    $log[] = $message;
    echo $message . PHP_EOL;
}
function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function testCase(string $name, callable $test): void {
    global $passed, $failed;
    try {
        $test();
        $passed++;
        report('[PASS] ' . $name);
    } catch (Throwable $error) {
        $failed++;
        report('[FAIL] ' . $name . ': ' . $error->getMessage());
    }
}
function command(array $command, string $cwd): array {
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $cwd);
    check(is_resource($process), 'Cannot start command');
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    return [proc_close($process), $output];
}
function scalar(PDO $db, string $sql, array $params = []): mixed {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}
final class TestBrowser {
    private CurlHandle $handle;
    private string $token = '';
    public function __construct(private string $base) {
        $this->handle = curl_init();
        curl_setopt_array($this->handle, [CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 2]);
    }
    public function request(string $path, ?array $data = null): array {
        curl_setopt_array($this->handle, [CURLOPT_URL => $this->base . '/' . ltrim($path, '/'), CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false]);
        if ($data !== null) {
            curl_setopt($this->handle, CURLOPT_POST, true);
            curl_setopt($this->handle, CURLOPT_POSTFIELDS, http_build_query($data));
        } else {
            curl_setopt($this->handle, CURLOPT_HTTPGET, true);
        }
        $raw = curl_exec($this->handle);
        check($raw !== false, 'HTTP failed: ' . curl_error($this->handle));
        $headers = substr($raw, 0, curl_getinfo($this->handle, CURLINFO_HEADER_SIZE));
        $body = substr($raw, strlen($headers));
        $status = curl_getinfo($this->handle, CURLINFO_RESPONSE_CODE);
        check(!preg_match('/(?:Fatal error|Warning|Notice|Deprecated|Parse error):|Database Connection Error/i', $body), $path . ' rendered a PHP/database error: ' . substr(strip_tags($body), 0, 250));
        check($status < 500, $path . ' returned HTTP ' . $status);
        if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $body, $match)) $this->token = html_entity_decode($match[1]);
        preg_match('/^Location:\s*(.+)$/mi', $headers, $location);
        return ['status' => $status, 'body' => $body, 'location' => trim($location[1] ?? '')];
    }
    public function post(string $path, array $data): array {
        check($this->token !== '', 'No CSRF token loaded');
        return $this->request($path, $data + ['csrf_token' => $this->token]);
    }
    public function login(string $username, string $password): array {
        $this->request('login.php');
        return $this->post('login.php', ['username' => $username, 'password' => $password]);
    }
}

try {
    check(extension_loaded('pdo_mysql') && extension_loaded('curl'), 'PHP pdo_mysql and curl extensions are required');
    $host = getenv('GF_DB_HOST') ?: '127.0.0.1';
    $port = getenv('GF_DB_PORT') ?: '3306';
    $user = getenv('GF_DB_USER') !== false ? getenv('GF_DB_USER') : 'root';
    $password = getenv('GF_DB_PASS') !== false ? getenv('GF_DB_PASS') : '';
    $connection = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    check((int)scalar($connection, 'SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?', [$database]) === 0, 'Random test database already exists');
    $connection->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $schema = file_get_contents($root . '/database/grocery_finder.sql');
    check($schema !== false, 'Cannot read schema');
    $schema = str_replace('`grocery_finder`', '`' . $database . '`', $schema);
    $connection->exec($schema);
    check(scalar($connection, 'SELECT DATABASE()') === $database, 'Wrong database selected');
    foreach (['HOST' => $host, 'PORT' => $port, 'USER' => $user, 'PASS' => $password, 'NAME' => $database] as $key => $value) putenv('GF_DB_' . $key . '=' . $value);
    report('Isolated database: ' . $database . ' (removed when finished)');

    testCase('PHP syntax throughout application', function () use ($root): void {
        $count = 0;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() !== 'php' || preg_match('~[\\\\/](vendor|node_modules|\.git)[\\\\/]~', $file->getPathname())) continue;
            [$code, $output] = command([PHP_BINARY, '-l', $file->getPathname()], $root);
            check($code === 0, $output);
            $count++;
        }
        report('  ' . $count . ' PHP files checked');
    });
    testCase('JavaScript syntax', function () use ($root): void {
        foreach (glob($root . '/assets/js/*.js') as $file) {
            [$code, $output] = command(['node', '--check', $file], $root);
            check($code === 0, $output);
        }
        if (is_file($root . '/tests/client.test.js')) {
            [$code, $output] = command(['node', $root . '/tests/client.test.js'], $root);
            check($code === 0, $output);
            report('  Client behavior assertions passed');
        }
    });
    testCase('Existing helper/database integration suite', function () use ($root, $temp): void {
        [$code, $output] = command([PHP_BINARY, '-d', 'display_errors=1', '-d', 'session.save_path=' . $temp . '/sessions', $root . '/tests/run_tests.php'], $root);
        file_put_contents($temp . '/legacy.txt', $output);
        check($code === 0 && str_contains($output, '0 FAILURES') && !preg_match('/Warning:|Fatal error:|Notice:|Deprecated:/', $output), $output);
        preg_match('/Total Tests Passed: (\d+)/', $output, $count);
        report('  ' . ($count[1] ?? '?') . ' existing assertions passed');
    });

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    check($socket !== false, 'Cannot allocate HTTP port: ' . $error);
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=32767', '-d', 'session.save_path=' . $temp . '/sessions', '-S', $address, '-t', $root], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes, $root);
    check(is_resource($server), 'Cannot start isolated PHP server');
    fclose($pipes[0]);
    $base = 'http://' . $address;
    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $probe = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
        if ($probe) { fclose($probe); $ready = true; break; }
        usleep(100000);
    }
    check($ready, 'PHP server did not start');
    $guest = new TestBrowser($base);
    $db = $connection;
    $product = $db->query('SELECT * FROM products WHERE stock_quantity > 5 ORDER BY id LIMIT 1')->fetch();
    $productId = (int)$product['id'];
    $categoryId = (int)$product['category_id'];
    foreach (['index.php', 'products.php', 'categories.php', 'about.php', 'contact.php', 'cart.php', 'login.php', 'admin/login.php', 'employee/login.php', 'product-details.php?id=' . $productId] as $page) {
        testCase('Public page ' . $page, fn() => check($guest->request($page)['status'] === 200, 'Expected HTTP 200'));
    }
    foreach (['products.php?q=Rice', 'products.php?category=' . $categoryId, 'products.php?aisle=' . urlencode($product['aisle_number']), 'products.php?q=doesnotexist_xyz', 'products.php?page=99999', 'products.php?page=-1', 'products.php?q%5B%5D=Rice', 'products.php?q=%27%20OR%201%3D1--'] as $page) {
        testCase('Catalog query ' . $page, fn() => check($guest->request($page)['status'] < 400, 'Query failed'));
    }
    testCase('Zero search is filtered and array aisle query is handled safely', function () use ($guest, $db): void {
        $rows = $db->query("SELECT p.name, p.description, c.name AS category_name, p.aisle_number FROM products p JOIN categories c ON c.id = p.category_id WHERE c.status = 'active'")->fetchAll();
        $matches = count(array_filter($rows, fn($row) => str_contains(implode(' ', $row), '0')));
        check($matches < count($rows), 'Seed cannot distinguish zero search from empty search');
        $html = $guest->request('products.php?q=0')['body'];
        check(str_contains($html, number_format($matches) . ' Products Found'), 'Zero search returned incorrect product count');
        check($guest->request('products.php?aisle%5B%5D=x')['status'] === 200, 'Array aisle filter failed');
    });
    testCase('Map highlights product aisles beyond the original eight', function () use ($guest, $db): void {
        $item = $db->query("SELECT p.id, p.aisle_number FROM products p JOIN categories c ON c.id = p.category_id WHERE c.status = 'active' AND p.aisle_number IN ('Aisle 09', 'Aisle 10', 'Aisle 11', 'Aisle 12') LIMIT 1")->fetch();
        check((bool)$item, 'Seed lacks an aisle 09-12 fixture');
        $html = $guest->request('product-details.php?id=' . $item['id'])['body'];
        preg_match('/<div class="map-aisle active-aisle">(.*?)<\/div>/s', $html, $active);
        check(isset($active[1]) && str_contains(strip_tags($active[1]), $item['aisle_number']), 'Product aisle is not highlighted on the map');
    });
    testCase('Destructive database importer is inaccessible over HTTP', function () use ($guest, $root): void {
        // Verify the exact early exit before making a request: an unsafe importer
        // must not be called even by a test against the disposable HTTP server.
        $source = file_get_contents($root . '/scripts/import_db.php');
        $guard = '/\A<\?php\s*(?:\/\*.*?\*\/\s*)*(?:\/\/[^\n]*\n\s*)*if \(PHP_SAPI !== \'cli\'\) \{\s*http_response_code\(404\);\s*exit;\s*\}/s';
        check((bool)preg_match($guard, $source), 'Importer lacks verified unconditional HTTP exit; request withheld');
        check($guest->request('scripts/import_db.php')['status'] === 404, 'Importer endpoint is exposed');
    });
    foreach (['admin/dashboard.php', 'admin/products.php', 'admin/staff.php', 'admin/delete-product.php', 'employee/dashboard.php', 'employee/stock-update.php'] as $page) {
        testCase('Anonymous role guard ' . $page, fn() => check($guest->request($page)['status'] === 302, 'Anonymous access was allowed'));
    }
    testCase('Missing detail and invoice redirect safely', function () use ($guest): void {
        check($guest->request('product-details.php?id=2147483647')['status'] === 302, 'Missing product does not redirect');
        check($guest->request('bill.php?invoice=not-an-invoice')['status'] === 302, 'Missing bill does not redirect');
    });
    testCase('CSRF missing and array tokens reject without mutation', function () use ($guest, $db, $productId): void {
        foreach (['', ['bad']] as $token) {
            $response = $guest->request('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 1, 'csrf_token' => $token]);
            check(in_array($response['status'], [400, 403], true), 'Invalid CSRF token returned HTTP ' . $response['status']);
        }
        check((int)scalar($db, 'SELECT COUNT(*) FROM cart') === 0, 'Invalid CSRF mutated cart');
    });
    $guest->request('products.php');
    testCase('Cart rejects zero, negative, malformed and excessive additions', function () use ($guest, $db, $productId, $product): void {
        foreach ([0, -2, '1.5', 'abc', ['bad'], (int)$product['stock_quantity'] + 1] as $quantity) {
            $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => $quantity]);
            check((int)scalar($db, 'SELECT COUNT(*) FROM cart') === 0, 'Cart accepted quantity ' . json_encode($quantity));
        }
    });
    testCase('Cart adds, updates, removes and isolates visitors', function () use ($guest, $base, $db, $productId): void {
        $guest->post('cart.php', ['action' => 'clear']);
        $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 2]);
        check((int)scalar($db, 'SELECT SUM(quantity) FROM cart') === 2, 'Add did not persist');
        $other = new TestBrowser($base);
        check(str_contains($other->request('cart.php')['body'], 'currently empty'), 'Another visitor sees this cart');
        $guest->post('cart.php', ['action' => 'update', 'product_id' => $productId, 'quantity' => 3]);
        check((int)scalar($db, 'SELECT SUM(quantity) FROM cart') === 3, 'Update did not persist');
        $guest->post('cart.php', ['action' => 'remove', 'product_id' => $productId]);
        check((int)scalar($db, 'SELECT COUNT(*) FROM cart') === 0, 'Remove failed');
    });
    testCase('Checkout commits actual HTTP order, snapshots and stock exactly once', function () use ($guest, $db, $productId): void {
        $guest->post('cart.php', ['action' => 'clear']);
        $stock = (int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]);
        $price = (float)scalar($db, 'SELECT price FROM products WHERE id = ?', [$productId]);
        $before = (int)scalar($db, 'SELECT COUNT(*) FROM bills');
        $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 2]);
        $guest->request('checkout.php');
        $response = $guest->post('checkout.php', ['customer_name' => 'HTTP Test Customer', 'customer_phone' => '1234567890', 'customer_email' => 'http-test@example.com']);
        check($response['status'] === 302 && str_starts_with($response['location'], 'bill.php?invoice='), 'Checkout did not produce an invoice');
        $bill = $db->query('SELECT * FROM bills ORDER BY id DESC LIMIT 1')->fetch();
        check((int)$bill['item_count'] === 2 && abs((float)$bill['total_amount'] - $price * 2) < 0.001, 'Invoice totals incorrect');
        check((int)scalar($db, 'SELECT SUM(quantity) FROM bill_items WHERE bill_id = ?', [$bill['id']]) === 2, 'Invoice snapshots missing');
        check((int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]) === $stock - 2, 'Stock deduction incorrect');
        check((int)scalar($db, 'SELECT COUNT(*) FROM cart') === 0, 'Checkout cart not cleared');
        check(str_contains($guest->request($response['location'])['body'], $bill['invoice_number']), 'Receipt cannot be viewed');
        $guest->post('checkout.php', ['customer_name' => 'Replay']);
        check((int)scalar($db, 'SELECT COUNT(*) FROM bills') === $before + 1, 'Checkout replay created duplicate bill');
    });
    testCase('Checkout rejects insufficient stock and rolls back all order writes', function () use ($guest, $db, $productId): void {
        $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 2]);
        $stock = (int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]);
        $before = (int)scalar($db, 'SELECT COUNT(*) FROM bills');
        $db->prepare('UPDATE products SET stock_quantity = 1 WHERE id = ?')->execute([$productId]);
        try {
            $response = $guest->post('checkout.php', ['customer_name' => 'Out of Stock Test']);
            check($response['status'] === 302 && $response['location'] === 'cart.php', 'Unavailable stock was not rejected');
            check((int)scalar($db, 'SELECT COUNT(*) FROM bills') === $before, 'Failed order left a bill');
            check((int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]) === 1, 'Failed order changed stock');
            check((int)scalar($db, 'SELECT SUM(quantity) FROM cart') === 2, 'Failed order lost cart');
        } finally {
            $db->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?')->execute([$stock, $productId]);
            $guest->post('cart.php', ['action' => 'clear']);
        }
    });
    testCase('Checkout rejects corrupt nonpositive cart quantities', function () use ($guest, $db, $productId): void {
        foreach ([0, -2] as $bad) {
            $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 1]);
            $before = (int)scalar($db, 'SELECT COUNT(*) FROM bills');
            $stock = (int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]);
            $db->prepare('UPDATE cart SET quantity = ?')->execute([$bad]);
            $guest->post('checkout.php', ['customer_name' => 'Corrupt Cart Test']);
            check((int)scalar($db, 'SELECT COUNT(*) FROM bills') === $before, 'Invalid cart created bill');
            check((int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]) === $stock, 'Invalid cart changed stock');
            $guest->post('cart.php', ['action' => 'clear']);
        }
    });
    testCase('Invalid checkout customer fields preserve cart and database state', function () use ($guest, $db, $productId): void {
        $guest->post('cart.php', ['action' => 'clear']);
        $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 1]);
        $bills = (int)scalar($db, 'SELECT COUNT(*) FROM bills');
        $lines = (int)scalar($db, 'SELECT COUNT(*) FROM bill_items');
        $stock = (int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]);
        try {
            foreach ([['customer_name' => ['bad']], ['customer_phone' => ['bad']], ['customer_email' => ['bad']], ['customer_name' => str_repeat('N', 101)], ['customer_phone' => str_repeat('1', 21)], ['customer_email' => str_repeat('e', 90) . '@example.com'], ['customer_email' => 'invalid-email']] as $fields) {
                $response = $guest->post('checkout.php', $fields);
                check($response['status'] === 302 && $response['location'] === 'cart.php', 'Invalid customer field not rejected: ' . json_encode($fields));
                check((int)scalar($db, 'SELECT COUNT(*) FROM bills') === $bills && (int)scalar($db, 'SELECT COUNT(*) FROM bill_items') === $lines, 'Invalid checkout created invoice data');
                check((int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]) === $stock, 'Invalid checkout changed stock');
                check((int)scalar($db, 'SELECT SUM(quantity) FROM cart') === 1, 'Invalid checkout lost cart');
            }
        } finally { $guest->post('cart.php', ['action' => 'clear']); }
    });
    testCase('All login forms preserve password spaces and display failures immediately', function () use ($db, $base): void {
        $password = '  exact password  ';
        $db->prepare("INSERT INTO staff (name, username, email, password_hash, role, status) VALUES ('Whitespace Fixture', 'whitespace_fixture', 'whitespace@example.com', ?, 'admin', 'active')")->execute([password_hash($password, PASSWORD_BCRYPT)]);
        $id = (int)$db->lastInsertId();
        try {
            foreach (['login.php', 'admin/login.php', 'employee/login.php'] as $page) {
                $browser = new TestBrowser($base);
                $browser->request($page);
                foreach ([['username' => 'whitespace_fixture', 'password' => trim($password)], ['username' => ['bad'], 'password' => ['bad']]] as $invalid) {
                    $response = $browser->post($page, $invalid);
                    check($response['status'] === 200 && str_contains($response['body'], 'Invalid username or password.'), $page . ' did not immediately display invalid-login error');
                }
                $response = $browser->post($page, ['username' => 'whitespace_fixture', 'password' => $password]);
                check($response['status'] === 302, $page . ' trimmed significant password spaces');
            }
        } finally { $db->prepare('DELETE FROM staff WHERE id = ?')->execute([$id]); }
    });
    $admin = new TestBrowser($base);
    $employee = new TestBrowser($base);
    testCase('Valid logins and employee/admin role separation', function () use ($admin, $employee): void {
        check($admin->login('admin', 'admin123')['location'] === 'admin/dashboard.php', 'Admin login failed');
        check($employee->login('employee', 'emp123')['location'] === 'employee/dashboard.php', 'Employee login failed');
        check($employee->request('admin/dashboard.php')['status'] === 302, 'Employee accessed admin portal');
    });
    foreach (['dashboard.php', 'products.php?q=Rice', 'products.php?page=999999', 'categories.php', 'staff.php', 'aisles.php', 'bills.php', 'reports.php', 'add-product.php', 'edit-product.php?id=' . $productId] as $page) {
        testCase('Admin page ' . $page, fn() => check($admin->request('admin/' . $page)['status'] === 200, 'Expected HTTP 200'));
    }
    foreach (['dashboard.php', 'stock-update.php?id=' . $productId, 'location-editor.php?id=' . $productId, 'bills.php', 'reports.php'] as $page) {
        testCase('Employee page ' . $page, fn() => check($employee->request('employee/' . $page)['status'] === 200, 'Expected HTTP 200'));
    }
    testCase('Category report counts stock once across repeated product sales', function () use ($guest, $admin, $db, $productId, $categoryId): void {
        // A previous checkout already purchased this product. Buy again to
        // exercise a one-product/multiple-invoice-lines join in the report.
        $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 1]);
        $response = $guest->post('checkout.php', ['customer_name' => 'Repeat Sale Report Test']);
        check($response['status'] === 302 && str_starts_with($response['location'], 'bill.php?invoice='), 'Second sale failed');
        check((int)scalar($db, 'SELECT COUNT(*) FROM bill_items WHERE product_id = ?', [$productId]) >= 2, 'Repeated sale fixture missing');
        $category = scalar($db, 'SELECT name FROM categories WHERE id = ?', [$categoryId]);
        $products = (int)scalar($db, 'SELECT COUNT(*) FROM products WHERE category_id = ?', [$categoryId]);
        $stock = (int)scalar($db, 'SELECT SUM(stock_quantity) FROM products WHERE category_id = ?', [$categoryId]);
        $revenue = (float)scalar($db, 'SELECT SUM(bi.subtotal) FROM bill_items bi JOIN products p ON p.id = bi.product_id WHERE p.category_id = ?', [$categoryId]);
        $html = $admin->request('admin/reports.php')['body'];
        preg_match_all('/<tr>(.*?)<\/tr>/s', $html, $rows);
        $cells = [];
        foreach ($rows[1] as $row) {
            preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $matches);
            $candidate = array_map(fn($cell) => trim(html_entity_decode(strip_tags($cell), ENT_QUOTES, 'UTF-8')), $matches[1]);
            if (($candidate[0] ?? '') === $category) { $cells = $candidate; break; }
        }
        check(count($cells) === 4, 'Category report row missing');
        check((int)$cells[1] === $products && (int)$cells[2] === $stock, 'Category report duplicates product stock');
        check($cells[3] === '₹' . number_format($revenue, 2), 'Category report revenue incorrect');
    });
    testCase('Admin category and product create/edit/delete plus dependency guard', function () use ($admin, $db): void {
        $admin->post('admin/categories.php', ['action' => 'add', 'name' => 'Integration Test Category', 'icon' => 'fa-box', 'description' => 'Test', 'status' => 'active']);
        $cat = (int)scalar($db, "SELECT id FROM categories WHERE name = 'Integration Test Category'");
        check($cat > 0, 'Category creation failed');
        $fields = ['name' => 'Integration Test Product', 'category_id' => $cat, 'description' => 'Test product', 'price' => '12.50', 'stock_quantity' => 10, 'aisle_number' => 'TEST', 'section_name' => 'Test', 'shelf_number' => '1'];
        $admin->post('admin/add-product.php', $fields);
        $id = (int)scalar($db, "SELECT id FROM products WHERE name = 'Integration Test Product'");
        check($id > 0, 'Product creation failed');
        $admin->post('admin/categories.php', ['action' => 'delete', 'id' => $cat]);
        check((int)scalar($db, 'SELECT COUNT(*) FROM categories WHERE id = ?', [$cat]) === 1, 'Nonempty category was deleted');
        $fields['price'] = '13.75';
        $admin->post('admin/edit-product.php?id=' . $id, $fields);
        check((float)scalar($db, 'SELECT price FROM products WHERE id = ?', [$id]) === 13.75, 'Product edit failed');
        $admin->post('admin/delete-product.php', ['id' => $id]);
        check((int)scalar($db, 'SELECT COUNT(*) FROM products WHERE id = ?', [$id]) === 0, 'Product deletion failed');
        $admin->post('admin/categories.php', ['action' => 'edit', 'id' => $cat, 'name' => 'Integration Category Renamed', 'icon' => 'fa-box', 'description' => '', 'status' => 'active']);
        check(scalar($db, 'SELECT name FROM categories WHERE id = ?', [$cat]) === 'Integration Category Renamed', 'Category edit failed');
        $admin->post('admin/categories.php', ['action' => 'delete', 'id' => $cat]);
        check((int)scalar($db, 'SELECT COUNT(*) FROM categories WHERE id = ?', [$cat]) === 0, 'Empty category deletion failed');
    });
    testCase('Employee stock and location changes persist audit records', function () use ($employee, $db, $productId): void {
        $employee->post('employee/stock-update.php', ['product_id' => $productId, 'stock_quantity' => 19]);
        check((int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]) === 19, 'Stock edit failed');
        check((int)scalar($db, "SELECT COUNT(*) FROM stock_logs WHERE product_id = ? AND field_changed = 'stock_quantity' AND new_value = '19'", [$productId]) === 1, 'Stock audit missing');
        $employee->post('employee/stock-update.php', ['product_id' => $productId, 'stock_quantity' => -1]);
        check((int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]) === 19, 'Negative stock was accepted');
        $employee->post('employee/location-editor.php', ['product_id' => $productId, 'aisle_number' => 'T9', 'section_name' => 'Test Section', 'shelf_number' => 'T3']);
        check(scalar($db, 'SELECT aisle_number FROM products WHERE id = ?', [$productId]) === 'T9', 'Location edit failed');
        check((int)scalar($db, "SELECT COUNT(*) FROM stock_logs WHERE product_id = ? AND field_changed = 'location'", [$productId]) > 0, 'Location audit missing');
    });
    testCase('Staff CRUD, password hashing, inactive login and self-delete guard', function () use ($admin, $db, $base): void {
        $fields = ['action' => 'add', 'name' => 'Suite Employee', 'username' => 'suite_employee', 'email' => 'suite@example.com', 'password' => 'TestPassword123!', 'role' => 'employee', 'status' => 'active'];
        $admin->post('admin/staff.php', $fields);
        $staff = $db->query("SELECT * FROM staff WHERE username = 'suite_employee'")->fetch();
        check($staff && password_verify($fields['password'], $staff['password_hash']), 'Staff creation/password hash failed');
        $fields['action'] = 'edit'; $fields['id'] = $staff['id']; $fields['status'] = 'inactive'; $fields['password'] = '';
        $admin->post('admin/staff.php', $fields);
        $browser = new TestBrowser($base);
        check($browser->login('suite_employee', 'TestPassword123!')['status'] === 200, 'Inactive staff login allowed');
        $admin->post('admin/staff.php', ['action' => 'delete', 'id' => $staff['id']]);
        check((int)scalar($db, 'SELECT COUNT(*) FROM staff WHERE id = ?', [$staff['id']]) === 0, 'Staff delete failed');
        $admin->post('admin/staff.php', ['action' => 'delete', 'id' => 1]);
        check((int)scalar($db, 'SELECT COUNT(*) FROM staff WHERE id = 1') === 1, 'Admin deleted own account');
    });
    testCase('Product form rejects negative/fractional stock and invalid category', function () use ($admin, $db, $product, $categoryId): void {
        $fields = ['name' => 'Invalid Product Test', 'category_id' => $categoryId, 'description' => '', 'price' => '12.50', 'stock_quantity' => 10, 'aisle_number' => 'T1', 'section_name' => 'Test', 'shelf_number' => '1'];
        $before = (int)scalar($db, 'SELECT COUNT(*) FROM products');
        foreach ([['stock_quantity' => -1], ['stock_quantity' => '1.5'], ['stock_quantity' => ['bad']], ['category_id' => 2147483647], ['price' => -10], ['section_name' => '']] as $invalid) {
            $admin->post('admin/add-product.php', array_replace($fields, $invalid));
            check((int)scalar($db, 'SELECT COUNT(*) FROM products') === $before, 'Invalid product persisted: ' . json_encode($invalid));
        }
        $stock = scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$product['id']]);
        $admin->post('admin/edit-product.php?id=' . $product['id'], array_replace($fields, ['stock_quantity' => -1]));
        check(scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$product['id']]) === $stock, 'Invalid product edit persisted');
    });
    testCase('Duplicate category and staff edits report errors without database changes', function () use ($admin, $db): void {
        $categories = $db->query('SELECT * FROM categories ORDER BY id LIMIT 2')->fetchAll();
        $admin->post('admin/categories.php', ['action' => 'edit', 'id' => $categories[1]['id'], 'name' => $categories[0]['name'], 'icon' => 'fa-box', 'description' => '', 'status' => 'active']);
        check(scalar($db, 'SELECT name FROM categories WHERE id = ?', [$categories[1]['id']]) === $categories[1]['name'], 'Duplicate category edit persisted');
        $old = scalar($db, 'SELECT email FROM staff WHERE id = 2');
        $admin->post('admin/staff.php', ['action' => 'edit', 'id' => 2, 'name' => 'Employee', 'email' => 'admin@groceryfinder.com', 'password' => '', 'role' => 'employee', 'status' => 'active']);
        check(scalar($db, 'SELECT email FROM staff WHERE id = 2') === $old, 'Duplicate staff email persisted');
    });
    testCase('Inactive categories disappear and cannot be added or checked out', function () use ($guest, $db, $categoryId, $productId): void {
        $guest->post('cart.php', ['action' => 'clear']);
        $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 1]);
        $bills = (int)scalar($db, 'SELECT COUNT(*) FROM bills');
        $db->prepare("UPDATE categories SET status = 'inactive' WHERE id = ?")->execute([$categoryId]);
        try {
            $html = $guest->request('products.php?category=' . $categoryId)['body'];
            check(!preg_match('/href="product-details\.php\?id=/', $html), 'Inactive catalog has product links');
            check($guest->request('product-details.php?id=' . $productId)['status'] === 302, 'Inactive product detail remains public');
            $guest->post('checkout.php', ['customer_name' => 'Inactive Product Test']);
            check((int)scalar($db, 'SELECT COUNT(*) FROM bills') === $bills, 'Inactive product checked out');
            $guest->post('cart.php', ['action' => 'clear']);
            $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 1]);
            check((int)scalar($db, 'SELECT COUNT(*) FROM cart') === 0, 'Inactive product added');
        } finally {
            $db->prepare("UPDATE categories SET status = 'active' WHERE id = ?")->execute([$categoryId]);
            $guest->post('cart.php', ['action' => 'clear']);
        }
    });
    testCase('Stock becoming unavailable removes an updated cart line', function () use ($guest, $db, $productId): void {
        $guest->post('cart.php', ['action' => 'add', 'product_id' => $productId, 'quantity' => 1]);
        $stock = (int)scalar($db, 'SELECT stock_quantity FROM products WHERE id = ?', [$productId]);
        $db->prepare('UPDATE products SET stock_quantity = 0 WHERE id = ?')->execute([$productId]);
        try {
            $guest->post('cart.php', ['action' => 'update', 'product_id' => $productId, 'quantity' => 1]);
            check((int)scalar($db, 'SELECT COUNT(*) FROM cart') === 0, 'Sold-out line remains in cart');
        } finally {
            $db->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?')->execute([$stock, $productId]);
        }
    });
    testCase('Deactivated staff session loses protected access immediately', function () use ($employee, $db): void {
        $db->exec("UPDATE staff SET status = 'inactive' WHERE id = 2");
        try { check($employee->request('employee/dashboard.php')['status'] === 302, 'Inactive session retains access'); }
        finally { $db->exec("UPDATE staff SET status = 'active' WHERE id = 2"); }
    });
    testCase('Server log contains no PHP runtime errors', function () use ($temp): void {
        $content = file_get_contents($temp . '/server.log');
        preg_match_all('/^.*PHP (?:Fatal error|Warning|Notice|Deprecated|Parse error):.*$/m', $content, $errors);
        check(empty($errors[0]), implode(PHP_EOL, array_slice($errors[0], 0, 10)));
    });
} catch (Throwable $error) {
    $failed++;
    report('[FAIL] Suite setup: ' . $error->getMessage());
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created && $connection instanceof PDO && preg_match('/^grocery_finder_test_[a-f0-9]{12}$/', $database)) {
        try { $connection->exec("DROP DATABASE `$database`"); report('Disposable database removed.'); }
        catch (Throwable $error) { $failed++; report('[FAIL] Database cleanup: ' . $error->getMessage()); }
    }
    report("Results: $passed passed, $failed failed.");
    file_put_contents(__DIR__ . '/latest-results.txt', implode(PHP_EOL, $log) . PHP_EOL);
    foreach (['server.log', 'legacy.txt'] as $file) if (is_file($temp . '/' . $file)) copy($temp . '/' . $file, __DIR__ . '/latest-' . $file);
    foreach (glob($temp . '/sessions/*') as $file) unlink($file);
    rmdir($temp . '/sessions');
    foreach (glob($temp . '/*') as $file) if (is_file($file)) unlink($file);
    rmdir($temp);
}
exit($failed === 0 ? 0 : 1);
