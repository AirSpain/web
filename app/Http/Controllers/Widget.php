<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Validator;
use JsonSerializable;

class Widget implements Arrayable, JsonSerializable
{
    public function __construct(
        public readonly string $component,
        public readonly array $props,
        public readonly string $slot,
        public readonly int $order
    ) {}

    protected function validate(array $data): array
    {
        return Validator::make($data, $this->rules(), [
            'component.regex' => 'The component name must follow the format "ModuleName::Routeto/Component"',
        ]);
    }

    public function jsonSerialize(): mixed
    {
        return $this->toArray();
    }

    protected function rules()
    {
        return [
            'component' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]+::[A-Za-z0-9_\/-]+$/'],
            'props' => ['present', 'array'],
            'slot' => ['required', 'string', 'min:1'],
            'order' => ['required', 'integer', 'min:0'],
        ];
    }

    public function toArray(): array {
        return [
            'component' => $this->component,
            'props' => $this->props,
            'slot' => $this->slot,
            'order' => $this->order,
        ];
    }
}
