<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PaymentLink;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
        // Spam / bots: honeypot + Turnstile (App\Http\Middleware\BotCheck), checked before anything else.
        $this->middleware('bot.check:register')->only('register');
        // Spam sign-ups: at most 3 new accounts per hour per IP (App\Http\Middleware\LimitSignups).
        $this->middleware('signup.limit')->only('register');
    }

    public function showRegistrationForm(Request $request)
    {
        $paymentLink = null;
        $paymentLinkToken = trim((string) $request->query('payment_link', old('payment_link_token', '')));

        if ($paymentLinkToken !== '') {
            $paymentLink = PaymentLink::where('token', $paymentLinkToken)->first();
            if ($paymentLink && $paymentLink->isExpired()) {
                $paymentLink = null;
            }
        }

        return view('auth.register', compact('paymentLink'));
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:60', \App\Support\SpamName::rule()],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users', \App\Support\DisposableEmail::rule()],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'payment_link_token' => ['nullable', 'string'],
        ]);

        $validator->after(function ($validator) use ($data) {
            $token = trim((string) ($data['payment_link_token'] ?? ''));
            if ($token === '') {
                return;
            }

            $paymentLink = PaymentLink::where('token', $token)->first();
            if (!$paymentLink) {
                $validator->errors()->add('payment_link_token', 'This payment link is not valid.');
                return;
            }

            if ($paymentLink->isExpired()) {
                $validator->errors()->add('payment_link_token', 'This payment link has expired.');
            }
        });

        return $validator;
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @return User
     */
    protected function create(array $data)
    {
        $paymentLinkId = null;
        $token = trim((string) ($data['payment_link_token'] ?? ''));
        if ($token !== '') {
            $paymentLink = PaymentLink::where('token', $token)->first();
            if ($paymentLink && $paymentLink->isActive()) {
                $paymentLinkId = $paymentLink->id;
            }
        }

        return User::create([
            'payment_link_id' => $paymentLinkId,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'nursery',
        ]);
    }

    /**
     * The user has been registered.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse|null
     */
    protected function registered($request, $user)
    {
        if ($user->role === 'nursery') {
            return redirect()->route('nurseries.create');
        }

        return null;
    }
}
