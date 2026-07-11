<?php
/**
 * Hakkımda — sitenin giriş sayfası.
 *
 * Görseller şablondaki sabit yuvalara oturur; yuvaların boyutları
 * src/ImageProcessor.php::PRESETS içinde tanımlıdır ve yükleme sırasında
 * görseller otomatik olarak o boyutlara kırpılır.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Model\About;
use App\Model\Post;
use App\Model\Publication;
use App\Model\Setting;

$settings = new Setting();
$about    = new About();

$sections     = $about->sections();
$heroImage    = $about->imageAt('about_hero');
$rightTopImage = $about->imageAt('about_right_top');
$leftBlockImage = $about->imageAt('about_left_block');

$pubStats    = (new Publication())->stats();
$latestPosts = (new Post())->published(2);

$pageTitle       = 'About';
$pageDescription = $settings->get('meta_description');
$hideHeaderBlock = true;
$bodyClass       = 'page-about';

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero__inner">
    <div class="hero__text">
      <p class="hero__eyebrow"><?= e($settings->get('owner_title')) ?></p>
      <h1 class="hero__name"><?= e($settings->get('owner_name')) ?></h1>
      <p class="hero__role"><?= e($settings->get('owner_role')) ?></p>
      <p class="hero__tagline"><?= e($settings->get('tagline')) ?></p>

      <p class="hero__affiliation">
        <?= e($settings->get('department')) ?><br>
        <?= e($settings->get('faculty')) ?>, <?= e($settings->get('university')) ?>
      </p>

      <div class="hero__actions">
        <a class="btn btn--primary" href="<?= url('publications.php') ?>">View publications</a>
        <a class="btn btn--ghost" href="<?= url('contact.php') ?>">Get in touch</a>
        <?php if ($settings->get('cv_url') !== ''): ?>
          <a class="btn btn--ghost" href="<?= e($settings->get('cv_url')) ?>" target="_blank" rel="noopener">CV (PDF)</a>
        <?php endif; ?>
      </div>
    </div>

    <aside class="hero__aside">
      <div class="hero__portrait">
        <?php if ($heroImage): ?>
          <img src="<?= e(upload($heroImage['file_path'])) ?>"
               alt="<?= e($heroImage['alt_text'] ?: $settings->get('owner_name')) ?>"
               width="<?= (int) $heroImage['width'] ?>" height="<?= (int) $heroImage['height'] ?>">
        <?php else: ?>
          <div class="portrait-placeholder" aria-hidden="true">
            <span><?= e(mb_substr($settings->get('owner_name'), 0, 1)) ?></span>
          </div>
        <?php endif; ?>
      </div>

      <?php
        // Akademik / sosyal profil ikonları (ORCID, Google Scholar, LinkedIn, GitHub…)
        // — fotoğrafın altına yerleşir.
        $social_variant = 'hero';
        require __DIR__ . '/includes/social-links.php';
      ?>
    </aside>
  </div>
</section>

<section class="stats">
  <div class="container stats__grid">
    <div class="stat">
      <span class="stat__value"><?= (int) $pubStats['total'] ?></span>
      <span class="stat__label">Publications</span>
    </div>
    <?php if (!empty($pubStats['first_year'])): ?>
      <div class="stat">
        <span class="stat__value"><?= (int) $pubStats['last_year'] - (int) $pubStats['first_year'] ?>+</span>
        <span class="stat__label">Years of research</span>
      </div>
    <?php endif; ?>
    <div class="stat">
      <span class="stat__value">4</span>
      <span class="stat__label">Completed thesis supervisions</span>
    </div>
    <div class="stat">
      <span class="stat__value">3</span>
      <span class="stat__label">Registered patents</span>
    </div>
  </div>
</section>

<div class="container">
  <?php foreach ($sections as $section): ?>
    <?php
      // Şablonda önceden tanımlı görsel yuvaları belirli bölümlere bağlıdır.
      $slotImage = match ($section['section_key']) {
          'biography' => $rightTopImage,
          'research'  => $leftBlockImage,
          default     => null,
      };
      $slotClass = match ($section['section_key']) {
          'biography' => 'prose-slot--right',
          'research'  => 'prose-slot--left',
          default     => '',
      };
    ?>
    <section class="section" id="<?= e($section['section_key']) ?>">
      <h2 class="section__title"><?= e($section['title']) ?></h2>

      <div class="prose <?= e($slotClass) ?>">
        <?php if ($slotImage): ?>
          <figure class="prose-slot">
            <img src="<?= e(upload($slotImage['file_path'])) ?>"
                 alt="<?= e($slotImage['alt_text']) ?>"
                 width="<?= (int) $slotImage['width'] ?>" height="<?= (int) $slotImage['height'] ?>"
                 loading="lazy">
            <?php if ($slotImage['alt_text'] !== ''): ?>
              <figcaption><?= e($slotImage['alt_text']) ?></figcaption>
            <?php endif; ?>
          </figure>
        <?php endif; ?>

        <?= $section['content'] /* Yönetici tarafından girilmiş, Sanitizer::richHtml ile temizlenmiş HTML */ ?>
      </div>
    </section>
  <?php endforeach; ?>

  <?php if ($latestPosts !== []): ?>
    <section class="section">
      <div class="section__head">
        <h2 class="section__title">Latest Posts</h2>
        <a class="section__more" href="<?= url('blog.php') ?>">View all &rarr;</a>
      </div>

      <div class="card-grid card-grid--2">
        <?php foreach ($latestPosts as $post): ?>
          <article class="card">
            <?php if ($post['featured_image']): ?>
              <a class="card__media" href="<?= url('blog-detail.php?id=' . (int) $post['id']) ?>">
                <img src="<?= e(upload($post['featured_image'])) ?>" alt="" loading="lazy">
              </a>
            <?php endif; ?>
            <div class="card__body">
              <time class="card__date" datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>">
                <?= e(tr_date($post['published_at'])) ?>
              </time>
              <h3 class="card__title">
                <a href="<?= url('blog-detail.php?id=' . (int) $post['id']) ?>"><?= e($post['title']) ?></a>
              </h3>
              <p class="card__excerpt"><?= e($post['excerpt'] ?: excerpt($post['content'])) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
