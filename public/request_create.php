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
<div class="request-page-heading">
    <a class="back-link" href="index.php"><span aria-hidden="true">←</span> Başvurularıma dön</a>
    <div class="request-hero">
        <div class="request-hero-copy">
            <span class="eyebrow"><span class="eyebrow-dot"></span> SİZİN SESİNİZ, ORTAK ÇÖZÜMÜMÜZ</span>
            <h1>Birlikte daha iyi<br>bir <span>topluluk</span> kuralım.</h1>
            <p>İhtiyacınızı veya fikrinizi bize anlatın. Başvurunuzu ilgili ekibe ulaştıralım ve her adımda sizi bilgilendirelim.</p>
            <div class="hero-promise"><span class="promise-check">✓</span> Her başvuru kayıt altına alınır ve takip edilir.</div>
        </div>
        <img class="request-illustration" src="assets/civic-illustration.svg" alt="Topluluk üyelerinin fikir ve başvurularını paylaşmasını anlatan çizim">
        <div class="hero-orb hero-orb-one"></div>
        <div class="hero-orb hero-orb-two"></div>
    </div>
</div>

<div class="request-progress" aria-label="Başvuru oluşturma adımları">
    <div class="progress-step is-current"><span class="progress-number">01</span><span><strong>Konuyu seçin</strong><small>Başvurunuzu sınıflandırın</small></span></div>
    <span class="progress-connector"></span>
    <div class="progress-step is-current"><span class="progress-number">02</span><span><strong>Detayları paylaşın</strong><small>İhtiyacınızı açıklayın</small></span></div>
    <span class="progress-connector"></span>
    <div class="progress-step"><span class="progress-number">03</span><span><strong>Takip edin</strong><small>Gelişmelerden haberdar olun</small></span></div>
</div>

<div class="request-layout">
    <section class="card request-form-card">
        <div class="form-intro">
            <div class="section-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path d="M12 20s-7-4.35-7-10a4 4 0 0 1 7-2.65A4 4 0 0 1 19 10c0 5.65-7 10-7 10Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div><h2>Başvurunuzu oluşturalım</h2><p>Yıldızlı alanlar zorunludur. Paylaştığınız bilgiler yalnızca başvurunuzun değerlendirilmesi için kullanılır.</p></div>
        </div>
        <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
        <form method="post" class="request-form">
            <?= csrf_field() ?>
            <fieldset class="category-fieldset">
                <legend>1. Konu başlığı <span class="required-mark">*</span></legend>
                <p class="field-hint">Başvurunuz hangi konuyla ilgili?</p>
                <div class="category-options">
                    <?php foreach ($categories as $category): ?>
                        <?php $categoryIcon = ((int) $category['id'] - 1) % 4; ?>
                        <label class="category-option">
                            <input type="radio" name="category_id" value="<?= (int) $category['id'] ?>" required <?= $categoryId === (string) $category['id'] ? 'checked' : '' ?>>
                            <span class="category-option-card">
                                <span class="category-icon category-icon-<?= $categoryIcon ?>" aria-hidden="true">
                                    <?php if ($categoryIcon === 0): ?>
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 20h16M6 20V9l6-5 6 5v11M9 20v-6h6v6M9 10h.01M15 10h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <?php elseif ($categoryIcon === 1): ?>
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 20s-7-4.35-7-10a4 4 0 0 1 7-2.65A4 4 0 0 1 19 10c0 5.65-7 10-7 10Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <?php elseif ($categoryIcon === 2): ?>
                                        <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="6" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 4v4m8-4v4M4 10h16m-11 4h3m-3 3h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                    <?php else: ?>
                                        <svg viewBox="0 0 24 24" fill="none"><path d="m12 3 2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m19 15 .9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                                    <?php endif; ?>
                                </span>
                                <span class="category-name"><?= e($category['name']) ?></span>
                                <span class="category-radio-check" aria-hidden="true">✓</span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="field">
                <label for="title">Başvuru başlığı <span class="required-mark">*</span></label>
                <input id="title" name="title" maxlength="180" minlength="5" required value="<?= e($title) ?>" placeholder="Örn. Mahalle parkındaki aydınlatmaların yenilenmesi">
                <small class="field-hint">Konuyu kısa ve anlaşılır bir cümleyle özetleyin.</small>
            </div>

            <fieldset class="priority-fieldset">
                <legend>Öncelik düzeyi</legend>
                <p class="field-hint">Ekibin başvurunuzu doğru sırada değerlendirmesine yardımcı olun.</p>
                <div class="priority-options">
                    <label class="priority-option">
                        <input type="radio" name="priority" value="low" <?= $priority === 'low' ? 'checked' : '' ?>>
                        <span class="priority-card"><span class="priority-dot priority-dot-low"></span><span><strong>Düşük</strong><small>Acil olmayan öneri veya istek</small></span></span>
                    </label>
                    <label class="priority-option">
                        <input type="radio" name="priority" value="normal" <?= $priority === 'normal' ? 'checked' : '' ?>>
                        <span class="priority-card"><span class="priority-dot priority-dot-normal"></span><span><strong>Normal</strong><small>Standart değerlendirme</small></span></span>
                    </label>
                    <label class="priority-option">
                        <input type="radio" name="priority" value="high" <?= $priority === 'high' ? 'checked' : '' ?>>
                        <span class="priority-card"><span class="priority-dot priority-dot-high"></span><span><strong>Yüksek</strong><small>Zamanında müdahale gerekiyor</small></span></span>
                    </label>
                </div>
            </fieldset>

            <div class="field description-field">
                <div class="label-row"><label for="description">Açıklama <span class="required-mark">*</span></label><span class="description-tip">Ne kadar ayrıntı, o kadar hızlı çözüm</span></div>
                <textarea id="description" name="description" minlength="10" maxlength="10000" required placeholder="Nerede ve ne zaman yaşandığını, kimleri etkilediğini ve varsa önerinizi paylaşın."><?= e($description) ?></textarea>
                <div class="textarea-footer"><small class="field-hint">Kişisel veya hassas bilgileri paylaşmaktan kaçının.</small><small class="character-count" aria-live="polite"><span id="description-count"><?= mb_strlen($description) ?></span> / 10.000</small></div>
            </div>
            <div class="form-submit-row">
                <span class="secure-note"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 8V5a3 3 0 0 1 6 0v3m-3 4v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg> Bilgileriniz güvenle saklanır.</span>
                <button class="submit-request-button" type="submit">Başvuruyu gönder <span aria-hidden="true">→</span></button>
            </div>
        </form>
    </section>

    <aside class="request-aside">
        <section class="aside-card process-card">
            <span class="aside-kicker">SONRAKİ ADIMLAR</span>
            <h2>Başvurunuz nasıl ilerler?</h2>
            <ol class="process-list">
                <li><span class="process-number">1</span><span><strong>Başvurunuz kaydedilir</strong><small>Size özel bir kayıt numarası oluşturulur.</small></span></li>
                <li><span class="process-number">2</span><span><strong>İlgili ekip inceler</strong><small>Başvurunuz doğru birime yönlendirilir.</small></span></li>
                <li><span class="process-number">3</span><span><strong>Durumu takip edersiniz</strong><small>Hesabınızdan gelişmeleri görebilirsiniz.</small></span></li>
            </ol>
        </section>
        <section class="aside-card tip-card">
            <div class="tip-icon" aria-hidden="true">✦</div>
            <div><strong>İyi bir başvuru için</strong><p>Açık bir başlık ve yer bilgisi, ekibin konuyu daha hızlı anlamasına yardımcı olur.</p></div>
        </section>
        <div class="help-card">
            <span class="help-icon" aria-hidden="true">i</span>
            <p><strong>Bir sorunuz mu var?</strong><br>Başvurunuzu gönderdikten sonra detay sayfasından işlem geçmişini ve güncel durumunu inceleyebilirsiniz.</p>
        </div>
    </aside>
</div>
<script>
    const descriptionField = document.getElementById('description');
    const descriptionCount = document.getElementById('description-count');
    descriptionField.addEventListener('input', () => {
        descriptionCount.textContent = descriptionField.value.length.toLocaleString('tr-TR');
    });
</script>
<?php render_footer(); ?>
