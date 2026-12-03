<?php

/**
 * app/controllers/admin/DashboardAdminController.php
 * Owner: All members (common)
 * Route: /admin/dashboard
 *
 * Renders the Srtdash admin dashboard: summary cards, 6-month trend, model stats,
 * top search keywords and most viewed products.
 * All queries live in DashboardService; this class only assembles and renders.
 * No auth check needed here — admin.php gate blocks non-admins globally.
 */
class DashboardAdminController
{
    public function index(): void
    {
        SEO::set('Admin Dashboard');

        View::render('admin/dashboard/index', [
            'dashboard' => [
                'summary' => DashboardService::summary(),
                'trend' => DashboardService::monthlyTrend(6),
                'modelStats' => DashboardService::modelStats(6),
                'searchKeywords' => DashboardService::searchKeywords(30, 10),
                'topViewed' => DashboardService::topViewedProducts(30, 10),
            ],
        ], 'admin');
    }
}
