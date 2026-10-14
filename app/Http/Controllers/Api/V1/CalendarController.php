<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\CalendarController as WebCalendarController;
use App\Http\Requests\Api\V1\CalendarEventRequest;
use App\Http\Resources\V1\CalendarEventResource;
use App\Models\CalendarEvent;
use App\Support\Api\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Nursery calendar reminders (custom events). Writes run through the web CalendarController.
 */
class CalendarController extends ApiController
{
    /**
     * Query: month (Y-m, default current month).
     */
    public function index(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $start = Carbon::createFromFormat('Y-m-d', ($request->input('month') ?: now()->format('Y-m')) . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        $events = CalendarEvent::query()
            ->where('nursery_id', $this->nursery()->id)
            ->where('starts_on', '<=', $end->toDateString())
            ->where(fn ($query) => $query
                ->where('starts_on', '>=', $start->toDateString())
                ->orWhere('ends_on', '>=', $start->toDateString()))
            ->orderBy('starts_on')
            ->get();

        return ApiResponse::list($events, CalendarEventResource::class, 'OK', ['month' => $start->format('Y-m')]);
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
