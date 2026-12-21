<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

if (current_user() !== null) {
    redirect('index.php');
}
if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    redirect('setup.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $statement = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        redirect('index.php');
    }
    $error = 'E-posta veya parola hatalı.';
}

render_header('Giriş yap');
?>
<section class="card auth-card">
    <span class="brand-mark">KT</span>
    <h1>Hoş geldiniz</h1>
    <p class="subtitle">Başvuru ve taleplerinizi yönetmek için giriş yapın.</p>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label for="email">E-posta</label><input id="email" name="email" type="email" maxlength="190" autocomplete="username" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">Parola</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button type="submit">Giriş yap</button>
    </form>
    <p class="muted">Hesabınız yok mu? <a href="register.php">Vatandaş hesabı oluşturun</a></p>
</section>
<?php render_footer(); ?>
