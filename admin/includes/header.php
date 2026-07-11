<?php
/**
 * Yönetici paneli düzeni — kenar çubuğu + üst bar.
 *
 * Dahil etmeden önce:  $adminTitle (string), $useMathJax (bool), $useEditor (bool)
 */
declare(strict_types=1);

use App\Auth;
use App\Flash;
use App\Model\Message;

$adminTitle ??= 'Yönetim';
$useMathJax ??= false;

$unread = (new Message())->unreadCount();
$user   = Auth::user();

$menu = [
    'index.php'        => ['Dashboard', ''],
    'about.php'        => ['About', ''],
    'experiences.php'  => ['Experience', ''],
    'publications.php' => ['Publications', ''],
    'blog.php'         => ['Blog', ''],
    'skills.php'       => ['Skills', ''],
    'activities.php'   => ['Activities', ''],
    'messages.php'     => ['Messages', $unread > 0 ? (string) $unread : ''],
    'settings.php'     => ['Settings', ''],
];

$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
// Alt sayfalar üst menü öğesini aktif göstersin
$aliases = [
    'blog-ekle.php'             => 'blog.php',
    'blog-duzenle.php'          => 'blog.php',
    'publication-ekle.php'      => 'publications.php',
    'publication-duzenle.php'   => 'publications.php',
    'activity-form.php'         => 'activities.php',
];
$current = $aliases[$current] ?? $current;

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($adminTitle) ?> · Admin Panel</title>
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<?php if ($useMathJax): ?>
<script>
window.MathJax = {
    tex: { inlineMath: [['$','$'], ['\\(','\\)']], displayMath: [['$$','$$'], ['\\[','\\]']], processEscapes: true },
    options: { skipHtmlTags: ['script','noscript','style','textarea','pre','code'] }
};
</script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
<?php endif; ?>
</head>
<body class="admin">

<div class="admin-shell">

  <aside class="admin-sidebar">
    <a class="admin-brand" href="<?= url('index.php') ?>" target="_blank" rel="noopener">
      <span class="admin-brand__name">Önder Eyecioğlu</span>
      <span class="admin-brand__meta">View site &nearr;</span>
    </a>

    <nav class="admin-nav" aria-label="Admin menu">
      <?php foreach ($menu as $file => [$label, $badge]): ?>
        <a class="admin-nav__link<?= $current === $file ? ' is-active' : '' ?>" href="<?= url('admin/' . $file) ?>">
          <span><?= e($label) ?></span>
          <?php if ($badge !== ''): ?><span class="admin-nav__badge"><?= e($badge) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="admin-user">
      <p class="admin-user__name"><?= e($user['full_name'] ?? '') ?></p>
      <form method="post" action="<?= url('admin/logout.php') ?>">
        <?= App\Csrf::field() ?>
        <button class="admin-user__logout" type="submit">Sign out</button>
      </form>
    </div>
  </aside>

  <div class="admin-content">
    <header class="admin-topbar">
      <h1 class="admin-topbar__title"><?= e($adminTitle) ?></h1>
      <?php if (!empty($adminActions)): ?>
        <div class="admin-topbar__actions"><?= $adminActions ?></div>
      <?php endif; ?>
    </header>

    <div class="admin-main">
      <?= Flash::render() ?>
