<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in</title>
    <style>
        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            background:
                radial-gradient(circle at 16% 21%, rgba(129, 143, 248, 0.35), transparent 25rem),
                radial-gradient(circle at 85% 80%, rgba(56, 189, 248, 0.28), transparent 25rem),
                linear-gradient(135deg, #eef2ff 0%, #f8fafc 50%, #e0f2fe 100%);
            padding: 1.5rem;
        }

        .login-card {
            width: 100%;
            max-width: 26rem;
            padding: 2.25rem 3.75rem 2.25rem;
            border: 1px solid #d1d5db;
            border-radius: 0.125rem;
            background: #fff;
            box-shadow: 0 1.25rem 2.5rem rgba(15, 23, 42, 0.12);
        }

        .login-card h1 {
            margin: 0 0 1.25rem;
            font-size: 2.25rem;
            line-height: 1.1;
            text-align: center;
        }

        .field { margin: 0 0 1.25rem; }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 1.125rem;
            font-weight: 700;
        }

        input {
            width: 100%;
            height: 2.75rem;
            border: 1px solid #9ca3af;
            border-radius: 0.25rem;
            padding: 0.65rem 0.75rem;
            font: inherit;
            color: #111827;
        }

        input:focus {
            border-color: #2563eb;
            outline: 2px solid rgba(37, 99, 235, 0.25);
            outline-offset: 1px;
        }

        button {
            border: 0;
            border-radius: 0.25rem;
            background: #111827;
            color: #fff;
            cursor: pointer;
            padding: 0.75rem 1.25rem;
            font: inherit;
        }

        button:disabled { cursor: wait; opacity: 0.7; }

        .error { margin: 0.5rem 0 0; color: #b91c1c; }

        .register-text { margin: 1.25rem 0 0; font-size: 1.125rem; }
        .register-text a { color: #5638ff; }

        @media (max-width: 30rem) {
            .login-card { padding: 2rem 1.5rem; }
        }
    </style>
</head>
<body>
    <main class="login-card">
        <h1>Log in</h1>
        <form method="POST" action="{{ route('login.store') }}" data-prevent-double-submit>
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@gmail.com" required autocomplete="email" autofocus>
                @error('email')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" placeholder="********" required autocomplete="current-password">
                @error('password')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit">Log in</button>
        </form>
        <p class="register-text">Need an account? <a href="{{ route('register') }}">Register</a></p>
    </main>
    <script>
        document.querySelectorAll('form[data-prevent-double-submit]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (event.submitter instanceof HTMLButtonElement) {
                    event.submitter.disabled = true;
                    event.submitter.textContent = 'Please wait...';
                }
            });
        });
    </script>
</body>
</html>
