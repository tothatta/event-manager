<?php

namespace Event;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 *
 */
class EventCreateTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * @return void
     */
    public function test_events_index_requires_authentication(): void
    {
        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        $this->postJson('/api/events', [
            'title'         => $title,
            'description'   => $description,
            'event_date'     => $dateTime,
        ])->assertUnauthorized();

        $this->assertDatabaseMissing('events', [
            'title'         => $title,
            'description'   => $description,
            'event_date'    => $dateTime
        ]);
    }

    /**
     * @return void
     */
    public function test_user_can_create_event()
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        $this->postJson(route('events.store'), [
            'title'         => $title,
            'description'   => $description,
            'event_date'    => $dateTime,
        ])->assertStatus(201);

        $this->assertDatabaseHas('events', [
            'title'         => $title,
            'description'   => $description,
            'event_date'    => $dateTime,
            'user_id'       => $user->id
        ]);
    }

    /**
     * @return void
     */
    public function test_user_can_not_create_for_another_user()
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        $this->postJson(route('events.store'), [
            'title'         => $title,
            'description'   => $description,
            'event_date'    => $dateTime,
            'user_id'       => $anotherUser
        ])->assertStatus(201);

        $this->assertDatabaseMissing('events', [
            'title'         => $title,
            'description'   => $description,
            'event_date'    => $dateTime,
            'user_id'       => $anotherUser->id
        ]);
    }

    /**
     * @return void
     */
    public function test_event_create_validations()
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $title = $this->faker->sentence(3);
        $description = $this->faker->paragraph();
        $dateTime = $this->faker->date("Y-m-d H:i:s");

        $this->postJson(route('events.store'), [
            'title'         => '',
            'description'   => $description,
            'event_date'    => $dateTime,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('events', [
            'description'   => $description,
            'event_date'    => $dateTime,
            'user_id'       => $user->id
        ]);

        $this->postJson(route('events.store'), [
            'title'         => $title,
            'description'   => $description,
            'event_date'    => null,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('events', [
            'title'         => $title,
            'description'   => $description,
            'user_id'       => $user->id
        ]);
    }
}
