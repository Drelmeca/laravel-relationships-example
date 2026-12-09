<?php

use App\Http\Controllers\AuthController;
use App\Models\ManyToManyRole;
use App\Models\OneToManyPost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

Route::middleware('guest')->group(function () {
    Route::view('/welcome', 'welcome')->name('welcome');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

$adminDashboard = function () {
    $users = User::with(['posts', 'roles'])
        ->orderBy('id')
        ->get();

    $admins = $users->filter(
        fn (User $user): bool => $user->roles->contains('name', 'Admin'),
    );

    $stats = [
        'users' => $users->count(),
        'admins' => $admins->count(),
        'guests' => $users->count() - $admins->count(),
        'posts' => $users->sum(fn (User $user): int => $user->posts->count()),
    ];
    $stats['admin_percent'] = $stats['users'] > 0
        ? (int) round(($stats['admins'] / $stats['users']) * 100)
        : 0;

    $activity = collect(range(6, 0))
        ->map(function (int $daysAgo) use ($users): array {
            $date = now()->subDays($daysAgo)->startOfDay();
            $nextDate = $date->copy()->addDay();

            return [
                'label' => $date->format('D'),
                'users' => $users->filter(
                    fn (User $user): bool => $user->created_at >= $date && $user->created_at < $nextDate,
                )->count(),
                'posts' => $users->flatMap(fn (User $user) => $user->posts)
                    ->filter(fn (OneToManyPost $post): bool => $post->created_at >= $date && $post->created_at < $nextDate)
                    ->count(),
            ];
        });

    $activityMaximum = max(
        1,
        (int) $activity->max(fn (array $day): int => max($day['users'], $day['posts'])),
    );
    $activityPoints = $activity->values()->map(function (array $day, int $index) use ($activityMaximum): array {
        $x = 12 + ($index * (676 / 6));

        return [
            'users' => round($x, 1).','.round(164 - ($day['users'] / $activityMaximum * 132), 1),
            'posts' => round($x, 1).','.round(164 - ($day['posts'] / $activityMaximum * 132), 1),
        ];
    });

    $activityPoints = [
        'users' => $activityPoints->pluck('users')->implode(' '),
        'posts' => $activityPoints->pluck('posts')->implode(' '),
    ];

    return response()
        ->view('users.index', compact('users', 'stats', 'activity', 'activityPoints') + ['showUsers' => false])
        ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
};

$adminUsers = function () {
    $users = User::with(['posts', 'roles'])
        ->orderBy('id')
        ->get();

    return response()
        ->view('users.index', compact('users') + ['showUsers' => true])
        ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
};

Route::middleware('auth')->group(function (): void {
    Route::get('/', function (Request $request): RedirectResponse {
        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'users.index');
    })->name('home');

    Route::get('/users', function (Request $request) {
        $user = $request->user()->load(['posts', 'roles']);

        return response()
            ->view('users.show', compact('user'))
            ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
    })->name('users.index');

    Route::post('/posts', function (Request $request): RedirectResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $request->user()->posts()->create($validated);

        return redirect()
            ->route('users.index')
            ->with('status', 'Post created successfully.');
    })->middleware('throttle:10,1')->name('posts.store');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:manage-users'])
    ->group(function () use ($adminDashboard, $adminUsers): void {
        Route::get('/', $adminDashboard)->name('dashboard');
        Route::get('/users', $adminUsers)->name('users.index');

        Route::post('/users', function (Request $request): RedirectResponse {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'confirmed', Password::min(7)->letters()->mixedCase()->numbers()->symbols()],
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $standardRole = ManyToManyRole::firstOrCreate(['name' => 'Standard User']);
            $user->roles()->syncWithoutDetaching([$standardRole->id]);

            return redirect()
                ->route('admin.dashboard')
                ->with('status', 'User created successfully.');
        })->middleware('throttle:10,1')->name('users.store');
    });
