<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($nav[$page]) ?> | Hissa Admin</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php if (!$actor): ?>
<main class="login panel"><h1>Hissa Admin</h1>
<?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
<form method="post"><?= csrf() ?>
<label>Email <input type="email" name="email" autocomplete="username" required></label>
<label>Password <input type="password" name="password" autocomplete="current-password" required></label>
<button name="action" value="login">Sign in</button></form></main>
<?php else: ?>
<div class="shell">
<aside class="sidebar"><strong>Hissa Admin</strong><nav aria-label="Admin">
<?php foreach ($nav as $slug => $label): ?>
<a href="?page=<?= $slug ?>" <?= $slug === $page ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
</nav></aside>
<div class="content">
<header class="top"><span><?= h($actor['name']) ?> · <?= h(str_replace('_',' ',$actor['role'])) ?></span>
<form method="post"><?= csrf() ?><button name="action" value="logout">Sign out</button></form></header>
<main>
<h1><?= h($nav[$page]) ?></h1>
<?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if ($notice): ?><p role="status"><?= h($notice) ?></p><?php endif; ?>
<?php if ($page === 'overview'): ?>
<div class="stats"><?php foreach ($stats as $label => $amount): ?><article class="panel"><h2><?= h($label) ?></h2><strong><?= h($amount) ?></strong></article><?php endforeach; ?></div>
<section class="panel"><h2>Latest requests</h2><div class="table">
<table><thead><tr><th>Resident</th><th>Property</th><th>Status</th><th>Received</th></tr></thead><tbody>
<?php foreach ($latest as $row): ?><tr><td><?= h($row['name']) ?></td><td><?= h($row['title']) ?></td><td><?= h($row['status']) ?></td><td><?= h($row['created_at']) ?></td></tr><?php endforeach; ?>
<?php if (!$latest): ?><tr><td colspan="4">No requests yet.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php else: ?>
<?php if (in_array($page, ['properties','categories'], true)): ?>
<section class="panel"><h2><?= $edit ? 'Edit' : 'Add' ?> <?= $page === 'properties' ? 'property' : 'category' ?></h2>
<form method="post" enctype="multipart/form-data" class="form-row">
<?= csrf() ?><input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
<?php if ($page === 'categories'): ?>
<label>Name <input name="name" maxlength="80" value="<?= h($edit['name'] ?? '') ?>" required></label>
<button name="action" value="category">Save category</button>
<?php else: ?>
<label>Title <input name="title" maxlength="100" value="<?= h($edit['title'] ?? '') ?>" required></label>
<label>City <input name="city" maxlength="80" value="<?= h($edit['city'] ?? '') ?>" required></label>
<label>Price (JOD) <input name="price" type="number" min="0" max="99999999.99" step=".01" value="<?= isset($edit) ? h(number_format($edit['price_cents']/100, 2, '.', '')) : '' ?>" required></label>
<label>Category <select name="category" required>
<?php foreach ($categories as $option): ?><option value="<?= $option['id'] ?>" <?= ($edit['category_id'] ?? 0) === $option['id'] ? 'selected' : '' ?>><?= h($option['name']) ?></option><?php endforeach; ?>
</select></label>
<label>Status <select name="status"><?php foreach (['draft','active','archived'] as $choice): ?><option <?= ($edit['status'] ?? '') === $choice ? 'selected' : '' ?>><?= h($choice) ?></option><?php endforeach; ?></select></label>
<label>Image <input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label>
<button name="action" value="property" <?= !$categories ? 'disabled' : '' ?>>Save property</button>
<?php if (!$categories): ?><a href="?page=categories">Add a category first</a><?php endif; ?>
<?php endif; ?>
<?php if ($edit): ?><a href="?page=<?= $page ?>">Cancel edit</a><?php endif; ?>
</form></section>
<?php endif; ?>
<section class="panel">
<form method="get" class="form-row filters">
<input type="hidden" name="page" value="<?= $page ?>">
<label>Search <input type="search" name="q" value="<?= h($search) ?>"></label>
<?php if ($page === 'properties'): ?><label>Category <select name="category"><option value="0">All</option>
<?php foreach ($categories as $option): ?><option value="<?= $option['id'] ?>" <?= $category === $option['id'] ? 'selected' : '' ?>><?= h($option['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<?php if (in_array($page, ['properties','requests'], true)): ?><label>Status <select name="status"><option value="">All</option>
<?php foreach ($page === 'properties' ? ['draft','active','archived'] : ['pending','processing','completed'] as $choice): ?><option <?= $status === $choice ? 'selected' : '' ?>><?= h($choice) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<button>Apply filters</button>
</form>
<?php if ($rows): ?>
<div class="table"><table>
<thead><tr>
<?php
$headers = ['users' => ['Name','Email','Status','Role','Actions'], 'categories' => ['Name','Actions'],
    'properties' => ['Title','City','Category','Price','Status','Actions'], 'requests' => ['Request','User','Property','Received','Status']];
foreach ($headers[$page] as $heading): ?><th scope="col"><?= h($heading) ?></th><?php endforeach; ?>
</tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<?php if ($page === 'users'): ?>
<td><?= h($row['name']) ?></td><td><?= h($row['email']) ?></td><td><?= $row['banned'] ? 'Banned' : 'Active' ?></td>
<td><?= h(str_replace('_',' ',$row['role'])) ?></td><td>
<?php if ($row['id'] !== $actor['id'] && $row['role'] !== 'super_admin' && ($actor['role'] === 'super_admin' || $row['role'] === 'user')): ?>
<?php if ($actor['role'] === 'super_admin'): ?><form method="post" class="inline"><?= csrf() ?>
<input type="hidden" name="id" value="<?= $row['id'] ?>">
<select name="role" aria-label="Role for <?= h($row['name']) ?>"><option value="user">user</option><option value="admin" <?= $row['role'] === 'admin' ? 'selected' : '' ?>>admin</option></select>
<button name="action" value="role">Save role</button></form><?php endif; ?>
<form method="post" class="inline"><?= csrf() ?><input type="hidden" name="id" value="<?= $row['id'] ?>">
<input type="hidden" name="banned" value="<?= $row['banned'] ? 0 : 1 ?>"><button name="action" value="ban"><?= $row['banned'] ? 'Unban' : 'Ban' ?></button></form>
<?php endif; ?></td>
<?php elseif ($page === 'categories' || $page === 'properties'): ?>
<?php if ($page === 'categories'): ?><td><?= h($row['name']) ?></td>
<?php else: ?>
<td><?php if ($row['image']): ?><img class="thumb" src="?image=<?= $row['id'] ?>" alt="" width="44" height="36"><?php endif; ?> <?= h($row['title']) ?></td>
<td><?= h($row['city']) ?></td><td><?= h($categoryNames[$row['category_id']]) ?></td>
<td><?= h(number_format($row['price_cents']/100, 2)) ?> JOD</td><td><?= h($row['status']) ?></td>
<?php endif; ?>
<td><a href="?page=<?= $page ?>&amp;edit=<?= $row['id'] ?>">Edit</a>
<form method="post" class="inline" onsubmit="return confirm('Delete this record?')"><?= csrf() ?>
<input type="hidden" name="id" value="<?= $row['id'] ?>"><button name="action" value="<?= $page === 'categories' ? 'delete-category' : 'delete-property' ?>">Delete</button></form></td>
<?php else: ?>
<td>#<?= $row['id'] ?></td><td><?= h($row['resident']) ?></td><td><?= h($row['property']) ?></td><td><?= h($row['created_at']) ?></td>
<td><form method="post" class="inline"><?= csrf() ?><input type="hidden" name="id" value="<?= $row['id'] ?>">
<select name="status" aria-label="Request <?= $row['id'] ?> status"><?php foreach (['pending','processing','completed'] as $choice): ?><option <?= $choice === $row['status'] ? 'selected' : '' ?>><?= h($choice) ?></option><?php endforeach; ?></select>
<button name="action" value="request">Save</button></form></td>
<?php endif; ?>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>No matching records.</p><?php endif; ?>
<?php if ($pageCount > 1): ?>
<nav class="pagination" aria-label="Pages">
<?php
$params = ['page'=>$page, 'q'=>$search, 'status'=>$status, 'category'=>$category];
if ($number > 1): ?><a href="?<?= h(http_build_query($params + ['p'=>$number - 1])) ?>">Previous</a><?php endif; ?>
<span>Page <?= $number ?> of <?= $pageCount ?></span>
<?php if ($number < $pageCount): ?><a href="?<?= h(http_build_query($params + ['p'=>$number + 1])) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
</section>
<?php endif; ?>
</main></div></div>
<?php endif; ?></body></html>
