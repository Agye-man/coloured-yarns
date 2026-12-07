<?php
/** Small view helpers shared by the admin dashboard and reports. */

/** "↑ +5.3% vs previous 30 days" line under a figure. */
function stat_change(array $c, string $compare, string $noneText): string
{
    if ($c['dir'] === 'none') {
        return '<span class="stat-change is-muted">' . e($noneText) . '</span>';
    }
    if ($c['dir'] === 'new') {
        return '<span class="stat-change"><span class="is-up"><i class="ri-arrow-up-line" aria-hidden="true"></i> New</span> ' . e($compare) . '</span>';
    }
    if ($c['dir'] === 'flat') {
        return '<span class="stat-change"><span class="is-flat"><i class="ri-subtract-line" aria-hidden="true"></i> 0%</span> ' . e($compare) . '</span>';
    }
    $up = $c['dir'] === 'up';
    return '<span class="stat-change"><span class="' . ($up ? 'is-up' : 'is-down') . '">'
        . '<i class="' . ($up ? 'ri-arrow-up-line' : 'ri-arrow-down-line') . '" aria-hidden="true"></i> '
        . ($up ? '+' : '&minus;') . e(rtrim(rtrim(number_format($c['pct'], 1), '0'), '.')) . '%</span> ' . e($compare) . '</span>';
}
