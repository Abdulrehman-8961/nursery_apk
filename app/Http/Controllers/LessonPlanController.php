<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\LessonPlanCourse;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LessonPlanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $plans = LessonPlan::with(['rooms:id,name'])
            ->where('nursery_id', $nursery->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('lesson_plans.index', compact('plans'));
    }

    public function create()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $rooms = $roomsQuery->get();

        $frameworks = $this->frameworkOptions();
        $learningAreas = $this->learningAreaOptions();

        return view('lesson_plans.create', compact('rooms', 'frameworks', 'learningAreas'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'learning_framework' => ['nullable', 'string', 'max:120'],
            'learning_areas' => ['nullable', 'array'],
            'learning_areas.*' => ['string', 'max:120'],
            'curriculum_files' => ['nullable', 'array'],
            'curriculum_files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif,doc,docx,xls,xlsx'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:rooms,id'],
        ]);

        $roomsQuery = Room::where('nursery_id', $nursery->id);
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $allowedRoomIds = $roomsQuery->pluck('id')->all();

        $roomIds = array_values(array_unique(array_map('intval', $validated['room_ids'] ?? [])));
        $roomIds = array_values(array_intersect($roomIds, array_map('intval', $allowedRoomIds)));

        $maxOrder = (int) LessonPlan::where('nursery_id', $nursery->id)->max('sort_order');

        $plan = LessonPlan::create([
            'nursery_id' => $nursery->id,
            'user_id' => $user->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'learning_framework' => $validated['learning_framework'] ?? null,
            'learning_areas' => $this->normalizeLearningAreas($validated['learning_areas'] ?? []),
            'uploaded_files' => $this->storeCurriculumFiles($request),
            'sort_order' => $maxOrder + 1,
        ]);

        $plan->rooms()->sync($roomIds);

        return redirect()->route('lesson-plans.index')->with('status', 'Curriculum folder created.');
    }

    public function show(LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }

        $lessonPlan->load(['rooms:id,name', 'user:id,name,email']);

        return view('lesson_plans.show', ['plan' => $lessonPlan]);
    }

    public function edit(LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }

        $roomsQuery = Room::where('nursery_id', $nursery->id)->orderBy('name');
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $rooms = $roomsQuery->get();

        $frameworks = $this->frameworkOptions();
        $learningAreas = $this->learningAreaOptions();

        $lessonPlan->load(['rooms:id', 'courses']);
        $selectedRoomIds = $lessonPlan->rooms->pluck('id')->map(fn ($id) => (int) $id)->all();

        return view('lesson_plans.edit', [
            'plan' => $lessonPlan,
            'rooms' => $rooms,
            'frameworks' => $frameworks,
            'learningAreas' => $learningAreas,
            'selectedRoomIds' => $selectedRoomIds,
        ]);
    }

    public function update(Request $request, LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'learning_framework' => ['nullable', 'string', 'max:120'],
            'learning_areas' => ['nullable', 'array'],
            'learning_areas.*' => ['string', 'max:120'],
            'curriculum_files' => ['nullable', 'array'],
            'curriculum_files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif,doc,docx,xls,xlsx'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:rooms,id'],
        ]);

        $roomsQuery = Room::where('nursery_id', $nursery->id);
        if ($user->role === 'staff') {
            $roomsQuery->whereIn('id', $user->rooms()->pluck('rooms.id'));
        }
        $allowedRoomIds = $roomsQuery->pluck('id')->all();

        $roomIds = array_values(array_unique(array_map('intval', $validated['room_ids'] ?? [])));
        $roomIds = array_values(array_intersect($roomIds, array_map('intval', $allowedRoomIds)));

        $lessonPlan->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'learning_framework' => $validated['learning_framework'] ?? null,
            'learning_areas' => $this->normalizeLearningAreas($validated['learning_areas'] ?? []),
            'uploaded_files' => array_values(array_merge($lessonPlan->uploaded_files ?? [], $this->storeCurriculumFiles($request))),
        ]);

        $lessonPlan->rooms()->sync($roomIds);

        return redirect()->route('lesson-plans.edit', $lessonPlan)->with('status', 'Curriculum folder saved.');
    }

    public function destroy(LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($lessonPlan->uploaded_files ?? [] as $file) {
            $this->deleteUpload($file['path'] ?? null);
        }

        $lessonPlan->delete();

        return redirect()->route('lesson-plans.index')->with('status', 'Curriculum folder deleted.');
    }

    public function downloadAttachment(LessonPlan $lessonPlan, int $index)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }

        $file = ($lessonPlan->uploaded_files ?? [])[$index] ?? null;
        $path = $file['path'] ?? null;
        if (!$path) {
            abort(404);
        }

        $fullPath = public_path($path);
        if (!is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $file['original_name'] ?? basename($fullPath));
    }

    public function storeCourse(Request $request, LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $maxOrder = (int) LessonPlanCourse::where('lesson_plan_id', $lessonPlan->id)->max('sort_order');

        $course = LessonPlanCourse::create([
            'lesson_plan_id' => $lessonPlan->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $maxOrder + 1,
        ]);

        return response()->json([
            'id' => $course->id,
            'message' => 'Course added.',
            'html' => view('lesson_plans.partials.course_row', ['course' => $course])->render(),
        ]);
    }

    public function updateCourse(Request $request, LessonPlan $lessonPlan, LessonPlanCourse $course)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }
        if ((int) $course->lesson_plan_id !== (int) $lessonPlan->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $course->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'id' => $course->id,
            'message' => 'Course updated.',
            'html' => view('lesson_plans.partials.course_row', ['course' => $course])->render(),
        ]);
    }

    public function destroyCourse(Request $request, LessonPlan $lessonPlan, LessonPlanCourse $course)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }
        if ((int) $course->lesson_plan_id !== (int) $lessonPlan->id) {
            abort(404);
        }

        $course->delete();

        return response()->json(['message' => 'Course deleted.']);
    }

    public function reorder(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:lesson_plans,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ordered_ids'])));
        if (empty($ids)) {
            return response()->json(['message' => 'No rows.'], 422);
        }

        $allowed = LessonPlan::where('nursery_id', $nursery->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Ensure no cross-nursery ids slipped in.
        if (count($allowed) !== count($ids)) {
            abort(403);
        }

        foreach ($ids as $idx => $id) {
            LessonPlan::where('nursery_id', $nursery->id)->where('id', $id)->update([
                'sort_order' => $idx + 1,
            ]);
        }

        return response()->json(['message' => 'Reordered.']);
    }

    public function reorderCourses(Request $request, LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if ($lessonPlan->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:lesson_plan_courses,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ordered_ids'])));
        if (empty($ids)) {
            return response()->json(['message' => 'No rows.'], 422);
        }

        $allowed = LessonPlanCourse::where('lesson_plan_id', $lessonPlan->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($allowed) !== count($ids)) {
            abort(403);
        }

        foreach ($ids as $idx => $id) {
            LessonPlanCourse::where('lesson_plan_id', $lessonPlan->id)->where('id', $id)->update([
                'sort_order' => $idx + 1,
            ]);
        }

        return response()->json(['message' => 'Reordered.']);
    }

    private function frameworkOptions(): array
    {
        // Hard-coded for now. Later we can store frameworks per nursery or load from DB.
        return [
            'EYFS 7 areas of learning',
            "Arizona's Developmental Guidelines (Infant and Toddler)",
            'Montessori (0-6 years old)',
        ];
    }

    private function learningAreaOptions(): array
    {
        return [
            'Communication and language',
            'Physical development',
            'Personal, social and emotional development',
            'Literacy',
            'Mathematics',
            'Understanding the world',
            'Expressive arts and design',
        ];
    }

    private function normalizeLearningAreas(array $areas): array
    {
        $allowed = $this->learningAreaOptions();

        return collect($areas)
            ->map(fn ($area) => trim((string) $area))
            ->filter(fn ($area) => in_array($area, $allowed, true))
            ->unique()
            ->values()
            ->all();
    }

    private function storeCurriculumFiles(Request $request): array
    {
        $stored = [];
        foreach ($request->file('curriculum_files', []) as $file) {
            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getClientMimeType();
            $size = $file->getSize();
            $extension = $file->getClientOriginalExtension() ?: 'bin';
            $destination = public_path('uploads/curriculum-folders');

            if (!is_dir($destination)) {
                mkdir($destination, 0755, true);
            }

            $filename = 'curriculum_' . Str::random(16) . '.' . $extension;
            $file->move($destination, $filename);

            $stored[] = [
                'path' => 'uploads/curriculum-folders/' . $filename,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'size' => $size,
                'uploaded_at' => now()->toDateTimeString(),
            ];
        }

        return $stored;
    }

    private function deleteUpload(?string $path): void
    {
        if (!$path) {
            return;
        }

        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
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
