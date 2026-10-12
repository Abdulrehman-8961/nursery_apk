<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Support\NurseryCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CalendarController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request, NurseryCalendar $calendar)
    {
        $nursery = $this->nursery();
        try { $month = Carbon::parse($request->query('month', now()->format('Y-m') . '-01'))->startOfMonth(); } catch (\Throwable $e) { $month = now()->startOfMonth(); }
        $events = $calendar->events($nursery->id, $month->copy()->startOfMonth(), $month->copy()->endOfMonth());
        $manualEvents = CalendarEvent::query()->where('nursery_id', $nursery->id)->whereBetween('starts_on', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->orderBy('starts_on')->get();
        $stats = ['high' => $events->where('priority', 'high')->where('completed', false)->count(), 'medium' => $events->where('priority', 'medium')->where('completed', false)->count(), 'low' => $events->where('priority', 'low')->where('completed', false)->count(), 'total' => $events->count()];

        return view('calendar.index', compact('nursery', 'month', 'events', 'manualEvents', 'stats'));
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        CalendarEvent::create(array_merge($this->validated($request), ['nursery_id' => $nursery->id, 'created_by' => Auth::id()]));
        return back()->with('status', 'Calendar reminder added.');
    }

    public function edit(CalendarEvent $event)
    {
        $nursery = $this->nursery();
        $this->authorizeEvent($event, $nursery->id);
        return view('calendar.edit', compact('nursery', 'event'));
    }

    public function update(Request $request, CalendarEvent $event)
    {
        $nursery = $this->nursery();
        $this->authorizeEvent($event, $nursery->id);
        $event->update($this->validated($request));
        return redirect()->route('calendar.index', ['month' => $event->starts_on->format('Y-m')])->with('status', 'Calendar reminder updated.');
    }

    public function toggleComplete(CalendarEvent $event)
    {
        $nursery = $this->nursery();
        $this->authorizeEvent($event, $nursery->id);
        $event->update(['completed_at' => $event->completed_at ? null : now()]);
        return back()->with('status', $event->completed_at ? 'Reminder completed.' : 'Reminder reopened.');
    }

    public function destroy(CalendarEvent $event)
    {
        $nursery = $this->nursery();
        $this->authorizeEvent($event, $nursery->id);
        $event->delete();
        return back()->with('status', 'Calendar reminder removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'priority' => ['required', Rule::in(['high', 'medium', 'low'])],
            'category' => ['required', Rule::in(['general', 'compliance', 'funding', 'child_review', 'fire_safety', 'outing'])],
            'description' => ['nullable', 'string', 'max:3000'],
            'link_url' => ['nullable', 'string', 'max:1000'],
            'reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);
    }

    private function nursery()
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);
        return $nursery;
    }

    private function authorizeEvent(CalendarEvent $event, int $nurseryId): void
    {
        abort_unless((int) $event->nursery_id === $nurseryId, 403);
    }
}
