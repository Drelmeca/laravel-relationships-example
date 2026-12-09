# Laravel records API with React Native frontend

This runnable Laravel application provides:

- Users can create posts and have role-based access.
- Sanctum bearer-token authentication for a React Native client.
- Standard users can manage their own records; Admins can manage all records.
- Record search and validated image uploads.

Posts belong to users through `posts.user_id`. User roles are assigned through
the `role_user` pivot table.

## Run the application

Install dependencies and prepare the SQLite database with sample relationship
records:

```sh
composer install
php artisan migrate --seed
```

Start the development server:

```sh
php artisan serve
```

Open `http://127.0.0.1:8000/register` to create a standard user. Standard users
are limited to their own account page at `/users`, where they can create posts
for their own account. The seeded `Rlx@test.com`
account has the Admin role and uses `/admin` for the dashboard overview and
`/admin/users` to view all accounts. Set `ADMIN_PASSWORD` in `.env` before
seeding a fresh database to configure the seeded administrator's password. The
mobile app uses the JSON API under `/api`.

To create an administrator, set `ADMIN_NAME`, `ADMIN_EMAIL`, and a strong
`ADMIN_PASSWORD` in `.env`, then run `php artisan db:seed`. Public registration
always assigns the Standard User role and cannot grant Admin.

## Run the React Native app

Install the mobile dependencies and start Expo:

```sh
cd mobile
cp .env.example .env
npm install
npx expo start
```

The Expo app uses `EXPO_PUBLIC_API_URL` to call the Laravel API. The example
uses `http://localhost:8000/api`; use `http://10.0.2.2:8000/api` for the Android
emulator, or your computer's LAN IP for a physical device.

The API provides `POST /api/register`, `POST /api/login`, and authenticated
CRUD endpoints at `/api/records`. Include the returned token as a Bearer token.
Search with `/api/records?search=...`; uploads accept JPG, PNG, or WebP images
up to 5 MB.

To display the sample relationship records in the terminal, run:

```sh
php artisan users:show
```

## Displaying the database output

The seeder uses `firstOrCreate` so it can be run again without duplicating its
sample records.

## Example usage

```php
$user = User::with(['posts', 'roles'])->findOrFail(1);

$posts = $user->posts;     // Collection<OneToManyPost>
$roles = $user->roles;     // Collection<ManyToManyRole>

$user->roles()->attach($roleId);
$user->roles()->detach($roleId);
```
