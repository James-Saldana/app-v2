<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Exceptions\HttpException;
use App\Framework\CacheFile;
use App\Framework\MiddlewareInterface;
use App\Framework\Request;
use App\Framework\Response;

final class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(private CacheFile $cache, private int $maxAttempts = 5, private int $decaySeconds = 60)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $key = 'rate_limit:' . hash('sha256', $request->ip() . '|' . $request->path());
        $attempt = $this->cache->get($key, ['starts' => time(), 'count' => 0]);
        if (!is_array($attempt) || !isset($attempt['starts'], $attempt['count'])) {
            $attempt = ['starts' => time(), 'count' => 0];
        }
        if ($attempt['starts'] + $this->decaySeconds < time()) {
            $attempt = ['starts' => time(), 'count' => 0];
        }
        if ($attempt['count'] >= $this->maxAttempts) {
            $retryAfter = max(1, $attempt['starts'] + $this->decaySeconds - time());
            throw new HttpException(429, 'Too Many Requests', null, ['Retry-After' => (string) $retryAfter]);
        }

        $attempt['count']++;
        $this->cache->set($key, $attempt, $this->decaySeconds);
        $response = $next($request);
        return $response->withHeader('X-RateLimit-Limit', (string) $this->maxAttempts)->withHeader('X-RateLimit-Remaining', (string) max(0, $this->maxAttempts - $attempt['count']));
    }
}
