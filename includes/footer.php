<?php
declare(strict_types=1);

use App\Model\Setting;

/** @var Setting $settings header.php'de oluşturuldu; doğrudan çağrılırsa yeniden kur. */
$settings ??= new Setting();

$socialLinks = array_filter([
    'ORCID'         => $settings->get('orcid'),
    'Google Scholar' => $settings->get('scholar'),
    'LinkedIn'      => $settings->get('linkedin'),
    'ResearchGate'  => $settings->get('researchgate'),
    'GitHub'        => $settings->get('github'),
]);
?>
</main>

<footer class="site-footer">
  <div class="container site-footer__inner">
    <div class="site-footer__brand">
      <p class="site-footer__name"><?= e($settings->get('owner_title')) ?> <?= e($settings->get('owner_name')) ?></p>
      <p class="site-footer__meta">
        <?= e($settings->get('department')) ?><br>
        <?= e($settings->get('university')) ?>
      </p>
    </div>

    <?php if ($socialLinks !== []): ?>
      <nav class="site-footer__links" aria-label="Academic profiles">
        <?php foreach ($socialLinks as $label => $href): ?>
          <a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer me"><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <div class="site-footer__legal">
      <p>&copy; <?= date('Y') ?> <?= e($settings->get('owner_name')) ?>. All rights reserved.</p>
      <?php if ($settings->get('footer_note') !== ''): ?>
        <p class="site-footer__note"><?= e($settings->get('footer_note')) ?></p>
      <?php endif; ?>
    </div>
  </div>
</footer>

<script src="<?= asset('js/main.js') ?>" defer></script>
</body>
</html>
