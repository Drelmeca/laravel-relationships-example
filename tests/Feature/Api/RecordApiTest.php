<?php

namespace Tests\Feature\Api;

use App\Models\ManyToManyRole;
use App\Models\OneToManyPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecordApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_users_only_see_their_records_in_search_results(): void
    {
        $user = $this->userWithRole('Standard User');
        $ownRecord = $user->posts()->create([
            'title' => 'My matching record',
            'body' => 'Visible to its owner',
        ]);
        $otherUser = $this->createUser();
        $otherUser->posts()->create([
            'title' => 'My matching record from another user',
            'body' => 'Private to another user',
        ]);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/records?search=matching')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownRecord->id);
    }

    public function test_standard_users_receive_404_for_another_users_record(): void
    {
        $user = $this->userWithRole('Standard User');
        $otherUser = $this->createUser();
        $record = $otherUser->posts()->create([
            'title' => 'Private record',
            'body' => 'Not owned by the requester',
        ]);

        $this->withToken($this->tokenFor($user))
            ->getJson("/api/records/{$record->id}")
            ->assertNotFound();

        $this->withToken($this->tokenFor($user))
            ->putJson("/api/records/{$record->id}", [
                'title' => 'Changed title',
                'body' => 'Changed body',
            ])->assertNotFound();

        $this->withToken($this->tokenFor($user))
            ->deleteJson("/api/records/{$record->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('posts', [
            'id' => $record->id,
            'title' => 'Private record',
        ]);
    }

    public function test_admins_can_manage_records_owned_by_other_users(): void
    {
        $admin = $this->userWithRole('Admin');
        $owner = $this->createUser();
        $record = $owner->posts()->create([
            'title' => 'Original title',
            'body' => 'Original body',
        ]);

        $this->withToken($this->tokenFor($admin))
            ->getJson('/api/records')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.id', $owner->id);

        $this->withToken($this->tokenFor($admin))
            ->putJson("/api/records/{$record->id}", [
                'title' => 'Updated by admin',
                'body' => 'Updated body',
            ])->assertOk()
            ->assertJsonPath('data.title', 'Updated by admin');

        $this->assertDatabaseHas('posts', [
            'id' => $record->id,
            'user_id' => $owner->id,
            'title' => 'Updated by admin',
        ]);

        $this->withToken($this->tokenFor($admin))
            ->deleteJson("/api/records/{$record->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $record->id]);
    }

    public function test_standard_users_can_create_and_delete_records_with_an_image(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('Standard User');

        $response = $this->withToken($this->tokenFor($user))
            ->withHeader('Accept', 'application/json')
            ->post('/api/records', [
                'title' => 'Receipt',
                'body' => 'A sample uploaded record',
                'attachment' => UploadedFile::fake()->image('receipt.jpg'),
                'user_id' => $this->createUser()->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Receipt')
            ->assertJsonPath('data.user.id', $user->id);

        $record = OneToManyPost::firstOrFail();

        $this->assertDatabaseHas('posts', [
            'id' => $record->id,
            'user_id' => $user->id,
        ]);
        Storage::disk('public')->assertExists($record->attachment_path);

        $oldAttachmentPath = $record->attachment_path;
        $this->withToken($this->tokenFor($user))
            ->withHeader('Accept', 'application/json')
            ->post("/api/records/{$record->id}", [
                '_method' => 'PUT',
                'title' => 'Receipt updated',
                'body' => 'Updated with another image',
                'attachment' => UploadedFile::fake()->image('receipt-updated.png'),
            ])->assertOk()
            ->assertJsonPath('data.title', 'Receipt updated');

        $record->refresh();
        $this->assertNotSame($oldAttachmentPath, $record->attachment_path);
        Storage::disk('public')->assertMissing($oldAttachmentPath);
        Storage::disk('public')->assertExists($record->attachment_path);

        $this->withToken($this->tokenFor($user))
            ->deleteJson("/api/records/{$record->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $record->id]);
        Storage::disk('public')->assertMissing($record->attachment_path);
    }

    public function test_invalid_uploads_are_rejected_without_creating_a_record(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('Standard User');

        $this->withToken($this->tokenFor($user))
            ->withHeader('Accept', 'application/json')
            ->post('/api/records', [
                'title' => 'Unsafe upload',
                'body' => 'This should not be saved',
                'attachment' => UploadedFile::fake()->create('payload.php', 20, 'application/x-php'),
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('attachment');

        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('records'));
    }

    private function userWithRole(string $roleName): User
    {
        $user = $this->createUser();
        $role = ManyToManyRole::firstOrCreate(['name' => $roleName]);
        $user->roles()->attach($role);

        return $user;
    }

    private function createUser(): User
    {
        return User::create([
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('SecurePassword123!'),
        ]);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test-token')->plainTextToken;
    }
}
