<?php

declare(strict_types=1);

namespace Flames\Geometry\Enum;

enum Type: string
{
    case Point               = 'Point';
    case LineString          = 'LineString';
    case LinearRing          = 'LinearRing';
    case Polygon             = 'Polygon';
    case MultiPoint          = 'MultiPoint';
    case MultiLineString     = 'MultiLineString';
    case MultiPolygon        = 'MultiPolygon';
    case GeometryCollection  = 'GeometryCollection';

    public function dimension(): int
    {
        return match ($this) {
            self::Point, self::MultiPoint => 0,
            self::LineString, self::LinearRing, self::MultiLineString => 1,
            self::Polygon, self::MultiPolygon => 2,
            self::GeometryCollection => -1,
        };
    }
}
