<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces;

use IanFlanagan\PhpFactsInterfaceKinds\InterfaceKind;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeUtils;
use Throwable;

/**
 * Reports each test of whether a value, known by one of the project's open interfaces, is of one
 * class that implements it. Any class may implement the interface, so no such tests cover them all.
 *
 * @implements Rule<Node>
 */
final readonly class NoConcreteTypeTestsOnOpenInterfacesRule implements Rule
{
    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    #[Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];

        foreach (ClassTest::in($node) as $test) {
            $className = $scope->resolveName($test->class);

            if (! $this->reflectionProvider->hasClass($className)) {
                continue;
            }

            $class = $this->reflectionProvider->getClass($className);
            $interface = self::openInterfaceOf($scope->getType($test->value), $class);

            if ($interface === null) {
                continue;
            }

            $interfaceName = $interface->getNativeReflection()->getShortName();

            $errors[] = RuleErrorBuilder::message(sprintf(
                'This tests whether a `%s` is a `%s`, but any class may implement `%1$s`, so one added later falls through every such test.',
                $interfaceName,
                $class->getNativeReflection()->getShortName(),
            ))
                ->identifier('noConcreteTypeTestsOnOpenInterfaces.' . $test->form)
                ->line($test->class->getStartLine())
                ->tip(sprintf(
                    'Give `%1$s` a method for what differs between its classes, and call that. If this code supplies every class that implements `%1$s`, seal it with a `@phpstan-sealed` tag that lists them, and use a `match` with no `default`.',
                    $interfaceName,
                ))
                ->build();
        }

        return $errors;
    }

    /**
     * The open interface that the value's type gives and the class implements. Null where a sealed
     * interface or the value being a Throwable gives another reason to ask for the class.
     */
    private static function openInterfaceOf(Type $type, ClassReflection $class): ?ClassReflection
    {
        $throwable = new ObjectType(Throwable::class);

        if ($class->isInterface() || $throwable->isSuperTypeOf($type)->yes()) {
            return null;
        }

        $open = null;

        // One by one, since a union gives no classes at all where one of its types is null or a scalar
        foreach (TypeUtils::flattenTypes($type) as $member) {
            foreach ($member->getObjectClassReflections() as $known) {
                $isOpen = match (InterfaceKind::of($known)) {
                    InterfaceKind::Open => self::isProjects($known),
                    InterfaceKind::Sealed => null,
                    InterfaceKind::Marker, null => false,
                };

                if (! $class->implementsInterface($known->getName())) {
                    continue;
                }

                if ($isOpen === null) {
                    return null;
                }

                $open ??= $isOpen ? $known : null;
            }
        }

        return $open;
    }

    /**
     * Whether the project declares the interface: not PHP, nor a package, whose files are under vendor/
     */
    private static function isProjects(ClassReflection $interface): bool
    {
        return ! $interface->isBuiltin()
            && preg_match('~[/\\\\]vendor[/\\\\]~', $interface->getFileName() ?? '') !== 1;
    }
}
