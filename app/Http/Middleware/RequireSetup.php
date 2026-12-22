<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only once the person has finished set-up, so everything behind it can rely on a profile.
 *
 * The main screens still open, with a prompt in place of their content. Everything else goes to the set-up form.
 */
class RequireSetup
{
    /** Main screens by route name, with the page each one renders. */
    private const array MAIN_SCREENS = [
        'dashboard' => 'today',
        'trends' => 'trends',
        'lifts' => 'lifts',
        'body' => 'body',
        'coach' => 'coach',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->profile !== null) {
            return $next($request);
        }

        $page = self::MAIN_SCREENS[$request->route()?->getName()] ?? null;

        return $page === null
            ? to_route('setup.create')
            : Inertia::render($page, ['needsSetup' => true])->toResponse($request);
    }
}
