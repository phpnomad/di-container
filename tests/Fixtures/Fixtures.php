<?php

namespace PHPNomad\Di\Container\Tests\Fixtures;

/** A plain, autowirable dependency. */
class Dependency
{
    public function __construct(public readonly string $tag = 'dependency')
    {
    }
}

/** A second autowirable dependency, for union-type coverage. */
class OtherDependency
{
}

interface UnboundInterface
{
}

interface BoundInterface
{
}

class BoundConcrete implements BoundInterface
{
}

/**
 * The shape that broke live: a resolvable dependency, a nullable class type
 * defaulting to null, and an optional string whose default is a real path.
 */
class LoaderShape
{
    public function __construct(
        public readonly Dependency $validator,
        public readonly ?UnboundInterface $schemaValidator = null,
        public readonly string $schemaPath = __DIR__ . '/schema.json',
    ) {
    }
}

/** Every scalar flavour of optional parameter. */
class OptionalScalars
{
    public function __construct(
        public readonly string $name = 'fallback',
        public readonly int $count = 7,
        public readonly float $ratio = 1.5,
        public readonly bool $enabled = true,
        public readonly array $options = ['a' => 1],
    ) {
    }
}

/** An optional callable, and an optional iterable beside it. */
class OptionalCallable
{
    /** @var callable|null */
    public $handler;

    public function __construct($handler = null, public readonly ?iterable $items = null)
    {
        $this->handler = $handler;
    }
}

/** An untyped optional parameter. */
class UntypedOptional
{
    public $anything;

    public function __construct($anything = 'untyped default')
    {
        $this->anything = $anything;
    }
}

/** A nullable class type that the container CAN resolve. */
class NullableResolvable
{
    public function __construct(public readonly ?Dependency $dependency = null)
    {
    }
}

/** A union that includes one autowirable class. */
class UnionResolvable
{
    public function __construct(public readonly Dependency|string $either = 'default string')
    {
    }
}

/** A union of a builtin and an unbound interface, with a default. */
class UnionUnresolvable
{
    public function __construct(public readonly UnboundInterface|string $either = 'union default')
    {
    }
}

/** A required scalar with nothing to fall back on. */
class RequiredScalar
{
    public function __construct(public readonly string $required)
    {
    }
}

/** A required class type the container has no binding for. */
class RequiredUnbound
{
    public function __construct(public readonly UnboundInterface $required)
    {
    }
}

/** A variadic tail the container cannot fill. */
class VariadicTail
{
    /** @var array<int, string> */
    public readonly array $rest;

    public function __construct(public readonly Dependency $dependency, string ...$rest)
    {
        $this->rest = $rest;
    }
}

/** No constructor at all. */
class NoConstructor
{
}

/** An enum-typed default, to prove non-scalar constants survive. */
class EnumDefault
{
    public function __construct(public readonly Suit $suit = Suit::Hearts)
    {
    }
}

enum Suit: string
{
    case Hearts = 'hearts';
    case Spades = 'spades';
}
