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
    return $image ?: 'assets/images/fallback.svg';
}

function rm_currency($amount): string
{
    return 'RM ' . number_format((float) $amount, 2, '.', ',');
}
