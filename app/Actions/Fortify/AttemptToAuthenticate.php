<?php

namespace App\Actions\Fortify;

use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\LoginRateLimiter;
use Laravel\Fortify\Fortify;

class AttemptToAuthenticate
{
    protected $guard;
    protected $limiter;

    public function __construct(StatefulGuard $guard, LoginRateLimiter $limiter)
    {
        $this->guard = $guard;
        $this->limiter = $limiter;
    }

    public function handle($request, $next)
    {
        if (Fortify::$authenticateUsingCallback) {
            return $this->handleUsingCustomCallback($request, $next);
        }

        // Cek user berdasarkan email dulu
        $user = \App\Models\User::where('email', $request->email)->first();
        
        // Jika user ada tapi tidak aktif
        if ($user && !$user->is_active) {
            $this->limiter->increment($request);
            
            throw ValidationException::withMessages([
                Fortify::username() => [
                    'Your account is inactive. Please contact administrator.'
                ],
                // Atau pake key khusus
                'account_inactive' => 'Your account is inactive. Please contact administrator.'
            ]);
        }

        if ($this->guard->attempt(
            $request->only(Fortify::username(), 'password'),
            $request->boolean('remember')
        )) {
            return $next($request);
        }

        $this->limiter->increment($request);

        throw ValidationException::withMessages([
            Fortify::username() => [trans('auth.failed')],
        ]);
    }

    protected function handleUsingCustomCallback($request, $next)
    {
        $user = call_user_func(Fortify::$authenticateUsingCallback, $request);

        if (!$user) {
            $this->limiter->increment($request);

            throw ValidationException::withMessages([
                Fortify::username() => [trans('auth.failed')],
            ]);
        }

        // Cek is_active untuk custom callback
        if (!$user->is_active) {
            $this->limiter->increment($request);
            
            throw ValidationException::withMessages([
                Fortify::username() => [
                    'Your account is inactive. Please contact administrator.'
                ],
                'account_inactive' => 'Your account is inactive. Please contact administrator.'
            ]);
        }

        $this->guard->login($user, $request->boolean('remember'));

        return $next($request);
    }
}