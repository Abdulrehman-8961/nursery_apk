<?php

namespace App\Http\Controllers;

use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsController extends Controller
{
    public function index(): View
    {
        return view('sms-demo');
    }

    public function store(Request $request, SmsService $smsService): RedirectResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $smsService->send($validated['number'], $validated['message']);

            return redirect()
                ->route('sms-demo.index')
                ->with('success', 'SMS sent successfully.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('sms-demo.index')
                ->withInput()
                ->with('error', 'Unable to send SMS right now. Please check the gateway settings and try again.');
        }
    }
}
