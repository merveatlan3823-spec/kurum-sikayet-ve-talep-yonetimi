<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Başvuru bulunamadı.');
}
$statement = $pdo->prepare(
    'SELECT r.*, c.name AS category, u.name AS author, u.email AS author_email
     FROM requests r JOIN categories c ON c.id = r.category_id JOIN users u ON u.id = r.user_id
     WHERE r.id = :id'
);
$statement->execute(['id' => $id]);
$request = $statement->fetch();
if (!$request || (current_user()['role'] !== 'admin' && (int) $request['user_id'] !== (int) current_user()['id'])) {
    http_response_code(404);
    exit('Başvuru bulunamadı.');
}
$statement = $pdo->prepare(
    'SELECT ru.action, ru.note, ru.created_at, u.name AS actor
     FROM request_updates ru LEFT JOIN users u ON u.id = ru.user_id
     WHERE ru.request_id = :request_id ORDER BY ru.created_at DESC, ru.id DESC'
);
$statement->execute(['request_id' => $id]);
$updates = $statement->fetchAll();
$isAdmin = current_user()['role'] === 'admin';

render_header('Başvuru detayı');
?>
<div class="page-heading">
    <div><p class="muted">Başvuru #<?= (int) $request['id'] ?></p><h1><?= e($request['title']) ?></h1></div>
    <a class="button secondary" href="index.php">← Başvurular</a>
</div>
<div class="detail-grid">
    <div>
        <section class="card">
            <h2>Başvuru açıklaması</h2>
            <div class="detail-copy"><?= e($request['description']) ?></div>
        </section>
        <section class="card" style="margin-top:20px">
            <h2>İşlem geçmişi</h2>
            <?php if (!$updates): ?><p class="muted">Henüz işlem kaydı yok.</p><?php else: ?>
                <ol class="timeline">
                    <?php foreach ($updates as $update): ?>
                        <li><strong><?= e($update['note']) ?></strong><div class="muted"><?= e($update['actor'] ?? 'Sistem') ?></div><time><?= e(date('d.m.Y H:i', strtotime($update['created_at']))) ?></time></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>
    <aside>
        <section class="card">
            <h2>Başvuru bilgileri</h2>
            <ul class="meta-list">
                <li><span class="muted">Durum</span><br><span class="pill status-<?= e($request['status']) ?>"><?= e(status_label($request['status'])) ?></span></li>
                <li><span class="muted">Kategori</span><br><?= e($request['category']) ?></li>
                <li><span class="muted">Öncelik</span><br><?= ['low' => 'Düşük', 'normal' => 'Normal', 'high' => 'Yüksek'][$request['priority']] ?></li>
                <?php if ($isAdmin): ?><li><span class="muted">Başvuran</span><br><?= e($request['author']) ?><br><small><?= e($request['author_email']) ?></small></li><?php endif; ?>
                <li><span class="muted">Oluşturulma</span><br><?= e(date('d.m.Y H:i', strtotime($request['created_at']))) ?></li>
            </ul>
            <div class="toolbar" style="margin:18px 0 0">
                <a class="button" href="request_edit.php?id=<?= (int) $request['id'] ?>">Düzenle</a>
                <form class="inline-form" action="request_delete.php" method="post" onsubmit="return confirm('Bu başvuruyu silmek istediğinizden emin misiniz?')">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
                    <button class="danger" type="submit">Sil</button>
                </form>
            </div>
        </section>
    </aside>
</div>
<?php render_footer(); ?>
