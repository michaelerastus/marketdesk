<?php
namespace App\Http;

use Closure;
use Illuminate\Http\Request;

class MerchantAccess
{
    public function handle(Request $request, Closure $next)
    {
        $key = (string) config('marketdesk.admin_token');
        $fingerprint = (string) $request->session()->get('merchant', '');
        if (strlen($key) < 32 || ! hash_equals(hash('sha256', $key), $fingerprint)) {
            return redirect()->route('merchant.login');
        }
        return $next($request);
    }
}
