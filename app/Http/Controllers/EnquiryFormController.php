<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Nursery;
use App\Services\Enquiries;
use Illuminate\Http\Request;

/** The nursery's public enquiry form (no login): families ask for a place; it lands in Enquiries. */
class EnquiryFormController extends Controller
{
    private function nursery(string $token): Nursery
    {
        $nursery = Nursery::where('enquiry_form_token', $token)->firstOrFail();
        abort_if($nursery->disabled_at, 404);

        return $nursery;
    }

    public function show(string $token)
    {
        $nursery = $this->nursery($token);

        return view('enquiries.public_form', ['nursery' => $nursery, 'token' => $token, 'sent' => session('enquiry_sent')]);
    }

    public function submit(Request $request, string $token)
    {
        $nursery = $this->nursery($token);
        // Hidden field that people never fill in; simple bots do.
        if (filled($request->input('nf_trap'))) {
            return redirect()->route('enquiry-form.show', $token)->withInput($request->except('nf_trap'))
                ->withErrors(['form' => __('Sorry, something went wrong. Please check your details and press the button again.')]);
        }
        $rules = Enquiries::rules($nursery->id, true);
        unset($rules['room_id']);
        $data = $request->validate($rules + ['consent' => ['accepted']], [
            'consent.accepted' => __('Please agree that the nursery may contact you about your enquiry.'),
            'parent_email.required_without' => __('Give an email address or a phone number.'),
            'parent_phone.required_without' => __('Give an email address or a phone number.'),
        ]);
        Enquiries::create($nursery, $data, 'web_form');

        return redirect()->route('enquiry-form.show', $token)->with('enquiry_sent', true);
    }
}
