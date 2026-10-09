<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Collection\Trait\Prototype as PrototypeTrait;
use Flames\Geometry\Enum\Type;

abstract class Geometry
{
    use PrototypeTrait;

    abstract public function getType(): Type;

    abstract public function getDimension(): int;

    abstract public function isEmpty(): bool;

    abstract public function getBounds(): Bounds;

    abstract public function toWkt(): string;

    /**
     * @return array<string, mixed>
     */
    abstract public function toGeoJson(): array;

    public function toGeoJsonArr(): Arr
    {
        return new Arr($this->toGeoJson());
    }

    public function toGeoJsonString(int $flags = JSON_THROW_ON_ERROR): string
    {
        return json_encode($this->toGeoJson(), $flags);
    }

    public function equals(self $other, float $epsilon = 1e-9): bool
    {
        return $this->getType() === $other->getType()
            && $this->toWkt() === $other->toWkt();
    }
}
