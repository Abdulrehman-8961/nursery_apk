<?php

namespace App\Support;

use App\Models\Child;
use App\Models\CompliancePolicy;
use App\Models\IncidentReport;
use App\Models\Outing;
use App\Models\User;

/**
 * The top bar search on the website and in the app: children, staff and records
 * (incidents, policies and outings) in one nursery. Each item carries its website URL
 * and its kind + id so the app can open its own screen.
 */
final class GlobalSearch
{
    private const LIMIT = 8;

    public static function run(int $nurseryId, string $query, bool $isOwner): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }
        $like = '%' . addcslashes($query, '%_\\') . '%';

        $children = Child::query()->with('room:id,name')->where('nursery_id', $nurseryId)
            ->where('name', 'like', $like)->orderBy('name')->limit(self::LIMIT)->get()
            ->map(fn (Child $child) => [
                'kind' => 'child', 'id' => $child->id,
                'title' => $child->name,
                'detail' => $child->room?->name ?? 'No room',
                'url' => route('children.edit', $child),
            ]);

        $staff = User::query()->where('nursery_id', $nurseryId)->where('role', 'staff')
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
            ->orderBy('name')->limit(self::LIMIT)->get()
            ->map(fn (User $member) => [
                'kind' => 'staff', 'id' => $member->id,
                'title' => $member->name,
                'detail' => 'Staff',
                'url' => $isOwner ? route('staff.edit', $member) : route('staff.records.sign-in-out'),
            ]);

        $records = collect()
            ->concat(IncidentReport::query()->where('nursery_id', $nurseryId)
                ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('notes', 'like', $like))
                ->latest('recorded_at')->limit(self::LIMIT)->get()
                ->map(fn (IncidentReport $report) => [
                    'kind' => 'incident', 'id' => $report->id,
                    'title' => $report->title ?: 'Incident',
                    'detail' => 'Incident · ' . optional($report->recorded_at ?? $report->created_at)->format('d/m/Y'),
                    'url' => route('reports.incidents.index', ['all' => 1]),
                ]))
            ->concat(CompliancePolicy::query()->where('nursery_id', $nurseryId)->where('title', 'like', $like)
                ->orderBy('title')->limit(self::LIMIT)->get()
                ->map(fn (CompliancePolicy $policy) => [
                    'kind' => 'policy', 'id' => $policy->id,
                    'title' => $policy->title,
                    'detail' => 'Policy',
                    'url' => route('compliance.policies.show', $policy),
                ]))
            ->concat(Outing::query()->where('nursery_id', $nurseryId)
                ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('location', 'like', $like))
                ->latest('outing_date')->limit(self::LIMIT)->get()
                ->map(fn (Outing $outing) => [
                    'kind' => 'outing', 'id' => $outing->id,
                    'title' => $outing->title,
                    'detail' => 'Outing · ' . optional($outing->outing_date)->format('d/m/Y'),
                    'url' => route('outings.edit', $outing),
                ]))
            ->take(self::LIMIT * 2);

        return collect([
            ['key' => 'children', 'label' => 'Children', 'items' => $children->values()->all()],
            ['key' => 'staff', 'label' => 'Staff', 'items' => $staff->values()->all()],
            ['key' => 'records', 'label' => 'Records', 'items' => $records->values()->all()],
        ])->filter(fn ($group) => $group['items'] !== [])->values()->all();
    }
}
