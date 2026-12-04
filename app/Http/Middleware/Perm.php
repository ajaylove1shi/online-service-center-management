<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Perm
{
    public function handle(Request $request, Closure $next, string $perm)
    {
        $u = $request->user();
        abort_unless($u && $u->is_active && $u->hasPerm($perm), 403, 'You do not have permission to access this section.');
        return $next($request);
    }
}
