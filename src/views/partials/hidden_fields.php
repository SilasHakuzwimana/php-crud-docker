<?php
/**
 * CSRF token + pagination state, included in every POST form so the
 * request is verified and the user returns to the same page.
 * @var array $pager
 */
?>
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="page" value="<?= (int) $pager['page'] ?>">
<input type="hidden" name="per_page" value="<?= (int) $pager['per_page'] ?>">
