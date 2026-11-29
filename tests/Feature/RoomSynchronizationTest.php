<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Invoice;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomSynchronizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_adding_room_immediately_syncs_to_receptionist_apis_and_grid(): void
    {
        $this->actingAsAdmin();

        $storeResponse = $this->post('/admin/rooms/store', [
            'room_number' => '25',
            'short_stay_rate' => 650,
            'overnight_rate' => 2400,
        ]);

        $storeResponse->assertRedirect('/admindashboard?section=rooms');
        $storeResponse->assertSessionHas('success');

        $room = Room::where('room_number', '25')->first();
        $this->assertNotNull($room);

        // Receptionist APIs reflect the new room immediately
        $this->actingAsReceptionist();

        $apiRooms = $this->getJson('/api/rooms');
        $apiRooms->assertStatus(200);
        $apiRooms->assertJsonFragment([
            'id' => $room->id,
            'room_number' => '25',
            'room_number_formatted' => '25',
            'status' => 'available',
        ]);

        $start = now()->setTimezone('Asia/Manila')->addHour()->format('Y-m-d\TH:i');
        $end = now()->setTimezone('Asia/Manila')->addHours(4)->format('Y-m-d\TH:i');
        $availRooms = $this->getJson('/api/available-rooms?start_date='.urlencode($start).'&end_date='.urlencode($end));
        $availRooms->assertStatus(200);
        $availRooms->assertJsonFragment(['room_number' => '25']);

        $notifications = $this->getJson('/api/dashboard/notifications');
        $notifications->assertStatus(200);
        $notifications->assertJsonPath('kpi.total', 1);
        $notifications->assertJsonPath('kpi.available', 1);
        $notifications->assertJsonFragment(['room_number' => '25']);

        // Receptionist dashboard renders the new room card and real-time sync scripts
        $dashboard = $this->get('/dashboardreceptionist');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('data-room-id="'.$room->id.'"', false);
        $dashboard->assertSee('Room 25', false);
        $dashboard->assertSee('hotel_rooms_sync', false);
        $dashboard->assertSee('createRoomCardElement', false);
        $dashboard->assertSee('hotel:rooms-updated', false);
    }

    public function test_admin_deleting_room_removes_from_receptionist_while_preserving_historical_bookings_and_invoices(): void
    {
        $room = Room::create([
            'room_number' => '30',
            'short_stay_rate' => 600,
            'overnight_rate' => 2200,
            'status' => 'available',
        ]);

        $guest = Guest::create([
            'fname' => 'Maria',
            'lname' => 'Santos',
            'phone' => '+639171112222',
        ]);

        // Historical checked-out booking and paid invoice referencing this room
        $booking = Booking::create([
            'guest_id' => $guest->id,
            'phone' => '+639171112222',
            'check_in_datetime' => now()->subDays(2),
            'check_out_datetime' => now()->subDay(),
            'booked_rooms' => [$room->id],
            'stay_type' => 'overnight',
            'status' => 'checked_out',
        ]);

        $invoice = Invoice::create([
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-HIST-30',
            'room_charges' => 2200,
            'extra_charges_total' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 2200,
            'status' => 'paid',
            'due_date' => now()->subDay()->toDateString(),
        ]);

        $this->actingAsAdmin();
        $deleteResponse = $this->delete('/admin/rooms/'.$room->id.'/delete');
        $deleteResponse->assertRedirect('/admindashboard?section=rooms');
        $deleteResponse->assertSessionHas('success');

        // Soft-deleted from active queries
        $this->assertNull(Room::find($room->id));
        $this->assertNotNull(Room::withTrashed()->find($room->id));

        // Existing booking, invoice, and booking history page remain intact
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'checked_out']);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'invoice_number' => 'INV-HIST-30']);

        // Receptionist APIs and grid no longer include deleted room
        $this->actingAsReceptionist();

        $apiRooms = $this->getJson('/api/rooms');
        $apiRooms->assertStatus(200);
        $apiRooms->assertJsonCount(0, 'rooms');

        $start = now()->setTimezone('Asia/Manila')->addHour()->format('Y-m-d\TH:i');
        $end = now()->setTimezone('Asia/Manila')->addHours(4)->format('Y-m-d\TH:i');
        $availRooms = $this->getJson('/api/available-rooms?start_date='.urlencode($start).'&end_date='.urlencode($end));
        $availRooms->assertStatus(200);
        $availRooms->assertJsonCount(0);

        $dashboard = $this->get('/dashboardreceptionist');
        $dashboard->assertStatus(200);
        $dashboard->assertDontSee('data-room-id="'.$room->id.'"', false);

        $bookingHistory = $this->get('/bookings');
        $bookingHistory->assertStatus(200);
        $bookingHistory->assertSee('Maria', false);
        $bookingHistory->assertSee('Santos', false);

        // Re-adding the same room number restores cleanly without unique constraint error
        $this->actingAsAdmin();
        $recreate = $this->post('/admin/rooms/store', [
            'room_number' => '30',
            'short_stay_rate' => 700,
            'overnight_rate' => 2500,
        ]);
        $recreate->assertRedirect('/admindashboard?section=rooms');
        $recreate->assertSessionHas('success');
        $this->assertNotNull(Room::where('room_number', '30')->first());
    }

    public function test_admin_cannot_delete_room_with_active_booking(): void
    {
        $room = Room::create([
            'room_number' => '31',
            'short_stay_rate' => 600,
            'overnight_rate' => 2200,
            'status' => 'occupied',
        ]);

        $guest = Guest::create([
            'fname' => 'Carlos',
            'lname' => 'Reyes',
            'phone' => '+639173334444',
        ]);

        Booking::create([
            'guest_id' => $guest->id,
            'phone' => '+639173334444',
            'check_in_datetime' => now()->subHour(),
            'check_out_datetime' => now()->addHours(2),
            'booked_rooms' => [$room->id],
            'stay_type' => 'short_stay',
            'short_stay_hours' => 3,
            'status' => 'checked_in',
        ]);

        $this->actingAsAdmin();
        $deleteResponse = $this->delete('/admin/rooms/'.$room->id.'/delete');
        $deleteResponse->assertRedirect('/admindashboard?section=rooms');
        $deleteResponse->assertSessionHas('error');

        $this->assertNotNull(Room::find($room->id));
    }
}
