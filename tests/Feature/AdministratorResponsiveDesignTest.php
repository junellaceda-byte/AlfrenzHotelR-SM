<?php

namespace Tests\Feature;

use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministratorResponsiveDesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
    }

    public function test_all_administrator_sections_render_successfully(): void
    {
        $sections = ['overview', 'salerep', 'activities', 'amenity', 'rooms', 'accman', 'settings'];

        foreach ($sections as $section) {
            $response = $this->get('/admindashboard?section='.$section);
            $response->assertStatus(200);
            $response->assertSee('css/Administrator/admin.css', false);
            $response->assertSee('admin-main-content', false);
            $response->assertSee('admin-topbar', false);
        }

        $overview = $this->get('/admindashboard?section=overview');
        $overview->assertStatus(200);
        $overview->assertSee('overview-kpi-card', false);
        $overview->assertSee('overview-kpi-title', false);
        $overview->assertSee('overview-kpi-value', false);
        $overview->assertSee('overview-kpi-icon', false);
        $overview->assertDontSee('fs-6 text-truncate', false);

        $rooms = $this->get('/admindashboard?section=rooms');
        $rooms->assertStatus(200);
        $rooms->assertSee('rooms-kpi-card', false);
        $rooms->assertSee('rooms-kpi-text', false);

        $salerep = $this->get('/admindashboard?section=salerep');
        $salerep->assertStatus(200);
        $salerep->assertSee('sales-filter-ym-row d-flex align-items-center gap-2 flex-nowrap', false);
    }

    public function test_account_management_mobile_table_columns_and_view_details_modal(): void
    {
        $staff = Staff::create([
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'juan@example.com',
            'contact_number' => '+639171234567',
            'username' => 'juandc',
            'password' => 'secret123',
            'is_online' => true,
        ]);

        $response = $this->get('/admindashboard?section=accman');
        $response->assertStatus(200);

        // Separate container for Employees table
        $response->assertSee('accman-page-container', false);
        $response->assertSee('id="employeesTableSection"', false);
        $response->assertSee('employees-section-card', false);
        $response->assertSee('id="adminCredentialsSection"', false);

        // Email and Last Active columns hidden on mobile (< md)
        $response->assertSee('staff-cell-email d-none d-md-table-cell', false);
        $response->assertSee('staff-cell-lastactive d-none d-md-table-cell', false);

        // Eye icon button present on the right side of each employee row
        $response->assertSee('btn-view-staff', false);
        $response->assertSee('data-bs-target="#viewStaffDetailsModal"', false);
        $response->assertSee('data-email="juan@example.com"', false);

        // View Details modal markup present
        $response->assertSee('id="viewStaffDetailsModal"', false);
        $response->assertSee('vs_employee_email', false);
        $response->assertSee('vs_employee_last_active', false);
    }

    public function test_administrator_stylesheets_include_responsive_rules_and_breakpoints(): void
    {
        $adminCss = file_get_contents(public_path('css/Administrator/admin.css'));
        $staffCss = file_get_contents(public_path('css/Administrator/staff.css'));
        $amenityCss = file_get_contents(public_path('css/Administrator/amenity.css'));
        $salerepCss = file_get_contents(public_path('css/Administrator/salerep.css'));

        // Safe-area, mobile/tablet/ultrawide rules
        $this->assertStringContainsString('env(safe-area-inset-bottom', $adminCss);
        $this->assertStringContainsString('env(safe-area-inset-top', $adminCss);
        $this->assertStringContainsString('env(safe-area-inset-left', $adminCss);
        $this->assertStringContainsString('env(safe-area-inset-right', $adminCss);
        $this->assertStringContainsString('padding-bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px)) !important;', $adminCss);
        $this->assertStringContainsString('@media (max-width: 359.98px)', $adminCss);
        $this->assertStringContainsString('@media (min-width: 1600px)', $adminCss);
        $this->assertStringContainsString('@media (max-height: 500px)', $adminCss);

        // Staff table mobile column hiding & full-width fit
        $this->assertStringContainsString('.col-staff-email', $staffCss);
        $this->assertStringContainsString('.col-staff-lastactive', $staffCss);
        $this->assertStringContainsString('.btn-view-staff', $staffCss);

        // Amenity mobile cube & column fit
        $this->assertStringContainsString('--amenity-cube-size: 48px;', $amenityCss);

        // Sales charts & filter buttons responsive wrappers
        $this->assertStringContainsString('.salerep-chart-wrap', $salerepCss);
        $this->assertStringContainsString('.salerep-gauge-wrap', $salerepCss);
        $this->assertStringContainsString('grid-template-columns: repeat(3, minmax(0, 1fr))', $salerepCss);

        // Centered column headers and body cells in Administrator tables
        $this->assertStringContainsString('.admin-main-content table thead th', $adminCss);
        $this->assertStringContainsString('.admin-main-content table tbody td', $adminCss);
        $this->assertStringContainsString('text-align: center !important;', $adminCss);
        $this->assertStringContainsString('vertical-align: middle !important;', $adminCss);
        $this->assertStringContainsString('.staff-table tbody td', $staffCss);
        $this->assertStringContainsString('.amenities-table tbody td', $amenityCss);
    }
}
