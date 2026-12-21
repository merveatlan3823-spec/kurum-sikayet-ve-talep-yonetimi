<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Bu işlem POST yöntemiyle yapılmalıdır.');
}
verify_csrf();
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Geçersiz başvuru numarası.');
}
$statement = $pdo->prepare('SELECT user_id FROM requests WHERE id = :id');
$statement->execute(['id' => $id]);
$ownerId = $statement->fetchColumn();
if ($ownerId === false || (current_user()['role'] !== 'admin' && (int) $ownerId !== (int) current_user()['id'])) {
    http_response_code(404);
    exit('Başvuru bulunamadı.');
}
$statement = $pdo->prepare('DELETE FROM requests WHERE id = :id');
$statement->execute(['id' => $id]);
flash('success', 'Başvuru silindi.');
redirect('index.php');
