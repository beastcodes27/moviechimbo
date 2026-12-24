<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Records when a signed-in user was last active, writing at most once every 5 minutes. */
class TrackLastSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinutes(5)))) {
            $user::withoutTimestamps(fn () => $user->forceFill(['last_seen_at' => now()])->saveQuietly());
        }

        return $next($request);
    }
}
