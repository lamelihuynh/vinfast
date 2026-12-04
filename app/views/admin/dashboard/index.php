<?php

/**
 * app/views/admin/dashboard/index.php
 * Owner  : All members (common)
 * Title  : Dashboard
 *
 * Purpose: Srtdash dashboard overview: summary cards, 6-month trend, model stats,
 * top search keywords and most viewed products.
 */

$dashboard = is_array($dashboard ?? null) ? $dashboard : [];
$summary = is_array($dashboard['summary'] ?? null) ? $dashboard['summary'] : [];
$trend = is_array($dashboard['trend'] ?? null) ? $dashboard['trend'] : [];
$modelStats = is_array($dashboard['modelStats'] ?? null) ? $dashboard['modelStats'] : [];
$searchKeywords = is_array($dashboard['searchKeywords'] ?? null) ? $dashboard['searchKeywords'] : [];
$topViewed = is_array($dashboard['topViewed'] ?? null) ? $dashboard['topViewed'] : [];

$trendMaxOrders = 1;
foreach ($trend as $month) {
    $trendMaxOrders = max($trendMaxOrders, (int)($month['orders'] ?? 0));
}
?>

<div>
    <?php include ROOT . '/app/views/admin/dashboard/partials/header.php'; ?>

    <div class="row">
        <div class="col-12">
            <?php include ROOT . '/app/views/admin/dashboard/partials/stat-cards.php'; ?>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-xl-6 col-12 mb-4 mb-xl-0">
            <?php include ROOT . '/app/views/admin/dashboard/partials/trend-chart.php'; ?>
        </div>
        <div class="col-xl-6 col-12">
            <?php include ROOT . '/app/views/admin/dashboard/partials/model-stats.php'; ?>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6 col-12 mb-4 mb-md-0">
            <?php include ROOT . '/app/views/admin/dashboard/partials/search-keywords.php'; ?>
        </div>
        <div class="col-md-6 col-12">
            <?php include ROOT . '/app/views/admin/dashboard/partials/top-viewed.php'; ?>
        </div>
    </div>
</div>
