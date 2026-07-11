<?php
/**
 * İletişim — bilgiler, harita, akademik profiller ve CSRF korumalı form.
 *
 * Form POST → doğrula → kaydet → yönlendir (Post/Redirect/Get) düzeniyle çalışır;
 * böylece sayfa yenilendiğinde mesaj tekrar gönderilmez.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Csrf;
use App\Flash;
use App\Model\Message;
use App\Model\Setting;
use App\Sanitizer;

$settings = new Setting();
$errors   = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::verify();

    // Honeypot: hidden from real users, filled in by bots.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        Flash::success('Your message has been sent. Thank you.');
        redirect('contact.php');
    }

    if (Message::throttled()) {
        $errors['form'] = 'You are sending messages too frequently. Please wait a minute.';
    }

    $name    = Sanitizer::text($_POST['name'] ?? '', 120);
    $email   = trim((string) ($_POST['email'] ?? ''));
    $subject = Sanitizer::text($_POST['subject'] ?? '', 200);
    $message = trim(strip_tags((string) ($_POST['message'] ?? '')));

    if (mb_strlen($name) < 2) {
        $errors['name'] = 'Please enter your name (at least 2 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (mb_strlen($subject) < 3) {
        $errors['subject'] = 'Subject must be at least 3 characters.';
    }
    if (mb_strlen($message) < 10) {
        $errors['message'] = 'Your message must be at least 10 characters.';
    }
    if (mb_strlen($message) > 5000) {
        $errors['message'] = 'Your message cannot exceed 5000 characters.';
    }

    if ($errors === []) {
        (new Message())->create([
            'name'    => $name,
            'email'   => $email,
            'subject' => $subject,
            'message' => $message,
        ]);
        Message::markSent();
        clear_old();

        Flash::success('Your message has been sent. I will get back to you soon.');
        redirect('contact.php');
    }

    keep_old(['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message]);
}

$profiles = array_filter([
    'ORCID'          => $settings->get('orcid'),
    'Google Scholar' => $settings->get('scholar'),
    'LinkedIn'       => $settings->get('linkedin'),
    'ResearchGate'   => $settings->get('researchgate'),
    'GitHub'         => $settings->get('github'),
]);

$pageTitle       = 'Contact';
$pageLede        = $settings->get('contact_intro');
$pageDescription = 'Contact Assoc. Prof. Önder Eyecioğlu: office address, email and academic profiles.';

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="contact-grid">

    <aside class="contact-info">
      <section class="info-block">
        <h2 class="info-block__title">Office</h2>
        <p><?= e($settings->get('office')) ?></p>
        <p class="muted">
          <?= e($settings->get('department')) ?><br>
          <?= e($settings->get('faculty')) ?>
        </p>
      </section>

      <section class="info-block">
        <h2 class="info-block__title">Contact</h2>
        <p>
          <a href="mailto:<?= e($settings->get('email')) ?>"><?= e($settings->get('email')) ?></a>
        </p>
        <?php if ($settings->get('phone') !== ''): ?>
          <p>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $settings->get('phone'))) ?>">
              <?= e($settings->get('phone')) ?>
            </a>
          </p>
        <?php endif; ?>
      </section>

      <?php if ($profiles !== []): ?>
        <section class="info-block">
          <h2 class="info-block__title">Academic Profiles</h2>
          <ul class="profile-list">
            <?php foreach ($profiles as $label => $href): ?>
              <li>
                <a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer me"><?= e($label) ?></a>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endif; ?>
    </aside>

    <section class="contact-form-wrap">
      <h2 class="info-block__title">Send a Message</h2>

      <?php if (isset($errors['form'])): ?>
        <div class="alert alert--error"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form class="form" method="post" action="<?= url('contact.php') ?>" novalidate>
        <?= Csrf::field() ?>

        <!-- Honeypot: hidden from screen readers and from view -->
        <div class="honeypot" aria-hidden="true">
          <label for="website">Your website (leave blank)</label>
          <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="form__row">
          <div class="form__field">
            <label for="name">Full Name <span class="req">*</span></label>
            <input type="text" id="name" name="name" required maxlength="120"
                   value="<?= e(old('name')) ?>"
                   <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errors['name'])): ?>
              <p class="form__error"><?= e($errors['name']) ?></p>
            <?php endif; ?>
          </div>

          <div class="form__field">
            <label for="email">Email <span class="req">*</span></label>
            <input type="email" id="email" name="email" required maxlength="190"
                   value="<?= e(old('email')) ?>"
                   <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errors['email'])): ?>
              <p class="form__error"><?= e($errors['email']) ?></p>
            <?php endif; ?>
          </div>
        </div>

        <div class="form__field">
          <label for="subject">Subject <span class="req">*</span></label>
          <input type="text" id="subject" name="subject" required maxlength="200"
                 value="<?= e(old('subject')) ?>"
                 <?= isset($errors['subject']) ? 'aria-invalid="true"' : '' ?>>
          <?php if (isset($errors['subject'])): ?>
            <p class="form__error"><?= e($errors['subject']) ?></p>
          <?php endif; ?>
        </div>

        <div class="form__field">
          <label for="message">Message <span class="req">*</span></label>
          <textarea id="message" name="message" rows="7" required maxlength="5000"
                    <?= isset($errors['message']) ? 'aria-invalid="true"' : '' ?>><?= e(old('message')) ?></textarea>
          <?php if (isset($errors['message'])): ?>
            <p class="form__error"><?= e($errors['message']) ?></p>
          <?php endif; ?>
        </div>

        <button class="btn btn--primary" type="submit">Send</button>
      </form>
    </section>
  </div>

  <?php if ($settings->get('map_embed') !== ''): ?>
    <section class="section">
      <h2 class="section__title">Location</h2>
      <div class="map-embed">
        <iframe src="<?= e($settings->get('map_embed')) ?>"
                title="Office location map"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen></iframe>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php clear_old(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
