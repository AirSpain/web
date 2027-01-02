<?php

namespace App\service\interface;

/**
 * The few Redis operations the in-flight store uses (see FlightTrackingStore). Production: Redis
 * (connection "simconnect", database 2). Tests: an in-memory copy with the same behaviour.
 */
interface ILiveKeyValue
{
    /** @return array<string, string> */
    public function hGetAll(string $key): array;

    public function hGet(string $key, string $field): ?string;

    /** @param  array<string, string>  $values */
    public function hSetMany(string $key, array $values): void;

    public function hDel(string $key, string ...$fields): void;

    public function sAdd(string $key, string $member): void;

    public function sRem(string $key, string $member): void;

    /** @return list<string> */
    public function sMembers(string $key): array;

    public function rPush(string $key, string ...$values): void;

    /** @return list<string> */
    public function lRange(string $key, int $start, int $stop): array;

    public function del(string ...$keys): void;
}
