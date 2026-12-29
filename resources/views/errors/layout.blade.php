{{-- Error pages stand alone: no app layout, database or session, so they still show when those fail. --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · NurseryFlow</title>
    <style>
        :root { --primary: #1b6f6a; --primary-dark: #145651; --text: #1f2a2e; --muted: #5f6b70; --bg: #f4f7f6; --card: #ffffff; --line: #dfe7e5; }
        @media (prefers-color-scheme: dark) {
            :root { --text: #e8efed; --muted: #a5b3b0; --bg: #121818; --card: #1b2323; --line: #2c3837; --primary: #3fa59d; --primary-dark: #57b9b1; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px;
               background: var(--bg); color: var(--text); font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .card { width: 100%; max-width: 460px; background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 32px 28px; text-align: center; }
        .brand { font-weight: 700; color: var(--primary); letter-spacing: .2px; margin-bottom: 20px; }
        .code { font-size: 14px; font-weight: 600; color: var(--muted); margin: 0 0 6px; }
        h1 { font-size: 24px; line-height: 1.25; margin: 0 0 10px; }
        p { color: var(--muted); margin: 0 0 24px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        a.btn { display: inline-block; padding: 10px 18px; border-radius: 10px; text-decoration: none; font-weight: 600; }
        a.primary { background: var(--primary); color: #fff; }
        a.primary:hover { background: var(--primary-dark); }
        a.secondary { border: 1px solid var(--line); color: var(--text); }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">NurseryFlow</div>
        <p class="code">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a class="btn primary" href="{{ url('/home') }}">Go to dashboard</a>
            <a class="btn secondary" href="javascript:history.back()">Go back</a>
        </div>
    </main>
</body>
</html>
