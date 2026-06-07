<?php

declare(strict_types=1);

namespace App\Middleware;

use Predis\Client;

class RateLimitMiddleware
{
    public function __construct(private readonly Client $redis) {}

    public function handle(string $identifier, int $limit, int $seconds, callable $next)
    {
        $key = "rate_limit:{$identifier}";
        $current = $this->redis->get($key);

        if ($current !== null && (int)$current >= $limit) {
            header('Content-Type: application/json', true, 429);
            echo json_encode(['error' => 'Demasiadas peticiones']);
            exit;
        }

        if ($current === null) {
            $this->redis->setex($key, $seconds, 1);
        } else {
            $this->redis->incr($key);
        }

        return $next();
    }
}
