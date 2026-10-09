<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Geometry\Enum\Type;

final class Polygon extends Geometry
{
    public LinearRing $exteriorRing;

    /** @var list<LinearRing> */
    public array $interiorRings;

    /**
     * @param LinearRing|list<Coordinate|array<string|int, mixed>|object> $exteriorRing
     * @param list<LinearRing|list<Coordinate|array<string|int, mixed>|object>> $interiorRings
     */
    public function __construct(LinearRing|array $exteriorRing, array $interiorRings = [])
    {
        $this->exteriorRing = $exteriorRing instanceof LinearRing
            ? $exteriorRing
            : new LinearRing($exteriorRing);

        $this->interiorRings = array_map(
            static fn (LinearRing|array $ring): LinearRing => $ring instanceof LinearRing
                ? $ring
                : new LinearRing($ring),
            $interiorRings,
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

        if (!is_array($value) || $value === []) {
            throw new \InvalidArgumentException('Cannot parse Polygon from the given value.');
        }

        $exterior = array_shift($value);
        return new self($exterior, $value);
    }

    public function getType(): Type
    {
        return Type::Polygon;
    }

    public function getDimension(): int
    {
        return 2;
    }

    public function isEmpty(): bool
    {
        return $this->exteriorRing->isEmpty();
    }

    public function getBounds(): Bounds
    {
        return $this->exteriorRing->getBounds();
    }

    public function toWkt(): string
    {
        $rings = [$this->exteriorRing, ...$this->interiorRings];
        $suffix = $this->wktSuffix($rings);
        $parts = array_map(
            static fn (LinearRing $ring): string => '(' . implode(', ', array_map(
                static fn (Coordinate $c): string => $c->toWkt(),
                $ring->coordinates,
            )) . ')',
            $rings,
        );
        return 'POLYGON' . $suffix . '(' . implode(', ', $parts) . ')';
    }

    public function toGeoJson(): array
    {
        $rings = [$this->exteriorRing, ...$this->interiorRings];
        return [
            'type' => 'Polygon',
            'coordinates' => array_map(
                static fn (LinearRing $ring): array => array_map(
                    static fn (Coordinate $c): array => $c->toGeoJson(),
                    $ring->coordinates,
                ),
                $rings,
            ),
        ];
    }

    /**
     * @param list<LinearRing> $rings
     */
    private function wktSuffix(array $rings): string
    {
        $hasZ = false;
        $hasM = false;
        foreach ($rings as $ring) {
            foreach ($ring->coordinates as $coordinate) {
                $hasZ = $hasZ || $coordinate->hasZ();
                $hasM = $hasM || $coordinate->hasM();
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
