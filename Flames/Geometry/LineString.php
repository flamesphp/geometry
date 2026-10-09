<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Geometry\Enum\Type;

class LineString extends Geometry
{
    /** @var list<Coordinate> */
    public array $coordinates;

    /**
     * @param list<Coordinate|array<string|int, mixed>|object> $coordinates
     */
    public function __construct(array $coordinates = [])
    {
        $this->coordinates = array_map(
            static fn (mixed $coordinate): Coordinate => Coordinate::parse($coordinate),
            $coordinates,
        );
    }

    public static function parse(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value instanceof Arr) {
            $value = $value->toArray();
        }

        if (is_array($value)) {
            return new self($value);
        }

        throw new \InvalidArgumentException('Cannot parse LineString from the given value.');
    }

    public function getType(): Type
    {
        return Type::LineString;
    }

    public function getDimension(): int
    {
        return 1;
    }

    public function isEmpty(): bool
    {
        return $this->coordinates === [];
    }

    public function count(): int
    {
        return count($this->coordinates);
    }

    public function isClosed(float $epsilon = 1e-9): bool
    {
        if ($this->count() < 2) {
            return false;
        }
        return $this->coordinates[0]->equals($this->coordinates[$this->count() - 1], $epsilon);
    }

    public function getBounds(): Bounds
    {
        $bounds = Bounds::empty();
        foreach ($this->coordinates as $coordinate) {
            $bounds = $bounds->extend($coordinate);
        }
        return $bounds;
    }

    public function toWkt(): string
    {
        $suffix = $this->wktSuffix();
        $parts = array_map(static fn (Coordinate $c): string => $c->toWkt(), $this->coordinates);
        return 'LINESTRING' . $suffix . '(' . implode(', ', $parts) . ')';
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'LineString',
            'coordinates' => array_map(
                static fn (Coordinate $c): array => $c->toGeoJson(),
                $this->coordinates,
            ),
        ];
    }

    protected function wktSuffix(): string
    {
        $hasZ = false;
        $hasM = false;
        foreach ($this->coordinates as $coordinate) {
            $hasZ = $hasZ || $coordinate->hasZ();
            $hasM = $hasM || $coordinate->hasM();
        }
        return match (true) {
            $hasZ && $hasM => ' ZM',
            $hasZ => ' Z',
            $hasM => ' M',
            default => '',
        };
    }
}
