<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Geometry\Enum\Type;

final class Point extends Geometry
{
    public function __construct(
        public Coordinate $coordinate,
    ) {
    }

    public function getType(): Type
    {
        return Type::Point;
    }

    public function getDimension(): int
    {
        return 0;
    }

    public function isEmpty(): bool
    {
        return false;
    }

    public function getBounds(): Bounds
    {
        return Bounds::fromCoordinate($this->coordinate);
    }

    public function toWkt(): string
    {
        $suffix = $this->wktSuffix();
        return 'POINT' . $suffix . '(' . $this->coordinate->toWkt() . ')';
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'Point',
            'coordinates' => $this->coordinate->toGeoJson(),
        ];
    }

    private function wktSuffix(): string
    {
        $hasZ = $this->coordinate->hasZ();
        $hasM = $this->coordinate->hasM();
        return match (true) {
            $hasZ && $hasM => ' ZM',
            $hasZ => ' Z',
            $hasM => ' M',
            default => '',
        };
    }
}
