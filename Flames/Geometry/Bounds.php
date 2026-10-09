<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;

/**
 * Axis-aligned bounding box (envelope).
 */
final readonly class Bounds
{
    public function __construct(
        public float $minX,
        public float $minY,
        public float $maxX,
        public float $maxY,
    ) {
    }

    public static function empty(): self
    {
        return new self(INF, INF, -INF, -INF);
    }

    public static function fromCoordinate(Coordinate $coordinate): self
    {
        return new self($coordinate->x, $coordinate->y, $coordinate->x, $coordinate->y);
    }

    public function isEmpty(): bool
    {
        return $this->minX === INF;
    }

    public function extend(Coordinate $coordinate): self
    {
        if ($this->isEmpty()) {
            return self::fromCoordinate($coordinate);
        }
        return new self(
            min($this->minX, $coordinate->x),
            min($this->minY, $coordinate->y),
            max($this->maxX, $coordinate->x),
            max($this->maxY, $coordinate->y),
        );
    }

    public function merge(self $other): self
    {
        if ($this->isEmpty()) {
            return $other;
        }
        if ($other->isEmpty()) {
            return $this;
        }
        return new self(
            min($this->minX, $other->minX),
            min($this->minY, $other->minY),
            max($this->maxX, $other->maxX),
            max($this->maxY, $other->maxY),
        );
    }

    public function contains(Coordinate $coordinate): bool
    {
        if ($this->isEmpty()) {
            return false;
        }
        return $coordinate->x >= $this->minX
            && $coordinate->x <= $this->maxX
            && $coordinate->y >= $this->minY
            && $coordinate->y <= $this->maxY;
    }

    /**
     * @return array{minX: float, minY: float, maxX: float, maxY: float}
     */
    public function toArray(): array
    {
        return [
            'minX' => $this->minX,
            'minY' => $this->minY,
            'maxX' => $this->maxX,
            'maxY' => $this->maxY,
        ];
    }

    public function toArr(): Arr
    {
        return new Arr($this->toArray());
    }
}
