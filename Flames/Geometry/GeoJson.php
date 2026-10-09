<?php

declare(strict_types=1);

namespace Flames\Geometry;

/**
 * @internal
 */
final class GeoJson
{
    /**
     * @param array<string, mixed>|string $json
     */
    public static function read(array|string $json): Geometry
    {
        if (is_string($json)) {
            $json = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        }

        if (!is_array($json)) {
            throw new \InvalidArgumentException('GeoJSON must be an array or JSON string.');
        }

        $type = $json['type'] ?? null;
        if (!is_string($type)) {
            throw new \InvalidArgumentException('GeoJSON geometry must contain a type field.');
        }

        return match ($type) {
            'Point' => new Point(Coordinate::parse($json['coordinates'] ?? [])),
            'LineString' => LineString::parse($json['coordinates'] ?? []),
            'Polygon' => Polygon::parse($json['coordinates'] ?? []),
            'MultiPoint' => MultiPoint::parse($json['coordinates'] ?? []),
            'MultiLineString' => MultiLineString::parse($json['coordinates'] ?? []),
            'MultiPolygon' => MultiPolygon::parse($json['coordinates'] ?? []),
            'GeometryCollection' => new GeometryCollection(
                array_map(
                    self::read(...),
                    $json['geometries'] ?? [],
                ),
            ),
            default => throw new \InvalidArgumentException(sprintf('Unsupported GeoJSON geometry type: %s.', $type)),
        };
    }
}
