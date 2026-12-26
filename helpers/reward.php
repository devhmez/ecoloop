<?php
function rewardArt(array $r, string $size = 'md'): string
{
    $px = $size === 'xs' ? 20 : ($size === 'sm' ? 28 : 40);
    return '<div class="r-art hue-' . e($r['teinte']) . ' ' . e($size) . '">' . icon($r['icone'], $px) . '</div>';
}

function exchangeBadge(string $statut): string
{
    [$label, $color] = Echange::STATUTS[$statut] ?? [$statut, ''];
    return '<span class="badge ' . $color . '">' . e($label) . '</span>';
}
