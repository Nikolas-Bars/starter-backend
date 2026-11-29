<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\User\Exceptions\RootOnlyException;
use App\Modules\User\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Только администратор (users.is_root). Галочка ставится только руками в базе.
 * Ставится после auth:sanctum — `#[Get('vpn/access', middleware: ['auth:sanctum', 'root'])]`.
 */
final class RequireRoot
{
    /**
     * @param Closure(Request): Response $next
     *
     * @throws RootOnlyException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user instanceof User || !$user->isRoot()) {
            throw new RootOnlyException();
        }

        return $next($request);
    }
}
