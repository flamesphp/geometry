<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Geometry\Enum\Type;

/**
 * Closed line string used as a polygon ring (first point equals last point).
 */
final class LinearRing extends LineString
{
    /**
     * @param list<Coordinate|array<string|int, mixed>|object> $coordinates
     */
    public function __construct(array $coordinates = [], bool $autoClose = true)
    {
        parent::__construct($coordinates);

        if ($autoClose && $this->count() >= 3 && !$this->isClosed()) {
            $this->coordinates[] = clone $this->coordinates[0];
        }

        if ($this->count() < 4 || !$this->isClosed()) {
            throw new \InvalidArgumentException('LinearRing must contain at least four positions and be closed.');
        }
    }

    public function getType(): Type
    {
        return Type::LinearRing;
    }

    public function toWkt(): string
    {
        $suffix = $this->wktSuffix();
        $parts = array_map(static fn (Coordinate $c): string => $c->toWkt(), $this->coordinates);
        return 'LINEARRING' . $suffix . '(' . implode(', ', $parts) . ')';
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
}
