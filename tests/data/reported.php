<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces\Tests\data;

use IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces\Tests\data\Vendor\Logs;

interface Clock
{
    public function now(): int;
}

interface NamedClock extends Clock
{
    public function name(): string;
}

interface Value
{
}

final class SystemClock implements Clock, Logs, Value
{
    public function now(): int
    {
        return time();
    }

    public function log(): void
    {
    }

    public function isSameKind(Clock $other): bool
    {
        return $other instanceof self
            && $other::class === self::class;
    }
}

class FakeClock implements Clock
{
    public function now(): int
    {
        return 1;
    }

    public function isFake(Clock $other): bool
    {
        return $other instanceof static;
    }
}

abstract class SlowClock implements Clock
{
}

enum FixedClock: int implements Clock
{
    case Zero = 0;

    public function now(): int
    {
        return $this->value;
    }
}

final class NamedByCity implements NamedClock
{
    public function name(): string { return 'London'; }

    public function now(): int
    {
        return 1;
    }
}

/**
 * @template T of Clock
 */
final class Holds
{
    /**
     * @param T $clock
     */
    public function test(Clock $clock): bool
    {
        return $clock instanceof SystemClock;
    }

    /**
     * @param list<Clock> $clocks
     */
    public function byPhpDoc(array $clocks): bool
    {
        return $clocks[0] instanceof SystemClock;
    }
}

final class Tests
{
    public function __construct(private Clock $clock)
    {
    }

    public function byInstanceof(?Clock $maybe, Clock|string $orText, Clock&Value $both, Clock&Logs $logs, NamedClock $named): int
    {
        if ($this->clock instanceof SystemClock) {
            return 1;
        } elseif (! $this->clock instanceof FakeClock) {
            return 2;
        }

        $tests = [
            $maybe instanceof SystemClock,
            $orText instanceof SystemClock,
            $both instanceof SystemClock,
            $logs instanceof SystemClock,
            $named instanceof NamedByCity,
            $maybe instanceof SlowClock,
            $maybe instanceof FixedClock,
        ];

        $ask = static fn (Clock $each): int => $each instanceof SystemClock ? 1 : 0;

        return $ask($this->clock);
    }

    public function byMatch(Clock $clock): int
    {
        return match (true) {
            $clock instanceof SystemClock => 1,
            $clock instanceof FakeClock,
            $clock instanceof SlowClock => 2,
            default => 3,
        };
    }

    public function byClassName(Clock $clock): int
    {
        $tests = [
            $clock::class === SystemClock::class,
            SystemClock::class !== $clock::class,
            $clock::CLASS == SystemClock::CLASS,
            get_class($clock) != SystemClock::class,
            \GET_CLASS($clock) === SystemClock::class,
        ];

        $matched = match ($clock::class) {
            SystemClock::class => 1,
            FakeClock::class,
            FixedClock::class => 2,
            default => 3,
        };

        switch (get_class($clock)) {
            case SystemClock::class:
                return 1;
            default:
                return $matched;
        }
    }

    public function byIsA(Clock $clock): bool
    {
        return is_a($clock, SystemClock::class) || \is_a($clock, SystemClock::class, false);
    }

    public function besideAnotherInterfaceOrClass(Tests|Clock $either, Clock $clock): int
    {
        $tests = [
            $either instanceof SystemClock,
            self::remote() instanceof SystemClock,
        ];

        return match ($clock::class) {
            NoSuchClass::class,
            Tests::class,
            SystemClock::class => 1,
            default => 2,
        };
    }

    private static function remote(): HasUrl&Clock
    {
        return self::remote();
    }
}

interface HasUrl
{
    public function url(): string;
}
