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
class EventDeleteTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * @return void
     */
    public function test_user_can_delete_event()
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

        $this->assertDatabaseHas('events', [
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $user->id,
        ]);

        $event = Event::first();

        $this->deleteJson("/api/events/{$event->id}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('events', [
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $user->id,
        ]);
    }

    /**
     * @return void
     */
    public function test_user_can_not_delete_other_user_event()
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

        $this->assertDatabaseHas('events', [
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $otherUser->id,
        ]);

        $event = Event::first();

        $this->deleteJson("/api/events/{$event->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('events', [
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $otherUser->id,
        ]);
    }

    /**
     * @return void
     */
    public function test_can_not_delete_unauthorized()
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

        $this->deleteJson("/api/events/{$event->id}")
            ->assertStatus(401);

        $this->assertDatabaseHas('events', [
            'title' => $title,
            'description' => $description,
            'event_date' => $dateTime,
            'user_id' => $user->id,
        ]);
    }
}
