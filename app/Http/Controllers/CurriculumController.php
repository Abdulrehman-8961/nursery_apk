<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\Room;
use Illuminate\Support\Facades\Auth;

class CurriculumController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function areas()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $lessonPlans = LessonPlan::query()
            ->with(['rooms:id,name', 'courses:id,lesson_plan_id'])
            ->where('nursery_id', $nursery->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rooms = Room::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $areas = [
            'Prime areas' => [
                'Communication and language',
                'Physical development',
                'Personal, social and emotional development',
            ],
            'Specific areas' => [
                'Literacy',
                'Mathematics',
                'Understanding the world',
                'Expressive arts and design',
            ],
        ];
        $areaGuidance = [
            'Communication and language' => 'Listening, attention, understanding, and speaking evidence.',
            'Physical development' => 'Gross motor, fine motor, movement, health, and self-care evidence.',
            'Personal, social and emotional development' => 'Self-regulation, relationships, confidence, and routines.',
            'Literacy' => 'Comprehension, word reading, mark making, and early writing.',
            'Mathematics' => 'Number, numerical patterns, shape, space, and problem solving.',
            'Understanding the world' => 'People, communities, nature, technology, and past/present links.',
            'Expressive arts and design' => 'Creating with materials, imaginative play, music, dance, and performance.',
        ];

        return view('curriculum.areas', compact('nursery', 'lessonPlans', 'rooms', 'areas', 'areaGuidance'));
    }

    public function folders()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $folders = LessonPlan::query()
            ->with(['rooms:id,name', 'courses:id,lesson_plan_id,name'])
            ->where('nursery_id', $nursery->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $stats = [
            'folders' => $folders->count(),
            'subfolders' => $folders->sum(fn (LessonPlan $folder) => $folder->courses->count()),
            'room_links' => $folders->sum(fn (LessonPlan $folder) => $folder->rooms->count()),
            'files' => $folders->sum(fn (LessonPlan $folder) => count($folder->uploaded_files ?? [])),
        ];

        return view('curriculum.folders', compact('nursery', 'folders', 'stats'));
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
