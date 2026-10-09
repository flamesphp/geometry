<?php

declare(strict_types=1);

namespace Flames\Geometry;

use Flames\Collection\Enum\Prototype\Type as PrototypeType;
use Flames\Collection\Trait\Prototype as PrototypeTrait;

/**
 * Factory and parser utilities for OGC/SFA geometry types.
 */
final class Geometries
{
    use PrototypeTrait;

    public static function coordinate(mixed $value, mixed $y = null, mixed $z = null, mixed $m = null): Coordinate
    {
        return Coordinate::parse($value, $y, $z, $m);
    }

    public static function point(mixed $coordinate): Point
    {
        return new Point(Coordinate::parse($coordinate));
    }

    /**
     * @param list<Coordinate|array<string|int, mixed>|object> $coordinates
     */
    public static function lineString(array $coordinates = []): LineString
    {
        return new LineString($coordinates);
    }

    /**
     * @param LinearRing|list<Coordinate|array<string|int, mixed>|object> $exteriorRing
     * @param list<LinearRing|list<Coordinate|array<string|int, mixed>|object>> $interiorRings
     */
    public static function polygon(LinearRing|array $exteriorRing, array $interiorRings = []): Polygon
    {
        return new Polygon($exteriorRing, $interiorRings);
    }

    /**
     * @param list<Coordinate|array<string|int, mixed>|object> $coordinates
     */
    public static function linearRing(array $coordinates = [], bool $autoClose = true): LinearRing
    {
        return new LinearRing($coordinates, $autoClose);
    }

    /**
     * @param list<Point|Coordinate|array<string|int, mixed>|object> $points
     */
    public static function multiPoint(array $points = []): MultiPoint
    {
        return new MultiPoint($points);
    }

    /**
     * @param list<LineString|list<Coordinate|array<string|int, mixed>|object>> $lineStrings
     */
    public static function multiLineString(array $lineStrings = []): MultiLineString
    {
        return new MultiLineString($lineStrings);
    }

    /**
     * @param list<Polygon|list<LinearRing|list<Coordinate|array<string|int, mixed>|object>>> $polygons
     */
    public static function multiPolygon(array $polygons = []): MultiPolygon
    {
        return new MultiPolygon($polygons);
    }

    /**
     * @param list<Geometry> $geometries
     */
    public static function collection(array $geometries = []): GeometryCollection
    {
        return new GeometryCollection($geometries);
    }

    public static function fromWkt(string $wkt): Geometry
    {
        return Wkt::read($wkt);
    }

    /**
     * @param array<string, mixed>|string $json
     */
    public static function fromGeoJson(array|string $json): Geometry
    {
        return GeoJson::read($json);
    }

    public static function parse(mixed $value): Geometry
    {
        if ($value instanceof Geometry) {
            return $value;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[')) {
                return self::fromGeoJson($trimmed);
            }
            return self::fromWkt($trimmed);
        }

        if (is_array($value)) {
            if (isset($value['type'])) {
                return self::fromGeoJson($value);
            }
            if ($value === []) {
                throw new \InvalidArgumentException('Cannot parse geometry from an empty array.');
            }
            if (isset($value[0][0][0]) && is_array($value[0][0][0])) {
                return MultiPolygon::parse($value);
            }
            if (isset($value[0][0]) && is_array($value[0][0]) && is_numeric($value[0][0][0] ?? null)) {
                return Polygon::parse($value);
            }
            if (isset($value[0][0]) && is_numeric($value[0][0])) {
                return LineString::parse($value);
            }
            if (isset($value[0]) && is_numeric($value[0])) {
                return self::point($value);
            }
        }

        throw new \InvalidArgumentException('Cannot parse geometry from the given value.');
    }

    protected static function __defaultPrototypeType__(): PrototypeType
    {
        return PrototypeType::STATIC;
    }
}
