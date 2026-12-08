<?php
/**
 * @var array $pager
 * @var array $users
 */
?>
<section class="card" aria-labelledby="list-title">
    <div class="list-head">
        <h2 id="list-title">Users <span class="count">(<?= $pager['total'] ?>)</span></h2>
        <form method="get" action="index.php" class="per-page" id="per-page-form">
            <label for="per_page">Show</label>
            <select id="per_page" name="per_page">
                <?php foreach (PER_PAGE_OPTIONS as $n): ?>
                    <option value="<?= $n ?>" <?= $n === $pager['per_page'] ? 'selected' : '' ?>><?= $n ?></option>
                <?php endforeach; ?>
            </select>
            <label for="per_page">per page</label>
            <button type="submit" class="btn btn-ghost btn-sm per-page-go">Go</button>
        </form>
    </div>

    <?php if (!$users): ?>
        <p class="empty">No users yet. Add one above.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col"><span hidden>Actions</span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td class="row-actions">
                        <a class="btn btn-ghost btn-sm"
                           href="?<?= e(list_query($pager, ['edit' => (int) $u['id']])) ?>">Edit</a>
                        <form method="post" action="index.php" class="delete-form"
                              data-name="<?= e($u['name']) ?>" data-email="<?= e($u['email']) ?>">
                            <?php render('partials/hidden_fields', ['pager' => $pager]); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"
                                    aria-label="Delete <?= e($u['name']) ?>">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php render('partials/pagination', ['pager' => $pager, 'shown' => count($users)]); ?>
    <?php endif; ?>
</section>
