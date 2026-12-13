<?php

namespace Event;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 *
 */
class EventUpdateTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * @return void
     */
    public function test_user_can_update_event()
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        Event::create([
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $user->id,
        ]);

        $event = Event::first();

        $this->putJson("/api/events/{$event->id}", [
            'title' => 'First Test Event',
            'description' => "First Test Description",
            'event_date' => "2026-12-31 17:00:00",
        ])->assertStatus(200);

        $this->assertDatabaseHas('events', [
            'title' => 'First Test Event',
            'description' => "First Test Description",
            'event_date' => "2026-12-31 17:00:00",
            'user_id' => $user->id
        ]);
    }

    /**
     * @return void
     */
    public function test_update_validations_are_working()
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        Event::create([
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $user->id,
        ]);

        $event = Event::first();

        $this->putJson("/api/events/{$event->id}", [
            'title'         => '',
            'description'   => $description,
            'event_date'    => $dateTime,
        ])->assertStatus(422);

        $this->putJson("/api/events/{$event->id}", [
            'title'         => $title,
            'description'   => $description,
            'event_date'    => null,
        ])->assertStatus(422);
    }

    /**
     * @return void
     */
    public function test_user_can_not_update_unauthorized()
    {
        $user = User::factory()->create();

        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        Event::create([
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $user->id,
        ]);

        $event = Event::first();

        $this->putJson("/api/events/{$event->id}", [
            'title'         => 'First Test Event',
            'description'   => $description,
            'event_date'    => $dateTime,
        ])->assertStatus(401);

        $this->assertDatabaseMissing('events', [
            'title'         => 'First Test Event',
            'description'   => $description,
            'event_date'    => $dateTime,
        ]);
    }

    /**
     * @return void
     */
    public function test_user_can_not_update_other_user_event()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        Event::create([
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $otherUser->id,
        ]);

        $event = Event::first();

        $this->putJson("/api/events/{$event->id}", [
            'title'         => 'First Test Event',
            'description'   => $description,
            'event_date'    => $dateTime,
        ])->assertStatus(403);

        $this->assertDatabaseMissing('events', [
            'title'         => 'First Test Event',
            'description'   => $description,
            'event_date'    => $dateTime,
        ]);
    }
}
