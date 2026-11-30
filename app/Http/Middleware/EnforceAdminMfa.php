<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Privileged roles should use app-based 2FA (ADR-0008, relaxed by ADR-0020). Filament's built-in "required" flag is
 * panel-wide and resolved at boot, so the per-role rule lives here. With PCBD_ADMIN_MFA_REQUIRED=true an un-enrolled user
 * may only reach their profile page and log out; with it off (the default) they get a one-time reminder instead.
 */
class EnforceAdminMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! method_exists($user, 'requiresMfa')) {
            return $next($request);
        }

        if (MultiFactorChallenge::make()->hasEnabledProviders($user)) {
            return $next($request);
        }

        if (! $user->requiresMfa()) {
            $this->remind($request, $user);

            return $next($request);
        }

        $profile = Filament::getProfileUrl();

        $panel = Filament::getCurrentPanel()?->getId() ?? 'admin';

        if ($request->url() === $profile || $request->routeIs("filament.{$panel}.auth.*", 'livewire.*')) {
            return $next($request);
        }

        // Say why they are here: otherwise a blocked user just sees the profile page and cannot tell what is wrong.
        if ($request->isMethod('GET') && ! $request->headers->has('X-Livewire')) {
            Notification::make()->danger()->title('2FA is required on this server')
                ->body('Set up two-factor login below to continue. To make it optional, the server owner sets PCBD_ADMIN_MFA_REQUIRED=false in .env.')->persistent()->send();
        }

        return redirect()->to($profile);
    }

    /** Soft mode (ADR-0020): never block, but ask once per sign-in for staff who should have 2FA. */
    private function remind(Request $request, $user): void
    {
        if (! $user->shouldUseMfa() || $request->session()->has('mfa_reminded') || ! $request->isMethod('GET') || $request->headers->has('X-Livewire')) {
            return;
        }
        $request->session()->put('mfa_reminded', true);
        Notification::make()->warning()->title('Protect your account with 2FA')
            ->body('Two-factor login keeps the site and its data safe if your password leaks. It takes two minutes.')
            ->actions([Action::make('setup')->label('Set up 2FA')->url(Filament::getProfileUrl())->button()])->persistent()->send();
    }
}
