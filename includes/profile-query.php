<?php
/**
 * Shared Allowlisted Profile Search, Filter, and Sort Query Builder
 */

declare(strict_types=1);

/**
 * Parses and validates search, filter, and sort parameters from request input.
 */
function parseProfileFilters(array $input): array
{
    $sortAllowlist = [
        'newest'          => 'p.created_at DESC, p.id DESC',
        'oldest'          => 'p.created_at ASC, p.id ASC',
        'name_asc'        => 'p.first_name ASC, p.last_name ASC',
        'name_desc'       => 'p.first_name DESC, p.last_name DESC',
        'modified_newest' => 'p.updated_at DESC, p.id DESC',
        'modified_oldest' => 'p.updated_at ASC, p.id ASC',
    ];

    $sortKey = (string)($input['sort'] ?? 'newest');
    if (!isset($sortAllowlist[$sortKey])) {
        $sortKey = 'newest';
    }

    $status = (string)($input['status'] ?? '');
    if (!in_array($status, getProfileStatuses(), true)) {
        $status = '';
    }

    $regDate = trim((string)($input['reg_date'] ?? ''));
    if ($regDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $regDate)) {
        $regDate = '';
    }

    $dateFrom = trim((string)($input['date_from'] ?? ''));
    if ($dateFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $dateFrom = '';
    }

    $dateTo = trim((string)($input['date_to'] ?? ''));
    if ($dateTo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $dateTo = '';
    }

    return [
        'q'         => trim((string)($input['q'] ?? '')),
        'sort'      => $sortKey,
        'order_sql' => $sortAllowlist[$sortKey],
        'status'    => $status,
        'industry'  => trim((string)($input['industry'] ?? '')),
        'category'  => trim((string)($input['category'] ?? '')),
        'reg_date'  => $regDate,
        'date_from' => $dateFrom,
        'date_to'   => $dateTo,
    ];
}

/**
 * Builds the WHERE clause and bound parameters from parsed filters.
 * Returns ['where_sql' => string, 'params' => array].
 */
function buildProfileWhereClause(array $filters): array
{
    $conditions = ['p.deleted_at IS NULL'];
    $params = [];

    if ($filters['q'] !== '') {
        $like = '%' . $filters['q'] . '%';
        $conditions[] = "(
            p.profile_code LIKE :q_code
            OR p.first_name LIKE :q_fname
            OR p.last_name LIKE :q_lname
            OR CONCAT_WS(' ', p.first_name, p.middle_name, p.last_name) LIKE :q_full1
            OR CONCAT(p.first_name, ' ', p.last_name) LIKE :q_full2
            OR p.email LIKE :q_email
            OR p.mobile LIKE :q_mobile
            OR p.company_name LIKE :q_company
        )";
        $params[':q_code']    = $like;
        $params[':q_fname']   = $like;
        $params[':q_lname']   = $like;
        $params[':q_full1']   = $like;
        $params[':q_full2']   = $like;
        $params[':q_email']   = $like;
        $params[':q_mobile']  = $like;
        $params[':q_company'] = $like;
    }

    if ($filters['status'] !== '') {
        $conditions[] = 'p.status = :status';
        $params[':status'] = $filters['status'];
    }

    if ($filters['industry'] !== '') {
        $conditions[] = 'p.industry = :industry';
        $params[':industry'] = $filters['industry'];
    }

    if ($filters['category'] !== '') {
        $conditions[] = 'p.profile_category = :category';
        $params[':category'] = $filters['category'];
    }

    if ($filters['reg_date'] !== '') {
        $conditions[] = 'DATE(p.created_at) = :reg_date';
        $params[':reg_date'] = $filters['reg_date'];
    }

    if ($filters['date_from'] !== '') {
        $conditions[] = 'p.created_at >= :date_from';
        $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
    }

    if ($filters['date_to'] !== '') {
        $conditions[] = 'p.created_at <= :date_to';
        $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
    }

    return [
        'where_sql' => implode(' AND ', $conditions),
        'params'    => $params,
    ];
}

/**
 * Builds a query string preserving active filters for pagination links.
 */
function buildFilterQueryString(array $filters, array $overrides = []): string
{
    $query = [
        'q'         => $filters['q'],
        'sort'      => $filters['sort'],
        'status'    => $filters['status'],
        'industry'  => $filters['industry'],
        'category'  => $filters['category'],
        'reg_date'  => $filters['reg_date'],
        'date_from' => $filters['date_from'],
        'date_to'   => $filters['date_to'],
    ];

    foreach ($overrides as $k => $v) {
        $query[$k] = $v;
    }

    $filtered = array_filter($query, static fn($v): bool => $v !== '' && $v !== null);
    return http_build_query($filtered);
}
