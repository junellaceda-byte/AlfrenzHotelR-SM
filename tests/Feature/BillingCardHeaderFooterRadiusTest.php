<?php

namespace Tests\Feature;

use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingCardHeaderFooterRadiusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $staff = Staff::create([
            'first_name' => 'Receptionist',
            'last_name' => 'User',
            'username' => 'receptionist_billing_test',
            'password' => 'secret123',
            'contact_number' => '09123456789',
            'is_online' => true,
        ]);

        session([
            'staff_id' => $staff->id,
            'role' => 'receptionist',
            'receptionist_last_activity' => now()->timestamp,
        ]);
    }

    public function test_billing_headers_and_footers_match_container_border_radius(): void
    {
        $response = $this->get(route('content.billing'));

        $response->assertStatus(200);

        // Assert card headers in Pending and Confirmed payments have rounded-top and inherit radius styles
        $response->assertSee('card-header border-0 d-flex justify-content-between align-items-center p-3 px-4 rounded-top', false);
        $response->assertSee('border-top-left-radius: inherit; border-top-right-radius: inherit;', false);

        // Assert card footers in Pending and Confirmed payments have rounded-bottom and inherit radius styles
        $response->assertSee('card-footer border-0 d-flex justify-content-between align-items-center p-3 px-4 mt-auto flex-wrap gap-2 rounded-bottom', false);
        $response->assertSee('border-bottom-left-radius: inherit; border-bottom-right-radius: inherit;', false);
    }

    public function test_billing_css_contains_radius_matching_rules(): void
    {
        $cssContent = file_get_contents(public_path('css/billing.css'));

        $this->assertStringContainsString('.billing-card-container > .card-header', $cssContent);
        $this->assertStringContainsString('border-top-left-radius: inherit !important;', $cssContent);
        $this->assertStringContainsString('border-top-right-radius: inherit !important;', $cssContent);

        $this->assertStringContainsString('.billing-card-container > .card-footer', $cssContent);
        $this->assertStringContainsString('border-bottom-left-radius: inherit !important;', $cssContent);
        $this->assertStringContainsString('border-bottom-right-radius: inherit !important;', $cssContent);
    }
}
