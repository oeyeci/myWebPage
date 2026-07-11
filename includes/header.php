<?php
/**
 * Ortak sayfa başlığı ve navigasyon.
 *
 * Dahil etmeden önce tanımlanabilecek değişkenler:
 *   $pageTitle       string  <title> ve sayfa başlığı
 *   $pageDescription string  meta description
 *   $pageLede        string  Başlık altındaki açıklama satırı
 *   $useMathJax      bool    LaTeX render'ı gerekli mi
 *   $hideHeaderBlock bool    Sayfa başlığı bloğunu gizle (ana sayfa için)
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

use App\Flash;
use App\Model\Setting;

$settings = new Setting();

$ownerName  = $settings->get('owner_name', 'Önder Eyecioğlu');
$ownerTitle = $settings->get('owner_title', '');
$siteTitle  = $settings->get('site_title', $ownerName);

$pageTitle       ??= $siteTitle;
$pageDescription ??= $settings->get('meta_description');
$useMathJax      ??= false;
$hideHeaderBlock ??= false;

$navItems = [
    'index.php'        => 'About',
    'experiences.php'  => 'Experience',
    'publications.php' => 'Publications',
    'blog.php'         => 'Blog',
    'skills.php'       => 'Skills',
    'activities.php'   => 'Activities',
    'contact.php'      => 'Contact',
];

// blog-detail.php'de "Blog" sekmesi de aktif görünsün
$currentFile = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
if ($currentFile === 'blog-detail.php') {
    $currentFile = 'blog.php';
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?><?= $pageTitle !== $siteTitle ? ' · ' . e($siteTitle) : '' ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<meta name="author" content="<?= e($ownerName) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:type" content="website">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<?php if ($useMathJax): ?>
<script>
window.MathJax = {
    tex: {
        inlineMath:  [['$', '$'], ['\\(', '\\)']],
        displayMath: [['$$', '$$'], ['\\[', '\\]']],
        processEscapes: true,
        processEnvironments: true
    },
    options: {
        // Kod bloklarındaki $ işaretleri formül sanılmasın
        skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code'],
        ignoreHtmlClass: 'no-mathjax'
    },
    svg: { fontCache: 'global' }
};
</script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
<?php endif; ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">

<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
  <div class="container site-header__inner">
    <a class="brand" href="<?= url('index.php') ?>">
      <span class="brand__name"><?= e($ownerName) ?></span>
      <?php if ($ownerTitle !== ''): ?>
        <span class="brand__title"><?= e($ownerTitle) ?></span>
      <?php endif; ?>
    </a>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle menu">
      <span class="nav-toggle__bar"></span>
      <span class="nav-toggle__bar"></span>
      <span class="nav-toggle__bar"></span>
    </button>

    <nav id="primary-nav" class="nav" aria-label="Main menu">
      <ul class="nav__list">
        <?php foreach ($navItems as $file => $label): ?>
          <li>
            <a class="nav__link<?= $currentFile === $file ? ' is-active' : '' ?>"
               href="<?= url($file) ?>"
               <?= $currentFile === $file ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
</header>

<main id="main" class="site-main">
<?php if (!$hideHeaderBlock): ?>
  <div class="page-head">
    <div class="container">
      <h1 class="page-head__title"><?= e($pageTitle) ?></h1>
      <?php if (!empty($pageLede)): ?>
        <p class="page-head__lede"><?= e($pageLede) ?></p>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="container">
  <?= Flash::render() ?>
</div>
