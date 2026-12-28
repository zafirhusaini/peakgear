<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

function equipment_image(array $item): string
{
    $image = $item['image'] ?? '';
    $code = strtolower($item['item_code'] ?? '');
    if (preg_match('/^pg-[a-z]+-[0-9]{3}$/D', $code)) {
        $base = 'assets/images/' . $code;
        if (in_array($image, ['', 'assets/images/fallback.svg', $base . '.svg'], true)
            && is_file(FCPATH . $base . '.webp')) {
            return $base . '.webp';
        }
    }
    if (!preg_match('~^(?:assets/images|uploads/equipment)/[\w.-]+\.(?:jpe?g|webp|png)$~iD', $image)
        || !is_file(FCPATH.$image)) {
        return 'assets/images/fallback.svg';
    }
    return $image;
}

function rm_currency($amount): string
{
    return 'RM ' . number_format((float) $amount, 2, '.', ',');
}

function queryValue(string $key, string $default = ''): string
{
    $value = service('request')->getGet($key);
    return is_string($value) ? trim($value) : $default;
}

function validDay(mixed $date): bool
{
    return is_string($date) && preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $date)
        && checkdate((int) substr($date, 5, 2), (int) substr($date, 8), (int) substr($date, 0, 4));
}

function resultPage($query, int $size = 25): array
{
    $count = $query->countAllResults(false);
    $pages = max(1, (int) ceil($count / $size));
    $page = min($pages, max(1, (int) queryValue('page')));
    $rows = $query->limit($size, ($page - 1) * $size)->get()->getResultArray();
    return compact('count', 'pages', 'page', 'rows');
}

/** Apply only explicitly permitted database columns, before pagination. */
function tableOrder($query, array $allowed, string $default, string $direction = 'ASC')
{
    $key = queryValue('order');
    if (isset($allowed[$key])) {
        return $query->orderBy($allowed[$key], queryValue('dir') === 'desc' ? 'DESC' : 'ASC');
    }
    return $query->orderBy($default, $direction);
}

function sortableHeading(string $label, string $key, string $default = '', string $defaultDir = 'asc'): string
{
    $active = queryValue('order', $default) === $key;
    $dir = queryValue('order') === '' ? $defaultDir : (queryValue('dir') === 'desc' ? 'desc' : 'asc');
    $params = service('request')->getGet();
    unset($params['page'], $params['order'], $params['dir']);
    $url = '?'.http_build_query(['order'=>$key,'dir'=>$active && $dir==='asc'?'desc':'asc']+$params);
    $aria = $active ? ($dir==='asc'?'ascending':'descending') : 'none';
    return '<th scope="col" aria-sort="'.$aria.'"><a class="pg-sort-heading" style="display:inline-flex;align-items:center;gap:6px;color:inherit;text-decoration:none" href="'.esc($url,'attr').'">'.esc($label).' <span aria-hidden="true" style="opacity:'.($active?'1':'.55').'">'.($active?($dir==='asc'?'↑':'↓'):'↕').'</span></a></th>';
}
