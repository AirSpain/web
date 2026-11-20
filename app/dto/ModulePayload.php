<?php

namespace App\dto;

use App\Http\Controllers\Widget;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

final class ModulePayload implements Arrayable, JsonSerializable
{
    protected array $widgets = [];
    protected array $metaData = [];

    protected array $logs = [];

    protected bool $stop = false;

    protected ?string $stopReason = null;

    /**
     * @param array $widgets
     */
    public function __construct(
        public mixed $data = null,
    )
    {

    }

    public function addWidget(Widget $widget): static  {
        $this->widgets[] = $widget;

        return $this;
    }

    public function getWidgets() : array {
        return collect($this->widgets)
            ->sortBy(fn (Widget $w ) => $w->order)
            ->map(fn (Widget $w ) => $w->toArray())
            ->values()
            ->all();
    }

    public function getWidgetsBySlot(string $slot) : array {
        return collect($this->widgets)
            ->filter(fn (Widget $w ) => $w->slot === $slot)
            ->sortBy(fn (Widget $w) => $w->order)
            ->map(fn (Widget $w ) => $w->toArray())
            ->values()
            ->all();
    }

    public function setMetaData(string $key, mixed $value ) : static {
        $this->metaData[$key] = $value;
        return $this;
    }

    public function getMetadata(string $key, mixed $default = null) : mixed {
        return $this->metadata[$key] ?? $default;
    }

    public function hasMetaData(string $key) : bool {
        return array_key_exists($key, $this->metaData);
    }

    public function addLog(string $message) : static {
        $this->logs[] = $message;
        return $this;
    }

    public function getLogs() : array {
        return $this->logs;
    }
    public function halt(string $reason): static
    {
        $this->stop = true;
        $this->stopReason = $reason;
        $this->addLog("Proceso detenido: {$reason}");

        return $this;
    }

    public function isStop(): bool
    {
        return $this->stop;
    }

    public function getStopReason(): ?string
    {
        return $this->stopReason;
    }

    public function toArray(): array
    {
        return [
            'data'        => $this->data,
            'widgets'     => $this->getWidgets(),
            'meta'        => $this->meta,
            'logs'        => $this->logs,
            'halted'      => $this->stop,
            'halt_reason' => $this->stopReason,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
