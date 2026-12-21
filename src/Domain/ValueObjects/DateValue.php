<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonSerializable;

final class DateValue implements JsonSerializable {
    private DateTimeImmutable $value;

    public function __construct(string $value) {
        $clean = trim($value);

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $clean);
        // Kontrollera format (YYYY-MM-DD)
        if (!$date) {
            throw new InvalidArgumentException("Invalid date format: {$value}");
        }

        // Kontrollera att datumet faktiskt existerar
        if ($date->format('Y-m-d') !== $clean) {
            throw new InvalidArgumentException("Invalid date: {$value}");
        }

        $this->value = $date;
    }

    public static function fromString(string $value) : self {
        return new self($value);
    }

    public function __toString() : string {
        return $this->toString();
    }

    public function toString() : string {
        return $this->value->format('Y-m-d');
    }

    public function getValue() : DateTimeImmutable {
        return $this->value;
    }

    public function jsonSerialize() : string {
        return $this->toString();
    }

    public function equals(self $other) : bool {
        return $this->value === $other->value;
    }
}
