<?php
/**
 * Partial: Badge
 * Uso: include 'views/partials/badge.php' con variables:
 * - $text: Texto del badge
 * - $type: 'success', 'warning', 'danger', 'info', 'secondary', 'orange' (default: secondary)
 */

$type = $type ?? 'secondary';
$classes = [
    'success' => 'badge-success',
    'warning' => 'badge-warning',
    'danger' => 'badge-danger',
    'info' => 'badge-info',
    'secondary' => 'badge-secondary',
    'orange' => 'badge-orange'
];

$class = $classes[$type] ?? 'badge-secondary';
?>
<span class="badge <?php echo $class; ?>">
    <?php echo htmlspecialchars($text); ?>
</span>
