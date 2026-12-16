<?php

namespace PHPNomad\Di\Container\Tests\Unit;

use PHPNomad\Di\Container\Container;
use PHPNomad\Di\Container\Tests\TestCase;
use PHPNomad\Di\Interfaces\CanReset;
use PHPNomad\Di\Interfaces\Resetter;

class ContainerResetTest extends TestCase
{
    public function testContainerIsAResetter(): void
    {
        $this->assertInstanceOf(Resetter::class, new Container());
    }

    public function testBuiltObjectThatCanResetIsReset(): void
    {
        $container = new Container();
        $container->bind(ResettableHolder::class, ResettableHolderInterface::class);

        $holder = $container->get(ResettableHolderInterface::class);
        $container->reset();

        $this->assertSame(1, $holder->resets);
    }

    public function testObjectWithoutCanResetIsLeftAlone(): void
    {
        $container = new Container();
        $plain = $container->get(PlainHolder::class);

        $container->reset();

        $this->assertSame($plain, $container->get(PlainHolder::class));
    }

    public function testUnbuiltBindingsAreNotBuilt(): void
    {
        ResettableHolder::$built = 0;
        $container = new Container();
        $container->bind(ResettableHolder::class, ResettableHolderInterface::class);
        $container->bindFactory(FactoryHolder::class, function () {
            FactoryHolder::$built++;
            return new FactoryHolder();
        });
        FactoryHolder::$built = 0;

        $container->reset();

        $this->assertSame(0, ResettableHolder::$built);
        $this->assertSame(0, FactoryHolder::$built);
    }

    public function testObjectBoundUnderTwoAbstractsResetsOnce(): void
    {
        $container = new Container();
        $container->bind(ResettableHolder::class, ResettableHolderInterface::class, SecondInterface::class);

        $first = $container->get(ResettableHolderInterface::class);
        $second = $container->get(SecondInterface::class);
        $this->assertSame($first, $second);

        $container->reset();

        $this->assertSame(1, $first->resets);
    }

    public function testContainerDoesNotResetItself(): void
    {
        $container = new SelfHoldingContainer();
        $container->bindFactory(Container::class, fn() => $container);
        $container->get(Container::class);

        $container->reset();

        $this->assertSame(1, $container->selfResets, "Only the direct call resets the container.");
    }

    public function testFactoryBoundObjectIsReset(): void
    {
        $container = new Container();
        $container->bindFactory(FactoryHolder::class, fn() => new FactoryHolder());

        $holder = $container->get(FactoryHolder::class);
        $container->reset();

        $this->assertSame(1, $holder->resets);
    }

    public function testBindingsSurviveReset(): void
    {
        $container = new Container();
        $container->bind(ResettableHolder::class, ResettableHolderInterface::class);
        $holder = $container->get(ResettableHolderInterface::class);

        $container->reset();

        $this->assertSame($holder, $container->get(ResettableHolderInterface::class));
    }
}

interface ResettableHolderInterface extends CanReset
{
}

interface SecondInterface extends CanReset
{
}

class ResettableHolder implements ResettableHolderInterface, SecondInterface
{
    public static int $built = 0;
    public int $resets = 0;

    public function __construct()
    {
        static::$built++;
    }

    public function reset(): void
    {
        $this->resets++;
    }
}

class FactoryHolder implements CanReset
{
    public static int $built = 0;
    public int $resets = 0;

    public function reset(): void
    {
        $this->resets++;
    }
}

class PlainHolder
{
}

class SelfHoldingContainer extends Container implements CanReset
{
    public int $selfResets = 0;

    public function reset(): void
    {
        $this->selfResets++;
        parent::reset();
    }
}
