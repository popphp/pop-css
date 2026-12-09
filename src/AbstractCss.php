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

/**
 * Abstract CSS class
 *
 * @category   Pop
 * @package    Pop\Css
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    3.0.0
 */
abstract class AbstractCss implements \ArrayAccess, \Countable, \IteratorAggregate
{

    /**
     * Trait declaration
     */
    use CommentTrait;

    /**
     * Selectors
     * @var array
     */
    protected array $selectors = [];

    /**
     * Minify flag
     * @var bool
     */
    protected bool $minify = false;

    /**
     * Add CSS selector
     *
     * Merges into an existing same-name selector's properties (last value
     * for a given property wins) rather than replacing it outright, matching
     * real CSS cascade semantics for repeated rules on the same selector.
     *
     * @param  Selector $selector
     * @return AbstractCss
     */
    public function addSelector(Selector $selector): AbstractCss
    {
        $name = $selector->getName();

        if (isset($this->selectors[$name])) {
            foreach ($selector->getProperties() as $property => $value) {
                $this->selectors[$name]->setProperty($property, $value, $selector->isImportant($property));
            }
        } else {
            $this->selectors[$name] = $selector;
        }

        return $this;
    }

    /**
     * Add CSS selectors
     *
     * @param  array $selectors
     * @return AbstractCss
     */
    public function addSelectors(array $selectors): AbstractCss
    {
        foreach ($selectors as $selector) {
            $this->addSelector($selector);
        }
        return $this;
    }

    /**
     * Check if the object has CSS selector
     *
     * @param  string $selector
     * @return bool
     */
    public function hasSelector(string $selector): bool
    {
        return (isset($this->selectors[$selector]));
    }

    /**
     * Get CSS selector
     *
     * @param  string $selector
     * @return Selector|null
     */
    public function getSelector(string $selector): Selector|null
    {
        return $this->selectors[$selector] ?? null;
    }

    /**
     * Remove CSS selector
     *
     * @param  string $selector
     * @return AbstractCss
     */
    public function removeSelector(string $selector): AbstractCss
    {
        unset($this->selectors[$selector]);
        return $this;
    }

    /**
     * Get the selectors that match an element, in cascade order
     *
     * The element and its ancestors are given as a list of plain arrays, nearest first, e.g.
     * [['tag' => 'p', 'classes' => ['note']], ['tag' => 'div', 'id' => 'main']] (see Matcher).
     * Selectors are sorted by specificity, lowest first, with ties left in source order, so
     * applying them in the returned order lets the last value win. Only this object's own
     * selectors are checked - a Css object's @media blocks are not included.
     *
     * @param  array $elements
     * @return array
     */
    public function getMatchingSelectors(array $elements): array
    {
        $matches = [];

        foreach ($this->selectors as $name => $selector) {
            $specificity = Matcher::specificity((string)$name, $elements);
            if ($specificity !== null) {
                $matches[] = ['specificity' => $specificity, 'selector' => $selector];
            }
        }

        usort($matches, fn($a, $b) => $a['specificity'] <=> $b['specificity']);

        return array_column($matches, 'selector');
    }

    /**
     * Set minify flag
     *
     * @param  bool $minify
     * @return AbstractCss
     */
    public function minify(bool $minify = true): AbstractCss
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
        return new ArrayIterator($this->selectors);
    }

    /**
     * Method to get the count of properties
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->selectors);
    }

    /**
     * ArrayAccess offsetExists
     *
     * @param  mixed $offset
     * @return bool
     */
    public function offsetExists(mixed $offset): bool
    {
        return $this->hasSelector($offset);
    }

    /**
     * ArrayAccess offsetGet
     *
     * @param  mixed $offset
     * @return mixed
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->getSelector($offset);
    }

    /**
     * ArrayAccess offsetSet
     *
     * @param  mixed $offset
     * @param  mixed $value
     * @throws Exception
     * @return void
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (!($value instanceof Selector)) {
            throw new Exception('Error: The value passed must be an instance of Pop\Css\Selector');
        }
        $value->setName($offset);
        $this->addSelector($value);
    }

    /**
     * ArrayAccess offsetUnset
     *
     * @param  mixed $offset
     * @return void
     */
    public function offsetUnset(mixed $offset): void
    {
        $this->removeSelector($offset);
    }

}
