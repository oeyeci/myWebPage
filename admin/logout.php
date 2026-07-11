<?php
/**
 * Çıkış. Yalnızca CSRF jetonu taşıyan POST isteğiyle çalışır;
 * böylece <img src="logout.php"> gibi isteklerle oturum kapatılamaz.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

use App\Auth;
use App\Csrf;
use App\Flash;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('admin/index.php');
}

Csrf::verify();
Auth::logout();

Flash::info('You have been signed out securely.');
redirect('admin/login.php');
