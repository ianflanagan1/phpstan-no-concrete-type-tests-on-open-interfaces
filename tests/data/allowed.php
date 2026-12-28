<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces\Tests\data;

use Countable;
use IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces\Tests\data\Vendor\Logs;
use LogicException;
use RuntimeException;
use Throwable;

interface Store
{
    public function find(): int;
}

interface Remote
{
    public function url(): string;
}

/** @phpstan-sealed Found|Missing */
interface Lookup
{
    public function describe(): string;
}

interface Marks
{
}

interface AppFailure extends Throwable
{
    public function code(): int;
}

interface Retryable
{
    public function delay(): int;
}

final class Found implements Countable, Logs, Lookup, Marks, Store
{
    public function describe(): string
    {
        return 'found';
    }

    public function find(): int
    {
        return 1;
    }

    public function log(): void
    {
    }

    public function count(): int
    {
        return 1;
    }
}

final class Missing implements Lookup
{
    public function describe(): string
    {
        return 'missing';
    }
}

abstract class Shelf implements Store
{
}

final class TopShelf extends Shelf
{
    public function find(): int
    {
        return 1;
    }
}

class Unrelated
{
}

final class TimedOut extends RuntimeException implements AppFailure, Retryable
{
    public function code(): int
    {
        return 1;
    }

    public function delay(): int
    {
        return 1;
    }
}

final class Allowed
{
    public function aSealedInterface(Lookup $lookup, Lookup&Store $openToo, Store&Lookup $openFirst): int
    {
        $openToo instanceof Found;
        $openFirst instanceof Found;

        return match (true) {
            $lookup instanceof Found => 1,
            $lookup instanceof Missing => 2,
        };
    }

    public function noInterfaceOrAnotherOne(Marks $marks, mixed $mixed, object $object, Shelf $shelf, Countable $countable, Logs $logs, ?Found $found): void
    {
        $marks instanceof Found;
        $mixed instanceof Found;
        $object instanceof Found;
        $shelf instanceof TopShelf;
        $countable instanceof Found;
        $logs instanceof Found;
        $found instanceof Found;
        $mixed::class === Found::class;
    }

    public function anotherInterfaceOrAClassWithoutThisOne(Store $store): void
    {
        $store instanceof Remote;
        $store instanceof Countable;
        $store instanceof Unrelated;
        $store instanceof NoSuchClass;
        is_a($store, Remote::class);
    }

    public function whatIsThrown(Throwable $e, AppFailure $failure): void
    {
        $e instanceof TimedOut;
        $failure instanceof TimedOut;

        if ($e instanceof Retryable) {
            $e instanceof TimedOut;
        }

        try {
            $this->whatIsThrown($e, $failure);
        } catch (LogicException | AppFailure $caught) {
            $caught instanceof TimedOut;
        }
    }

    /**
     * @param class-string<Store> $name
     */
    public function anotherQuestion(Store $store, Store $other, string $name): void
    {
        $store::class === $other::class;
        $store::class === 'Found';
        $store::class === $name;
        $store::class === Unrelated::class;
        $store::class . Found::class;
        $store === Found::class;
        $store::KIND === Found::class;
        Found::class === Found::class;
        $store::class === Found::KIND;
        get_class() === Found::class;
        get_class(...) === Found::class;
        get_class(...[$store]) === Found::class;
        get_class(object: $store) === Found::class;
        get_debug_type($store) === Found::class;
        $name($store) === Found::class;
        $store instanceof $name;
        $store instanceof $other;
        is_a($store, $name);
        is_a($store);
        is_a(class: Found::class, object_or_class: $store);
        is_subclass_of($store, Found::class);
        is_a(...);
        $name($store, Found::class);
        match ($store->find()) {
            1 => 1,
            default => 2,
        };
        match (true) {
        };
    }
}
