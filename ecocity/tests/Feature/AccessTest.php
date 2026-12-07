<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    /** Пункт 1. */
    public function test_email_is_unique_regardless_of_case(): void
    {
        $this->post('/register', [
            'name' => 'Новый Человек', 'email' => 'USER01@Ecocity.WSK', 'phone' => '+77019998877',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('email');
    }

    public static function phones(): array
    {
        return [['+7 (701) 555-12-34'], ['8 701 555 12 34'], ['87015551234']];
    }

    /** Пункт 2. */
    #[DataProvider('phones')]
    public function test_phone_is_normalized(string $input): void
    {
        $this->post('/register', [
            'name' => 'Новый Человек', 'email' => 'new@example.com', 'phone' => $input,
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'phone' => '+77015551234']);
    }

    /** Пункт 3, сценарий 12. */
    public function test_regular_user_gets_403_on_admin_pages(): void
    {
        $this->actingAs($this->user(1));

        foreach (['/events/new', '/users', '/audit', '/reports', '/reports/events/5', '/reports/events/5.csv'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/events/1/status', ['to' => 'registration_closed'])->assertForbidden();
    }

    /** Пункт 4, сценарии 1 и 2. */
    public function test_draft_is_hidden_and_seats_are_counted_by_people(): void
    {
        $this->get('/events')->assertOk()->assertViewHas('events', function ($events) {
            $first = collect($events->items())->firstWhere('id', 1);

            return $events->total() === 7 && (int) $first->occupied_seats === 12 && (int) $first->free_seats === 8;
        });
        $this->get('/events/7')->assertNotFound();
        $this->actingAs($this->user(2))->get('/events/7')->assertNotFound();
        $this->assertSame(12, Event::findOrFail(1)->occupiedSeats());
    }

    /** Сценарий 17. */
    public function test_blocked_user_cannot_log_in(): void
    {
        $this->post('/login', ['email' => 'user30@ecocity.wsk', 'password' => 'userpass1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
