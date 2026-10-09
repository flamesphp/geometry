<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Collection\Trait\Prototype as PrototypeTrait;
use Flames\Collection\Vector2;

/**
 * Geographic coordinate (x/longitude, y/latitude) with optional z and m measures.
 */
final class Coordinate implements \Stringable
{
    use PrototypeTrait;

    public function __construct(
        public float $x = 0.0,
        public float $y = 0.0,
        public float|null $z = null,
        public float|null $m = null,
    ) {
    }

    public static function parse(mixed $value, mixed $y = null, mixed $z = null, mixed $m = null): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value instanceof Vector2) {
            return new self($value->x, $value->y, $z !== null ? (float) $z : null, $m !== null ? (float) $m : null);
        }

        if ($y !== null) {
            return new self(
                (float) $value,
                (float) $y,
                $z !== null ? (float) $z : null,
                $m !== null ? (float) $m : null,
            );
        }

        if ($value instanceof Arr) {
            $value = $value->toArray();
        }

        if (is_array($value)) {
            return new self(
                (float) ($value['x'] ?? $value[0] ?? 0.0),
                (float) ($value['y'] ?? $value[1] ?? 0.0),
                isset($value['z']) || isset($value[2]) ? (float) ($value['z'] ?? $value[2]) : null,
                isset($value['m']) || isset($value[3]) ? (float) ($value['m'] ?? $value[3]) : null,
            );
        }

        if (is_object($value)) {
            return new self(
                (float) ($value->x ?? 0.0),
                (float) ($value->y ?? 0.0),
                isset($value->z) ? (float) $value->z : null,
                isset($value->m) ? (float) $value->m : null,
            );
        }

        throw new \InvalidArgumentException('Cannot parse Coordinate from the given value.');
    }

    public function hasZ(): bool
    {
        return $this->z !== null;
    }

    public function hasM(): bool
    {
        return $this->m !== null;
    }

    public function equals(self $other, float $epsilon = 1e-9): bool
    {
        return abs($this->x - $other->x) <= $epsilon
            && abs($this->y - $other->y) <= $epsilon
            && ($this->z === null && $other->z === null || $this->z !== null && $other->z !== null && abs($this->z - $other->z) <= $epsilon)
            && ($this->m === null && $other->m === null || $this->m !== null && $other->m !== null && abs($this->m - $other->m) <= $epsilon);
    }

    public function toVector2(): Vector2
    {
        return new Vector2($this->x, $this->y);
    }

    /**
     * @return list<float>
     */
    public function toGeoJson(): array
    {
        $coords = [$this->x, $this->y];
        if ($this->z !== null) {
            $coords[] = $this->z;
        }
        if ($this->m !== null) {
            $coords[] = $this->m;
        }
        return $coords;
    }

    public function toWkt(): string
    {
        $parts = [(string) $this->x, (string) $this->y];
        if ($this->z !== null) {
            $parts[] = (string) $this->z;
        }
        if ($this->m !== null) {
            $parts[] = (string) $this->m;
        }
        return implode(' ', $parts);
    }

    /**
     * @return array{x: float, y: float, z?: float, m?: float}
     */
    public function toArray(): array
    {
        $array = ['x' => $this->x, 'y' => $this->y];
        if ($this->z !== null) {
            $array['z'] = $this->z;
        }
        if ($this->m !== null) {
            $array['m'] = $this->m;
        }
        return $array;
    }

    public function toArr(): Arr
    {
        return new Arr($this->toArray());
    }

    public function toGeoJsonArr(): Arr
    {
        return new Arr($this->toGeoJson());
    }

    public function __toString(): string
    {
        return $this->toWkt();
    }
}
