<?php

namespace App\Http\Middleware;

use App\Traits\NsMiddlewareArgument;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class ThrottleMiddelware extends ThrottleRequests
{
    use NsMiddlewareArgument;

    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle( $request, Closure $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = '' ): Response
    {
        if ( ! in_array( strtolower( app()->environment() ), [ 'local', 'testing', 'development' ] ) ) {
            /**
             * The "api" keyword resolves to the configurable API rate limit.
             * It's read here as the middleware groups are declared before
             * the configuration is loaded.
             */
            if ( $maxAttempts === 'api' ) {
                $maxAttempts = (int) config( 'nexopos.api_rate_limit', 600 );
            }

            if ( is_string( $maxAttempts )
                && func_num_args() === 3
                && ! is_null( $limiter = $this->limiter->limiter( $maxAttempts ) ) ) {
                return $this->handleRequestUsingNamedLimiter( $request, $next, $maxAttempts, $limiter );
            }

            return $this->handleRequest(
                $request,
                $next,
                [
                    Limit::perMinutes(
                        $decayMinutes,
                        $this->resolveMaxAttempts( $request, $maxAttempts )
                    )->by(
                        $prefix . $this->resolveRequestSignature( $request )
                    ),
                ]
            );
        }

        return $next( $request );
    }
}
