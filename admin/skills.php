<?php
/**
 * Yetenekler — kategori ve yetenek CRUD'u.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\Model\Skill;
use App\Sanitizer;

$model = new Skill();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    switch ($_POST['action'] ?? '') {
        case 'add_category':
            $name = Sanitizer::text($_POST['name'] ?? '', 120);
            if ($name === '') {
                Flash::error('Category name is required.');
                break;
            }
            $model->createCategory($name, Sanitizer::text($_POST['icon'] ?? '', 60), (string) ($_POST['display_as'] ?? 'bar'));
            Flash::success('Category added.');
            break;

        case 'delete_category':
            $model->deleteCategory((int) ($_POST['id'] ?? 0));
            Flash::success('Category and its skills deleted.');
            break;

        case 'add_skill':
            $name = Sanitizer::text($_POST['name'] ?? '', 120);
            if ($name === '') {
                Flash::error('Skill name is required.');
                break;
            }
            $model->create([
                'category_id' => (int) ($_POST['category_id'] ?? 0),
                'name'        => $name,
                'level'       => (int) ($_POST['level'] ?? 0),
            ]);
            Flash::success('Skill added.');
            break;

        case 'update_skill':
            $model->update((int) ($_POST['id'] ?? 0), [
                'name'  => Sanitizer::text($_POST['name'] ?? '', 120),
                'level' => (int) ($_POST['level'] ?? 0),
            ]);
            Flash::success('Skill updated.');
            break;

        case 'delete_skill':
            $model->delete((int) ($_POST['id'] ?? 0));
            Flash::success('Skill deleted.');
            break;
    }
    redirect('admin/skills.php');
}

$groups = $model->grouped();

$adminTitle = 'Skills';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($groups as $group): ?>
  <section class="panel">
    <div class="panel__head">
      <h2 class="panel__title">
        <?= e($group['name']) ?>
        <span class="muted mono">(<?= e($group['display']) ?>)</span>
      </h2>

      <form method="post" action="<?= url('admin/skills.php') ?>"
            data-confirm="Delete the “<?= e($group['name']) ?>” category and all its skills?">
        <?= App\Csrf::field() ?>
        <input type="hidden" name="action" value="delete_category">
        <input type="hidden" name="id" value="<?= (int) $group['id'] ?>">
        <button class="btn btn--danger btn--sm" type="submit">Delete category</button>
      </form>
    </div>

    <table class="table">
      <tbody>
        <?php foreach ($group['skills'] as $skill): ?>
          <tr>
            <td colspan="3">
              <form class="inline-form" method="post" action="<?= url('admin/skills.php') ?>">
                <?= App\Csrf::field() ?>
                <input type="hidden" name="action" value="update_skill">
                <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">

                <input type="text" name="name" value="<?= e($skill['name']) ?>" maxlength="120" required>

                <input type="number" name="level" value="<?= (int) $skill['level'] ?>" min="0" max="100"
                       aria-label="Level (0-100)">

                <button class="btn btn--ghost btn--sm" type="submit">Save</button>
              </form>
            </td>
            <td class="table__actions">
              <form method="post" action="<?= url('admin/skills.php') ?>" data-confirm="Delete this skill?">
                <?= App\Csrf::field() ?>
                <input type="hidden" name="action" value="delete_skill">
                <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                <button class="btn btn--danger btn--sm" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>

        <tr>
          <td colspan="4">
            <form class="inline-form" method="post" action="<?= url('admin/skills.php') ?>">
              <?= App\Csrf::field() ?>
              <input type="hidden" name="action" value="add_skill">
              <input type="hidden" name="category_id" value="<?= (int) $group['id'] ?>">

              <input type="text" name="name" placeholder="New skill" maxlength="120" required>
              <input type="number" name="level" value="80" min="0" max="100" aria-label="Level (0-100)">

              <button class="btn btn--primary btn--sm" type="submit">Add</button>
            </form>
            <?php if ($group['display'] === 'tag'): ?>
              <p class="form__hint">This category is shown as a tag cloud; the level value is ignored.</p>
            <?php endif; ?>
          </td>
        </tr>
      </tbody>
    </table>
  </section>
<?php endforeach; ?>

<section class="panel">
  <h2 class="panel__title">New Category</h2>

  <form class="form" method="post" action="<?= url('admin/skills.php') ?>">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="action" value="add_category">

    <div class="form__row">
      <div class="form__field">
        <label for="cat-name">Category name <span class="req">*</span></label>
        <input type="text" id="cat-name" name="name" required maxlength="120">
      </div>

      <div class="form__field">
        <label for="cat-display">Display style</label>
        <select id="cat-display" name="display_as">
          <option value="bar">Level bar</option>
          <option value="tag">Tag cloud</option>
        </select>
      </div>
    </div>

    <button class="btn btn--primary" type="submit">Add category</button>
  </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
