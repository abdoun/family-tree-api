<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneInactiveSuperUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_removes_super_users_who_have_not_logged_in_for_90_days(): void
    {
        $this->freezeTime();

        $inactiveSuper = User::factory()->super()->create([
            'last_login_at' => now()->subDays(91),
        ]);
        $activeSuper = User::factory()->super()->create([
            'last_login_at' => now()->subDays(10),
        ]);

        $this->artisan('users:prune-inactive-supers')
            ->expectsOutputToContain("Removed inactive super user #{$inactiveSuper->id}")
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $inactiveSuper->id]);
        $this->assertDatabaseHas('users', ['id' => $activeSuper->id]);
    }

    public function test_it_removes_super_users_who_never_logged_in_and_were_created_over_90_days_ago(): void
    {
        $this->freezeTime();

        $neverLoggedIn = User::factory()->super()->create([
            'last_login_at' => null,
            'created_at' => now()->subDays(91),
        ]);
        $recentNeverLoggedIn = User::factory()->super()->create([
            'last_login_at' => null,
            'created_at' => now()->subDays(30),
        ]);

        $this->artisan('users:prune-inactive-supers')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $neverLoggedIn->id]);
        $this->assertDatabaseHas('users', ['id' => $recentNeverLoggedIn->id]);
    }

    public function test_it_does_not_remove_inactive_non_super_users(): void
    {
        $this->freezeTime();

        $editor = User::factory()->create([
            'role' => 'editor',
            'last_login_at' => now()->subDays(120),
        ]);
        $reader = User::factory()->reader()->create([
            'last_login_at' => now()->subDays(120),
        ]);

        $this->artisan('users:prune-inactive-supers')->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $editor->id]);
        $this->assertDatabaseHas('users', ['id' => $reader->id]);
    }

    public function test_it_removes_owned_families_and_persons_when_a_super_user_is_pruned(): void
    {
        $this->freezeTime();

        $super = User::factory()->super()->create([
            'last_login_at' => now()->subDays(120),
        ]);
        $family = Family::factory()->create(['owner_id' => $super->id]);
        $person = Person::factory()->create(['family_id' => $family->id]);
        $editor = User::factory()->assignedTo($family)->create(['role' => 'editor']);

        $this->artisan('users:prune-inactive-supers')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $super->id]);
        $this->assertDatabaseMissing('families', ['id' => $family->id]);
        $this->assertDatabaseMissing('persons', ['id' => $person->id]);
        $this->assertDatabaseHas('users', ['id' => $editor->id]);
        $this->assertNull($editor->fresh()->family_id);
    }

    public function test_dry_run_reports_users_without_deleting_them(): void
    {
        $this->freezeTime();

        $inactiveSuper = User::factory()->super()->create([
            'last_login_at' => now()->subDays(100),
        ]);

        $this->artisan('users:prune-inactive-supers --dry-run')
            ->expectsOutputToContain("[dry-run] Would remove super user #{$inactiveSuper->id}")
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $inactiveSuper->id]);
    }

    public function test_days_option_controls_the_inactivity_threshold(): void
    {
        $this->freezeTime();

        $inactiveFor45Days = User::factory()->super()->create([
            'last_login_at' => now()->subDays(45),
        ]);

        $this->artisan('users:prune-inactive-supers --days=30')->assertSuccessful();
        $this->assertDatabaseMissing('users', ['id' => $inactiveFor45Days->id]);
    }
}
