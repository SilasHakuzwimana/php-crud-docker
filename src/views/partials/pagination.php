<?php
/**
 * @var array $pager
 * @var int   $shown  number of rows on the current page
 */
$first   = $pager['total'] ? $pager['offset'] + 1 : 0;
$last    = $pager['offset'] + $shown;
$hasPrev = $pager['page'] > 1;
$hasNext = $pager['page'] < $pager['total_pages'];
?>
<div class="pagination">
    <p class="summary">Showing <?= $first ?>–<?= $last ?> of <?= $pager['total'] ?></p>
    <nav aria-label="Pagination">
        <?php if ($hasPrev): ?>
            <a class="btn btn-ghost btn-sm" rel="prev"
               href="?<?= e(list_query($pager, ['page' => $pager['page'] - 1])) ?>">&larr; Previous</a>
        <?php else: ?>
            <span class="btn btn-ghost btn-sm" aria-disabled="true">&larr; Previous</span>
        <?php endif; ?>

        <span class="page-of" aria-current="page">Page <?= $pager['page'] ?> of <?= $pager['total_pages'] ?></span>

        <?php if ($hasNext): ?>
            <a class="btn btn-ghost btn-sm" rel="next"
               href="?<?= e(list_query($pager, ['page' => $pager['page'] + 1])) ?>">Next &rarr;</a>
        <?php else: ?>
            <span class="btn btn-ghost btn-sm" aria-disabled="true">Next &rarr;</span>
        <?php endif; ?>
    </nav>
</div>
