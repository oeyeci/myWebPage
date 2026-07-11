<?php
/**
 * Site ayarları ve yönetici şifresi.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Auth;
use App\Database;
use App\Flash;
use App\Model\Setting;
use App\Sanitizer;

$settings = new Setting();

/** Setting key => [label, input type, hint] */
$fields = [
    'Identity' => [
        'site_title'  => ['Site title', 'text', ''],
        'owner_name'  => ['Full name', 'text', ''],
        'owner_title' => ['Academic title', 'text', 'e.g. Assoc. Prof.'],
        'owner_role'  => ['Subtitle', 'text', 'Shown under the name on the homepage'],
        'tagline'     => ['Tagline', 'textarea', ''],
    ],
    'Institution' => [
        'university' => ['University', 'text', ''],
        'faculty'    => ['Faculty', 'text', ''],
        'department' => ['Department', 'text', ''],
        'office'     => ['Office address', 'textarea', ''],
    ],
    'Contact' => [
        'email'         => ['Email', 'email', ''],
        'phone'         => ['Phone', 'text', 'Not shown on the contact page if left blank'],
        'contact_intro' => ['Contact page intro', 'textarea', ''],
        'map_embed'     => ['Map embed URL', 'url', 'Google Maps "embed" link'],
    ],
    'Academic Profiles' => [
        'orcid'        => ['ORCID', 'url', ''],
        'scholar'      => ['Google Scholar', 'url', 'Paste your profile link here'],
        'linkedin'     => ['LinkedIn', 'url', ''],
        'researchgate' => ['ResearchGate', 'url', ''],
        'github'       => ['GitHub', 'url', ''],
        'cv_url'       => ['CV (PDF) link', 'url', ''],
    ],
    'SEO and Footer' => [
        'meta_description' => ['Meta description', 'textarea', 'Shown in search results (≈160 characters)'],
        'footer_note'      => ['Footer note', 'text', ''],
    ],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings') {
        $values = [];
        foreach ($fields as $group) {
            foreach ($group as $key => [$label, $type]) {
                $raw = (string) ($_POST[$key] ?? '');

                $values[$key] = match ($type) {
                    'url'   => (trim($raw) === '' || filter_var(trim($raw), FILTER_VALIDATE_URL)) ? trim($raw) : '',
                    'email' => filter_var(trim($raw), FILTER_VALIDATE_EMAIL) ? trim($raw) : '',
                    default => Sanitizer::text($raw, 2000),
                };
            }
        }
        $settings->saveMany($values);
        Flash::success('Settings saved.');
        redirect('admin/settings.php');
    }

    if ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $db   = Database::pdo();
        $stmt = $db->prepare('SELECT password_hash FROM admins WHERE id = :id');
        $stmt->execute(['id' => Auth::id()]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            Flash::error('Current password is incorrect.');
        } elseif (mb_strlen($new) < 10) {
            Flash::error('New password must be at least 10 characters.');
        } elseif ($new !== $confirm) {
            Flash::error('New passwords do not match.');
        } else {
            $db->prepare('UPDATE admins SET password_hash = :h WHERE id = :id')
               ->execute(['h' => password_hash($new, PASSWORD_DEFAULT), 'id' => Auth::id()]);
            Flash::success('Your password has been updated.');
        }
        redirect('admin/settings.php');
    }
}

$adminTitle = 'Settings';
require __DIR__ . '/includes/header.php';
?>

<form class="form" method="post" action="<?= url('admin/settings.php') ?>">
  <?= App\Csrf::field() ?>
  <input type="hidden" name="action" value="save_settings">

  <?php foreach ($fields as $groupName => $groupFields): ?>
    <section class="panel">
      <h2 class="panel__title"><?= e($groupName) ?></h2>

      <?php foreach ($groupFields as $key => [$label, $type, $hint]): ?>
        <div class="form__field">
          <label for="<?= e($key) ?>"><?= e($label) ?></label>

          <?php if ($type === 'textarea'): ?>
            <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="3"><?= e($settings->get($key)) ?></textarea>
          <?php else: ?>
            <input type="<?= $type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text') ?>"
                   id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($settings->get($key)) ?>">
          <?php endif; ?>

          <?php if ($hint !== ''): ?><p class="form__hint"><?= e($hint) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>

  <div class="form__actions">
    <button class="btn btn--primary" type="submit">Save settings</button>
  </div>
</form>

<section class="panel">
  <h2 class="panel__title">Change Password</h2>

  <form class="form" method="post" action="<?= url('admin/settings.php') ?>" autocomplete="off">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="action" value="change_password">

    <div class="form__field">
      <label for="current_password">Current password</label>
      <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
    </div>

    <div class="form__row">
      <div class="form__field">
        <label for="new_password">New password</label>
        <input type="password" id="new_password" name="new_password" required minlength="10" autocomplete="new-password">
        <p class="form__hint">At least 10 characters.</p>
      </div>

      <div class="form__field">
        <label for="confirm_password">New password (repeat)</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="10" autocomplete="new-password">
      </div>
    </div>

    <button class="btn btn--primary" type="submit">Update password</button>
  </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
