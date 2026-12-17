<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_must_log_in_before_viewing_or_adding_users(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/users')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->postForm('/posts', [
            'title' => 'A guest post',
            'body' => 'This requires an authenticated user.',
        ])->assertRedirect(route('login'));
        $this->postForm('/admin/users', [
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
        ])->assertRedirect(route('login'));
    }

    public function test_admin_dashboard_shows_overview_without_user_account_list(): void
    {
        $this->seed();
        $admin = User::where('email', 'Rlx@test.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertSee('Administrator Dashboard')
            ->assertSee('Dashboard overview')
            ->assertSee('Account distribution')
            ->assertSee('Total accounts')
            ->assertSee('Total posts')
            ->assertSee('Accounts by role: 1 admin')
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('Add a user')
            ->assertDontSee('Create user')
            ->assertSee('drel')
            ->assertDontSee('Getting started with Laravel relationships');

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->roles()->where('name', 'Standard User')->exists());
        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_user_accounts_page_displays_all_accounts_and_relationships(): void
    {
        $this->seed();
        $admin = User::where('email', 'Rlx@test.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertViewHas('showUsers', true)
            ->assertSee('User accounts')
            ->assertSee('drel')
            ->assertSee('Getting started with Laravel relationships')
            ->assertSee('Admin');
    }

    public function test_user_creation_validates_required_and_unique_fields(): void
    {
        $this->seedAndLoginAsAdmin();

        $this->from('/admin')->postForm('/admin/users', [
            'name' => '',
            'email' => 'Rlx@test.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect('/admin')
            ->assertSessionHasErrors(['name', 'email']);
    }

    private function seedAndLoginAsAdmin(): User
    {
        $this->seed();
        $admin = User::where('email', 'Rlx@test.com')->firstOrFail();
        $this->actingAs($admin);

        return $admin;
    }

    /**
     * Include the same token in the request and its session for CSRF validation.
     *
     * @param  array<string, string>  $data
     */
    private function postForm(string $uri, array $data): TestResponse
    {
        $token = str_repeat('a', 40);
        $this->withSession(['_token' => $token]);

        return $this->post($uri, array_merge($data, ['_token' => $token]));
    }
}
