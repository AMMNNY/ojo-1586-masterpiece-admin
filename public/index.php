<?php

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/actions.php';

session_start(['use_strict_mode' => 1, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$db = connect();
$nav = ['overview' => 'Overview', 'users' => 'Users', 'categories' => 'Categories', 'properties' => 'Properties', 'requests' => 'Requests'];
$page = (string) filter_input(INPUT_GET, 'page') ?: 'overview';
if (!isset($nav[$page])) $page = 'overview';
$actor = query($db, "SELECT id,name,role FROM users WHERE id=? AND banned=0 AND role IN ('admin','super_admin')",
    [$_SESSION['id'] ?? 0])->fetch();
$error = '';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], field('csrf'))) {
        http_response_code(403);
        exit('Invalid form token.');
    }
    $action = field('action');
    if ($action === 'login') {
        $user = query($db, "SELECT id,password FROM users WHERE email=? AND banned=0 AND role IN ('admin','super_admin')", [field('email')])->fetch();
        if ($user && password_verify((string) filter_input(INPUT_POST, 'password'), $user['password'])) {
            session_regenerate_id(true);
            $_SESSION = ['id' => $user['id']];
            go('overview');
        }
        $error = 'Sign-in failed. Check your administrator credentials.';
    } elseif (!$actor) {
        http_response_code(403);
        exit('Administrator access required.');
    } elseif ($action === 'logout') {
        $_SESSION = [];
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
        go('overview');
    } else {
        try {
            $destination = applyAction($db, $actor, $action);
            $_SESSION['notice'] = 'Changes saved.';
            go($destination);
        } catch (InvalidArgumentException $problem) {
            $error = $problem->getMessage();
        } catch (PDOException $problem) {
            if ($problem->getCode() !== '23000') throw $problem;
            $error = 'The name is already used or another record still depends on this record.';
        }
    }
}

$imageId = filter_input(INPUT_GET, 'image', FILTER_VALIDATE_INT);
if ($imageId) {
    if (!$actor) { http_response_code(403); exit; }
    $image = query($db, 'SELECT image FROM properties WHERE id=?', [$imageId])->fetchColumn();
    if (!$image || !is_file(PRIVATE_DIR . '/' . $image)) { http_response_code(404); exit; }
    $file = PRIVATE_DIR . '/' . $image;
    header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($file));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($file);
    exit;
}

$search = trim((string) filter_input(INPUT_GET, 'q'));
$status = (string) filter_input(INPUT_GET, 'status');
$category = (int) filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$number = max(1, (int) filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT));
$rows = $categories = $latest = $stats = [];
$pageCount = 1;
$edit = null;

if ($actor) {
    $categories = $db->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
    $like = '%' . $search . '%';
    switch ($page) {
        case 'overview':
            $stats = [
                'Registered users' => $db->query('SELECT COUNT(*) FROM users WHERE banned=0')->fetchColumn(),
                'Active properties' => $db->query("SELECT COUNT(*) FROM properties WHERE status='active'")->fetchColumn(),
                'Pending requests' => $db->query("SELECT COUNT(*) FROM requests WHERE status='pending'")->fetchColumn(),
                'Completed requests' => $db->query("SELECT COUNT(*) FROM requests WHERE status='completed'")->fetchColumn(),
            ];
            $latest = $db->query('SELECT requests.*,users.name,properties.title FROM requests JOIN users ON users.id=user_id
                JOIN properties ON properties.id=property_id ORDER BY requests.id DESC LIMIT 5')->fetchAll();
            break;
        case 'users':
            [$rows,$number,$pageCount] = pageRows($db, 'FROM users t', ' WHERE (t.name LIKE ? OR t.email LIKE ?)', [$like,$like], $number);
            break;
        case 'categories':
            [$rows,$number,$pageCount] = pageRows($db, 'FROM categories t', ' WHERE t.name LIKE ?', [$like], $number);
            break;
        case 'properties':
            [$rows,$number,$pageCount] = pageRows($db, 'FROM properties t',
                ' WHERE (t.title LIKE ? OR t.city LIKE ?) AND (CAST(? AS INTEGER)=0 OR t.category_id=?) AND (?=\'\' OR t.status=?)',
                [$like,$like,$category,$category,$status,$status], $number);
            break;
        case 'requests':
            [$rows,$number,$pageCount] = pageRows($db, 'FROM requests t JOIN users ON users.id=t.user_id JOIN properties ON properties.id=t.property_id',
                ' WHERE (users.name LIKE ? OR properties.title LIKE ?) AND (?=\'\' OR t.status=?)',
                [$like,$like,$status,$status], $number, 't.*, users.name AS resident, properties.title AS property');
            break;
    }
    if (in_array($page, ['categories','properties'], true) && ($editId = (int) filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT))) {
        $edit = query($db, 'SELECT * FROM ' . $page . ' WHERE id=?', [$editId])->fetch() ?: null;
    }
}
$categoryNames = array_column($categories, 'name', 'id');
require __DIR__ . '/../src/view.php';
