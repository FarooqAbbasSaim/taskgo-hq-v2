<?php

namespace Tests\Feature;

use Tests\TestCase;

class CreditUsageLogsUiTest extends TestCase
{
    public function test_credit_usage_logs_are_feature_flagged_and_wired(): void
    {
        $features = file_get_contents(config_path('features.php'));
        $routes = file_get_contents(base_path('routes/web.php'));
        $sidenav = file_get_contents(resource_path('views/layouts/shared/sidenav.blade.php'));
        $controller = file_get_contents(app_path('Http/Controllers/Admin/CreditUsageLogsController.php'));
        $view = file_get_contents(resource_path('views/admin/credit-usage-logs.blade.php'));
        $envExample = file_get_contents(base_path('.env.example'));
        $logger = file_get_contents(app_path('Support/CreditUsageLogger.php'));

        $this->assertStringContainsString("'credit_usage_log' => env('HQ_CREDIT_USAGE_LOG_ENABLED', false)", $features);
        $this->assertStringContainsString('HQ_CREDIT_USAGE_LOG_ENABLED', $envExample);
        $this->assertStringContainsString("config('features.credit_usage_log')", $sidenav);
        $this->assertStringContainsString('admin.credit-usage-logs', $sidenav);
        $this->assertStringContainsString("Route::get('/credit-usage-logs'", $routes);
        $this->assertStringContainsString('admin.credit-usage-logs', $routes);
        $this->assertStringContainsString("abort_unless((bool) config('features.credit_usage_log', false), 404)", $controller);
        $this->assertStringContainsString('Credit Usage', $view);
        $this->assertStringContainsString('billing_user_id', $view);
        $this->assertStringContainsString('credit_usage_logs', $logger);
    }
}
