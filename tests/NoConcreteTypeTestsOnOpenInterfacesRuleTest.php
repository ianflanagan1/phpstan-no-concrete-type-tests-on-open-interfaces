<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces\Tests;

use IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces\NoConcreteTypeTestsOnOpenInterfacesRule;
use Override;
use PHPStan\Analyser\Error;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoConcreteTypeTestsOnOpenInterfacesRule>
 */
final class NoConcreteTypeTestsOnOpenInterfacesRuleTest extends RuleTestCase
{
    public function test_each_test_of_which_class_an_open_interfaces_value_is_of_is_reported(): void
    {
        $this->analyse([__DIR__ . '/data/reported.php'], [
            self::test('SystemClock', 36),
            self::test('FakeClock', 50),
            self::test('SystemClock', 88),
            self::test('SystemClock', 96),
            self::test('SystemClock', 108),
            self::test('FakeClock', 110),
            self::test('SystemClock', 115),
            self::test('SystemClock', 116),
            self::test('SystemClock', 117),
            self::test('SystemClock', 118),
            self::test('NamedByCity', 119, 'NamedClock'),
            self::test('SlowClock', 120),
            self::test('FixedClock', 121),
            self::test('SystemClock', 124),
            self::test('SystemClock', 132),
            self::test('FakeClock', 133),
            self::test('SlowClock', 134),
            self::test('SystemClock', 142),
            self::test('SystemClock', 143),
            self::test('SystemClock', 144),
            self::test('SystemClock', 145),
            self::test('SystemClock', 146),
            self::test('SystemClock', 150),
            self::test('FakeClock', 151),
            self::test('FixedClock', 152),
            self::test('SystemClock', 157),
            self::test('SystemClock', 166),
            self::test('SystemClock', 166),
            self::test('SystemClock', 172),
            self::test('SystemClock', 173),
            self::test('SystemClock', 179),
        ]);
    }

    public function test_a_test_that_asks_something_else_or_of_another_kind_of_type_is_allowed(): void
    {
        $this->analyse([__DIR__ . '/data/allowed.php'], []);
    }

    public function test_the_identifier_names_the_form_of_the_test(): void
    {
        $identifiers = array_map(
            static fn (Error $error): string => $error->getIdentifier() ?? '',
            $this->gatherAnalyserErrors([__DIR__ . '/data/reported.php']),
        );

        self::assertSame(
            [
                'noConcreteTypeTestsOnOpenInterfaces.instanceof' => 19,
                'noConcreteTypeTestsOnOpenInterfaces.className' => 10,
                'noConcreteTypeTestsOnOpenInterfaces.isA' => 2,
            ],
            array_count_values($identifiers),
        );
    }

    /**
     * @return array{string, int, string}
     */
    private static function test(string $class, int $line, string $interface = 'Clock'): array
    {
        return [
            "This tests whether a `{$interface}` is a `{$class}`, but any class may implement `{$interface}`, so one added later falls through every such test.",
            $line,
            "Give `{$interface}` a method for what differs between its classes, and call that. If this code supplies every class that implements `{$interface}`, seal it with a `@phpstan-sealed` tag that lists them, and use a `match` with no `default`.",
        ];
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../rules.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoConcreteTypeTestsOnOpenInterfacesRule::class);
    }
}
