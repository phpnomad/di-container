<?php

namespace PHPNomad\Di\Container\Tests\Unit;

use PHPNomad\Di\Container\Container;
use PHPNomad\Di\Container\Tests\TestCase;
use PHPNomad\Di\Container\Tests\Fixtures\BoundConcrete;
use PHPNomad\Di\Container\Tests\Fixtures\BoundInterface;
use PHPNomad\Di\Container\Tests\Fixtures\Dependency;
use PHPNomad\Di\Container\Tests\Fixtures\EnumDefault;
use PHPNomad\Di\Container\Tests\Fixtures\LoaderShape;
use PHPNomad\Di\Container\Tests\Fixtures\NoConstructor;
use PHPNomad\Di\Container\Tests\Fixtures\NullableResolvable;
use PHPNomad\Di\Container\Tests\Fixtures\OptionalCallable;
use PHPNomad\Di\Container\Tests\Fixtures\OptionalScalars;
use PHPNomad\Di\Container\Tests\Fixtures\RequiredScalar;
use PHPNomad\Di\Container\Tests\Fixtures\RequiredUnbound;
use PHPNomad\Di\Container\Tests\Fixtures\Suit;
use PHPNomad\Di\Container\Tests\Fixtures\UnboundInterface;
use PHPNomad\Di\Container\Tests\Fixtures\UnionResolvable;
use PHPNomad\Di\Container\Tests\Fixtures\UnionUnresolvable;
use PHPNomad\Di\Container\Tests\Fixtures\UntypedOptional;
use PHPNomad\Di\Container\Tests\Fixtures\VariadicTail;
use PHPNomad\Di\Exceptions\DiException;

/**
 * The container used to hand an unresolvable parameter the ReflectionParameter
 * object itself. PHP then coerced that object to the declared type, so an
 * optional string arrived as the text "Parameter #2 [ <optional> string
 * $schemaPath = ... ]" and every caller worked from debris. These tests pin the
 * rule that replaced it: resolve what the container can, otherwise take the
 * declared default, otherwise throw.
 */
class ContainerParameterResolutionTest extends TestCase
{
    public function testAnOptionalStringTakesItsDeclaredDefault(): void
    {
        $instance = (new Container())->get(OptionalScalars::class);

        $this->assertSame('fallback', $instance->name);
    }

    public function testEveryScalarFlavourTakesItsDeclaredDefault(): void
    {
        $instance = (new Container())->get(OptionalScalars::class);

        $this->assertSame(7, $instance->count);
        $this->assertSame(1.5, $instance->ratio);
        $this->assertTrue($instance->enabled);
        $this->assertSame(['a' => 1], $instance->options);
    }

    public function testAnOptionalCallableTakesItsDeclaredDefault(): void
    {
        $instance = (new Container())->get(OptionalCallable::class);

        $this->assertNull($instance->handler);
        $this->assertNull($instance->items);
    }

    public function testAnUntypedOptionalParameterTakesItsDeclaredDefault(): void
    {
        $instance = (new Container())->get(UntypedOptional::class);

        $this->assertSame('untyped default', $instance->anything);
    }

    public function testAnUnboundNullableClassTakesItsDeclaredDefault(): void
    {
        $instance = (new Container())->get(LoaderShape::class);

        $this->assertNull($instance->schemaValidator);
    }

    public function testAnEnumDefaultSurvives(): void
    {
        $instance = (new Container())->get(EnumDefault::class);

        $this->assertSame(Suit::Hearts, $instance->suit);
    }

    public function testAResolvableNullableClassResolvesRatherThanDefaulting(): void
    {
        $instance = (new Container())->get(NullableResolvable::class);

        $this->assertInstanceOf(Dependency::class, $instance->dependency);
    }

    public function testAUnionResolvesItsClassMemberWhenTheContainerCanBuildIt(): void
    {
        $instance = (new Container())->get(UnionResolvable::class);

        $this->assertInstanceOf(Dependency::class, $instance->either);
    }

    public function testAUnionWithNothingResolvableTakesItsDeclaredDefault(): void
    {
        $instance = (new Container())->get(UnionUnresolvable::class);

        $this->assertSame('union default', $instance->either);
    }

    public function testTheLoaderShapeThatBrokeLiveNowCarriesARealPath(): void
    {
        $instance = (new Container())->get(LoaderShape::class);

        $this->assertInstanceOf(Dependency::class, $instance->validator);
        $this->assertFileExists($instance->schemaPath);
        $this->assertStringNotContainsString('Parameter #', $instance->schemaPath);
    }

    public function testAVariadicTailIsLeftEmpty(): void
    {
        $instance = (new Container())->get(VariadicTail::class);

        $this->assertSame([], $instance->rest);
    }

    public function testARequiredScalarWithNoDefaultStillThrows(): void
    {
        $this->expectException(DiException::class);
        $this->expectExceptionMessageMatches('/\$required/');

        (new Container())->get(RequiredScalar::class);
    }

    public function testARequiredUnboundClassWithNoDefaultStillThrows(): void
    {
        $this->expectException(DiException::class);

        (new Container())->get(RequiredUnbound::class);
    }

    public function testAnUnboundInterfaceRequestedDirectlyStillThrows(): void
    {
        $this->expectException(DiException::class);

        (new Container())->get(UnboundInterface::class);
    }

    public function testOrdinaryAutowiringAndBindingStillWork(): void
    {
        $container = (new Container())->bind(BoundConcrete::class, BoundInterface::class);

        $this->assertInstanceOf(BoundConcrete::class, $container->get(BoundInterface::class));
        $this->assertInstanceOf(NoConstructor::class, $container->get(NoConstructor::class));
        $this->assertInstanceOf(Dependency::class, $container->get(Dependency::class));
    }

    public function testABoundNullableDependencyBeatsTheDefault(): void
    {
        $container = new Container();
        $container->bindFactory(UnboundInterface::class, fn () => new class implements UnboundInterface {
        });

        $instance = $container->get(LoaderShape::class);

        $this->assertInstanceOf(UnboundInterface::class, $instance->schemaValidator);
        $this->assertFileExists($instance->schemaPath);
    }
}
