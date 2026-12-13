<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 *
 */
class EventIndexTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * @return void
     */
    public function test_events_index_requires_authentication(): void
    {
        $this->getJson('/api/events')->assertUnauthorized();
    }

    /**
     * @return void
     */
    public function test_user_can_list_events(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        Event::create([
            'title' => 'First Test Event',
            'description' => $this->faker->text(350),
            'event_date' => $this->faker->datetime('Y-m-d H:i:s'),
            'user_id' => $user->id,
        ]);

        Event::create([
            'title' => 'Second Test Event',
            'description' => $this->faker->text(350),
            'event_date' => $this->faker->datetime('Y-m-d H:i:s'),
            'user_id' => $user->id,
        ]);

        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'First Test Event')
            ->assertJsonPath('data.1.title', 'Second Test Event');
    }

    /**
     * @return void
     */
    public function test_user_can_search_events_by_title_and_date(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        Event::create([
            'title' => 'First Test Event',
            'description' => $this->faker->text(350),
            'event_date' => '2026-12-15 18:00:00',
            'user_id' => $user->id,
        ]);

        Event::create([
            'title' => 'Second Test Event',
            'description' => $this->faker->text(350),
            'event_date' => '2027-01-10 09:00:00',
            'user_id' => $user->id,
        ]);

        Event::create([
            'title' => 'Unique Event',
            'description' => $this->faker->text(350),
            'event_date' => '2026-12-15 14:00:00',
            'user_id' => $user->id,
        ]);

        $this->getJson('/api/events?title=Test')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/events?event_date=2026-12-15')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/events?title=First Test&event_date=2026-12-15')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'First Test Event');
    }

    /**
     * @return void
     */
    public function test_user_can_not_see_other_users_events()
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $title = $this->faker->sentence(3);

        Event::create([
            'title' => $title,
            'description' => $this->faker->text(350),
            'event_date' => $this->faker->datetime('Y-m-d H:i:s'),
            'user_id' => $anotherUser->id,
        ]);

        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /**
     * @return void
     */
    public function test_events_index_validates_filters(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->getJson('/api/events?event_date=not-a-date&per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['event_date', 'per_page']);
    }

    /**
     * @return void
     */
    public function test_super_admin_user_can_see_all_events()
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $title = $this->faker->sentence(3);
        $otherTitle = $this->faker->sentence(3);

        Event::create([
            'title' => $title,
            'description' => $this->faker->text(350),
            'event_date' => $this->faker->datetime('Y-m-d H:i:s'),
            'user_id' => $user->id,
        ]);

        Event::create([
            'title' => $otherTitle,
            'description' => $this->faker->text(350),
            'event_date' => $this->faker->datetime('Y-m-d H:i:s'),
            'user_id' => $anotherUser->id,
        ]);

        $superAdminUser = User::factory()->superAdmin()->create();
        Passport::actingAs($superAdminUser, [], 'api');

        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', $title)
            ->assertJsonPath('data.1.title', $otherTitle);
    }
}
