<?php

namespace App\Http\Controllers;

use App\Models\LabelCustomization;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomizeLabelsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $rooms = $roomsQuery->get();

        $selectedRoomId = (int) ($request->get('room_id') ?: 0);
        if (!$selectedRoomId || !$rooms->contains('id', $selectedRoomId)) {
            $selectedRoomId = (int) ($rooms->first()?->id ?? 0);
        }

        $actionKey = $request->get('action') ?: 'bottle';
        // Only a subset is implemented right now.
        if (!in_array($actionKey, ['bottle', 'activity', 'solid', 'mood', 'milestone', 'health', 'cup', 'bath', 'need', 'behavior'], true)) {
            $actionKey = 'bottle';
        }

        $defaults = $this->defaultFor($actionKey);

        $row = LabelCustomization::where('nursery_id', $nursery->id)
            ->where('room_id', $selectedRoomId)
            ->where('action_key', $actionKey)
            ->first();

        $title = $row?->title ?: $defaults['title'];
        $labels = is_array($row?->labels) && !empty($row?->labels) ? $row->labels : $defaults['labels'];

        return view('customize_labels', [
            'rooms' => $rooms,
            'selectedRoomId' => $selectedRoomId,
            'actionKey' => $actionKey,
            'title' => $title,
            'labels' => $labels,
        ]);
    }

    public function save(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'action' => ['required', 'in:bottle,activity,solid,mood,milestone,health,cup,bath,need,behavior'],
            'title' => ['nullable', 'string', 'max:100'],
            'labels' => ['nullable', 'array'],
            'labels.*' => ['nullable', 'string', 'max:50'],
            'solid_titles' => ['nullable', 'array'],
            'solid_titles.*' => ['nullable', 'string', 'max:50'],
            'solid_messages' => ['nullable', 'array'],
            'solid_messages.*' => ['nullable', 'string', 'max:200'],
            'mood_titles' => ['nullable', 'array'],
            'mood_titles.*' => ['nullable', 'string', 'max:50'],
            'mood_messages' => ['nullable', 'array'],
            'mood_messages.*' => ['nullable', 'string', 'max:200'],
            'milestone_titles' => ['nullable', 'array'],
            'milestone_titles.*' => ['nullable', 'string', 'max:50'],
            'milestone_messages' => ['nullable', 'array'],
            'milestone_messages.*' => ['nullable', 'string', 'max:200'],
            'health_titles' => ['nullable', 'array'],
            'health_titles.*' => ['nullable', 'string', 'max:50'],
            'health_messages' => ['nullable', 'array'],
            'health_messages.*' => ['nullable', 'string', 'max:200'],
            'behavior_titles' => ['nullable', 'array'],
            'behavior_titles.*' => ['nullable', 'string', 'max:50'],
            'behavior_colors' => ['nullable', 'array'],
            'behavior_colors.*' => ['nullable', 'string', 'max:20'],
            'apply_all_rooms' => ['nullable', 'in:1'],
            'copy_room_ids' => ['nullable', 'array'],
            'copy_room_ids.*' => ['integer', 'exists:rooms,id'],
        ]);

        $roomsQuery = Room::where('nursery_id', $nursery->id);
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $allowedRoomIds = $roomsQuery->pluck('id')->all();

        $roomId = (int) $validated['room_id'];
        if (!in_array($roomId, $allowedRoomIds, true)) {
            abort(403);
        }

        $actionKey = $validated['action'];
        $defaults = $this->defaultFor($actionKey);
        $title = trim((string) ($validated['title'] ?? '')) ?: $defaults['title'];

        $labels = [];
        if ($actionKey === 'solid') {
            $titles = $validated['solid_titles'] ?? [];
            $messages = $validated['solid_messages'] ?? [];
            $rows = [];
            $seen = [];
            $count = max(count($titles), count($messages));
            for ($i = 0; $i < $count; $i++) {
                $t = trim((string) ($titles[$i] ?? ''));
                $m = trim((string) ($messages[$i] ?? ''));
                if ($t === '' && $m === '') {
                    continue;
                }
                if ($t === '') {
                    // Avoid empty labels in the UI.
                    continue;
                }
                if ($m === '') {
                    $m = '<name> ate ' . $t;
                }
                $key = mb_strtolower($t);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $rows[] = ['title' => $t, 'message' => $m];
            }
            $labels = $rows;
            if (empty($labels)) {
                $labels = $defaults['labels'];
            }
        } elseif ($actionKey === 'mood') {
            $titles = $validated['mood_titles'] ?? [];
            $messages = $validated['mood_messages'] ?? [];
            $rows = [];
            $seen = [];
            $count = max(count($titles), count($messages));
            for ($i = 0; $i < $count; $i++) {
                $t = trim((string) ($titles[$i] ?? ''));
                $m = trim((string) ($messages[$i] ?? ''));
                if ($t === '' && $m === '') {
                    continue;
                }
                if ($t === '') {
                    continue;
                }
                if ($m === '') {
                    $m = '<name> is ' . $t;
                }
                $key = mb_strtolower($t);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $rows[] = ['title' => $t, 'message' => $m];
            }
            $labels = $rows;
            if (empty($labels)) {
                $labels = $defaults['labels'];
            }
        } elseif ($actionKey === 'milestone') {
            $titles = $validated['milestone_titles'] ?? [];
            $messages = $validated['milestone_messages'] ?? [];
            $rows = [];
            $seen = [];
            $count = max(count($titles), count($messages));
            for ($i = 0; $i < $count; $i++) {
                $t = trim((string) ($titles[$i] ?? ''));
                $m = trim((string) ($messages[$i] ?? ''));
                if ($t === '' && $m === '') {
                    continue;
                }
                if ($t === '') {
                    continue;
                }
                if ($m === '') {
                    $m = '<name> ' . strtolower($t);
                }
                $key = mb_strtolower($t);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $rows[] = ['title' => $t, 'message' => $m];
            }
            $labels = $rows;
            if (empty($labels)) {
                $labels = $defaults['labels'];
            }
        } elseif ($actionKey === 'health') {
            $titles = $validated['health_titles'] ?? [];
            $messages = $validated['health_messages'] ?? [];
            $rows = [];
            $seen = [];
            $count = max(count($titles), count($messages));
            for ($i = 0; $i < $count; $i++) {
                $t = trim((string) ($titles[$i] ?? ''));
                $m = trim((string) ($messages[$i] ?? ''));
                if ($t === '' && $m === '') {
                    continue;
                }
                if ($t === '') {
                    continue;
                }
                if ($m === '') {
                    // Health entries usually read like "<name> has a runny nose".
                    $m = '<name> ' . (str_starts_with(strtolower($t), 'has ') ? $t : ('has ' . strtolower($t)));
                }
                $key = mb_strtolower($t);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $rows[] = ['title' => $t, 'message' => $m];
            }
            $labels = $rows;
            if (empty($labels)) {
                $labels = $defaults['labels'];
            }
        } elseif ($actionKey === 'behavior') {
            $titles = $validated['behavior_titles'] ?? [];
            $colors = $validated['behavior_colors'] ?? [];
            $rows = [];
            $seen = [];
            $count = max(count($titles), count($colors));
            for ($i = 0; $i < $count; $i++) {
                $t = trim((string) ($titles[$i] ?? ''));
                $c = trim((string) ($colors[$i] ?? ''));
                if ($t === '') {
                    continue;
                }
                $key = mb_strtolower($t);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                if ($c === '') {
                    $c = '#94a3b8';
                }
                $rows[] = ['title' => $t, 'color' => $c];
            }
            $labels = $rows;
            if (empty($labels)) {
                $labels = $defaults['labels'];
            }
        } else {
            $labels = array_values(array_filter(array_map(function ($value) {
                $value = trim((string) $value);
                return $value !== '' ? $value : null;
            }, $validated['labels'] ?? [])));
            // Preserve ordering while de-duplicating.
            $seen = [];
            $labels = array_values(array_filter($labels, function ($label) use (&$seen) {
                if (isset($seen[$label])) {
                    return false;
                }
                $seen[$label] = true;
                return true;
            }));
            if (empty($labels)) {
                $labels = $defaults['labels'];
            }
        }

        $applyAll = ($validated['apply_all_rooms'] ?? null) === '1';
        $copyRoomIds = array_values(array_unique(array_map('intval', $validated['copy_room_ids'] ?? [])));
        $copyRoomIds = array_values(array_intersect($copyRoomIds, array_map('intval', $allowedRoomIds)));

        $targetRoomIds = [$roomId];
        if ($applyAll) {
            $targetRoomIds = array_values(array_map('intval', $allowedRoomIds));
        } elseif (!empty($copyRoomIds)) {
            // Always save the source room too so it remains consistent.
            $targetRoomIds = array_values(array_unique(array_merge([$roomId], $copyRoomIds)));
        }

        foreach ($targetRoomIds as $targetRoomId) {
            LabelCustomization::updateOrCreate(
                [
                    'nursery_id' => $nursery->id,
                    'room_id' => $targetRoomId,
                    'action_key' => $actionKey,
                ],
                [
                    'title' => $title,
                    'labels' => $labels,
                ]
            );
        }

        return redirect()
            ->route('labels.customize', ['room_id' => $roomId, 'action' => $actionKey])
            ->with('status', 'Saved.');
    }

    public function bottleData(Request $request)
    {
        return $this->labelsData($request, 'bottle');
    }

    public function activityData(Request $request)
    {
        return $this->labelsData($request, 'activity');
    }

    public function solidData(Request $request)
    {
        return $this->labelsData($request, 'solid');
    }

    public function moodData(Request $request)
    {
        return $this->labelsData($request, 'mood');
    }

    public function milestoneData(Request $request)
    {
        return $this->labelsData($request, 'milestone');
    }

    public function healthData(Request $request)
    {
        return $this->labelsData($request, 'health');
    }

    public function cupData(Request $request)
    {
        return $this->labelsData($request, 'cup');
    }

    public function bathData(Request $request)
    {
        return $this->labelsData($request, 'bath');
    }

    public function needData(Request $request)
    {
        return $this->labelsData($request, 'need');
    }

    public function behaviorData(Request $request)
    {
        return $this->labelsData($request, 'behavior');
    }

    private function labelsData(Request $request, string $actionKey)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);

        $roomId = (int) ($request->get('room_id') ?: 0);
        $roomsQuery = Room::where('nursery_id', $nursery->id);
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $allowedRoomIds = $roomsQuery->pluck('id')->all();
        if ($roomId && !in_array($roomId, $allowedRoomIds, true)) {
            abort(403);
        }
        if (!$roomId) {
            $roomId = (int) ($roomsQuery->orderBy('name')->value('id') ?? 0);
        }

        $defaults = $this->defaultFor($actionKey);
        $row = LabelCustomization::where('nursery_id', $nursery->id)
            ->where('room_id', $roomId)
            ->where('action_key', $actionKey)
            ->first();

        $title = $row?->title ?: $defaults['title'];
        $labels = is_array($row?->labels) && !empty($row?->labels) ? $row->labels : $defaults['labels'];

        return response()->json([
            'title' => $title,
            'labels' => array_values($labels),
        ]);
    }

    private function defaultFor(string $actionKey): array
    {
        if ($actionKey === 'bottle') {
            return [
                'title' => 'Bottle',
                'labels' => ['Milk', 'Formula', 'Water', 'Juice'],
            ];
        }
        if ($actionKey === 'activity') {
            return [
                'title' => 'Activity',
                'labels' => [
                    'Playing Alone',
                    'Playing with Others',
                    'Tummy time',
                    'Crawling',
                    'Walking',
                    'Rolling over',
                    'Sitting',
                    'Standing',
                    'At the park',
                    'Walk in the stroller',
                    'Playing in the sandbox',
                    'Watching a movie',
                    'Watching TV',
                    'Listening to music',
                    'Listening to a story',
                    'Having a bath',
                    'Brushing teeth',
                ],
            ];
        }
        if ($actionKey === 'solid') {
            return [
                'title' => 'Solid',
                'labels' => [
                    ['title' => 'Ate Food', 'message' => '<name> ate Food'],
                    ['title' => 'Ate Snack', 'message' => '<name> ate a snack'],
                    ['title' => 'Refused food', 'message' => '<name> refused food'],
                    ['title' => 'Cereal', 'message' => '<name> ate cereal'],
                    ['title' => 'Fruit', 'message' => '<name> ate fruits'],
                    ['title' => 'Dessert', 'message' => '<name> ate dessert'],
                    ['title' => 'Veggie', 'message' => '<name> ate veggies'],
                    ['title' => 'Meat', 'message' => '<name> ate meat'],
                ],
            ];
        }
        if ($actionKey === 'mood') {
            return [
                'title' => 'Mood',
                'labels' => [
                    ['title' => 'Happy', 'message' => '<name> is happy'],
                    ['title' => 'Smiling', 'message' => '<name> is Smiling'],
                    ['title' => 'Laughing', 'message' => '<name> is Laughing'],
                    ['title' => 'Playful', 'message' => '<name> is Playful'],
                    ['title' => 'Cooing', 'message' => '<name> is Cooing'],
                    ['title' => 'Staring', 'message' => '<name> is Staring'],
                    ['title' => 'Curious', 'message' => '<name> is Curious'],
                    ['title' => 'Sad', 'message' => '<name> is Sad'],
                    ['title' => 'Crying', 'message' => '<name> is Crying'],
                ],
            ];
        }
        if ($actionKey === 'milestone') {
            return [
                'title' => 'Milestone',
                'labels' => [
                    ['title' => 'Born', 'message' => '<name> is born'],
                    ['title' => 'Smiles', 'message' => '<name> smiles'],
                    ['title' => 'Rolls over', 'message' => '<name> rolls over'],
                    ['title' => 'Grabs', 'message' => '<name> grabs'],
                    ['title' => 'Plays peekaboo', 'message' => '<name> plays peekaboo'],
                    ['title' => 'Sits up', 'message' => '<name> sits up'],
                    ['title' => 'Crawls', 'message' => '<name> crawls'],
                    ['title' => 'First tooth', 'message' => '<name> had <his> first tooth'],
                    ['title' => 'First word', 'message' => '<name> says <his> first word'],
                    ['title' => 'Claps his hands', 'message' => '<name> claps <his> hands'],
                    ['title' => 'Waves Bye-Bye', 'message' => '<name> waves Bye-Bye'],
                ],
            ];
        }
        if ($actionKey === 'health') {
            return [
                'title' => 'Health',
                'labels' => [
                    ['title' => 'Coughing', 'message' => '<name> is coughing'],
                    ['title' => 'Runny nose', 'message' => '<name> has a runny nose'],
                    ['title' => 'Stuffy nose', 'message' => '<name> has a stuffy nose'],
                    ['title' => 'Vomit', 'message' => '<name> vomited'],
                    ['title' => 'Pink eye', 'message' => '<name> has pink eye'],
                    ['title' => 'Fever', 'message' => '<name> has fever'],
                    ['title' => 'Wheezing', 'message' => '<name> is wheezing'],
                    ['title' => 'Itching', 'message' => '<name> is itching'],
                    ['title' => 'Drooling', 'message' => '<name> is drooling'],
                    ['title' => 'Diarrhea', 'message' => '<name> has diarrhea'],
                    ['title' => 'Skin rash', 'message' => '<name> has a skin rash'],
                    ['title' => 'Scratching', 'message' => '<name> is scratching'],
                    ['title' => 'Teething', 'message' => '<name> is teething'],
                    ['title' => 'Congestion', 'message' => '<name> is congested'],
                ],
            ];
        }
        if ($actionKey === 'cup') {
            return [
                'title' => 'Cup',
                'labels' => ['Milk', 'Water', 'Juice'],
            ];
        }
        if ($actionKey === 'bath') {
            return [
                'title' => 'Bath',
                'labels' => ['Hair wash', 'Ear cleaning', 'Cut nails', 'Tooth brushing'],
            ];
        }
        if ($actionKey === 'need') {
            return [
                'title' => 'Need',
                'labels' => [
                    'Milk',
                    'Formula',
                    'Nappies',
                    'Blanket',
                    'Bib',
                    'Clothes',
                    'Nappy Cream',
                    'Pacifier',
                    'Blankie',
                    'Sunblock',
                    'Hat',
                ],
            ];
        }
        if ($actionKey === 'behavior') {
            return [
                'title' => 'Behaviour',
                'labels' => [
                    ['title' => 'Uh-oh!', 'color' => '#ef4444'],
                    ['title' => 'Warning', 'color' => '#f97316'],
                    ['title' => 'Good', 'color' => '#22c55e'],
                    ['title' => 'Excellent', 'color' => '#7c3aed'],
                ],
            ];
        }

        return [
            'title' => ucfirst($actionKey),
            'labels' => [],
        ];
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }
}
