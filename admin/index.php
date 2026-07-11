<?php
/**
 * Gösterge paneli — içerik özeti ve son mesajlar.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Model\Activity;
use App\Model\Experience;
use App\Model\Message;
use App\Model\Post;
use App\Model\Publication;

$publication = new Publication();
$post        = new Post();
$activity    = new Activity();
$message     = new Message();
$experience  = new Experience();

$cards = [
    ['Publications', $publication->count(), 'publications.php'],
    ['Blog posts',   $post->count(),        'blog.php'],
    ['Activities',   $activity->count(),    'activities.php'],
    ['Experience',   $experience->count(),  'experiences.php'],
];

$unread   = $message->unreadCount();
$messages = $message->latest(5);

$adminTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="stat-cards">
  <?php foreach ($cards as [$label, $value, $link]): ?>
    <a class="stat-card" href="<?= url('admin/' . $link) ?>">
      <span class="stat-card__value"><?= (int) $value ?></span>
      <span class="stat-card__label"><?= e($label) ?></span>
    </a>
  <?php endforeach; ?>

  <a class="stat-card<?= $unread > 0 ? ' stat-card--alert' : '' ?>" href="<?= url('admin/messages.php') ?>">
    <span class="stat-card__value"><?= $unread ?></span>
    <span class="stat-card__label">Unread messages</span>
  </a>
</div>

<section class="panel">
  <div class="panel__head">
    <h2 class="panel__title">Recent Messages</h2>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/messages.php') ?>">All</a>
  </div>

  <?php if ($messages === []): ?>
    <p class="empty">No messages yet.</p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>Sender</th><th>Subject</th><th>Date</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($messages as $row): ?>
          <tr class="<?= $row['is_read'] ? '' : 'is-unread' ?>">
            <td>
              <strong><?= e($row['name']) ?></strong><br>
              <span class="muted"><?= e($row['email']) ?></span>
            </td>
            <td><?= e($row['subject']) ?></td>
            <td class="muted"><?= e(date('d.m.Y H:i', strtotime((string) $row['created_at']))) ?></td>
            <td><a href="<?= url('admin/messages.php#msg-' . (int) $row['id']) ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>

<section class="panel">
  <h2 class="panel__title">Quick Actions</h2>
  <div class="quick-actions">
    <a class="btn btn--primary" href="<?= url('admin/blog-ekle.php') ?>">New blog post</a>
    <a class="btn btn--ghost" href="<?= url('admin/publication-ekle.php') ?>">Add publication from BibTeX</a>
    <a class="btn btn--ghost" href="<?= url('admin/activity-form.php') ?>">New activity</a>
    <a class="btn btn--ghost" href="<?= url('admin/about.php') ?>">About / images</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
