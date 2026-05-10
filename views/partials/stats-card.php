<?php
/**
 * Partial: Stats Card
 * Uso: include 'views/partials/stats-card.php' con variables:
 * - $icon: Emoji o icono
 * - $value: Valor numérico
 * - $label: Etiqueta descriptiva
 * - $type: 'success', 'warning', 'danger', 'info' (default: info)
 * - $link: URL opcional para hacer clic
 */

$type = $type ?? 'info';
$colors = [
    'success' => ['bg' => '#d4edda', 'color' => '#155724', 'border' => '#28a745'],
    'warning' => ['bg' => '#fff3cd', 'color' => '#856404', 'border' => '#ffc107'],
    'danger' => ['bg' => '#f8d7da', 'color' => '#721c24', 'border' => '#dc3545'],
    'info' => ['bg' => '#d1ecf1', 'color' => '#0c5460', 'border' => '#17a2b8']
];

$style = $colors[$type] ?? $colors['info'];
$cardContent = <<<HTML
<div class="stat-card" style="border-left: 4px solid {$style['border']};">
    <div class="stat-icon" style="background: {$style['bg']}; color: {$style['color']};">
        {$icon}
    </div>
    <div class="stat-info">
        <h3>{$value}</h3>
        <p>{$label}</p>
    </div>
</div>
HTML;

if (!empty($link)) {
    echo '<a href="' . htmlspecialchars($link) . '" style="text-decoration: none;">' . $cardContent . '</a>';
} else {
    echo $cardContent;
}
?>
