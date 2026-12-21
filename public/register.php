<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

if (current_user() !== null) {
    redirect('index.php');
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
    if (strlen($password) < 8) {
        $errors[] = 'Parola en az 8 karakter olmalıdır.';
    }
    if (!$errors) {
        $statement = $pdo->prepare(
            "INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, 'user')"
        );
        try {
            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            flash('success', 'Hesabınız oluşturuldu. Şimdi giriş yapabilirsiniz.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Bu e-posta adresi zaten kayıtlı.';
            } else {
                throw $exception;
            }
        }
    }
}

render_header('Hesap oluştur');
?>
<section class="card auth-card">
    <h1>Vatandaş hesabı</h1>
    <p class="subtitle">Talep ve şikâyetlerinizi takip etmek için hesap oluşturun.</p>
    <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label for="name">Ad soyad</label><input id="name" name="name" maxlength="120" required value="<?= e($name) ?>"></div>
        <div class="field"><label for="email">E-posta</label><input id="email" name="email" type="email" maxlength="190" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">Parola (en az 8 karakter)</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
        <button type="submit">Hesap oluştur</button>
    </form>
    <p class="muted">Zaten hesabınız var mı? <a href="login.php">Giriş yapın</a></p>
</section>
<?php render_footer(); ?>
