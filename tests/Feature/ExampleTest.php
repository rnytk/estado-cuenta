<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_the_application_with_roles_and_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create([
            'name' => 'Rony Admin',
            'email' => 'rony@katoki.coop',
        ]);
        $user->assignRole('administrador');

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200)
            ->assertSee('associates.search', false)
            ->assertSee('users.manage', false)
            ->assertSee('administrador', false);
    }
}
