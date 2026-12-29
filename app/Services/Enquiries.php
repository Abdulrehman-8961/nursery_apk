<?php

namespace App\Services;

use App\Mail\NewEnquiryMail;
use App\Models\Child;
use App\Models\Enquiry;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/** Section 8: enquiries, waiting list, enrolment and the occupancy forecast. */
class Enquiries
{
    /** The link families use to enquire (made the first time it is needed). */
    public static function formUrl(Nursery $nursery): string
    {
        if (!$nursery->enquiry_form_token) {
            $nursery->forceFill(['enquiry_form_token' => Str::random(32)])->save();
        }

        return route('enquiry-form.show', $nursery->enquiry_form_token);
    }

    public static function rules(int $nurseryId, bool $public = false): array
    {
        return [
            'child_name' => ['required', 'string', 'max:120', \App\Support\SpamName::rule()],
            'child_date_of_birth' => ['nullable', 'date'],
            'parent_name' => ['required', 'string', 'max:120', \App\Support\SpamName::rule()],
            'parent_email' => [$public ? 'required_without:parent_phone' : 'nullable', 'nullable', 'email', 'max:191'],
            'parent_phone' => [$public ? 'required_without:parent_email' : 'nullable', 'nullable', 'string', 'max:40'],
            'preferred_start_date' => ['nullable', 'date'],
            'room_id' => ['nullable', \Illuminate\Validation\Rule::exists('rooms', 'id')->where('nursery_id', $nurseryId)],
            'session_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(Enquiry::SESSIONS))],
            'days' => ['nullable', 'array'],
            'days.*' => [\Illuminate\Validation\Rule::in(array_keys(Enquiry::DAYS))],
            'funding' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public static function create(Nursery $nursery, array $data, string $source, ?User $by = null): Enquiry
    {
        $enquiry = Enquiry::create(collect($data)->only([
            'child_name', 'child_date_of_birth', 'parent_name', 'parent_email', 'parent_phone', 'preferred_start_date',
            'room_id', 'session_type', 'days', 'funding', 'message', 'notes', 'status',
        ])->all() + [
            'nursery_id' => $nursery->id,
            'source' => $source,
            'status' => $data['status'] ?? 'new',
            'created_by' => $by?->id,
        ]);

        if ($source === 'web_form') {
            $ownerEmail = $nursery->owner?->email;
            if ($ownerEmail) {
                try {
                    Mail::to($ownerEmail)->send(new NewEnquiryMail($enquiry->load('nursery')));
                } catch (\Throwable $e) {
                    Log::warning('New enquiry email failed', ['enquiry' => $enquiry->id, 'error' => $e->getMessage()]);
                }
            }
        }

        return $enquiry;
    }

    /** Open waiting-list enquiries in order: preferred start date first, then the earliest enquiry. */
    public static function waitingList(Nursery $nursery): Collection
    {
        return Enquiry::with('room:id,name')
            ->where('nursery_id', $nursery->id)
            ->where('status', 'waiting')
            ->orderByRaw('preferred_start_date IS NULL, preferred_start_date')
            ->orderBy('created_at')
            ->get();
    }

    /** Turn the enquiry into a child in [room], with the sessions asked for, starting on [start]. */
    public static function enrol(Enquiry $enquiry, Room $room, ?string $start, ?User $by = null): Child
    {
        if ($enquiry->child_id) {
            throw new RuntimeException('This enquiry is already enrolled.');
        }

        return DB::transaction(function () use ($enquiry, $room, $start) {
            $days = array_values((array) $enquiry->days);
            $child = new Child();
            $child->forceFill([
                'nursery_id' => $enquiry->nursery_id,
                'room_id' => $room->id,
                'name' => $enquiry->child_name,
                'date_of_birth' => $enquiry->child_date_of_birth?->toDateString(),
                'parent_name' => $enquiry->parent_name,
                'parent_email' => $enquiry->parent_email,
                'parent_phone' => $enquiry->parent_phone,
                'booking_full_day' => $enquiry->session_type === 'full_day',
                'booking_full_day_days' => $enquiry->session_type === 'full_day' ? $days : [],
                'booking_morning' => $enquiry->session_type === 'morning',
                'booking_morning_days' => $enquiry->session_type === 'morning' ? $days : [],
                'booking_afternoon' => $enquiry->session_type === 'afternoon',
                'booking_afternoon_days' => $enquiry->session_type === 'afternoon' ? $days : [],
                'booking_period_from' => $start ?: $enquiry->preferred_start_date?->toDateString(),
            ])->save();

            $enquiry->update(['status' => 'enrolled', 'child_id' => $child->id, 'room_id' => $room->id]);

            return $child;
        });
    }

    /** How many enquiries are at each stage (for the pipeline counts). */
    public static function counts(Nursery $nursery): array
    {
        $counts = Enquiry::where('nursery_id', $nursery->id)->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status');

        return collect(Enquiry::STATUSES)->map(fn ($label, $key) => (int) ($counts[$key] ?? 0))->all();
    }

    /**
     * Occupancy forecast for each room over the next [months]: places (capacity), children staying
     * (booked and not leaving before the month), starters already offered or enrolled with a later
     * start date, and families on the waiting list for that room who would like to start by then.
     */
    public static function occupancy(Nursery $nursery, int $months = 12): array
    {
        $timezone = $nursery->timezone ?: config('app.timezone');
        $first = Carbon::now($timezone)->startOfMonth();
        $rooms = Room::where('nursery_id', $nursery->id)->visible()->orderBy('name')->get();
        $children = Child::where('nursery_id', $nursery->id)->get(['id', 'room_id', 'booking_period_from', 'booking_period_to']);
        $offered = Enquiry::where('nursery_id', $nursery->id)->where('status', 'offered')->get(['room_id', 'preferred_start_date']);
        $waiting = Enquiry::where('nursery_id', $nursery->id)->where('status', 'waiting')->get(['room_id', 'preferred_start_date']);

        $monthsList = collect(range(0, $months - 1))->map(fn ($i) => $first->copy()->addMonths($i));
        $rows = [];
        foreach ($rooms as $room) {
            $cells = [];
            foreach ($monthsList as $month) {
                // Plain dates (Y-m-d), so the server and nursery timezones cannot shift a day across months.
                $from = $month->toDateString();
                $end = $month->copy()->endOfMonth()->toDateString();
                $day = fn ($date) => $date?->toDateString();
                $staying = $children->filter(fn (Child $c) => (int) $c->room_id === (int) $room->id
                    && (!$c->booking_period_from || $day($c->booking_period_from) <= $end)
                    && (!$c->booking_period_to || $day($c->booking_period_to) >= $from))->count();
                $starters = $offered->filter(fn (Enquiry $e) => (int) $e->room_id === (int) $room->id && (!$e->preferred_start_date || $day($e->preferred_start_date) <= $end))->count();
                $wanting = $waiting->filter(fn (Enquiry $e) => (int) $e->room_id === (int) $room->id && (!$e->preferred_start_date || $day($e->preferred_start_date) <= $end))->count();
                $capacity = (int) $room->capacity;
                $filled = $staying + $starters;
                $cells[$month->format('Y-m')] = [
                    'capacity' => $capacity,
                    'staying' => $staying,
                    'starters' => $starters,
                    'waiting' => $wanting,
                    'free' => $capacity > 0 ? $capacity - $filled : null,
                    'percent' => $capacity > 0 ? (int) round($filled / $capacity * 100) : null,
                ];
            }
            $rows[] = ['room' => $room, 'months' => $cells];
        }

        return ['months' => $monthsList, 'rooms' => $rows];
    }
}
