<?php

namespace App\Http\Controllers;

use App\Models\FireEvacuationMapVersion;
use App\Models\FirePlan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FireEvacuationMapController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index()
    {
        $nursery = $this->nursery();
        $this->importLegacyMap($nursery->id);
        $currentMap = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->where('is_current', true)
            ->with(['uploader:id,name', 'reviewer:id,name'])
            ->first();
        $historyCount = FireEvacuationMapVersion::where('nursery_id', $nursery->id)->count();
        $mapFields = config('fire_safety.map_fields');

        return view('fire_safety.maps.index', compact('nursery', 'currentMap', 'historyCount', 'mapFields'));
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        $validated = $this->validatedMap($request, true);
        $upload = $request->file('map');

        if (!$upload && collect($validated['details'] ?? [])->filter(fn ($value) => filled($value))->isEmpty()) {
            throw ValidationException::withMessages([
                'map' => 'Upload a map or complete at least one site-map detail.',
            ]);
        }

        $version = DB::transaction(function () use ($nursery, $validated, $upload) {
            FireEvacuationMapVersion::where('nursery_id', $nursery->id)->update(['is_current' => false]);
            $nextVersion = ((int) FireEvacuationMapVersion::where('nursery_id', $nursery->id)->max('version')) + 1;
            [$path, $originalName, $mime] = $this->storeFile($nursery->id, $upload);

            $version = FireEvacuationMapVersion::create([
                'nursery_id' => $nursery->id,
                'uploaded_by' => Auth::id(),
                'reviewed_by' => filled($validated['review_date'] ?? null) ? Auth::id() : null,
                'version' => $nextVersion,
                'is_current' => true,
                'map_path' => $path,
                'original_filename' => $originalName,
                'mime_type' => $mime,
                'details' => $this->normaliseDetails($validated['details'] ?? []),
                'uploaded_at' => now(),
                'review_date' => $validated['review_date'] ?? null,
                'next_review_date' => $validated['next_review_date'] ?? null,
                'review_notes' => $validated['review_notes'] ?? null,
            ]);

            FirePlan::updateOrCreate(
                ['nursery_id' => $nursery->id],
                ['map_path' => $path, 'updated_by' => Auth::id()]
            );

            return $version;
        });

        return redirect()->route('fire-safety.maps.show', $version)
            ->with('status', 'Evacuation map version ' . $version->version . ' saved.');
    }

    public function show(FireEvacuationMapVersion $map)
    {
        $nursery = $this->nursery();
        $this->authorizeMap($map, $nursery->id);
        $map->load(['uploader:id,name', 'reviewer:id,name']);
        $mapFields = config('fire_safety.map_fields');

        return view('fire_safety.maps.show', compact('nursery', 'map', 'mapFields'));
    }

    public function update(Request $request, FireEvacuationMapVersion $map)
    {
        $nursery = $this->nursery();
        $this->authorizeMap($map, $nursery->id);
        abort_unless($map->is_current, 422, 'Only the current evacuation map can be updated.');
        $validated = $this->validatedMap($request, false);
        $reviewed = filled($validated['review_date'] ?? null) || filled($validated['review_notes'] ?? null);

        $map->update([
            'details' => $this->normaliseDetails($validated['details'] ?? []),
            'reviewed_by' => $reviewed ? Auth::id() : $map->reviewed_by,
            'review_date' => $validated['review_date'] ?? null,
            'next_review_date' => $validated['next_review_date'] ?? null,
            'review_notes' => $validated['review_notes'] ?? null,
        ]);

        return redirect()->route('fire-safety.maps.show', $map)
            ->with('status', 'Evacuation map review information updated.');
    }

    public function history()
    {
        $nursery = $this->nursery();
        $this->importLegacyMap($nursery->id);
        $versions = FireEvacuationMapVersion::query()
            ->where('nursery_id', $nursery->id)
            ->with(['uploader:id,name', 'reviewer:id,name'])
            ->latest('version')
            ->paginate(20);

        return view('fire_safety.maps.history', compact('nursery', 'versions'));
    }

    public function viewFile(FireEvacuationMapVersion $map)
    {
        $nursery = $this->nursery();
        $this->authorizeMap($map, $nursery->id);
        $path = $this->mapFilePath($map);

        return response()->file($path, ['Content-Type' => $map->mime_type ?: File::mimeType($path)]);
    }

    public function downloadFile(FireEvacuationMapVersion $map)
    {
        $nursery = $this->nursery();
        $this->authorizeMap($map, $nursery->id);
        $path = $this->mapFilePath($map);

        return response()->download($path, $map->original_filename ?: basename($path));
    }

    public function downloadPdf(FireEvacuationMapVersion $map)
    {
        $nursery = $this->nursery();
        $this->authorizeMap($map, $nursery->id);
        $map->load(['uploader:id,name', 'reviewer:id,name']);
        $mapFields = config('fire_safety.map_fields');

        if ($map->map_path && strtolower(pathinfo($map->map_path, PATHINFO_EXTENSION)) === 'pdf') {
            return response()->download(
                $this->mapFilePath($map),
                'evacuation-map-v' . $map->version . '.pdf',
                ['Content-Type' => 'application/pdf']
            );
        }

        return Pdf::loadView('pdf.fire_evacuation_map', compact('nursery', 'map', 'mapFields'))
            ->setPaper('a4', 'portrait')
            ->download('evacuation-map-v' . $map->version . '.pdf');
    }

    private function validatedMap(Request $request, bool $withFile): array
    {
        $rules = [
            'details' => ['nullable', 'array'],
            'review_date' => ['nullable', 'date'],
            'next_review_date' => ['nullable', 'date', 'after_or_equal:review_date'],
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ];
        foreach (array_keys(config('fire_safety.map_fields')) as $field) {
            $rules['details.' . $field] = ['nullable', 'string', 'max:2000'];
        }
        if ($withFile) {
            $rules['map'] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'];
        }

        return $request->validate($rules);
    }

    private function normaliseDetails(array $details): array
    {
        return collect(config('fire_safety.map_fields'))
            ->mapWithKeys(fn ($label, $key) => [$key => trim((string) ($details[$key] ?? ''))])
            ->all();
    }

    private function storeFile(int $nurseryId, $upload): array
    {
        if (!$upload) {
            return [null, null, null];
        }

        $directory = 'uploads/fire-evacuation-maps/' . $nurseryId;
        File::ensureDirectoryExists(public_path($directory));
        $filename = Str::uuid() . '.' . strtolower($upload->getClientOriginalExtension());
        $originalName = $upload->getClientOriginalName();
        $mime = $upload->getClientMimeType();
        $upload->move(public_path($directory), $filename);

        return [$directory . '/' . $filename, $originalName, $mime];
    }

    private function importLegacyMap(int $nurseryId): void
    {
        if (FireEvacuationMapVersion::where('nursery_id', $nurseryId)->exists()) {
            return;
        }
        $plan = FirePlan::where('nursery_id', $nurseryId)->whereNotNull('map_path')->first();
        if (!$plan || !is_file(public_path($plan->map_path))) {
            return;
        }

        FireEvacuationMapVersion::create([
            'nursery_id' => $nurseryId,
            'uploaded_by' => $plan->updated_by,
            'version' => 1,
            'is_current' => true,
            'map_path' => $plan->map_path,
            'original_filename' => basename($plan->map_path),
            'mime_type' => File::mimeType(public_path($plan->map_path)),
            'details' => array_fill_keys(array_keys(config('fire_safety.map_fields')), ''),
            'uploaded_at' => $plan->updated_at ?: now(),
        ]);
    }

    private function mapFilePath(FireEvacuationMapVersion $map): string
    {
        abort_unless($map->map_path && is_file(public_path($map->map_path)), 404);

        return public_path($map->map_path);
    }

    private function nursery()
    {
        $user = Auth::user();
        abort_unless($user && in_array($user->role, ['nursery', 'staff'], true), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);

        return $nursery;
    }

    private function authorizeMap(FireEvacuationMapVersion $map, int $nurseryId): void
    {
        abort_unless((int) $map->nursery_id === $nurseryId, 403);
    }
}
