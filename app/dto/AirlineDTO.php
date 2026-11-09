<?php

namespace App\dto;

use App\Models\Airline;

class AirlineDTO
{
    public string $id;

    public string $name;

    public string $code;

    public bool $isCharter;

    private function __construct(Airline $airline)
    {
        $this->id = (string) $airline->id;
        $this->name = $airline->name;
        $this->code = $airline->callsign ?? '';
        $this->isCharter = (bool) $airline->is_charter;
    }

    public static function build(array $data): AirlineDTO
    {
        $airline = new Airline;
        $airline->forceFill([
            'id' => $data['id'],
            'name' => $data['name'],
            'callsign' => $data['code'] ?? '',
            'is_charter' => $data['isCharter'] ?? false,
        ]);

        return new self($airline);
    }

    public static function convertEntityListToDtoList(array $entityList): array
    {
        $response = [];
        foreach ($entityList as $entity) {
            $response[] = new AirlineDTO($entity);
        }

        return $response;
    }

    public function convertToEntity(): Airline
    {
        $airline = new Airline;
        $airline->forceFill([
            'id' => $this->id,
            'name' => $this->name,
            'callsign' => $this->code,
            'is_charter' => $this->isCharter,
        ]);

        return $airline;
    }
}
