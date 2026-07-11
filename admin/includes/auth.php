<?php
/**
 * Korumalı her admin sayfasının ilk satırında dahil edilir.
 * Oturum yoksa login.php'ye yönlendirir; POST isteklerinde CSRF jetonunu doğrular.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

use App\Auth;
use App\Csrf;

Auth::requireLogin();
Csrf::verify();
