<?php

if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/src/db.php';

$email = $argv[1] ?? '';
echo 'Enter a local super admin password (8 to 72 bytes), then press Enter: ';
$password = rtrim((string) fgets(STDIN), "\r\n");
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, chr(0))) {
    fwrite(STDERR, "Provide a valid email and a password between 8 and 72 bytes.\n");
    exit(1);
}

$db = connect();
$db->beginTransaction();
$created = query($db, "INSERT OR IGNORE INTO users (name, email, password, role) VALUES (?, ?, ?, 'super_admin')",
    ['Super Administrator', $email, password_hash($password, PASSWORD_DEFAULT)])->rowCount();
if ((int) $db->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
    query($db, 'INSERT INTO categories (name) VALUES (?), (?)', ['Apartments', 'Villas']);
    $category = query($db, 'SELECT id FROM categories WHERE name = ?', ['Apartments'])->fetchColumn();
    query($db, "INSERT INTO properties (category_id,title,city,price_cents,status) VALUES (?,?,?,?,'active')",
        [$category, 'Garden Apartment', 'Amman', 8200000]);
    $property = $db->lastInsertId();
    query($db, "INSERT INTO users (name,email,password,role) VALUES (?,?,?,'user')",
        ['Demo Resident', 'resident@example.test', password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT)]);
    $resident = $db->lastInsertId();
    query($db, 'INSERT INTO requests (user_id, property_id) VALUES (?,?)', [$resident, $property]);
}
$db->commit();
echo $created ? "Super admin created.\n" : "That email already exists. The account was not modified.\n";
