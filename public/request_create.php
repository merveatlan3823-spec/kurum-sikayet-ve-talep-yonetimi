<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];
$title = '';
$description = '';
$categoryId = '';
$priority = 'normal';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $categoryId = (string) ($_POST['category_id'] ?? '');
    $priority = (string) ($_POST['priority'] ?? 'normal');
    if (mb_strlen($title) < 5 || mb_strlen($title) > 180) {
        $errors[] = 'Başlık 5-180 karakter arasında olmalıdır.';
    }
    if (mb_strlen($description) < 10 || mb_strlen($description) > 10000) {
        $errors[] = 'Açıklama 10-10.000 karakter arasında olmalıdır.';
    }
    if (!in_array($priority, ['low', 'normal', 'high'], true)) {
        $errors[] = 'Geçerli bir öncelik seçin.';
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
            "INSERT INTO requests (user_id, category_id, title, description, priority) VALUES (:user_id, :category_id, :title, :description, :priority)"
        );
        $statement->execute([
            'user_id' => current_user()['id'],
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
        ]);
        $requestId = (int) $pdo->lastInsertId();
        log_request_update($pdo, $requestId, (int) current_user()['id'], 'created', 'Başvuru oluşturuldu.');
        $pdo->commit();
        flash('success', 'Başvurunuz başarıyla oluşturuldu.');
        redirect('request_show.php?id=' . $requestId);
    }
}

render_header('Yeni başvuru');
?>
<div class="page-heading"><div><h1>Yeni başvuru</h1><p class="subtitle">Talep veya şikâyetinizin ayrıntılarını paylaşın.</p></div><a class="button secondary" href="index.php">← Listeye dön</a></div>
<section class="card">
    <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field wide"><label for="title">Başlık</label><input id="title" name="title" maxlength="180" required value="<?= e($title) ?>" placeholder="Konuya uygun kısa bir başlık"></div>
            <div class="field"><label for="category">Kategori</label><select id="category" name="category_id" required><option value="">Kategori seçin</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $categoryId === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="priority">Öncelik</label><select id="priority" name="priority"><option value="low" <?= $priority === 'low' ? 'selected' : '' ?>>Düşük</option><option value="normal" <?= $priority === 'normal' ? 'selected' : '' ?>>Normal</option><option value="high" <?= $priority === 'high' ? 'selected' : '' ?>>Yüksek</option></select></div>
            <div class="field wide"><label for="description">Açıklama</label><textarea id="description" name="description" minlength="10" maxlength="10000" required placeholder="Talebinizi veya şikâyetinizi ayrıntılı olarak açıklayın."><?= e($description) ?></textarea></div>
        </div>
        <button type="submit">Başvuruyu gönder</button>
    </form>
</section>
<?php render_footer(); ?>
