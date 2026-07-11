<?php
/**
 * Yönetici girişi.
 *
 * • Şifreler veritabanında password_hash() (bcrypt) ile saklanır.
 * • Başarılı girişte session_regenerate_id(true) çağrılır (oturum sabitleme koruması).
 * • 15 dakikalık pencerede 5 başarısız denemeden sonra giriş geçici olarak kilitlenir.
 * • Form CSRF jetonu taşır.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

use App\Auth;
use App\Csrf;
use App\Flash;
use App\Sanitizer;

// Zaten oturum açıksa panele gönder
if (Auth::check()) {
    redirect('admin/index.php');
}

$error    = null;
$username = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::verify();

    $username = Sanitizer::text($_POST['username'] ?? '', 60);
    $password = (string) ($_POST['password'] ?? '');

    if (Auth::isLockedOut()) {
        $minutes = (int) ceil(Auth::secondsRemaining() / 60);
        $error   = "Too many failed attempts. Please try again in {$minutes} minute(s).";
    } elseif ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } elseif (Auth::attempt($username, $password)) {
        Flash::success('Welcome, ' . (Auth::user()['full_name'] ?? '') . '.');
        header('Location: ' . Auth::intended());
        exit;
    } else {
        // A single message that does not leak whether the username exists
        $error = 'Incorrect username or password.';
    }
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign In · Admin Panel</title>
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="login-page">

<main class="login-card">
  <header class="login-card__head">
    <p class="login-card__eyebrow">Admin Panel</p>
    <h1 class="login-card__title">Önder Eyecioğlu</h1>
  </header>

  <?= Flash::render() ?>

  <?php if ($error !== null): ?>
    <div class="alert alert--error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form class="form" method="post" action="<?= url('admin/login.php') ?>" autocomplete="on">
    <?= Csrf::field() ?>

    <div class="form__field">
      <label for="username">Username or email</label>
      <input type="text" id="username" name="username" required autofocus
             autocomplete="username" value="<?= e($username) ?>">
    </div>

    <div class="form__field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <button class="btn btn--primary btn--block" type="submit">Sign in</button>
  </form>

  <p class="login-card__foot">
    <a href="<?= url('index.php') ?>">&larr; Back to site</a>
  </p>
</main>

</body>
</html>
