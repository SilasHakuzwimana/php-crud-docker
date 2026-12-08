<?php
declare(strict_types=1);

/**
 * Reads pagination state from the request (POST forms carry it as hidden fields).
 * Only whitelisted page sizes are accepted.
 * @return array{page:int, per_page:int}
 */
function read_pagination(array $src): array
{
    $perPage = filter_var($src['per_page'] ?? null, FILTER_VALIDATE_INT);
    if (!in_array($perPage, PER_PAGE_OPTIONS, true)) {
        $perPage = PER_PAGE_DEFAULT;
    }
    $page = filter_var($src['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return ['page' => $page === false ? 1 : $page, 'per_page' => $perPage];
}

/**
 * Clamps the page into range and computes display values.
 * @return array{page:int, per_page:int, total:int, total_pages:int, offset:int}
 */
function paginate(array $pager, int $total): array
{
    $totalPages = max(1, (int) ceil($total / $pager['per_page']));
    $page       = min($pager['page'], $totalPages);

    return [
        'page'        => $page,
        'per_page'    => $pager['per_page'],
        'total'       => $total,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $pager['per_page'],
    ];
}

/** Builds a list query string, keeping current pagination unless overridden. */
function list_query(array $pager, array $overrides = []): string
{
    $params = array_merge(['page' => $pager['page'], 'per_page' => $pager['per_page']], $overrides);
    if ($params['page'] === 1) {
        unset($params['page']);
    }
    if ($params['per_page'] === PER_PAGE_DEFAULT) {
        unset($params['per_page']);
    }
    return http_build_query($params);
}
