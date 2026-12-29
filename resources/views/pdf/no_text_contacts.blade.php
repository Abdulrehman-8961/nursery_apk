<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 7px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .flag { color: #b45309; font-weight: bold; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
<div class="wrap">
    @include('partials.nursery_print_header', [
        'nursery' => $nursery,
        'mode' => 'pdf',
        'title' => 'Contacts not receiving texts',
        'meta' => count($contacts) . ' contact(s) - Generated ' . $generatedAt->format('d/m/Y'),
    ])
    <p class="muted">These parent / guardian contacts do not receive text messages. Send them printed copies instead.</p>

    <table>
        <thead>
            <tr><th>Child</th><th>Room</th><th>Contact</th><th>Name</th><th>Phone</th></tr>
        </thead>
        <tbody>
            @forelse ($contacts as $contact)
                <tr>
                    <td>{{ $contact['child_name'] }}</td>
                    <td>{{ $contact['room'] }}</td>
                    <td>{{ $contact['relationship'] }}</td>
                    <td>{{ $contact['name'] ?: '-' }}</td>
                    <td><span class="flag">&#9888;</span> {{ $contact['phone'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Every contact with a phone number receives text messages.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
