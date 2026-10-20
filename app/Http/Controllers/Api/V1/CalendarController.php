<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\CalendarController as WebCalendarController;
use App\Http\Requests\Api\V1\CalendarEventRequest;
use App\Http\Resources\V1\CalendarEventResource;
use App\Models\CalendarEvent;
use App\Support\Api\ApiResponse;
use App\Support\NurseryCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Nursery calendar. Writes (custom reminders only) run through the web CalendarController.
 */
class CalendarController extends ApiController
{
    /**
     * The same month the website calendar shows: the nursery's own reminders plus the
     * automatic ones (funding expiry, 27 month reviews, staff documents, policy reviews,
     * fire drills, safeguarding follow-ups, outings). Automatic items have `id` null and
     * `source` "automatic"; they can't be edited, completed or deleted.
     * Query: month (Y-m, default current month).
     */
    public function index(Request $request, NurseryCalendar $calendar)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $start = Carbon::createFromFormat('Y-m-d', ($request->input('month') ?: now()->format('Y-m')) . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        $nurseryId = $this->nursery()->id;
        $events = $calendar->events($nurseryId, $start, $end);

        $manual = CalendarEvent::query()
            ->where('nursery_id', $nurseryId)
            ->whereIn('id', $events->where('source', 'manual')->pluck('id'))
            ->get()
            ->keyBy('id');

        $items = $events->map(fn (array $event) => $event['source'] === 'manual' && $manual->has($event['id'])
            ? (new CalendarEventResource($manual->get($event['id'])))->resolve($request)
            : [
                'id' => null,
                'key' => $event['key'],
                'source' => 'automatic',
                'title' => $event['title'],
                'starts_on' => optional($event['date'])->toDateString(),
                'ends_on' => optional($event['end_date'])->toDateString(),
                'priority' => $event['priority'],
                'category' => $event['category'],
                'description' => $event['description'],
                'link_url' => $event['url'],
                'reminder_days_before' => null,
                'completed' => (bool) $event['completed'],
                'completed_at' => null,
                'created_by' => null,
            ])->values();

        return ApiResponse::list($items, null, 'OK', ['month' => $start->format('Y-m')]);
    }

    public function show(CalendarEvent $event)
    {
        $this->ensureOwns($event);

        return ApiResponse::success(new CalendarEventResource($event));
    }

    public function store(CalendarEventRequest $request)
    {
        $nurseryId = $this->nursery()->id;
        $lastId = (int) CalendarEvent::where('nursery_id', $nurseryId)->max('id');

        $this->forwarder()->call(WebCalendarController::class, 'store', $request->validated());

        $event = CalendarEvent::where('nursery_id', $nurseryId)->where('id', '>', $lastId)->latest('id')->firstOrFail();

        return ApiResponse::created(new CalendarEventResource($event), 'Calendar reminder added.');
    }

    public function update(CalendarEventRequest $request, CalendarEvent $event)
    {
        $this->ensureOwns($event);
        $this->forwarder()->call(WebCalendarController::class, 'update', $request->validated(), [], [$event], [], 'PUT');

        return ApiResponse::success(new CalendarEventResource($event->fresh()), 'Calendar reminder updated.');
    }

    public function toggleComplete(CalendarEvent $event)
    {
        $this->ensureOwns($event);
        $this->forwarder()->call(WebCalendarController::class, 'toggleComplete', [], [], [$event], [], 'PATCH');

        return ApiResponse::success(new CalendarEventResource($event->fresh()), 'Calendar reminder updated.');
    }

    public function destroy(CalendarEvent $event)
    {
        $this->ensureOwns($event);
        $this->forwarder()->call(WebCalendarController::class, 'destroy', [], [], [$event], [], 'DELETE');

        return ApiResponse::success(null, 'Calendar reminder deleted.');
    }

    private function ensureOwns(CalendarEvent $event): void
    {
        abort_unless((int) $event->nursery_id === $this->nursery()->id, 404);
    }
}
