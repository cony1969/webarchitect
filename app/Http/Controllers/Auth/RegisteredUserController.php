<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendTelegramAdminNotification;
use App\Models\User;
use App\Rules\PasswordValue;
use App\Support\RegistrationGuard;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse|Response
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults(), new PasswordValue],
        ]);

        if ($request->filled('website')
            || RegistrationGuard::hasGeneratedName($request->string('name')->toString())
            || RegistrationGuard::hasKnownSpamBrowserSignature($request->userAgent())
            || str_ends_with($request->string('email')->lower()->toString(), '@formtests.info')) {
            throw ValidationException::withMessages([
                'email' => __('Registration could not be verified. Please check your details and try again.'),
            ]);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        if (config('telegram-admin.enabled')) {
            SendTelegramAdminNotification::notifyRegistrationAfterCommit($user, $request->userAgent());
        }

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        if ($request->header('HX-Request')) {
            return response('', 204)->header('HX-Redirect', route('dashboard'));
        }

        return redirect(route('dashboard', absolute: false));
    }
}
