<?php

function field(string $name): string { return trim((string) filter_input(INPUT_POST, $name)); }
function h(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'; }
function go(string $page): never { header('Location: ?page=' . $page, true, 303); exit; }

function storeImage(): ?string
{
    $image = $_FILES['image'] ?? null;
    if (!$image || $image['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($image['error'] !== UPLOAD_ERR_OK || $image['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('The image must be smaller than 2 MB.');
    }
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($image['tmp_name']);
    if (!isset($extensions[$mime]) || getimagesize($image['tmp_name']) === false) {
        throw new InvalidArgumentException('Upload a JPEG, PNG, or WebP image.');
    }
    $file = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($image['tmp_name'], PRIVATE_DIR . '/' . $file)) {
        throw new RuntimeException('The image could not be stored.');
    }
    return $file;
}

function removeImage(?string $file): void
{
    if ($file && is_file(PRIVATE_DIR . '/' . $file)) unlink(PRIVATE_DIR . '/' . $file);
}

function updateProperty(PDO $db, int $id): void
{
    $title = field('title');
    $city = field('city');
    $price = field('price');
    $category = (int) field('category');
    $status = field('status');
    if ($title === '' || mb_strlen($title) > 100 || $city === '' || mb_strlen($city) > 80 ||
        !preg_match('/^[0-9]{1,8}(\.\d{1,2})?$/', $price) || !in_array($status, ['draft','active','archived'], true) ||
        !query($db, 'SELECT id FROM categories WHERE id = ?', [$category])->fetchColumn()) {
        throw new InvalidArgumentException('Enter a valid title, city, price, category and status.');
    }
    $old = $id ? query($db, 'SELECT image FROM properties WHERE id = ?', [$id])->fetch() : null;
    if ($id && !$old) throw new InvalidArgumentException('Property not found.');
    $image = storeImage();
    try {
        $values = [$title, $city, (int) round((float) $price * 100), $category, $status, $image ?? ($old['image'] ?? null)];
        if ($id) {
            query($db, 'UPDATE properties SET title=?,city=?,price_cents=?,category_id=?,status=?,image=? WHERE id=?', [...$values, $id]);
        } else {
            query($db, 'INSERT INTO properties (title,city,price_cents,category_id,status,image) VALUES (?,?,?,?,?,?)', $values);
        }
    } catch (Throwable $error) {
        removeImage($image);
        throw $error;
    }
    if ($image) removeImage($old['image'] ?? null);
}

function updateUser(PDO $db, int $id, array $actor, string $action): void
{
    $target = query($db, 'SELECT role FROM users WHERE id = ?', [$id])->fetchColumn();
    if (!$target || $id === $actor['id'] || $target === 'super_admin' ||
        ($actor['role'] !== 'super_admin' && $target !== 'user')) {
        throw new InvalidArgumentException('You cannot change that account.');
    }
    if ($action === 'role') {
        $role = field('role');
        if ($actor['role'] !== 'super_admin' || !in_array($role, ['user','admin'], true)) {
            throw new InvalidArgumentException('Only a super admin can change user roles.');
        }
        query($db, "UPDATE users SET role=? WHERE id=? AND role!='super_admin'", [$role, $id]);
    } else {
        $roles = $actor['role'] === 'super_admin' ? "('user','admin')" : "('user')";
        query($db, "UPDATE users SET banned=? WHERE id=? AND role IN $roles", [(int) (field('banned') === '1'), $id]);
    }
}

function applyAction(PDO $db, array $actor, string $action): string
{
    $id = (int) field('id');
    switch ($action) {
        case 'role':
        case 'ban':
            updateUser($db, $id, $actor, $action);
            return 'users';
        case 'category':
            $name = field('name');
            if ($name === '' || mb_strlen($name) > 80) throw new InvalidArgumentException('Enter a category name up to 80 characters.');
            if ($id) query($db, 'UPDATE categories SET name = ? WHERE id = ?', [$name, $id]);
            else query($db, 'INSERT INTO categories (name) VALUES (?)', [$name]);
            return 'categories';
        case 'delete-category':
            query($db, 'DELETE FROM categories WHERE id = ?', [$id]);
            return 'categories';
        case 'property':
            updateProperty($db, $id);
            return 'properties';
        case 'delete-property':
            $image = query($db, 'SELECT image FROM properties WHERE id = ?', [$id])->fetchColumn();
            query($db, 'DELETE FROM properties WHERE id = ?', [$id]);
            removeImage($image ?: null);
            return 'properties';
        case 'request':
            $status = field('status');
            if (!in_array($status, ['pending','processing','completed'], true)) throw new InvalidArgumentException('Choose a request status.');
            query($db, 'UPDATE requests SET status = ? WHERE id = ?', [$status, $id]);
            return 'requests';
        default:
            throw new InvalidArgumentException('Unknown action.');
    }
}

function pageRows(PDO $db, string $from, string $where, array $parameters, int $page, string $columns = 't.*'): array
{
    $total = (int) query($db, 'SELECT COUNT(*) ' . $from . $where, $parameters)->fetchColumn();
    $pages = max(1, (int) ceil($total / 10));
    $page = min($page, $pages);
    $offset = ($page - 1) * 10;
    $rows = query($db, 'SELECT ' . $columns . ' ' . $from . $where . ' ORDER BY t.id DESC LIMIT 10 OFFSET ' . $offset, $parameters)->fetchAll();
    return [$rows, $page, $pages];
}
