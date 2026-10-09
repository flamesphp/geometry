<?php

declare(strict_types=1);

namespace Flames\Geometry\Pg;

use Flames\Collection\Trait\Prototype as PrototypeTrait;
use Flames\Geometry\Coordinate;

/**
 * PostgreSQL native geometry literal (line, box, path, …).
 *
 * Distinct from PostGIS {@see \Flames\Geometry\Point}: these are PG built-in types
 * stored as text literals, not WKT/EWKB.
 *
 * For native point2d columns use {@see Coordinate} or {@see \Flames\Collection\Vector2Immutable}.
 */
final readonly class Geo implements \Stringable
{
    use PrototypeTrait;

    /** @var list<string> */
    public const array KINDS = ['line', 'lseg', 'box', 'path', 'polygon2d', 'circle'];

    public function __construct(
        public string $kind,
        public string $literal,
    ) {
        self::__assertKind($kind);
    }

    public static function parse(string $kind, mixed $value): self
    {
        self::__assertKind($kind);

        if ($value instanceof self) {
            if ($value->kind !== $kind) {
                throw new \InvalidArgumentException(sprintf('Expected geo kind %s but got %s.', $kind, $value->kind));
            }

            return $value;
        }

        $literal = trim((string) $value);

        if ($kind === 'box') {
            $literal = self::__normalizeBoxLiteral($literal);
        }

        return new self($kind, $literal);
    }

    public function __toString(): string
    {
        return $this->literal;
    }

    public function equals(self $other): bool
    {
        return $this->kind === $other->kind
            && self::__normalizeComparable($this->literal) === self::__normalizeComparable($other->literal);
    }

    private static function __assertKind(string $kind): void
    {
        if (!in_array($kind, self::KINDS, true)) {
            throw new \InvalidArgumentException('Unsupported native geo kind: ' . $kind);
        }
    }

    private static function __normalizeComparable(string $value): string
    {
        return strtolower(preg_replace('/\s+/', '', $value) ?? '');
    }

    public static function __normalizeBoxLiteral(string $value): string
    {
        if (preg_match(
            '/\(?\s*\(?\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\)\s*,\s*\(?\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\)?\s*\)?/',
            $value,
            $matches,
        ) !== 1) {
            return $value;
        }

        $x1 = (float) $matches[1];
        $y1 = (float) $matches[2];
        $x2 = (float) $matches[3];
        $y2 = (float) $matches[4];

        return sprintf(
            '(%s,%s),(%s,%s)',
            self::__formatCoord(min($x1, $x2)),
            self::__formatCoord(min($y1, $y2)),
            self::__formatCoord(max($x1, $x2)),
            self::__formatCoord(max($y1, $y2)),
        );
    }

    private static function __formatCoord(float $value): string
    {
        if ($value === (float) (int) $value) {
            return (string) (int) $value;
        }

        return rtrim(rtrim(sprintf('%.8F', $value), '0'), '.');
    }
}
