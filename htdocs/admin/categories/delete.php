<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('admin/categories/index.php');
}
verify_csrf();

$stmt = db()->prepare('SELECT id, name FROM categories WHERE id = ?');
$stmt->execute([int_param($_POST, 'id') ?? 0]);
$category = $stmt->fetch();
if (!$category) {
    flash('error', 'That category no longer exists.');
    redirect('admin/categories/index.php');
}

$stmt = db()->prepare('SELECT COUNT(*) FROM events WHERE category_id = ?');
$stmt->execute([(int) $category['id']]);
$used = (int) $stmt->fetchColumn();
if ($used > 0) {
    flash('error', 'Cannot delete "' . $category['name'] . '" because ' . $used . ' event' . ($used === 1 ? ' uses' : 's use') . ' it. Move those events to another category first.');
    redirect('admin/categories/index.php');
}

db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int) $category['id']]);
flash('success', 'Category "' . $category['name'] . '" deleted.');
redirect('admin/categories/index.php');
