<?php

namespace App\Http\Controllers;

use App\Models\NurseryMenuTemplate;
use App\Support\MenuLayout;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Weekly Menu > Menu templates: customisable menu charts reused for any week. */
class NurseryMenuTemplateController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function create()
    {
        $this->nursery();

        return view('meal_menus.template', [
            'template' => new NurseryMenuTemplate(['name' => 'Menu template']),
            'grid' => ['layout' => MenuLayout::standard(), 'cells' => []],
        ]);
    }

    public function store(Request $request)
    {
        $nursery = $this->nursery();
        $template = new NurseryMenuTemplate(['nursery_id' => $nursery->id]);
        $this->fill($template, $request);

        return redirect()->route('meal-menus.templates.edit', $template)->with('status', 'Menu template saved.');
    }

    public function edit(NurseryMenuTemplate $template)
    {
        $this->authorizeTemplate($template);

        return view('meal_menus.template', [
            'template' => $template,
            'grid' => MenuLayout::forTemplate($template),
        ]);
    }

    public function update(Request $request, NurseryMenuTemplate $template)
    {
        $this->authorizeTemplate($template);
        $this->fill($template, $request);

        return redirect()->route('meal-menus.templates.edit', $template)->with('status', 'Menu template updated.');
    }

    public function destroy(NurseryMenuTemplate $template)
    {
        $this->authorizeTemplate($template);
        $template->delete();

        return redirect()->route('meal-menus.index')->with('status', 'Menu template removed.');
    }

    /** "Use for this week": the chosen week becomes a copy of the template. */
    public function apply(Request $request, NurseryMenuTemplate $template)
    {
        $nursery = $this->authorizeTemplate($template);
        $validated = $request->validate(['week_start' => ['required', 'date']]);
        $timezone = $nursery->timezone ?? config('app.timezone');
        $weekStart = Carbon::parse($validated['week_start'], $timezone)->startOfWeek(Carbon::MONDAY)->toDateString();

        MenuLayout::applyTemplate($template, $weekStart);

        return redirect()
            ->route('meal-menus.index', ['week_start' => $weekStart])
            ->with('status', '"' . $template->name . '" is now the menu for this week. You can change it below.');
    }

    public function pdf(NurseryMenuTemplate $template)
    {
        $nursery = $this->authorizeTemplate($template);
        $grid = MenuLayout::forTemplate($template);

        return Pdf::loadView('pdf.meal_menu', [
            'nursery' => $nursery,
            'title' => strtoupper($template->name),
            'meta' => 'Menu template',
            'layout' => $grid['layout'],
            'cells' => $grid['cells'],
            'notes' => $template->notes,
        ])->setPaper('a4', 'landscape')->download((Str::slug($template->name) ?: 'menu-template') . '.pdf');
    }

    private function fill(NurseryMenuTemplate $template, Request $request): void
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:255']] + MenuLayout::rules());
        $grid = MenuLayout::fromInput($validated['layout'], $validated['meals'] ?? []);

        $template->fill([
            'name' => $validated['name'],
            'layout' => $grid['layout'],
            'meals' => $grid['cells'],
            'notes' => $validated['notes'] ?? null,
        ])->save();
    }

    private function authorizeTemplate(NurseryMenuTemplate $template)
    {
        $nursery = $this->nursery();
        abort_unless((int) $template->nursery_id === (int) $nursery->id, 403);

        return $nursery;
    }

    private function nursery()
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);

        return $nursery;
    }
}
