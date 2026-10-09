<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Geometry\Enum\Type;

final class MultiPolygon extends Geometry
{
    /** @var list<Polygon> */
    public array $polygons;

    /**
     * @param list<Polygon|list<LinearRing|list<Coordinate|array<string|int, mixed>|object>>> $polygons
     */
    public function __construct(array $polygons = [])
    {
        $this->polygons = array_map(
            static fn (mixed $polygon): Polygon => $polygon instanceof Polygon
                ? $polygon
                : Polygon::parse($polygon),
            $polygons,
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

        throw new \InvalidArgumentException('Cannot parse MultiPolygon from the given value.');
    }

    public function getType(): Type
    {
        return Type::MultiPolygon;
    }

    public function getDimension(): int
    {
        return 2;
    }

    public function isEmpty(): bool
    {
        return $this->polygons === [];
    }

    public function getBounds(): Bounds
    {
        $bounds = Bounds::empty();
        foreach ($this->polygons as $polygon) {
            $bounds = $bounds->merge($polygon->getBounds());
        }
        return $bounds;
    }

    public function toWkt(): string
    {
        $suffix = $this->wktSuffix();
        $polygonParts = [];
        foreach ($this->polygons as $polygon) {
            $rings = [$polygon->exteriorRing, ...$polygon->interiorRings];
            $ringParts = array_map(
                static fn (LinearRing $ring): string => '(' . implode(', ', array_map(
                    static fn (Coordinate $c): string => $c->toWkt(),
                    $ring->coordinates,
                )) . ')',
                $rings,
            );
            $polygonParts[] = '(' . implode(', ', $ringParts) . ')';
        }
        return 'MULTIPOLYGON' . $suffix . '(' . implode(', ', $polygonParts) . ')';
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'MultiPolygon',
            'coordinates' => array_map(
                static fn (Polygon $polygon): array => array_map(
                    static fn (LinearRing $ring): array => array_map(
                        static fn (Coordinate $c): array => $c->toGeoJson(),
                        $ring->coordinates,
                    ),
                    [$polygon->exteriorRing, ...$polygon->interiorRings],
                ),
                $this->polygons,
            ),
        ];
    }

    private function wktSuffix(): string
    {
        $hasZ = false;
        $hasM = false;
        foreach ($this->polygons as $polygon) {
            foreach ([$polygon->exteriorRing, ...$polygon->interiorRings] as $ring) {
                foreach ($ring->coordinates as $coordinate) {
                    $hasZ = $hasZ || $coordinate->hasZ();
                    $hasM = $hasM || $coordinate->hasM();
                }
            }
        }
        return match (true) {
            $hasZ && $hasM => ' ZM',
            $hasZ => ' Z',
            $hasM => ' M',
            default => '',
        };
    }
}
