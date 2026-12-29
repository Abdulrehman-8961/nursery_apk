<?php

namespace App\Support;

use App\Models\CalendarEvent;
use App\Models\Child;
use App\Models\ChildProgressReview;
use App\Models\CompliancePolicy;
use App\Models\FireDrill;
use App\Models\FireEvacuationMapVersion;
use App\Models\FireRiskAssessment;
use App\Models\Outing;
use App\Models\SafeguardingConcern;
use App\Models\StaffDocument;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NurseryCalendar
{
    public function events(int $nurseryId, Carbon $from, Carbon $to): Collection
    {
        $events = collect();

        CalendarEvent::query()
            ->where('nursery_id', $nurseryId)
            ->whereDate('starts_on', '<=', $to)
            ->where(function ($query) use ($from) {
                $query->whereDate('ends_on', '>=', $from)->orWhere(function ($inner) use ($from) {
                    $inner->whereNull('ends_on')->whereDate('starts_on', '>=', $from);
                });
            })
            ->orderBy('starts_on')
            ->get()
            ->each(function (CalendarEvent $event) use ($events) {
                $events->push([
                    'key' => 'manual-' . $event->id,
                    'id' => $event->id,
                    'title' => $event->title,
                    'date' => $event->starts_on,
                    'end_date' => $event->ends_on,
                    'priority' => $event->priority,
                    'category' => $event->category,
                    'description' => $event->description,
                    'url' => $event->link_url ?: route('calendar.edit', $event),
                    'source' => 'manual',
                    'completed' => (bool) $event->completed_at,
                ]);
            });

        Child::query()->where('nursery_id', $nurseryId)
            ->with(['progressReviews' => fn ($query) => $query->where('review_type', '27_month')->where('status', '<>', 'draft')])
            ->orderBy('name')->get()->each(function (Child $child) use ($events, $from, $to) {
            $date = $this->parseDate(data_get($child->about_child_details ?? [], 'funding_expiry_date'));
            if ($date && $date->betweenIncluded($from, $to)) {
                $events->push($this->systemEvent('funding-' . $child->id, $child->name . ' funding code expiry', $date, 'funding', route('finance.funding-codes'), (string) data_get($child->about_child_details ?? [], 'funding_information', 'Funding reconfirmation required.')));
            }

            if (!$date && $child->booking_period_to && $child->booking_period_to->betweenIncluded($from, $to)) {
                $events->push($this->systemEvent('booking-' . $child->id, $child->name . ' booking/funding review', $child->booking_period_to, 'funding', route('finance.funding-codes'), 'Review booking period and funding code.'));
            }

            if ($child->date_of_birth && $child->progressReviews->isEmpty()) {
                $reviewDue = $child->date_of_birth->copy()->addMonths(27);
                if ($reviewDue->betweenIncluded($from, $to)) {
                    $events->push($this->systemEvent('27-month-' . $child->id, $child->name . ' 27 month review', $reviewDue, 'child_review', route('tracking.27-month-check'), 'Automatic reminder based on date of birth.'));
                }
            }
        });

        ChildProgressReview::query()->where('nursery_id', $nurseryId)->whereNotNull('next_review_due')->whereBetween('next_review_due', [$from->toDateString(), $to->toDateString()])->with('child:id,name')->get()->each(function (ChildProgressReview $review) use ($events) {
            $events->push($this->systemEvent('review-' . $review->id, ($review->child?->name ?? 'Child') . ' next ' . str_replace('_', ' ', $review->review_type) . ' review', $review->next_review_due, 'child_review', route('tracking.reviews.edit', $review), 'Follow-up date from the saved progress review.'));
        });

        User::query()->where('nursery_id', $nurseryId)->where('role', 'staff')->get()->each(function (User $staff) use ($events, $from, $to) {
            foreach ([['field' => 'dbs_expiry_date', 'label' => 'DBS'], ['field' => 'training_certificate_expiry_date', 'label' => 'training certificate']] as $item) {
                $date = $staff->{$item['field']};
                if ($date && $date->betweenIncluded($from, $to)) {
                    $events->push($this->systemEvent('staff-' . $item['field'] . '-' . $staff->id, $staff->name . ' ' . $item['label'] . ' expiry', $date, 'compliance', route('staff.documents.index', $staff), 'Staff compliance expiry reminder.'));
                }
            }
        });

        StaffDocument::query()->where('nursery_id', $nurseryId)->whereNotNull('expires_at')->whereBetween('expires_at', [$from->toDateString(), $to->toDateString()])->with('staff:id,name')->get()->each(function (StaffDocument $document) use ($events) {
            $events->push($this->systemEvent('staff-document-' . $document->id, ($document->staff?->name ?? 'Staff') . ': ' . $document->title . ' expires', $document->expires_at, 'compliance', route('staff.documents.index', $document->staff_id), 'Uploaded staff document expiry.'));
        });

        CompliancePolicy::query()->where('nursery_id', $nurseryId)->where('is_applicable', true)
            ->whereNotNull('next_review_at')->whereBetween('next_review_at', [$from->toDateString(), $to->toDateString()])
            ->get()->each(function (CompliancePolicy $policy) use ($events) {
                $events->push($this->systemEvent(
                    'policy-review-' . $policy->id,
                    $policy->title . ' review due',
                    $policy->next_review_at,
                    'compliance',
                    route('compliance.policies.show', $policy),
                    'Automatic reminder from the structured policy review date.'
                ));
            });

        FireDrill::query()->where('nursery_id', $nurseryId)->whereNotNull('next_due_on')->whereBetween('next_due_on', [$from->toDateString(), $to->toDateString()])->get()->each(function (FireDrill $drill) use ($events) {
            $events->push($this->systemEvent('fire-drill-' . $drill->id, 'Fire drill due', $drill->next_due_on, 'fire_safety', route('fire-safety.drills.index'), 'Next due date from the fire drill log.'));
        });

        FireDrill::query()->where('nursery_id', $nurseryId)->where('action_status', 'open')->whereNotNull('action_due_on')
            ->whereBetween('action_due_on', [$from->toDateString(), $to->toDateString()])->get()->each(function (FireDrill $drill) use ($events) {
                $events->push($this->systemEvent(
                    'fire-drill-action-' . $drill->id,
                    'Fire drill action due',
                    $drill->action_due_on,
                    'fire_safety',
                    route('fire-safety.drills.show', $drill),
                    $drill->action_needed ?: 'Follow-up action from the fire drill record.'
                ));
            });

        FireEvacuationMapVersion::query()->where('nursery_id', $nurseryId)->where('is_current', true)
            ->whereNotNull('next_review_date')->whereBetween('next_review_date', [$from->toDateString(), $to->toDateString()])
            ->get()->each(function (FireEvacuationMapVersion $map) use ($events) {
                $events->push($this->systemEvent(
                    'fire-map-review-' . $map->id,
                    'Evacuation map review due',
                    $map->next_review_date,
                    'fire_safety',
                    route('fire-safety.maps.show', $map),
                    'Review the current site-specific map after any change to rooms, exits, furniture, alarm points or the assembly point.'
                ));
            });

        FireRiskAssessment::query()->where('nursery_id', $nurseryId)->where('status', 'completed')
            ->whereNotNull('next_review_date')->whereBetween('next_review_date', [$from->toDateString(), $to->toDateString()])
            ->get()->each(function (FireRiskAssessment $assessment) use ($events) {
                $events->push($this->systemEvent(
                    'fire-risk-review-' . $assessment->id,
                    'Fire risk assessment review due',
                    $assessment->next_review_date,
                    'fire_safety',
                    route('fire-safety.risk-assessments.show', $assessment),
                    $assessment->title
                ));
            });

        SafeguardingConcern::query()->where('nursery_id', $nurseryId)->whereNotNull('follow_up_on')->where('status', '<>', 'closed')->whereBetween('follow_up_on', [$from->toDateString(), $to->toDateString()])->get()->each(function (SafeguardingConcern $concern) use ($events) {
            $events->push($this->systemEvent('safeguarding-' . $concern->id, 'Confidential safeguarding follow-up', $concern->follow_up_on, 'compliance', route('safeguarding.concerns.edit', $concern), 'Restricted safeguarding follow-up reminder.'));
        });

        Outing::query()->where('nursery_id', $nurseryId)->whereBetween('outing_date', [$from->toDateString(), $to->toDateString()])->get()->each(function (Outing $outing) use ($events) {
            $events->push($this->systemEvent('outing-' . $outing->id, 'Outing: ' . $outing->title, $outing->outing_date, 'outing', route('outings.edit', $outing), $outing->location ?: 'Nursery outing'));
        });

        return $events->sortBy(fn ($event) => $event['date']->format('Y-m-d') . '-' . ['high' => '0', 'medium' => '1', 'low' => '2'][$event['priority']])->values();
    }

    private function systemEvent(string $key, string $title, Carbon $date, string $category, string $url, string $description): array
    {
        return [
            'key' => $key,
            'id' => null,
            'title' => $title,
            'date' => $date,
            'end_date' => null,
            'priority' => $this->priorityFor($date),
            'category' => $category,
            'description' => $description,
            'url' => $url,
            'source' => 'automatic',
            'completed' => false,
        ];
    }

    private function priorityFor(Carbon $date): string
    {
        $days = (int) round(now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false));
        return $days <= 14 ? 'high' : ($days <= 45 ? 'medium' : 'low');
    }

    private function parseDate($value): ?Carbon
    {
        if (!$value) {
            return null;
        }
        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable $exception) {
            return null;
        }
    }
}
