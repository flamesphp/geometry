<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Geometry\Enum\Type;

final class MultiPoint extends Geometry
{
    /** @var list<Point> */
    public array $points;

    /**
     * @param list<Point|Coordinate|array<string|int, mixed>|object> $points
     */
    public function __construct(array $points = [])
    {
        $this->points = array_map(
            static fn (mixed $point): Point => $point instanceof Point
                ? $point
                : new Point(Coordinate::parse($point)),
            $points,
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

        throw new \InvalidArgumentException('Cannot parse MultiPoint from the given value.');
    }

    public function getType(): Type
    {
        return Type::MultiPoint;
    }

    public function getDimension(): int
    {
        return 0;
    }

    public function isEmpty(): bool
    {
        return $this->points === [];
    }

    public function getBounds(): Bounds
    {
        $bounds = Bounds::empty();
        foreach ($this->points as $point) {
            $bounds = $bounds->extend($point->coordinate);
        }
        return $bounds;
    }

    public function toWkt(): string
    {
        $suffix = $this->wktSuffix();
        $parts = array_map(
            static fn (Point $point): string => $point->coordinate->toWkt(),
            $this->points,
        );

        return 'MULTIPOINT' . $suffix . '(' . implode(', ', $parts) . ')';
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'MultiPoint',
            'coordinates' => array_map(
                static fn (Point $point): array => $point->coordinate->toGeoJson(),
                $this->points,
            ),
        ];
    }

    private function wktSuffix(): string
    {
        $hasZ = false;
        $hasM = false;
        foreach ($this->points as $point) {
            $hasZ = $hasZ || $point->coordinate->hasZ();
            $hasM = $hasM || $point->coordinate->hasM();
        }
        return match (true) {
            $hasZ && $hasM => ' ZM',
            $hasZ => ' Z',
            $hasM => ' M',
            default => '',
        };
    }
}
