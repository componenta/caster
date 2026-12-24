<?php

declare(strict_types=1);

namespace Componenta\Caster;

use Componenta\Caster\Internal\Definition;
use Componenta\Caster\Text\Hash;
use Componenta\Clock\DateTimeFactory;
use Componenta\Clock\DateTimeFactoryInterface;

/**
 * Registry for type casters.
 *
 * Supports:
 * - Simple casters: `int`, `bool`, `csv`
 * - Parameterized casters: `keys:id,name` -> factory receives `['id', 'name']`
 * - Exact definitions: `decode:json` -> registered as a whole
 * - Pipeline syntax: `int|bool` -> chains casters sequentially (`'1' -> 1 -> true`)
 * - Null-safe prefix: `?int|bool` -> leaves null alone, otherwise runs the rest of the chain
 * - Custom factories: `register('my_caster', fn(array $p) => new MyCaster($p[0]))`
 *
 * A single definition (`name:arguments`) is resolved in this order:
 * 1. A factory registered under the whole definition (`decode:json`).
 * 2. An operation in a registered group, or the ordinary name before the first colon.
 * 3. A bare hash algorithm name (`md5`, `sha256`).
 */
class CasterProvider implements CasterProviderInterface
{
    /** @var array<string, callable(?string, CasterProviderInterface): ?CasterInterface> */
    private array $factories = [];

    /** @var array<string, true> Prefixes that reserve the first argument for an operation. */
    private array $groups = [];

    /** @var array<string, CasterInterface> */
    private array $cache = [];

    /** @var array<string, array<string, true>> Transitive inputs of cached factories. */
    private array $dependencies = [];

    /** @var array<string, array<string, true>|null> Active definitions. Only cacheable calls collect inputs. */
    private array $building = [];

    public function __construct(DateTimeFactoryInterface $factory = new DateTimeFactory('UTC'))
    {
        Scalar\Module::register($this);
        Text\Module::register($this);
        Numeric\Module::register($this);
        Temporal\Module::register($this, $factory);
        Collection\Module::register($this);
        Value\Module::register($this);
        Case\Module::register($this);
        Decode\Module::register($this);
        Encode\Module::register($this);
    }

    /**
     * Registers a caster factory.
     *
     * The name is either a plain caster name (`keys`, arguments after the colon are
     * split by comma) or a whole definition (`decode:json`, the factory receives `[]`).
     *
     * @param string $name Caster name or exact definition.
     * @param callable(list<string>): CasterInterface $factory Receives parsed parameters array.
     */
    public function register(string $name, callable $factory): self
    {
        return $this->registerRaw(
            $name,
            static fn(?string $arguments): CasterInterface => $factory(match (true) {
                $arguments === null => [],
                str_contains($arguments, ',') => array_map('trim', explode(',', $arguments)),
                default => [trim($arguments)],
            }),
        );
    }

    /**
     * Registers a factory that receives the argument string as is.
     *
     * For casters whose arguments are not a comma separated list: a date format
     * (`date:Y-m-d H:i`) or a nested definition (`map:clamp:10,20`).
     *
     * @param string $name Caster name or exact definition.
     * @param callable(?string, CasterProviderInterface): ?CasterInterface $factory Receives everything
     *        after the first colon (null if there is none) and the provider. May return null
     *        when the arguments cannot be resolved.
     */
    public function registerRaw(string $name, callable $factory): self
    {
        $this->factories[$name] = $factory;
        $this->invalidate($name);

        return $this;
    }

    private function invalidate(string $name): void
    {
        unset($this->cache[$name], $this->dependencies[$name]);
        foreach ($this->dependencies as $owner => $inputs) {
            if (isset($inputs[$name])) {
                unset($this->cache[$owner], $this->dependencies[$owner]);
            }
        }
        // A registration during construction also invalidates the pending result.
        foreach ($this->building as $owner => $inputs) {
            if (isset($inputs[$name])) {
                $this->building[$owner] = null;
            }
        }
    }

    /** @param class-string<CasterInterface> $class */
    public function registerClass(string $name, string $class): self
    {
        return $this->registerRaw($name, static function (?string $arguments) use ($name, $class): CasterInterface {
            if ($arguments !== null) {
                throw new \InvalidArgumentException("Caster $name does not accept arguments.");
            }

            return new $class();
        });
    }

    /**
     * Registers a family of casters under a common prefix.
     *
     * The prefix on its own stays independent. Unknown operations never fall through
     * to it. Arguments after the operation are parsed just as they are for register().
     *
     * Use a class for a parameterless operation or a closure for parsed arguments.
     *
     * @param array<string, class-string<CasterInterface>|(\Closure(list<string>): CasterInterface)> $factories
     */
    public function registerGroup(string $prefix, array $factories): self
    {
        if ($prefix === '' || strpbrk($prefix, ':|?') !== false) {
            throw new \InvalidArgumentException('A group needs a plain prefix.');
        }
        foreach ($factories as $suffix => $_) {
            if ($suffix === '' || strpbrk($suffix, ':|?') !== false) {
                throw new \InvalidArgumentException('A group needs plain operation names.');
            }
        }
        $this->reserveGroup($prefix);
        foreach ($factories as $suffix => $factory) {
            $key = $prefix . ':' . $suffix;
            if (is_string($factory)) {
                $this->registerClass($key, $factory);
            } else {
                $this->register($key, $factory);
            }
        }

        return $this;
    }

    private function reserveGroup(string $prefix): void
    {
        if (isset($this->groups[$prefix])) {
            return;
        }

        $this->groups[$prefix] = true;
        // A previously parameterized lookup may now be an unknown operation.
        // The bare name and already exact definitions keep their identity.
        foreach ($this->dependencies + $this->building as $inputs) {
            if (!isset($inputs[$prefix])) {
                continue;
            }

            foreach ($inputs as $input => $_) {
                if (str_starts_with((string) $input, $prefix . ':') && !isset($this->factories[$input])) {
                    $this->invalidate($input);
                }
            }
        }
    }

    /**
     * @phpstan-impure Factories may replace registrations during lookup.
     *
     * @throws \InvalidArgumentException If a known caster gets malformed parameters (`round:abc`).
     */
    public function provide(string $name): ?CasterInterface
    {
        if (str_contains($name, '|')) {
            return $this->createPipeline($name);
        }

        if (str_starts_with($name, '?')) {
            $inner = $this->createSingle(ltrim($name, '?'));

            return $inner !== null ? new NullSafe($inner) : null;
        }

        return $this->createSingle($name);
    }

    private function createSingle(string $definition): ?CasterInterface
    {
        if ($this->building !== []) {
            $this->recordInput($definition);
        }
        if (isset($this->cache[$definition])) {
            return $this->cache[$definition];
        }

        $colonPos = strpos($definition, ':');

        // 1. The whole definition: "int", "decode:json".
        $factory = $this->factories[$definition] ?? null;
        $arguments = null;

        // 2. Grouped arguments start after the operation. Ordinary and raw arguments
        // start after the first colon, including a complete nested map definition.
        if ($factory === null && $colonPos !== false) {
            $key = substr($definition, 0, $colonPos);
            if (isset($this->groups[$key])) {
                $colonPos = strpos($definition, ':', $colonPos + 1);
                if ($colonPos === false) {
                    return null;
                }
                $key = substr($definition, 0, $colonPos);
            }
            if ($this->building !== []) {
                $this->recordInput($key);
            }
            $factory = $this->factories[$key] ?? null;
            // Arguments come from the caller and are unbounded - don't keep them.
            if ($factory === null) {
                return null;
            }
            $arguments = substr($definition, $colonPos + 1);
        }

        if ($factory === null) {
            return in_array($definition, hash_algos(), true)
                ? $this->cache[$definition] = new Hash($definition)
                : null;
        }

        if (array_key_exists($definition, $this->building)) {
            throw new \LogicException(sprintf('Circular caster definition "%s".', $definition));
        }

        $this->building[$definition] = $arguments === null ? [$definition => true] : null;
        try {
            $caster = $factory($arguments, $this);
            if ($caster !== null && $arguments === null) {
                $this->remember($definition, $caster);
            }

            return $caster;
        } finally {
            unset($this->building[$definition]);
        }
    }

    private function remember(string $definition, CasterInterface $caster): void
    {
        $inputs = $this->building[$definition] ?? null;
        if ($inputs === null) {
            return;
        }

        $this->cache[$definition] = $caster;
        if (count($inputs) > 1) {
            $this->dependencies[$definition] = $inputs;
        }
    }

    public function __clone(): void
    {
        $this->building = [];
    }

    private function recordInput(string $key): void
    {
        foreach ($this->building as $owner => $inputs) {
            if ($inputs === null) {
                continue;
            }
            $inputs[$key] = true;
            $this->building[$owner] = $inputs + ($this->dependencies[$key] ?? []);
        }
    }

    private function createPipeline(string $definition): ?CasterInterface
    {
        $casters = [];
        $prefixes = [];

        foreach (explode('|', $definition) as $segment) {
            $segment = Definition::nested($segment);
            if (str_starts_with($segment, '?')) {
                // In nullable|?int|bool the guard applies to the whole remaining chain.
                $prefixes[] = $casters;
                $casters = [];
                $segment = ltrim($segment, '?');
            }
            $caster = $this->createSingle($segment);

            if ($caster === null) {
                return null;
            }

            $casters[] = $caster;
        }

        while ($prefixes !== []) {
            $tail = new NullSafe(count($casters) === 1 ? $casters[0] : new Pipeline($casters));
            $casters = array_pop($prefixes);
            $casters[] = $tail;
        }

        return count($casters) === 1 ? $casters[0] : new Pipeline($casters);
    }
}
