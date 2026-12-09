<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users and Relationships</title>
    <style>
        body {
            color: #1f2937;
            font-family: system-ui, sans-serif;
            margin: 0 auto;
            max-width: 900px;
            padding: 2rem 1rem;
        }

        h1, h2, h3 {
            margin-top: 0;
        }

        .user {
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            margin: 1rem 0;
            padding: 1.25rem;
        }

        .relationship {
            margin-top: 1.25rem;
        }

        .create-post {
            background: #f9fafb;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            margin-top: 1.25rem;
            padding: 1.25rem;
        }

        .field {
            margin: 1rem 0;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.35rem;
        }

        input,
        textarea {
            border: 1px solid #9ca3af;
            border-radius: 0.25rem;
            box-sizing: border-box;
            font: inherit;
            max-width: 100%;
            padding: 0.55rem;
            width: 32rem;
        }

        textarea {
            min-height: 8rem;
            resize: vertical;
        }

        .muted {
            color: #6b7280;
        }

        .status {
            color: #166534;
        }

        .error {
            color: #b91c1c;
        }

        button {
            background: #1f2937;
            border: 0;
            border-radius: 0.25rem;
            color: white;
            cursor: pointer;
            padding: 0.65rem 1rem;
        }
    </style>
</head>
<body>
    <main>
        <h1>Users and Relationships</h1>
        <p class="muted">Guest access — you can view your own account and records.</p>

        @if (session('status'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif

        <section class="create-post">
            <h2>Create a post</h2>
            <form method="POST" action="{{ route('posts.store') }}" data-prevent-double-submit>
                @csrf
                <div class="field">
                    <label for="title">Title</label>
                    <input id="title" name="title" value="{{ old('title') }}" required maxlength="255">
                    @error('title')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="field">
                    <label for="body">Post content</label>
                    <textarea id="body" name="body" required maxlength="5000">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit">Publish post</button>
            </form>
        </section>

        <h2>Your account</h2>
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

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Log out</button>
        </form>
    </main>
    <script>
        document.querySelectorAll('form[data-prevent-double-submit]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (event.submitter instanceof HTMLButtonElement) {
                    event.submitter.disabled = true;
                    event.submitter.textContent = 'Publishing...';
                }
            });
        });
    </script>
</body>
</html>
