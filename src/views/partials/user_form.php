<?php
/**
 * @var array    $pager
 * @var array    $errors
 * @var array    $old
 * @var int|null $editId
 * @var bool     $isEdit
 */
$cancelQuery = list_query($pager);
?>
<section class="card" aria-labelledby="form-title">
    <h2 id="form-title"><?= $isEdit ? 'Edit user' : 'Add a user' ?></h2>
    <form method="post" action="index.php" id="user-form" novalidate>
        <?php render('partials/hidden_fields', ['pager' => $pager]); ?>
        <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $editId ?>">
        <?php endif; ?>

        <div class="grid">
            <div>
                <label for="name">Name</label>
                <input type="text" id="name" name="name" required maxlength="<?= NAME_MAX ?>"
                       autocomplete="name" value="<?= e($old['name']) ?>"
                       <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>>
                <?php if (isset($errors['name'])): ?>
                    <div class="field-error" id="name-error"><?= e($errors['name']) ?></div>
                <?php endif; ?>
            </div>
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required maxlength="<?= EMAIL_MAX ?>"
                       autocomplete="email" spellcheck="false" value="<?= e($old['email']) ?>"
                       aria-describedby="email-error"
                       <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                <div class="field-error" id="email-error" aria-live="polite"
                     <?= isset($errors['email']) ? '' : 'hidden' ?>><?= e($errors['email'] ?? '') ?></div>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Save changes' : 'Add user' ?></button>
            <?php if ($isEdit): ?>
                <a href="index.php<?= $cancelQuery !== '' ? '?' . e($cancelQuery) : '' ?>"
                   class="btn btn-ghost">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>
