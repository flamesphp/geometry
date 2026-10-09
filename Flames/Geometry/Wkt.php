<?php

declare(strict_types=1);

namespace Flames\Geometry;

/**
 * @internal
 */
final class Wkt
{
    public static function read(string $wkt): Geometry
    {
        $wkt = trim($wkt);
        if ($wkt === '') {
            throw new \InvalidArgumentException('WKT string cannot be empty.');
        }

        $open = strpos($wkt, '(');
        if ($open === false) {
            throw new \InvalidArgumentException('Invalid WKT: missing opening parenthesis.');
        }

        $close = self::findMatchingClose($wkt, $open);
        $typePart = strtoupper(trim(substr($wkt, 0, $open)));
        $content = substr($wkt, $open + 1, $close - $open - 1);

        [$type, $dimension] = self::parseType($typePart);

        return match ($type) {
            'POINT' => new Point(self::parseCoordinate($content, $dimension)),
            'LINESTRING' => new LineString(self::parseCoordinateList($content, $dimension)),
            'LINEARRING' => new LinearRing(self::parseCoordinateList($content, $dimension), autoClose: false),
            'POLYGON' => self::parsePolygon($content, $dimension),
            'MULTIPOINT' => self::parseMultiPoint($content, $dimension),
            'MULTILINESTRING' => self::parseMultiLineString($content, $dimension),
            'MULTIPOLYGON' => self::parseMultiPolygon($content, $dimension),
            'GEOMETRYCOLLECTION' => self::parseGeometryCollection($content),
            default => throw new \InvalidArgumentException(sprintf('Unsupported WKT geometry type: %s.', $type)),
        };
    }

    /**
     * @return array{0: string, 1: int}
     */
    private static function parseType(string $typePart): array
    {
        if (preg_match('/^(POINT|LINESTRING|LINEARRING|POLYGON|MULTIPOINT|MULTILINESTRING|MULTIPOLYGON|GEOMETRYCOLLECTION)(?:\s+(Z\s*M|ZM|Z|M))?$/', $typePart, $matches) !== 1) {
            throw new \InvalidArgumentException(sprintf('Invalid WKT geometry type: %s.', $typePart));
        }

        $suffix = isset($matches[2]) ? str_replace(' ', '', $matches[2]) : '';
        $dimension = match ($suffix) {
            'ZM' => 4,
            'Z'  => 3,
            'M'  => 3,
            default => 2,
        };

        return [$matches[1], $dimension];
    }

    private static function parsePolygon(string $content, int $dimension): Polygon
    {
        $rings = self::splitTopLevelGroups($content);
        if ($rings === []) {
            throw new \InvalidArgumentException('Polygon WKT must contain at least one ring.');
        }

        $parsedRings = array_map(
            static fn (string $ring): LinearRing => new LinearRing(
                self::parseCoordinateList(self::stripOuterParentheses($ring), $dimension),
                autoClose: false,
            ),
            $rings,
        );

        $exterior = array_shift($parsedRings);
        return new Polygon($exterior, $parsedRings);
    }

    private static function parseMultiPoint(string $content, int $dimension): MultiPoint
    {
        $items = self::splitByComma($content);
        $points = array_map(
            static function (string $item) use ($dimension): Point {
                $item = trim($item);
                if (str_starts_with($item, '(')) {
                    $item = self::stripOuterParentheses($item);
                }
                return new Point(self::parseCoordinate($item, $dimension));
            },
            $items,
        );
        return new MultiPoint($points);
    }

    private static function parseMultiLineString(string $content, int $dimension): MultiLineString
    {
        $groups = self::splitTopLevelGroups($content);
        $lineStrings = array_map(
            static fn (string $group): LineString => new LineString(
                self::parseCoordinateList(self::stripOuterParentheses($group), $dimension),
            ),
            $groups,
        );
        return new MultiLineString($lineStrings);
    }

    private static function parseMultiPolygon(string $content, int $dimension): MultiPolygon
    {
        $polygonGroups = self::splitTopLevelGroups($content);
        $polygons = array_map(
            static function (string $polygonGroup) use ($dimension): Polygon {
                $rings = self::splitTopLevelGroups(self::stripOuterParentheses($polygonGroup));
                $parsedRings = array_map(
                    static fn (string $ring): LinearRing => new LinearRing(
                        self::parseCoordinateList(self::stripOuterParentheses($ring), $dimension),
                        autoClose: false,
                    ),
                    $rings,
                );
                $exterior = array_shift($parsedRings);
                return new Polygon($exterior, $parsedRings);
            },
            $polygonGroups,
        );
        return new MultiPolygon($polygons);
    }

    private static function parseGeometryCollection(string $content): GeometryCollection
    {
        $parts = self::splitByComma($content);
        $geometries = array_map(
            self::read(...),
            $parts,
        );
        return new GeometryCollection($geometries);
    }

    /**
     * @return list<Coordinate>
     */
    private static function parseCoordinateList(string $content, int $dimension): array
    {
        return array_map(
            static fn (string $part): Coordinate => self::parseCoordinate($part, $dimension),
            self::splitByComma($content),
        );
    }

    private static function parseCoordinate(string $content, int $dimension): Coordinate
    {
        $parts = preg_split('/\s+/', trim($content)) ?: [];
        if (count($parts) < 2) {
            throw new \InvalidArgumentException(sprintf('Invalid coordinate WKT: %s.', $content));
        }

        $x = (float) $parts[0];
        $y = (float) $parts[1];
        $z = null;
        $m = null;

        if ($dimension === 4) {
            $z = (float) ($parts[2] ?? 0.0);
            $m = (float) ($parts[3] ?? 0.0);
        } elseif ($dimension === 3) {
            if (count($parts) >= 3) {
                $z = (float) $parts[2];
            }
            if (count($parts) >= 4) {
                $m = (float) $parts[3];
            }
        }

        return new Coordinate($x, $y, $z, $m);
    }

    /**
     * @return list<string>
     */
    private static function splitByComma(string $content): array
    {
        $parts = [];
        $depth = 0;
        $current = '';
        $length = strlen($content);

        for ($index = 0; $index < $length; $index++) {
            $char = $content[$index];
            if ($char === '(') {
                $depth++;
                $current .= $char;
            } elseif ($char === ')') {
                $depth--;
                $current .= $char;
            } elseif ($char === ',' && $depth === 0) {
                $parts[] = trim($current);
                $current = '';
            } else {
                $current .= $char;
            }
        }

        if (trim($current) !== '') {
            $parts[] = trim($current);
        }

        return $parts;
    }

    /**
     * @return list<string>
     */
    private static function splitTopLevelGroups(string $content): array
    {
        $groups = [];
        $depth = 0;
        $start = null;
        $length = strlen($content);

        for ($index = 0; $index < $length; $index++) {
            $char = $content[$index];
            if ($char === '(') {
                if ($depth === 0) {
                    $start = $index;
                }
                $depth++;
            } elseif ($char === ')') {
                $depth--;
                if ($depth === 0 && $start !== null) {
                    $groups[] = substr($content, $start, $index - $start + 1);
                    $start = null;
                }
            }
        }

        return $groups;
    }

    private static function stripOuterParentheses(string $value): string
    {
        $value = trim($value);
        if (str_starts_with($value, '(') && str_ends_with($value, ')')) {
            return substr($value, 1, -1);
        }
        return $value;
    }

    private static function findMatchingClose(string $wkt, int $open): int
    {
        $depth = 0;
        $length = strlen($wkt);

        for ($index = $open; $index < $length; $index++) {
            if ($wkt[$index] === '(') {
                $depth++;
            } elseif ($wkt[$index] === ')') {
                $depth--;
                if ($depth === 0) {
                    return $index;
                }
            }
        }

        throw new \InvalidArgumentException('Invalid WKT: unbalanced parentheses.');
    }
}
