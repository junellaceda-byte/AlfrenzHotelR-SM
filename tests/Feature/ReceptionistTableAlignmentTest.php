<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Invoice;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceptionistTableAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_receptionist_tables_and_stylesheets_contain_centered_headers_and_cells(): void
    {
        $this->actingAsReceptionist();

        $room = Room::create([
            'room_number' => '10',
            'short_stay_rate' => 600,
            'overnight_rate' => 2200,
            'status' => 'available',
        ]);

        $guest = Guest::create([
            'fname' => 'Ana',
            'lname' => 'Reyes',
            'phone' => '+639181234567',
        ]);

        $booking = Booking::create([
            'guest_id' => $guest->id,
            'phone' => '+639181234567',
            'check_in_datetime' => now()->setTimezone('Asia/Manila'),
            'check_out_datetime' => now()->setTimezone('Asia/Manila')->addHours(24),
            'booked_rooms' => [$room->id],
            'stay_type' => 'overnight',
            'status' => 'checked_in',
        ]);

        Invoice::create([
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-TEST-ALIGN',
            'room_charges' => 2200,
            'extra_charges_total' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 2200,
            'status' => 'unpaid',
            'due_date' => now()->toDateString(),
        ]);

        Reservation::create([
            'guest_id' => $guest->id,
            'guest_name' => 'Ana Reyes',
            'phone_number' => '+639181234567',
            'reservation_start_date' => now()->setTimezone('Asia/Manila')->addDays(1),
            'reservation_end_date' => now()->setTimezone('Asia/Manila')->addDays(2),
            'number_of_rooms' => 1,
            'selected_rooms' => [$room->id],
            'stay_type' => 'overnight',
            'status' => 'reserved',
        ]);

        // 1. Booking History view contains text-center align-middle in headers and cells
        $bookingResponse = $this->get('/bookings');
        $bookingResponse->assertStatus(200);
        $bookingResponse->assertSee('booking-history-table', false);
        $bookingResponse->assertSee('text-center align-middle text-white border-0', false);
        $bookingResponse->assertSee('px-3 text-center align-middle', false);

        // 2. Reservation view contains text-center align-middle in headers and cells
        $resResponse = $this->get('/reservation');
        $resResponse->assertStatus(200);
        $resResponse->assertSee('reservation-table', false);
        $resResponse->assertSee('text-center align-middle text-white border-0', false);
        $resResponse->assertSee('px-3 text-center align-middle', false);

        // 3. Billing view contains text-center align-middle in headers and cells
        $billingResponse = $this->get('/billing');
        $billingResponse->assertStatus(200);
        $billingResponse->assertSee('billing-table', false);
        $billingResponse->assertSee('th class="text-center align-middle">Due Date</th>', false);
        $billingResponse->assertSee('td class="text-center align-middle"', false);

        // 4. Stylesheets enforce text-align: center and vertical-align: middle
        $bookingCss = file_get_contents(public_path('css/bookinghistory.css'));
        $this->assertStringContainsString('text-align: center !important;', $bookingCss);
        $this->assertStringContainsString('vertical-align: middle !important;', $bookingCss);

        $resCss = file_get_contents(public_path('css/reservation.css'));
        $this->assertStringContainsString('text-align: center !important;', $resCss);
        $this->assertStringContainsString('vertical-align: middle !important;', $resCss);

        $billingCss = file_get_contents(public_path('css/billing.css'));
        $this->assertStringContainsString('text-align: center !important;', $billingCss);
        $this->assertStringContainsString('vertical-align: middle !important;', $billingCss);
    }
}
