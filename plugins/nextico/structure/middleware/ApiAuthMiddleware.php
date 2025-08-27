<?php namespace Nextico\Structure\Middleware;

use October\Rain\Support\Facades\Config;
use Closure;

class ApiAuthMiddleware 
{

 /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */

    public function handle($request, Closure $next)
    {

        $requestApiKey = $request->header('X-API-Key');

        if(!empty($requestApiKey) && preg_match('#^[a-z0-9]{64}$#i', $requestApiKey) && Config::get('nextico.structure::api.apiKeys.' . $requestApiKey . '.allowed') === true) {
            return $next($request);
        }
        return response(['error' => '403 Not Authorised'], 403);
    }
}