<?php
declare(strict_types=1);

const APP_ROOT  = __DIR__ . '/..';
const VIEW_PATH = APP_ROOT . '/views';

// Validation limits (keep in sync with the users table column sizes).
const NAME_MAX  = 100;
const EMAIL_MAX = 100;

// Pagination: only these page sizes are accepted from the request.
const PER_PAGE_OPTIONS = [5, 10, 15, 20, 25];
const PER_PAGE_DEFAULT = 5;
