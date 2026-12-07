<?php

namespace Tests\Unit;

use Tests\TestCase;

class CustomerCreditsAndRolesFormattingTest extends TestCase
{
    public function test_customer_controller_formats_credits_and_loads_user_roles(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/Api/CustomerController.php'));

        $this->assertStringContainsString('private function formatCredits(mixed $value): float', $controller);
        $this->assertStringContainsString("round((float) (\$value ?? 0), 2)", $controller);
        $this->assertStringContainsString("'credits' => \$this->formatCredits(\$customer->total_credit)", $controller);
        $this->assertStringContainsString("Schema::hasTable('user_roles')", $controller);
        $this->assertStringContainsString("'user_types' => \$roleTypes", $controller);
        $this->assertStringContainsString("->map(fn (\$type) => \$this->formatUserRole(\$type))", $controller);
        $this->assertStringContainsString("->implode(', ')", $controller);
    }

    public function test_customers_page_renders_credits_with_two_decimals(): void
    {
        $view = file_get_contents(resource_path('views/customers.blade.php'));

        $this->assertStringContainsString('formatCredits(customer.credits)', $view);
        $this->assertStringContainsString('amount.toFixed(2)', $view);
    }

    public function test_pharmacy_investigation_staff_includes_all_user_types(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/Api/PharmacyInvestigationController.php'));

        $this->assertStringContainsString("Schema::hasTable('user_roles')", $controller);
        $this->assertStringContainsString("'user_types' => \$roleTypes", $controller);
        $this->assertStringContainsString("->implode(', ')", $controller);
    }
}
