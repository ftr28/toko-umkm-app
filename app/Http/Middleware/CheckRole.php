<?php

/**
 * Tujuan: Middleware untuk membatasi akses route berdasarkan peran pengguna (admin, seller, buyer).
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Memeriksa apakah pengguna yang login memiliki salah satu peran yang diizinkan.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $isAllowed = collect($roles)->contains(function (string $role) use ($user): bool {
            return match ($role) {
                'admin' => $user->isAdmin(),
                'seller' => $user->isSeller(),
                'buyer' => $user->isBuyer(),
                default => false,
            };
        });

        if (! $isAllowed) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
