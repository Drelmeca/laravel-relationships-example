<?php

namespace Database\Seeders;

use App\Models\ManyToManyRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seededUserAttributes = ['name' => 'drel'];
        $seededUserPassword = config('admin.password');

        if (is_string($seededUserPassword) && $seededUserPassword !== '') {
            $seededUserAttributes['password'] = Hash::make($seededUserPassword);
        }

        $user = User::updateOrCreate(['email' => 'Rlx@test.com'], $seededUserAttributes);

        $user->posts()->firstOrCreate(
            ['title' => 'Getting started with Laravel relationships'],
            ['body' => 'This post belongs to Alex and demonstrates a one-to-many relationship.'],
        );

        $editorRole = ManyToManyRole::firstOrCreate(['name' => 'Editor']);
        $adminRole = ManyToManyRole::firstOrCreate(['name' => 'Admin']);
        $user->roles()->sync([$editorRole->id, $adminRole->id]);

        $adminEmail = config('admin.email');
        $adminPassword = config('admin.password');

        if (is_string($adminEmail) && $adminEmail !== '' && is_string($adminPassword) && $adminPassword !== '') {
            $admin = User::firstOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => config('admin.name', 'Administrator'),
                    'password' => Hash::make($adminPassword),
                ],
            );

            if ($admin->password === null) {
                $admin->forceFill(['password' => Hash::make($adminPassword)])->save();
            }

            $admin->roles()->syncWithoutDetaching([$adminRole->id]);
        }
    }
}
