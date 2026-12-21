<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();

$user = current_user();
$statuses = request_statuses();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$status = trim((string) ($_GET['status'] ?? ''));
$categoryId = filter_var($_GET['category'] ?? '', FILTER_VALIDATE_INT);
$search = trim((string) ($_GET['q'] ?? ''));
$where = [];
$params = [];
if ($user['role'] !== 'admin') {
    $where[] = 'r.user_id = :user_id';
    $params['user_id'] = $user['id'];
}
if (isset($statuses[$status])) {
    $where[] = 'r.status = :status';
    $params['status'] = $status;
}
if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
    $where[] = 'r.category_id = :category_id';
    $params['category_id'] = $categoryId;
}
if ($search !== '') {
    $where[] = '(r.title LIKE :search_title OR r.description LIKE :search_description)';
    $params['search_title'] = '%' . $search . '%';
    $params['search_description'] = '%' . $search . '%';
}
$sql = 'SELECT r.id, r.title, r.priority, r.status, r.created_at, c.name AS category, u.name AS author
        FROM requests r
        JOIN categories c ON c.id = r.category_id
        JOIN users u ON u.id = r.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY r.created_at DESC LIMIT 200';
$statement = $pdo->prepare($sql);
$statement->execute($params);
$requests = $statement->fetchAll();

render_header('Başvurular');
?>
<div class="page-heading">
    <div><h1><?= $user['role'] === 'admin' ? 'Başvuru yönetimi' : 'Başvurularım' ?></h1>
        <p class="subtitle"><?= $user['role'] === 'admin' ? 'Kurumunuza iletilen talepleri ve şikâyetleri takip edin.' : 'İlettiğiniz taleplerin güncel durumunu buradan izleyin.' ?></p></div>
    <a class="button" href="request_create.php">＋ Yeni başvuru</a>
</div>
<section class="card">
    <form class="toolbar" method="get">
        <input aria-label="Başvurularda ara" type="search" name="q" placeholder="Başlık veya açıklama ara" value="<?= e($search) ?>">
        <select name="status" aria-label="Durum filtresi">
            <option value="">Tüm durumlar</option>
            <?php foreach ($statuses as $key => $label): ?><option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <select name="category" aria-label="Kategori filtresi">
            <option value="">Tüm kategoriler</option>
            <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
        </select>
        <button type="submit">Filtrele</button>
        <?php if ($search !== '' || $status !== '' || $categoryId): ?><a class="button secondary" href="index.php">Temizle</a><?php endif; ?>
    </form>
    <p class="count"><?= count($requests) ?> başvuru gösteriliyor<?= count($requests) === 200 ? ' (en fazla 200 kayıt)' : '' ?></p>
    <?php if (!$requests): ?>
        <div class="empty"><h2>Henüz başvuru bulunmuyor</h2><p>Yeni bir talep veya şikâyet oluşturabilirsiniz.</p><a class="button" href="request_create.php">Başvuru oluştur</a></div>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Başlık</th><?php if ($user['role'] === 'admin'): ?><th>Başvuran</th><?php endif; ?><th>Kategori</th><th>Öncelik</th><th>Durum</th><th>Tarih</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><a class="request-title" href="request_show.php?id=<?= (int) $request['id'] ?>"><?= e($request['title']) ?></a></td>
                    <?php if ($user['role'] === 'admin'): ?><td><?= e($request['author']) ?></td><?php endif; ?>
                    <td><?= e($request['category']) ?></td>
                    <td class="<?= $request['priority'] === 'high' ? 'priority-high' : '' ?>"><?= ['low' => 'Düşük', 'normal' => 'Normal', 'high' => 'Yüksek'][$request['priority']] ?></td>
                    <td><span class="pill status-<?= e($request['status']) ?>"><?= e(status_label($request['status'])) ?></span></td>
                    <td><?= e(date('d.m.Y', strtotime($request['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php render_footer(); ?>
