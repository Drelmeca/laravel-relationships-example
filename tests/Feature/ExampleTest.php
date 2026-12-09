<?php

namespace Tests\Feature;

use App\Models\ManyToManyRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        $guest = $this->createUser('Guest User', 'guest@example.com');
        $guestRole = ManyToManyRole::firstOrCreate(['name' => 'Standard User']);
        $guest->roles()->attach($guestRole);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertSee('Administrator Dashboard')
            ->assertSee('Dashboard overview')
            ->assertSee('Account distribution')
            ->assertSee('Total accounts')
            ->assertSee('Total posts')
            ->assertSee('Accounts by role: 1 admin; 1 guest')
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('Add a user')
            ->assertDontSee('Create user')
            ->assertSee('drel')
            ->assertDontSee('Guest User')
            ->assertDontSee('Getting started with Laravel relationships');

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->roles()->where('name', 'Standard User')->exists());
        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_user_accounts_page_displays_all_accounts_and_relationships(): void
    {
        $this->seed();
        $admin = User::where('email', 'Rlx@test.com')->firstOrFail();
        $guest = $this->createUser('Guest User', 'guest@example.com');
        $guestRole = ManyToManyRole::firstOrCreate(['name' => 'Standard User']);
        $guest->roles()->attach($guestRole);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertViewHas('showUsers', true)
            ->assertSee('User accounts')
            ->assertSee('drel')
            ->assertSee('Guest User')
            ->assertSee('Getting started with Laravel relationships')
            ->assertSee('Admin');
    }

    public function test_standard_users_only_see_their_account_and_cannot_access_admin_actions(): void
    {
        $user = $this->createUser('Guest User', 'guest@example.com');
        $otherUser = $this->createUser('Private Account', 'private@example.com');
        $standardRole = ManyToManyRole::firstOrCreate(['name' => 'Standard User']);
        $user->roles()->attach($standardRole);
        $otherUser->roles()->attach($standardRole);

        $this->actingAs($user)
            ->get('/users')
            ->assertOk()
            ->assertViewIs('users.show')
            ->assertSee('Guest access')
            ->assertSee('Create a post')
            ->assertSee('Publish post')
            ->assertSee('Guest User')
            ->assertDontSee('Private Account')
            ->assertDontSee('Add a user');

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->postForm('/admin/users', [
            'name' => 'Morgan Chen',
            'email' => 'morgan@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'morgan@example.com']);
    }

    public function test_guest_can_create_a_post_only_for_their_own_account(): void
    {
        $user = $this->createUser('Guest User', 'guest@example.com');
        $otherUser = $this->createUser('Private Account', 'private@example.com');

        $this->actingAs($user)
            ->postForm('/posts', [
                'title' => 'My new post',
                'body' => 'A post created from my account page.',
                'user_id' => (string) $otherUser->id,
            ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'title' => 'My new post',
            'body' => 'A post created from my account page.',
        ]);
        $this->assertDatabaseMissing('posts', [
            'user_id' => $otherUser->id,
            'title' => 'My new post',
        ]);

        $this->get('/users')
            ->assertOk()
            ->assertSee('Post created successfully.')
            ->assertSee('My new post')
            ->assertSee('A post created from my account page.');
    }

    public function test_guest_post_creation_requires_a_title_and_body(): void
    {
        $user = $this->createUser('Guest User', 'guest@example.com');

        $this->actingAs($user)
            ->from('/users')
            ->postForm('/posts', [
                'title' => '',
                'body' => '',
            ])->assertRedirect('/users')
            ->assertSessionHasErrors(['title', 'body']);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_admin_can_create_a_standard_user(): void
    {
        $admin = $this->seedAndLoginAsAdmin();

        $this->postForm('/admin/users', [
            'name' => 'Morgan Chen',
            'email' => 'morgan@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect(route('admin.dashboard'));

        $newUser = User::where('email', 'morgan@example.com')->firstOrFail();
        $this->assertTrue($newUser->roles()->where('name', 'Standard User')->exists());
        $this->assertFalse($newUser->isAdmin());

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('User created successfully.')
            ->assertSee('Morgan Chen')
            ->assertSee('morgan@example.com');
    }

    public function test_admin_login_redirects_to_the_administrator_dashboard(): void
    {
        $admin = $this->createUser('Administrator', 'admin@example.com');
        $adminRole = ManyToManyRole::firstOrCreate(['name' => 'Admin']);
        $admin->roles()->attach($adminRole);

        $this->postForm('/login', [
            'email' => 'admin@example.com',
            'password' => 'SecurePassword123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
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

    public function test_duplicate_submissions_do_not_create_duplicate_users(): void
    {
        $this->seedAndLoginAsAdmin();

        $data = [
            'name' => 'Morgan Chen',
            'email' => 'morgan@example.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ];

        $this->postForm('/admin/users', $data)->assertRedirect(route('admin.dashboard'));
        $this->from('/admin')->postForm('/admin/users', $data)
            ->assertRedirect('/admin')
            ->assertSessionHasErrors('email');

        $this->get('/admin')->assertOk();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_registration_stores_a_hashed_password_and_authenticates_the_user(): void
    {
        $this->postForm('/register', [
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])->assertRedirect(route('users.index'));

        $this->postForm('/register', [
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'jamie@example.com')->firstOrFail();

        $this->assertNotSame('SecurePassword123!', $user->password);
        $this->assertTrue(Hash::check('SecurePassword123!', $user->password));
        $this->assertTrue($user->roles()->where('name', 'Standard User')->exists());
        $this->assertFalse($user->isAdmin());
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_requires_at_least_seven_password_characters(): void
    {
        $this->from('/register')->postForm('/register', [
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => 'Abc12!',
            'password_confirmation' => 'Abc12!',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors('password');

        $this->postForm('/register', [
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => 'Abc123!',
            'password_confirmation' => 'Abc123!',
        ])->assertRedirect(route('users.index'));
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_registration(): void
    {
        $this->registerAndLogin();

        $this->get('/login')->assertRedirect(route('home'));
        $this->get('/register')->assertRedirect(route('home'));
    }

    public function test_three_failed_login_attempts_lock_the_account_temporarily(): void
    {
        $this->registerAndLogin();
        $this->postForm('/logout', [])->assertRedirect(route('login'));

        $credentials = [
            'email' => 'jamie@example.com',
            'password' => 'WrongPassword123!',
        ];

        foreach (range(1, 3) as $attempt) {
            $this->from('/login')->postForm('/login', $credentials)
                ->assertRedirect('/login')
                ->assertSessionHasErrors('email');
        }

        $this->from('/login')->postForm('/login', [
            'email' => 'jamie@example.com',
            'password' => 'SecurePassword123!',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function registerAndLogin(): void
    {
        $this->postForm('/register', [
            'name' => 'Jamie Lee',
            'email' => 'jamie@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ])->assertRedirect(route('users.index'));
    }

    private function seedAndLoginAsAdmin(): User
    {
        $this->seed();
        $admin = User::where('email', 'Rlx@test.com')->firstOrFail();
        $this->actingAs($admin);

        return $admin;
    }

    private function createUser(string $name, string $email): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('SecurePassword123!'),
        ]);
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
