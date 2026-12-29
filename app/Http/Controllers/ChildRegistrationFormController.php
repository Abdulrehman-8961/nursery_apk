<?php

namespace App\Http\Controllers;

use App\Models\Nursery;
use App\Services\ChildRegistrations;
use Illuminate\Http\Request;

/**
 * The nursery's public "Register a new child" link (no login). Step 1 here creates the child as
 * waiting for approval; the parent then fills in the full enrolment form on the child's own link.
 */
class ChildRegistrationFormController extends Controller
{
    private function nursery(string $token): Nursery
    {
        $nursery = Nursery::where('registration_token', $token)->firstOrFail();
        abort_if($nursery->disabled_at, 404);

        return $nursery;
    }

    public function show(string $token)
    {
        return view('child_registrations.public_form', ['nursery' => $this->nursery($token), 'token' => $token]);
    }

    public function submit(Request $request, string $token)
    {
        $nursery = $this->nursery($token);
        // Hidden field that people never fill in; simple bots do.
        if (filled($request->input('nf_trap'))) {
            return redirect()->route('child-registration.show', $token)->withInput($request->except('nf_trap'))
                ->withErrors(['form' => __('Sorry, something went wrong. Please check your details and press the button again.')]);
        }

        $data = $request->validate(ChildRegistrations::startRules() + ['consent' => ['accepted']], [
            'consent.accepted' => __('Please agree that the nursery may keep these details.'),
            'date_of_birth.after' => __('Please check the date of birth.'),
        ]);
        $child = ChildRegistrations::start($nursery, $data);

        return redirect()
            ->route('parent.children.edit', $child->parent_form_token)
            ->with('status', __('Thank you. :name is registered and waiting for the nursery to approve. Please fill in the rest of the form below. We have also emailed you this link so you can finish it later.', ['name' => $child->name]));
    }
}
