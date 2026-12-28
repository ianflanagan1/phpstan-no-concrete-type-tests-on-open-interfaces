# phpstan-no-concrete-type-tests-on-open-interfaces

A PHPStan rule that reports a test of which class a value is of, where the value's type is one of the project's open interfaces. An interface is open when it declares a method or property and has no `@phpstan-sealed` tag, so that any class may implement it, as a port's adapters and fakes do. [php-facts-interface-kinds](https://github.com/ianflanagan1/php-facts-interface-kinds) tells which are.

- **A test takes a new class without a word.** No list of tests can name every class, and one added later falls through them all. PHPStan reports a `match` on a sealed interface when a variant is added.
- **It breaks what the interface promises.** Any class that implements a port stands in for any other. Code that tests for `FakeClock` does something else in its tests than in production.

## Installation

```sh
composer require --dev ianflanagan1/phpstan-no-concrete-type-tests-on-open-interfaces
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the package is enabled automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/ianflanagan1/phpstan-no-concrete-type-tests-on-open-interfaces/rules.neon
```

Requires PHP 8.3+ and PHPStan 2.4+.

## What it reports

A test of an open interface's value against a class or enum that implements the interface, abstract or not:

| Identifier | Reports |
|---|---|
| `noConcreteTypeTestsOnOpenInterfaces.instanceof` | `$clock instanceof SystemClock`, in a condition, a `match (true)` arm or any other expression, `self` and `static` included |
| `noConcreteTypeTestsOnOpenInterfaces.className` | `$clock::class` or `get_class($clock)` compared with `SystemClock::class`, by `===`, `!==`, `==` or `!=`, or as an arm of a `match` or a case of a `switch` on it |
| `noConcreteTypeTestsOnOpenInterfaces.isA` | `is_a($clock, SystemClock::class)` |

```php
interface Clock
{
    public function now(): int;
}

function wait(Clock $clock): void
{
    if ($clock instanceof FakeClock) {   // reported: give Clock a method for what differs
        return;
    }
```

The value's type may come from PHPDoc, a `@template` bound, or a union or intersection, such as `?Clock`.

Give the interface a method for what differs between its classes. If this code supplies every class that implements it, seal it with `@phpstan-sealed`, and use a `match` with no `default`.

## What it allows

- a test against another interface, one that extends the open one included, and against a class that doesn't implement it
- a value of a sealed interface, whose variants are there to be told apart
- a value of a marker interface, which declares no method or property, and one typed `mixed`, `object` or by a class
- a `Throwable`, which PHP code tells apart by its class
- an interface that PHP or a package declares (one in a file under a `vendor/` directory)

## What it doesn't find

- A class name held in a variable, a constant or a string: `$clock instanceof $class`, `$clock::class === 'App\FakeClock'`.
- The same question asked another way: `is_subclass_of()`, `get_debug_type()`, `in_array($clock::class, […])`, or PHPUnit's `assertInstanceOf()`.

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # PHP-CS-Fixer, PHPStan, PHPUnit and Infection, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with PHP-CS-Fixer, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

The tests in `tests/` are built on PHPStan's `RuleTestCase`, with fixture files in `tests/data/`. The fixtures break the rule on purpose, so PHPStan and PHP-CS-Fixer skip them.

## License

MIT
