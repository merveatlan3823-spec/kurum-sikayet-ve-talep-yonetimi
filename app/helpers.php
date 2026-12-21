<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (current_user() === null) {
        flash('error', 'Devam etmek için giriş yapmalısınız.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (current_user()['role'] !== 'admin') {
        http_response_code(403);
        exit('Bu sayfaya erişim yetkiniz yok.');
    }
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function request_statuses(): array
{
    return [
        'new' => 'Yeni',
        'in_progress' => 'İşlemde',
        'resolved' => 'Çözüldü',
        'rejected' => 'Reddedildi',
    ];
}

function status_label(string $status): string
{
    return request_statuses()[$status] ?? 'Bilinmiyor';
}

function log_request_update(PDO $pdo, int $requestId, int $userId, string $action, string $note): void
{
    $statement = $pdo->prepare(
        'INSERT INTO request_updates (request_id, user_id, action, note) VALUES (:request_id, :user_id, :action, :note)'
    );
    $statement->execute([
        'request_id' => $requestId,
        'user_id' => $userId,
        'action' => $action,
        'note' => $note,
    ]);
}

function render_header(string $title): void
{
    $user = current_user();
    $flashMessage = take_flash();
    ?>
    <!doctype html>
    <html lang="tr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | Kurum &amp; Topluluk</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
    <header class="topbar">
        <a class="brand" href="<?= $user ? 'index.php' : 'login.php' ?>">
            <span class="brand-mark">KT</span>
            <span>Kurum &amp; Topluluk<strong>Başvuru Merkezi</strong></span>
        </a>
        <?php if ($user): ?>
            <nav class="nav">
                <a href="index.php">Başvurular</a>
                <a href="request_create.php">Yeni başvuru</a>
                <?php if ($user['role'] === 'admin'): ?><span class="role-badge">Yönetici</span><?php endif; ?>
                <span class="nav-user"><?= e($user['name']) ?></span>
                <form action="logout.php" method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <button class="link-button" type="submit">Çıkış</button>
                </form>
            </nav>
        <?php endif; ?>
    </header>
    <main class="container">
        <?php if ($flashMessage): ?>
            <div class="alert alert-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
        <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="footer">Kurum ve topluluk başvurularını güvenle takip edin.</footer>
    </body>
    </html>
    <?php
}
