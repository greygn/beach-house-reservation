<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\House;
use App\Models\HouseType;
use App\Models\Service;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private House $house;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->is_admin = true;
        $this->admin->save();

        $type = HouseType::create(['name' => 'Type']);
        $this->house = House::create(['house_type_id' => $type->id, 'name' => 'Домик А', 'capacity' => 4, 'price_hour' => 10, 'price_day' => 100]);
    }

    private function booking(BookingStatus $status, int $price, int $startHour = 9): Booking
    {
        $day = now()->addDay();

        return Booking::create([
            'user_id' => User::factory()->create()->id,
            'house_id' => $this->house->id,
            'time_start' => $day->copy()->setTime($startHour, 0),
            'time_end' => $day->copy()->setTime($startHour + 2, 0),
            'guests' => 2,
            'status' => $status,
            'total_price' => $price,
        ]);
    }

    public function test_pending_booking_warns_when_nobody_is_on_shift_and_lists_staff_when_someone_is(): void
    {
        $massage = Service::create(['name' => 'Массаж', 'price_hour' => 50]);
        $booking = $this->booking(BookingStatus::Pending, 200);
        $booking->services()->create([
            'service_id' => $massage->id, 'time_start' => $booking->time_start, 'time_end' => $booking->time_end, 'price' => 100,
        ]);

        $staff = new User(['name' => 'Мастер', 'email' => 's@example.com', 'phone' => '1', 'password' => 'password1']);
        $staff->is_staff = true;
        $staff->save();

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('Некого назначить')
            ->assertSee('нет сотрудников на смене')
            ->assertDontSee('Мастер');

        Shift::create(['user_id' => $staff->id, 'time_start' => $booking->time_start->copy()->subHour(), 'time_end' => $booking->time_end->copy()->addHour()]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertDontSee('Некого назначить')
            ->assertSee('Мастер');
    }

    public function test_stats_show_totals_average_check_and_calendar_shows_booking(): void
    {
        $this->booking(BookingStatus::Active, 300, 9);
        $this->booking(BookingStatus::Active, 500, 12);
        $this->booking(BookingStatus::Cancelled, 999, 15);

        $this->actingAs($this->admin)->get('/admin/stats')
            ->assertOk()
            ->assertSee('Домик А')
            ->assertSee('800,00')   // revenue of confirmed only
            ->assertSee('400,00');  // average check

        $this->actingAs($this->admin)->get('/admin/calendar?week='.now()->addDay()->toDateString())
            ->assertOk()
            ->assertSee('Домик А')
            ->assertSee('09:00');
    }

    public function test_non_admin_cannot_open_new_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/stats')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/calendar')->assertForbidden();
    }
}
