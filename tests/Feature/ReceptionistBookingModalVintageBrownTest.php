<?php

namespace Tests\Feature;

use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceptionistBookingModalVintageBrownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $staff = Staff::create([
            'first_name' => 'Receptionist',
            'last_name' => 'User',
            'username' => 'receptionist_test',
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

    public function test_booking_modal_has_grid_layout_for_available_rooms(): void
    {
        $response = $this->get(route('booking.index'));

        $response->assertStatus(200);
        $response->assertSee('id="bn_room_buttons"', false);
        $response->assertSee('class="bn-room-grid"', false);
        $response->assertSee('grid-template-columns', false);
    }

    public function test_booking_modal_selected_options_have_vintage_brown_highlight_color(): void
    {
        $response = $this->get(route('booking.index'));

        $response->assertStatus(200);
        $response->assertSee('#734F46', false);
        $response->assertSee('#bookNowModal .btn-check:checked + .btn-outline-secondary', false);
        $response->assertSee('input[name="mode"]:checked', false);
        $response->assertSee('input[name="stay_type"]:checked', false);
        $response->assertSee('input[name="short_hours"]:checked', false);
        $response->assertSee('input[name="payment_method"]:checked', false);
    }

    public function test_receptionist_modal_theme_css_contains_grid_and_vintage_brown_styles(): void
    {
        $cssContent = file_get_contents(public_path('css/receptionist-modal-theme.css'));

        $this->assertStringContainsString('#734F46', $cssContent);
        $this->assertStringContainsString('#bn_room_buttons', $cssContent);
        $this->assertStringContainsString('grid-template-columns', $cssContent);
        $this->assertStringContainsString('#bookNowModal .btn-check:checked', $cssContent);
        $this->assertStringContainsString('input[name="mode"]:checked', $cssContent);
        $this->assertStringContainsString('input[name="stay_type"]:checked', $cssContent);
        $this->assertStringContainsString('input[name="short_hours"]:checked', $cssContent);
        $this->assertStringContainsString('input[name="payment_method"]:checked', $cssContent);
    }
}
