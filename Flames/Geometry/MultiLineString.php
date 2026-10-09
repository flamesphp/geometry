<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Arr;
use Flames\Geometry\Enum\Type;

final class MultiLineString extends Geometry
{
    /** @var list<LineString> */
    public array $lineStrings;

    /**
     * @param list<LineString|list<Coordinate|array<string|int, mixed>|object>> $lineStrings
     */
    public function __construct(array $lineStrings = [])
    {
        $this->lineStrings = array_map(
            LineString::parse(...),
            $lineStrings,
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

        throw new \InvalidArgumentException('Cannot parse MultiLineString from the given value.');
    }

    public function getType(): Type
    {
        return Type::MultiLineString;
    }

    public function getDimension(): int
    {
        return 1;
    }

    public function isEmpty(): bool
    {
        return $this->lineStrings === [];
    }

    public function getBounds(): Bounds
    {
        $bounds = Bounds::empty();
        foreach ($this->lineStrings as $lineString) {
            $bounds = $bounds->merge($lineString->getBounds());
        }
        return $bounds;
    }

    public function toWkt(): string
    {
        $suffix = $this->wktSuffix();
        $parts = array_map(
            static fn (LineString $lineString): string => '(' . implode(', ', array_map(
                static fn (Coordinate $c): string => $c->toWkt(),
                $lineString->coordinates,
            )) . ')',
            $this->lineStrings,
        );
        return 'MULTILINESTRING' . $suffix . '(' . implode(', ', $parts) . ')';
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'MultiLineString',
            'coordinates' => array_map(
                static fn (LineString $lineString): array => array_map(
                    static fn (Coordinate $c): array => $c->toGeoJson(),
                    $lineString->coordinates,
                ),
                $this->lineStrings,
            ),
        ];
    }

    private function wktSuffix(): string
    {
        $hasZ = false;
        $hasM = false;
        foreach ($this->lineStrings as $lineString) {
            foreach ($lineString->coordinates as $coordinate) {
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
