<?php
/**
 * İletişim formundan gelen mesajlar.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\Model\Message;

$model = new Message();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);

    if (($_POST['action'] ?? '') === 'delete') {
        $model->delete($id);
        Flash::success('Message deleted.');
    } elseif (($_POST['action'] ?? '') === 'read') {
        $model->markRead($id);
    }
    redirect('admin/messages.php');
}

$messages = $model->latest(100);

$adminTitle = 'Messages';
require __DIR__ . '/includes/header.php';
?>

<?php if ($messages === []): ?>
  <p class="empty">No messages yet.</p>
<?php endif; ?>

<?php foreach ($messages as $message): ?>
  <article class="panel message<?= $message['is_read'] ? '' : ' message--unread' ?>" id="msg-<?= (int) $message['id'] ?>">
    <header class="message__head">
      <div>
        <h2 class="message__subject"><?= e($message['subject']) ?></h2>
        <p class="message__from">
          <strong><?= e($message['name']) ?></strong>
          &lt;<a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>&gt;
        </p>
      </div>

      <div class="message__meta">
        <time datetime="<?= e((string) $message['created_at']) ?>">
          <?= e(date('d.m.Y H:i', strtotime((string) $message['created_at']))) ?>
        </time>
        <?php if (!$message['is_read']): ?>
          <span class="pill pill--live">New</span>
        <?php endif; ?>
      </div>
    </header>

    <div class="message__body">
      <?= nl2br(e($message['message'])) ?>
    </div>

    <footer class="message__foot">
      <a class="btn btn--ghost btn--sm"
         href="mailto:<?= e($message['email']) ?>?subject=<?= rawurlencode('Re: ' . $message['subject']) ?>">Reply</a>

      <?php if (!$message['is_read']): ?>
        <form method="post" action="<?= url('admin/messages.php') ?>">
          <?= App\Csrf::field() ?>
          <input type="hidden" name="action" value="read">
          <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
          <button class="btn btn--ghost btn--sm" type="submit">Mark as read</button>
        </form>
      <?php endif; ?>

      <form method="post" action="<?= url('admin/messages.php') ?>" data-confirm="Permanently delete this message?">
        <?= App\Csrf::field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
        <button class="btn btn--danger btn--sm" type="submit">Delete</button>
      </form>

      <span class="muted mono message__ip"><?= e($message['ip_address']) ?></span>
    </footer>
  </article>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
