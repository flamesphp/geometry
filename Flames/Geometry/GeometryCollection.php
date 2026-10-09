<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Geometry\Enum\Type;

final class GeometryCollection extends Geometry
{
    /** @var list<Geometry> */
    public array $geometries;

    /**
     * @param list<Geometry> $geometries
     */
    public function __construct(array $geometries = [])
    {
        $this->geometries = array_map(
            static fn (mixed $geometry): Geometry => $geometry instanceof Geometry
                ? $geometry
                : Geometries::parse($geometry),
            $geometries,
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

        throw new \InvalidArgumentException('Cannot parse GeometryCollection from the given value.');
    }

    public function getType(): Type
    {
        return Type::GeometryCollection;
    }

    public function getDimension(): int
    {
        $max = -1;
        foreach ($this->geometries as $geometry) {
            $max = max($max, $geometry->getDimension());
        }
        return $max;
    }

    public function isEmpty(): bool
    {
        return $this->geometries === [];
    }

    public function getBounds(): Bounds
    {
        $bounds = Bounds::empty();
        foreach ($this->geometries as $geometry) {
            $bounds = $bounds->merge($geometry->getBounds());
        }
        return $bounds;
    }

    public function toWkt(): string
    {
        $parts = array_map(
            static fn (Geometry $geometry): string => $geometry->toWkt(),
            $this->geometries,
        );
        return 'GEOMETRYCOLLECTION(' . implode(', ', $parts) . ')';
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'GeometryCollection',
            'geometries' => array_map(
                static fn (Geometry $geometry): array => $geometry->toGeoJson(),
                $this->geometries,
            ),
        ];
    }
}
