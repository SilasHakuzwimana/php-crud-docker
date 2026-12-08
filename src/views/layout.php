<?php
/**
 * @var array      $pager
 * @var array      $users
 * @var array      $errors
 * @var array      $old
 * @var int|null   $editId
 * @var bool       $isEdit
 * @var array|null $flash
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users · PHP CRUD</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <script src="<?= asset('js/app.js') ?>" defer></script>
</head>
<body>
<main>
    <h1>User Management</h1>

    <?php render('partials/flash', ['flash' => $flash]); ?>
    <?php render('partials/user_form', compact('pager', 'errors', 'old', 'editId', 'isEdit')); ?>
    <?php render('partials/user_table', compact('pager', 'users')); ?>
</main>

<?php render('partials/confirm_dialog'); ?>
</body>
</html>
