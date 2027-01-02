<?php

namespace App\service\impl\LiveStore;

use App\service\interface\ILiveKeyValue;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Facades\Redis;

/** The in-flight store in Redis: connection config('simconnect.redis_connection'), database 2 by default. */
class RedisLiveKeyValue implements ILiveKeyValue
{
    private ?Connection $redis = null;

    public function __construct(private readonly string $connection) {}

    private function redis(): Connection
    {
        return $this->redis ??= Redis::connection($this->connection);
    }

    public function hGetAll(string $key): array
    {
        $values = $this->redis()->hgetall($key);

        return is_array($values) ? array_map('strval', $values) : [];
    }

    public function hGet(string $key, string $field): ?string
    {
        $value = $this->redis()->hget($key, $field);

        return $value === false || $value === null ? null : (string) $value;
    }

    public function hSetMany(string $key, array $values): void
    {
        if ($values !== []) {
            $this->redis()->hmset($key, $values);
        }
    }

    public function hDel(string $key, string ...$fields): void
    {
        if ($fields !== []) {
            $this->redis()->hdel($key, ...$fields);
        }
    }

    public function sAdd(string $key, string $member): void
    {
        $this->redis()->sadd($key, $member);
    }

    public function sRem(string $key, string $member): void
    {
        $this->redis()->srem($key, $member);
    }

    public function sMembers(string $key): array
    {
        $members = $this->redis()->smembers($key);

        return is_array($members) ? array_values(array_map('strval', $members)) : [];
    }

    public function rPush(string $key, string ...$values): void
    {
        if ($values !== []) {
            $this->redis()->rpush($key, ...$values);
        }
    }

    public function lRange(string $key, int $start, int $stop): array
    {
        $values = $this->redis()->lrange($key, $start, $stop);

        return is_array($values) ? array_values(array_map('strval', $values)) : [];
    }

    public function del(string ...$keys): void
    {
        if ($keys !== []) {
            $this->redis()->del(...$keys);
        }
    }
}
