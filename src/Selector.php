<?php
declare(strict_types=1);
/**
 * Pop PHP Framework (https://www.popphp.org/)
 *
 * @link       https://github.com/popphp/popphp-framework
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 */

/**
 * @namespace
 */
namespace Pop\Css;

use ArrayIterator;
use Pop\Color\Color;
use Pop\Color\Color\ColorInterface;

/**
 * Pop CSS selector class
 *
 * @category   Pop
 * @package    Pop\Css
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    3.0.0
 */
class Selector implements \ArrayAccess, \Countable, \IteratorAggregate
{

    /**
     * Trait declaration
     */
    use CommentTrait;

    /**
     * Selector name
     * @var ?string
     */
    protected ?string $name = null;

    /**
     * Properties
     * @var array
     */
    protected array $properties = [];

    /**
     * Properties declared !important, keyed by property name - their values are stored without it
     * @var array
     */
    protected array $important = [];

    /**
     * Tab size
     * @var int
     */
    protected int $tabSize = 4;

    /**
     * Is ID selector flag
     * @var bool
     */
    protected bool $isId = false;

    /**
     * Is class selector flag
     * @var bool
     */
    protected bool $isClass = false;

    /**
     * Minify flag
     * @var bool
     */
    protected bool $minify = false;

    /**
     * Constructor
     *
     * Instantiate the CSS selector object
     *
     * @param ?string $name
     * @param int    $tabSize
     */
    public function __construct(?string $name = null, int $tabSize = 4)
    {
        if ($name !== null) {
            $this->setName($name);
        }
        $this->setTabSize($tabSize);
    }

    /**
     * Set name
     *
     * @param  string $name
     * @return Selector
     */
    public function setName(string $name): Selector
    {
        if (str_contains($name, '.')) {
            $this->isClass = true;
        }
        if (str_contains($name, '#')) {
            $this->isId = true;
        }
        $this->name = $name;
        return $this;
    }

    /**
     * Get name
     *
     * @return string|null
     */
    public function getName(): string|null
    {
        return $this->name;
    }

    /**
     * Check if is element selector
     *
     * @return bool
     */
    public function isElementSelector(): bool
    {
        return (!($this->isId) && !($this->isClass));
    }

    /**
     * Check if is ID selector
     *
     * @return bool
     */
    public function isIdSelector(): bool
    {
        return $this->isId;
    }

    /**
     * Check if is class selector
     *
     * @return bool
     */
    public function isClassSelector(): bool
    {
        return $this->isClass;
    }

    /**
     * Check if is multiple selector
     *
     * @return bool
     */
    public function isMultipleSelector(): bool
    {
        return (str_contains($this->name, ','));
    }

    /**
     * Check if selector has a descendant
     *
     * @return bool
     */
    public function hasDescendant(): bool
    {
        return (str_contains($this->name, '>'));
    }

    /**
     * Set tab size
     *
     * @param  int $tabSize
     * @return Selector
     */
    public function setTabSize(int $tabSize): Selector
    {
        $this->tabSize = $tabSize;
        return $this;
    }

    /**
     * Get tab size
     *
     * @return int
     */
    public function getTabSize(): int
    {
        return $this->tabSize;
    }

    /**
     * Set property
     *
     * A trailing '!important' on the value is taken off it and kept as the property's flag (see isImportant())
     *
     * @param  string                          $property
     * @param  string|int|float|ColorInterface $value
     * @param  bool                            $important
     * @return Selector
     */
    public function setProperty(string $property, string|int|float|ColorInterface $value, bool $important = false): Selector
    {
        // Follow the cascade: a property set later wins over one set earlier, so a re-set
        // property moves to the end, and a margin/padding shorthand resets its longhands
        $this->removeProperty($property);
        if (in_array($property, ['margin', 'padding'], true)) {
            foreach (['top', 'right', 'bottom', 'left'] as $position) {
                $this->removeProperty($property . '-' . $position);
            }
        }

        $value = ($value instanceof ColorInterface) ? $value->render('CSS') : (string)$value;
        if (preg_match('/^(.*?)\s*!\s*important\s*$/is', $value, $matches)) {
            $value     = $matches[1];
            $important = true;
        }

        $this->properties[$property] = $value;
        if ($important) {
            $this->important[$property] = true;
        }
        return $this;
    }

    /**
     * Check if a property is declared !important
     *
     * @param  string $property
     * @return bool
     */
    public function isImportant(string $property): bool
    {
        return isset($this->important[$property]);
    }

    /**
     * Set properties
     *
     * @param  array $properties
     * @return Selector
     */
    public function setProperties(array $properties): Selector
    {
        foreach ($properties as $property => $value) {
            $this->setProperty($property, $value);
        }
        return $this;
    }

    /**
     * Check if selector has property
     *
     * @param  string $property
     * @return bool
     */
    public function hasProperty(string $property): bool
    {
        return isset($this->properties[$property]);
    }

    /**
     * Get properties
     *
     * @return array
     */
    public function getProperties(): array
    {
        return $this->properties;
    }

    /**
     * Get property
     *
     * @param  string $property
     * @return string|null
     */
    public function getProperty(string $property): string|null
    {
        return $this->properties[$property] ?? null;
    }

    /**
     * Get property as a color object
     *
     * @param  string $property
     * @return ColorInterface|null
     */
    public function getColorProperty(string $property): ColorInterface|null
    {
        if (!isset($this->properties[$property])) {
            return null;
        }

        try {
            return Color::parse($this->properties[$property]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Remove property
     *
     * @param  string $property
     * @return Selector
     */
    public function removeProperty(string $property): Selector
    {
        unset($this->properties[$property], $this->important[$property]);
        return $this;
    }

    /**
     * Set minify flag
     *
     * @param  bool $minify
     * @return Selector
     */
    public function minify(bool $minify = true): Selector
    {
        $this->minify = $minify;
        return $this;
    }

    /**
     * Check if minify flag is set
     *
     * @return bool
     */
    public function isMinified(): bool
    {
        return $this->minify;
    }

    /**
     * Method to iterate over the properties
     *
     * @return ArrayIterator
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->properties);
    }

    /**
     * Method to get the count of properties
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->properties);
    }

    /**
     * Method to render the selector CSS
     *
     * @return string
     */
    public function render(): string
    {
        $css = '';

        if (!$this->minify) {
            foreach ($this->comments as $comment) {
                $css .= (string)$comment . PHP_EOL;
            }
        }

        if (!$this->minify) {
            $css .= $this->name . ' {' . PHP_EOL;

            foreach ($this->properties as $property => $value) {
                $css .= str_repeat(' ', $this->tabSize) . $property . ': ' . $value .
                    ($this->isImportant($property) ? ' !important' : '') . ';' . PHP_EOL;
            }

            $css .= '}' . PHP_EOL;
        } else {
            $css .= $this->name . '{';
            foreach ($this->properties as $property => $value) {
                $css .= $property . ':' . $value . ($this->isImportant($property) ? '!important' : '') . ';';
            }

            $css .= '}';
        }

        return $css;
    }

    /**
     * To string method
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * Magic method to set the property to the value of $this->properties[$name]
     *
     * @param  string $name
     * @param  mixed  $value
     * @return void
     */
    public function __set(string $name, mixed $value): void
    {
        $this->setProperty($name, ($value instanceof ColorInterface) ? $value : (string)$value);
    }

    /**
     * Magic method to return the value of $this->properties[$name]
     *
     * @param  string $name
     * @return mixed
     */
    public function __get(string $name): mixed
    {
        foreach (['margin', 'padding'] as $shorthand) {
            if (str_contains($name, $shorthand . '-') && !isset($this->properties[$name]) && isset($this->properties[$shorthand])) {
                return $this->resolveShorthandValue($shorthand, substr($name, strpos($name, '-') + 1));
            }
        }

        return $this->properties[$name] ?? null;
    }

    /**
     * Resolve a longhand value (e.g. margin-top) from a margin/padding shorthand property,
     * per the 1/2/3/4-value CSS shorthand rules
     *
     * @param  string $shorthand
     * @param  string $position
     * @return string|null
     */
    protected function resolveShorthandValue(string $shorthand, string $position): string|null
    {
        $values = explode(' ', $this->properties[$shorthand]);

        $positionValues = match (count($values)) {
            4       => ['top' => $values[0], 'right' => $values[1], 'bottom' => $values[2], 'left' => $values[3]],
            3       => ['top' => $values[0], 'right' => $values[1], 'bottom' => $values[2], 'left' => $values[1]],
            2       => ['top' => $values[0], 'right' => $values[1], 'bottom' => $values[0], 'left' => $values[1]],
            1       => ['top' => $values[0], 'right' => $values[0], 'bottom' => $values[0], 'left' => $values[0]],
            default => ['top' => null, 'right' => null, 'bottom' => null, 'left' => null],
        };

        return $positionValues[$position] ?? null;
    }

    /**
     * Magic method to return the isset value of $this->properties[$name]
     *
     * @param  string $name
     * @return bool
     */
    public function __isset(string $name): bool
    {
        if (isset($this->properties[$name])) {
            return true;
        }

        foreach (['margin', 'padding'] as $shorthand) {
            if (str_starts_with($name, $shorthand . '-') && isset($this->properties[$shorthand])) {
                $position = substr($name, strlen($shorthand) + 1);
                if (in_array($position, ['top', 'right', 'bottom', 'left'], true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Magic method to unset $this->properties[$name]
     *
     * @param  string $name
     * @return void
     */
    public function __unset(string $name): void
    {
        $this->removeProperty($name);
    }

    /**
     * ArrayAccess offsetExists
     *
     * @param  mixed $offset
     * @return bool
     */
    public function offsetExists(mixed $offset): bool
    {
        return $this->__isset($offset);
    }

    /**
     * ArrayAccess offsetGet
     *
     * @param  mixed $offset
     * @return mixed
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->__get($offset);
    }

    /**
     * ArrayAccess offsetSet
     *
     * @param  mixed $offset
     * @param  mixed $value
     * @return void
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->__set($offset, $value);
    }

    /**
     * ArrayAccess offsetUnset
     *
     * @param  mixed $offset
     * @return void
     */
    public function offsetUnset(mixed $offset): void
    {
        $this->__unset($offset);
    }

}
