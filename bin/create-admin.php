<?php
/**
 * İlk yönetici hesabını oluşturur (veya varsa günceller).
 * Creates the first admin account (or updates it if one already exists).
 *
 * Kullanım / Usage (CLI):
 *   php bin/create-admin.php <username> <email> "<full name>" <password>
 *
 * Örnek / Example:
 *   php bin/create-admin.php oeyecioglu you@example.com "Onder Eyecioglu" "Str0ng-Pass!"
 *
 * Kimlik bilgileri koda/depoya yazılmaz; bu betikle sunucuda oluşturulur.
 * Credentials are never stored in the repo; you create them on the server with this.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require __DIR__ . '/../config/config.php';

use App\Database;

$args = array_slice($argv, 1);
if (count($args) < 4) {
    fwrite(STDERR, "Usage: php bin/create-admin.php <username> <email> \"<full name>\" <password>\n");
    exit(1);
}

[$username, $email, $fullName, $password] = $args;

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: '$email' is not a valid e-mail address.\n");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Error: password must be at least 8 characters.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$db   = Database::pdo();

$stmt = $db->prepare('SELECT id FROM admins WHERE username = :u OR email = :e LIMIT 1');
$stmt->execute(['u' => $username, 'e' => $email]);
$existing = $stmt->fetch();

if ($existing) {
    $db->prepare(
        'UPDATE admins SET username = :u, email = :e, full_name = :f, password_hash = :p WHERE id = :id'
    )->execute(['u' => $username, 'e' => $email, 'f' => $fullName, 'p' => $hash, 'id' => $existing['id']]);
    echo "Updated existing admin (id {$existing['id']}).\n";
} else {
    $db->prepare(
        'INSERT INTO admins (username, email, full_name, password_hash) VALUES (:u, :e, :f, :p)'
    )->execute(['u' => $username, 'e' => $email, 'f' => $fullName, 'p' => $hash]);
    echo "Created admin '$username'. You can now sign in at /admin/login.php\n";
}
