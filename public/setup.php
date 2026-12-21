<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

$count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) {
    redirect('login.php');
}

$errors = [];
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Ad soyad 2-120 karakter arasında olmalıdır.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Geçerli bir e-posta adresi girin.';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Yönetici parolası en az 10 karakter olmalıdır.';
    }
    if (!$errors && (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $statement = $pdo->prepare(
            "INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, 'admin')"
        );
        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        flash('success', 'Yönetici hesabınız oluşturuldu. Giriş yapabilirsiniz.');
        redirect('login.php');
    }
    if (!$errors) {
        $errors[] = 'İlk yönetici hesabı başka bir oturumda oluşturuldu. Giriş yapın.';
    }
}

render_header('İlk yönetici kurulumu');
?>
<section class="card auth-card">
    <span class="brand-mark">KT</span>
    <h1>İlk yönetici hesabı</h1>
    <p class="subtitle">Kurulum için yönetici hesabınızı oluşturun. Bu sayfa yalnızca ilk hesap oluşturulmadan önce kullanılabilir.</p>
    <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label for="name">Ad soyad</label><input id="name" name="name" maxlength="120" required value="<?= e($name) ?>"></div>
        <div class="field"><label for="email">E-posta</label><input id="email" name="email" type="email" maxlength="190" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">Parola (en az 10 karakter)</label><input id="password" name="password" type="password" minlength="10" autocomplete="new-password" required></div>
        <button type="submit">Yönetici hesabı oluştur</button>
    </form>
</section>
<?php render_footer(); ?>
