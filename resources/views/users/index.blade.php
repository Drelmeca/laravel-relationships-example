<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard</title>
    <style>
        body {
            color: #d1d5db;
            font-family: system-ui, sans-serif;
            margin: 0;
            background: #030709;
        }

        .admin-layout {
            display: grid;
            gap: 2rem;
            grid-template-columns: 230px minmax(0, 1fr);
            margin: 0 auto;
            max-width: 1440px;
            min-height: 100vh;
            padding: 2rem;
        }

        .sidebar {
            align-self: start;
            background: #111827;
            border-radius: 0.75rem;
            color: #f9fafb;
            padding: 1.5rem 1rem;
            position: sticky;
            top: 2rem;
        }

        .sidebar h2 {
            font-size: 1.15rem;
            margin: 0 0 0.35rem;
        }

        .sidebar p {
            color: #9ca3af;
            font-size: 0.875rem;
            margin: 0;
        }

        .sidebar nav {
            display: grid;
            gap: 0.4rem;
            margin: 2rem 0;
        }

        .sidebar a {
            border-radius: 0.4rem;
            color: #d1d5db;
            padding: 0.7rem 0.75rem;
            text-decoration: none;
        }

        .sidebar a:hover,
        .sidebar a:focus-visible {
            background: #374151;
            color: #fff;
        }

        .sidebar button {
            background: #374151;
            width: 100%;
        }

        .dashboard-content {
            background: #0b1115;
            border-radius: 0.75rem;
            color: #e5e7eb;
            min-width: 0;
            padding: 1.5rem;
        }

        h1, h2, h3 {
            margin-top: 0;
        }

        h1 {
            margin-bottom: 0.5rem;
        }

        .user {
            border: 1px solid #263238;
            border-radius: 0.5rem;
            margin: 1rem 0;
            padding: 1.25rem;
            background: #11191d;
        }

        button {
            background: #1f2937;
            border: 0;
            border-radius: 0.25rem;
            color: white;
            cursor: pointer;
            padding: 0.65rem 1rem;
        }

        .relationship {
            margin-top: 1.25rem;
        }

        .muted {
            color: #9ca3af;
        }

        .status {
            color: #86efac;
        }

        button:disabled {
            cursor: wait;
            opacity: 0.7;
        }

        .overview {
            background: #080e11;
            border: 1px solid #1d292e;
            border-radius: 0.75rem;
            margin: 1.5rem 0 2rem;
            padding: 1.25rem;
        }

        .overview h2,
        .overview h3,
        .overview p {
            margin-top: 0;
        }

        .overview-heading {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem 1.5rem;
            justify-content: space-between;
        }

        .overview-heading p {
            color: #9ca3af;
            margin-bottom: 0;
        }

        .chart-legend {
            display: flex;
            gap: 1rem;
            font-size: 0.8rem;
        }

        .chart-legend span {
            align-items: center;
            display: inline-flex;
            gap: 0.4rem;
        }

        .legend-dot {
            border-radius: 50%;
            height: 0.55rem;
            width: 0.55rem;
        }

        .legend-users {
            background: #1687ff;
        }

        .legend-posts {
            background: #ff6b35;
        }

        .activity-chart {
            display: block;
            margin-top: 0.75rem;
            overflow: visible;
            width: 100%;
        }

        .chart-grid line {
            stroke: #1c282d;
            stroke-width: 1;
        }

        .chart-line {
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 3;
        }

        .chart-line-users {
            stroke: #1687ff;
        }

        .chart-line-posts {
            stroke: #ff6b35;
        }

        .chart-days {
            color: #849299;
            display: grid;
            font-size: 0.7rem;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            margin-top: -0.5rem;
            text-align: center;
        }

        .overview-bottom {
            display: grid;
            gap: 1rem;
            grid-template-columns: minmax(180px, 0.8fr) minmax(0, 1.4fr);
            margin-top: 1rem;
        }

        .overview-card {
            background: #11191d;
            border: 1px solid #202c31;
            border-radius: 0.65rem;
            padding: 1rem;
        }

        .overview-card h3 {
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }

        .distribution {
            align-items: center;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .account-donut {
            align-items: center;
            aspect-ratio: 1;
            background: conic-gradient(#00d66b 0 var(--admin-share), #ff1744 var(--admin-share) 100%);
            border-radius: 50%;
            display: grid;
            justify-items: center;
            width: 132px;
        }

        .donut-center {
            align-content: center;
            background: #11191d;
            border-radius: 50%;
            display: grid;
            height: 78%;
            justify-items: center;
            width: 78%;
        }

        .donut-center strong {
            color: #f9fafb;
            font-size: 1.4rem;
        }

        .donut-center span,
        .distribution-legend {
            color: #9ca3af;
            font-size: 0.75rem;
        }

        .distribution-legend {
            display: grid;
            gap: 0.45rem;
            width: 100%;
        }

        .distribution-legend span {
            align-items: center;
            display: flex;
            justify-content: space-between;
        }

        .legend-admin {
            background: #00d66b;
        }

        .legend-guest {
            background: #ff1744;
        }

        .distribution-name {
            align-items: center;
            display: inline-flex;
            gap: 0.45rem;
        }

        .stats-grid {
            display: grid;
            gap: 0.75rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .stat-card {
            background: #0b1115;
            border: 1px solid #202c31;
            border-radius: 0.55rem;
            color: inherit;
            display: block;
            min-width: 0;
            padding: 0.9rem;
            text-decoration: none;
            transition: border-color 150ms ease, background-color 150ms ease;
        }

        a.stat-card:hover,
        a.stat-card:focus-visible {
            background: #151f24;
            border-color: #1687ff;
            outline: 2px solid #1687ff;
            outline-offset: 2px;
        }

        .stat-card span {
            color: #9ca3af;
            display: block;
            font-size: 0.75rem;
        }

        .stat-card strong {
            color: #f9fafb;
            display: block;
            font-size: 1.4rem;
            margin-top: 0.35rem;
        }

        @media (max-width: 760px) {
            .admin-layout {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 1rem;
            }

            .sidebar {
                position: static;
            }

            .sidebar nav {
                display: flex;
                flex-wrap: wrap;
                margin: 1rem 0;
            }

            .dashboard-content {
                padding: 0;
            }

            .overview-bottom {
                grid-template-columns: 1fr;
            }

            .distribution {
                align-items: center;
                flex-direction: row;
                justify-content: center;
            }

            .distribution-legend {
                max-width: 150px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <h2>Admin Panel</h2>
            <p>{{ auth()->user()->name }}</p>

            <nav aria-label="Administrator navigation">
                <a href="{{ route('admin.dashboard') }}" @if (!$showUsers) aria-current="page" @endif>Overview</a>
                <a href="{{ route('admin.users.index') }}" @if ($showUsers) aria-current="page" @endif>User accounts</a>
            </nav>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Log out</button>
            </form>
        </aside>

        <main class="dashboard-content" id="dashboard">
            @if ($showUsers)
                <h1>User accounts</h1>
                <p>Review account details and relationships.</p>
            @else
                <h1>Administrator Dashboard</h1>
                <p>Manage accounts and review users' relationships.</p>
            @endif

            @if (session('status'))
                <p class="status" role="status">{{ session('status') }}</p>
            @endif

            @unless ($showUsers)
                <section class="overview" aria-labelledby="overview-title">
                <div class="overview-heading">
                    <div>
                        <h2 id="overview-title">Dashboard overview</h2>
                        <p>New accounts and posts over the last 7 days</p>
                    </div>
                    <div class="chart-legend" aria-label="Chart legend">
                        <span><i class="legend-dot legend-users"></i>Accounts</span>
                        <span><i class="legend-dot legend-posts"></i>Posts</span>
                    </div>
                </div>

                <svg class="activity-chart" viewBox="0 0 700 180" role="img" aria-label="Daily account and post activity for the last seven days">
                    <g class="chart-grid">
                        <line x1="12" y1="32" x2="688" y2="32"></line>
                        <line x1="12" y1="76" x2="688" y2="76"></line>
                        <line x1="12" y1="120" x2="688" y2="120"></line>
                        <line x1="12" y1="164" x2="688" y2="164"></line>
                    </g>
                    <polyline class="chart-line chart-line-users" points="{{ $activityPoints['users'] }}"></polyline>
                    <polyline class="chart-line chart-line-posts" points="{{ $activityPoints['posts'] }}"></polyline>
                </svg>
                <div class="chart-days" aria-hidden="true">
                    @foreach ($activity as $day)
                        <span>{{ $day['label'] }}</span>
                    @endforeach
                </div>

                <div class="overview-bottom">
                    <section class="overview-card">
                        <h3>Account distribution</h3>
                        <div class="distribution">
                            <div class="account-donut" style="--admin-share: {{ $stats['admin_percent'] }}%;" role="img" aria-label="Accounts by role: {{ $stats['admins'] }} admin; {{ $stats['guests'] }} guest">
                                <div class="donut-center">
                                    <strong>{{ $stats['users'] }}</strong>
                                    <span>Accounts</span>
                                </div>
                            </div>
                            <div class="distribution-legend">
                                <span>
                                    <span class="distribution-name"><i class="legend-dot legend-admin"></i>Admins</span>
                                    <strong>{{ $stats['admins'] }}</strong>
                                </span>
                                <span>
                                    <span class="distribution-name"><i class="legend-dot legend-guest"></i>Guests</span>
                                    <strong>{{ $stats['guests'] }}</strong>
                                </span>
                            </div>
                        </div>
                    </section>

                    <section class="stats-grid" aria-label="Account statistics">
                        <a class="stat-card" href="{{ route('admin.users.index') }}">
                            <span>Total accounts</span>
                            <strong>{{ $stats['users'] }}</strong>
                        </a>
                        <a class="stat-card" href="{{ route('admin.users.index') }}">
                            <span>Admin accounts</span>
                            <strong>{{ $stats['admins'] }}</strong>
                        </a>
                        <a class="stat-card" href="{{ route('admin.users.index') }}">
                            <span>Guest accounts</span>
                            <strong>{{ $stats['guests'] }}</strong>
                        </a>
                        <a class="stat-card" href="{{ route('admin.users.index') }}">
                            <span>Total posts</span>
                            <strong>{{ $stats['posts'] }}</strong>
                        </a>
                    </section>
                </div>
                </section>
            @endunless

            @if ($showUsers)
                <section id="users">
                    @forelse ($users as $user)
                        <article class="user">
                            <h2>{{ $user->name }}</h2>
                            <p>{{ $user->email }}</p>

                            <section class="relationship">
                                <h3>Posts</h3>
                                @forelse ($user->posts as $post)
                                    <article>
                                        <h4>{{ $post->title }}</h4>
                                        <p>{{ $post->body }}</p>
                                    </article>
                                @empty
                                    <p class="muted">No posts.</p>
                                @endforelse
                            </section>

                            <section class="relationship">
                                <h3>Roles</h3>
                                @forelse ($user->roles as $role)
                                    <span>{{ $role->name }}</span>@if (!$loop->last), @endif
                                @empty
                                    <p class="muted">No roles.</p>
                                @endforelse
                            </section>
                        </article>
                    @empty
                        <p class="muted">No users found.</p>
                    @endforelse
                </section>
            @endif
        </main>
    </div>
    <script>
        document.querySelectorAll('form[data-prevent-double-submit]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (event.submitter instanceof HTMLButtonElement) {
                    event.submitter.disabled = true;
                    event.submitter.textContent = 'Saving...';
                }
            });
        });
    </script>
</body>
</html>
