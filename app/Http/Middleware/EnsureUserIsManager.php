<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Approval actions (purchase orders, waste, stock counts, substitutions,
 * returns, ledger postings) are for managers and admins only.
 */
class EnsureUserIsManager
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->isManager()) {
            abort(403, 'Only a manager can perform this action.');
        }

        return $next($request);
    }
}
