<?php
function reportBadge(string $status): string
{
    $colors = ['Pending' => 'warn', 'In review' => 'info', 'Assigned' => 'info', 'Resolved' => 'ok'];
    return '<span class="badge ' . ($colors[$status] ?? '') . '">' . e(WasteReport::STATUSES[$status] ?? $status) . '</span>';
}

function categoryBadge(array $c): string
{
    return '<span class="cat" style="--c: ' . e($c['cat_color'] ?? $c['couleur']) . '">'
        . icon($c['cat_icon'] ?? $c['icone'], 15) . ' ' . e($c['cat'] ?? $c['nom']) . '</span>';
}
