<?php

namespace App\service\impl\LiveStore;

use App\service\interface\ILiveKeyValue;

/** Tests only (config simconnect.live_store = "array"): the same operations in memory, for one process. */
class ArrayLiveKeyValue implements ILiveKeyValue
{
    /** @var array<string, array<string, string>> */
    private array $hashes = [];

    /** @var array<string, array<string, true>> */
    private array $sets = [];

    /** @var array<string, list<string>> */
    private array $lists = [];

    public function hGetAll(string $key): array
    {
        return $this->hashes[$key] ?? [];
    }

    public function hGet(string $key, string $field): ?string
    {
        return $this->hashes[$key][$field] ?? null;
    }

    public function hSetMany(string $key, array $values): void
    {
        foreach ($values as $field => $value) {
            $this->hashes[$key][(string) $field] = (string) $value;
        }
    }

    public function hDel(string $key, string ...$fields): void
    {
        foreach ($fields as $field) {
            unset($this->hashes[$key][$field]);
        }
        if (($this->hashes[$key] ?? null) === []) {
            unset($this->hashes[$key]);
        }
    }

    public function sAdd(string $key, string $member): void
    {
        $this->sets[$key][$member] = true;
    }

    public function sRem(string $key, string $member): void
    {
        unset($this->sets[$key][$member]);
        if (($this->sets[$key] ?? null) === []) {
            unset($this->sets[$key]);
        }
    }

    public function sMembers(string $key): array
    {
        return array_map('strval', array_keys($this->sets[$key] ?? []));
    }

    public function rPush(string $key, string ...$values): void
    {
        foreach ($values as $value) {
            $this->lists[$key][] = $value;
        }
    }

    public function lRange(string $key, int $start, int $stop): array
    {
        $list = $this->lists[$key] ?? [];
        $n = count($list);
        $start = $start < 0 ? max(0, $n + $start) : $start;
        $stop = $stop < 0 ? $n + $stop : min($stop, $n - 1);

        return $stop < $start ? [] : array_slice($list, $start, $stop - $start + 1);
    }

    public function del(string ...$keys): void
    {
        foreach ($keys as $key) {
            unset($this->hashes[$key], $this->sets[$key], $this->lists[$key]);
        }
    }

    /** Tests: how many keys are left (an empty store after a flight has moved to the database). */
    public function keyCount(): int
    {
        return count($this->hashes) + count($this->sets) + count($this->lists);
    }
}
