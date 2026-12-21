<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Başvuru bulunamadı.');
}
$statement = $pdo->prepare('SELECT * FROM requests WHERE id = :id');
$statement->execute(['id' => $id]);
$request = $statement->fetch();
$isAdmin = current_user()['role'] === 'admin';
if (!$request || (!$isAdmin && (int) $request['user_id'] !== (int) current_user()['id'])) {
    http_response_code(404);
    exit('Başvuru bulunamadı.');
}
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$statuses = request_statuses();
$errors = [];
$title = $request['title'];
$description = $request['description'];
$categoryId = (string) $request['category_id'];
$priority = $request['priority'];
$status = $request['status'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $categoryId = (string) ($_POST['category_id'] ?? '');
    $priority = (string) ($_POST['priority'] ?? 'normal');
    $status = $isAdmin ? (string) ($_POST['status'] ?? '') : $request['status'];
    if (mb_strlen($title) < 5 || mb_strlen($title) > 180) {
        $errors[] = 'Başlık 5-180 karakter arasında olmalıdır.';
    }
    if (mb_strlen($description) < 10 || mb_strlen($description) > 10000) {
        $errors[] = 'Açıklama 10-10.000 karakter arasında olmalıdır.';
    }
    if (!in_array($priority, ['low', 'normal', 'high'], true)) {
        $errors[] = 'Geçerli bir öncelik seçin.';
    }
    if ($isAdmin && !isset($statuses[$status])) {
        $errors[] = 'Geçerli bir durum seçin.';
    }
    $validCategory = false;
    foreach ($categories as $category) {
        if ((string) $category['id'] === $categoryId) {
            $validCategory = true;
            break;
        }
    }
    if (!$validCategory) {
        $errors[] = 'Geçerli bir kategori seçin.';
    }
    if (!$errors) {
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'UPDATE requests SET category_id = :category_id, title = :title, description = :description,
             priority = :priority, status = :status WHERE id = :id'
        );
        $statement->execute([
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => $status,
            'id' => $id,
        ]);
        $note = $status !== $request['status']
            ? 'Başvuru güncellendi. Durum: ' . status_label($request['status']) . ' → ' . status_label($status)
            : 'Başvuru bilgileri güncellendi.';
        log_request_update($pdo, (int) $id, (int) current_user()['id'], 'updated', $note);
        $pdo->commit();
        flash('success', 'Başvuru güncellendi.');
        redirect('request_show.php?id=' . $id);
    }
}

render_header('Başvuruyu düzenle');
?>
<div class="page-heading"><div><h1>Başvuruyu düzenle</h1><p class="subtitle">Başvuru bilgilerini güncelleyin.</p></div><a class="button secondary" href="request_show.php?id=<?= (int) $id ?>">← Detaya dön</a></div>
<section class="card">
    <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field wide"><label for="title">Başlık</label><input id="title" name="title" maxlength="180" required value="<?= e($title) ?>"></div>
            <div class="field"><label for="category">Kategori</label><select id="category" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $categoryId === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="priority">Öncelik</label><select id="priority" name="priority"><option value="low" <?= $priority === 'low' ? 'selected' : '' ?>>Düşük</option><option value="normal" <?= $priority === 'normal' ? 'selected' : '' ?>>Normal</option><option value="high" <?= $priority === 'high' ? 'selected' : '' ?>>Yüksek</option></select></div>
            <?php if ($isAdmin): ?><div class="field"><label for="status">Durum</label><select id="status" name="status"><?php foreach ($statuses as $key => $label): ?><option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><?php endif; ?>
            <div class="field wide"><label for="description">Açıklama</label><textarea id="description" name="description" minlength="10" maxlength="10000" required><?= e($description) ?></textarea></div>
        </div>
        <button type="submit">Değişiklikleri kaydet</button>
    </form>
</section>
<?php render_footer(); ?>
