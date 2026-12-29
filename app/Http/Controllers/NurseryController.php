<?php

namespace App\Http\Controllers;

use App\Support\Uploads;
use App\Models\Nursery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class NurseryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function create()
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery;

        if (!$nursery && $user->ownedNursery) {
            $nursery = $user->ownedNursery;
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        $paymentLink = $this->resolvePendingPaymentLink($user);

        return view('nurseries.create', compact('nursery', 'paymentLink'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'operation' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'timezone' => ['nullable', 'string', 'max:255'],
            'opening_days' => ['nullable', 'array'],
            'opening_days.*' => ['string', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'opening_times' => ['nullable', 'array'],
            'opening_times.*.open' => ['nullable', 'date_format:H:i'],
            'opening_times.*.close' => ['nullable', 'date_format:H:i'],
            'logo' => ['nullable', 'image_or_heic', 'max:10240'],
        ]);

        $validator->after(function ($validator) use ($request) {
            $selectedDays = $request->input('opening_days', []);
            $openingTimes = $request->input('opening_times', []);
            $timezone = $request->input('timezone');

            if (!empty($timezone) && !in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
                $validator->errors()->add('timezone', 'Please select a valid timezone from the list.');
            }

            foreach ($selectedDays as $day) {
                $open = $openingTimes[$day]['open'] ?? null;
                $close = $openingTimes[$day]['close'] ?? null;

                if (!$open || !$close) {
                    $validator->errors()->add("opening_times.$day", "Please set opening and closing time for " . ucfirst($day) . ".");
                }
            }
        });

        $validated = $validator->validate();

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $this->storeUpload($request->file('logo'), 'nursery-logos');
        }

        $selectedDays = $validated['opening_days'] ?? [];
        $openingTimes = $request->input('opening_times', []);
        $openingTimes = array_intersect_key($openingTimes, array_flip($selectedDays));

        $nurseryData = [
            'name' => $validated['name'],
            'operation' => $validated['operation'] ?? null,
            'address' => $validated['address'] ?? null,
            'country' => $validated['country'] ?? null,
            'state' => $validated['state'] ?? null,
            'city' => $validated['city'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'timezone' => $validated['timezone'] ?? config('app.timezone'),
            'opening_days' => $selectedDays,
            'opening_times' => $openingTimes,
        ];

        if ($logoPath) {
            $nurseryData['logo_path'] = $logoPath;
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery) {
            $nursery->update($nurseryData);
        } else {
            $nursery = Nursery::create($nurseryData + ['user_id' => $user->id]);
        }

        if (!$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        $hadPendingPaymentLink = !empty($user->payment_link_id);
        $paymentLink = $this->resolvePendingPaymentLink($user);
        if ($paymentLink) {
            $paymentLink->applyToNursery($nursery);
            $user->payment_link_id = null;
            $user->save();

            return redirect()
                ->route('billing.subscribe')
                ->with('status', 'Nursery created. Subscription payment has been enabled for your account.');
        }

        if ($hadPendingPaymentLink) {
            return redirect()
                ->route('rooms.create')
                ->with('status', 'Nursery created, but the payment link is no longer active.');
        }

        // New nurseries: add the card on the billing page to start the free month.
        if ($nursery->billing_enabled && $nursery->canStartTrial()) {
            return redirect()
                ->route('billing.subscribe')
                ->with('status', 'Nursery created. Add your card to start your 1 month free trial.');
        }

        // Nursery setup should always continue to Rooms; billing is enforced later by middleware
        // when/if Super Admin enables billing for this nursery.
        return redirect()->route('rooms.create');
    }

    private function resolvePendingPaymentLink($user)
    {
        $paymentLink = $user->paymentLink;
        if (!$paymentLink) {
            return null;
        }

        if ($paymentLink->isExpired()) {
            $user->payment_link_id = null;
            $user->save();
            return null;
        }

        return $paymentLink;
    }

    private function storeUpload($file, string $folder): string
    {
        return Uploads::store($file, $folder);
    }
}
