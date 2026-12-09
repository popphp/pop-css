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

/**
 * Pop CSS selector matcher class
 *
 * Matches a selector against an element and its ancestors, given as a list of plain arrays,
 * nearest first: ['tag' => 'p', 'id' => 'intro', 'classes' => ['note']]. The 'id' and 'classes'
 * keys are optional. Supports type, universal, #id, .class, compound, descendant, child and
 * comma-grouped selectors; a selector (or comma branch) using any other syntax does not match.
 *
 * @category   Pop
 * @package    Pop\Css
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    3.0.0
 */
class Matcher
{

    /**
     * Check if a selector matches an element
     *
     * @param  string $selector
     * @param  array  $elements  the element first, then its ancestors up to the root
     * @return bool
     */
    public static function matches(string $selector, array $elements): bool
    {
        return (static::specificity($selector, $elements) !== null);
    }

    /**
     * Get the specificity of a selector against an element, as [ids, classes, types], from the
     * highest-specificity comma branch that matches, or null if no branch matches
     *
     * @param  string $selector
     * @param  array  $elements  the element first, then its ancestors up to the root
     * @return ?array
     */
    public static function specificity(string $selector, array $elements): ?array
    {
        if (count($elements) == 0) {
            return null;
        }

        $specificity = null;

        foreach (explode(',', $selector) as $branch) {
            $branch = trim($branch);
            if ($branch === '') {
                continue;
            }
            $parsed = static::parseBranch($branch);
            $failed = [];
            if (($parsed !== null) && static::matchCompound($parsed['compounds'], $parsed['combinators'], count($parsed['compounds']) - 1, $elements, 0, $failed)) {
                $branchSpecificity = static::branchSpecificity($parsed['compounds']);
                if (($specificity === null) || (($branchSpecificity <=> $specificity) > 0)) {
                    $specificity = $branchSpecificity;
                }
            }
        }

        return $specificity;
    }

    /**
     * Parse a single comma branch into its compounds and the combinators between them,
     * or null if it uses unsupported syntax
     *
     * @param  string $branch
     * @return ?array
     */
    protected static function parseBranch(string $branch): ?array
    {
        $branch = preg_replace('/\s*>\s*/', '>', $branch);
        $tokens = preg_split('/(>|\s+)/', $branch, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        $compounds   = [];
        $combinators = [];

        foreach ($tokens as $i => $token) {
            if (($i % 2) == 1) {
                $combinators[] = ($token === '>') ? '>' : ' ';
            } else {
                $compound = static::parseCompound($token);
                if ($compound === null) {
                    return null;
                }
                $compounds[] = $compound;
            }
        }

        // A branch must start and end on a compound (e.g. not '> p')
        if ((count($compounds) == 0) || (count($compounds) != (count($combinators) + 1))) {
            return null;
        }

        return ['compounds' => $compounds, 'combinators' => $combinators];
    }

    /**
     * Parse a compound selector (e.g. p.note#intro) into its tag, ids and classes,
     * or null if it uses unsupported syntax
     *
     * @param  string $compound
     * @return ?array
     */
    protected static function parseCompound(string $compound): ?array
    {
        $matches = [];
        if (!preg_match('/^(\*|[a-zA-Z][\w-]*)?((?:[#.][\w-]+)*)$/', $compound, $matches)) {
            return null;
        }

        $tag = (!empty($matches[1]) && ($matches[1] !== '*')) ? strtolower($matches[1]) : null;

        $parts = [];
        preg_match_all('/([#.])([\w-]+)/', $matches[2], $parts, PREG_SET_ORDER);

        $ids     = [];
        $classes = [];
        foreach ($parts as $part) {
            if ($part[1] === '#') {
                $ids[] = $part[2];
            } else {
                $classes[] = $part[2];
            }
        }

        return ['tag' => $tag, 'ids' => $ids, 'classes' => $classes];
    }

    /**
     * Match compound $c against element $e, then the compounds to its left against the
     * element's ancestors, backtracking over ancestors for descendant combinators. Pairs that
     * have already failed are recorded in $failed, so backtracking never retries them - without
     * that, a failed match takes exponential time in the selector's length and the chain's depth
     *
     * @param  array $compounds
     * @param  array $combinators
     * @param  int   $c
     * @param  array $elements
     * @param  int   $e
     * @param  array $failed
     * @return bool
     */
    protected static function matchCompound(array $compounds, array $combinators, int $c, array $elements, int $e, array &$failed): bool
    {
        if (isset($failed[$c][$e])) {
            return false;
        }

        if (!isset($elements[$e]) || !static::compoundMatchesElement($compounds[$c], $elements[$e])) {
            $result = false;
        } else if ($c == 0) {
            $result = true;
        } else if ($combinators[$c - 1] === '>') {
            $result = static::matchCompound($compounds, $combinators, $c - 1, $elements, $e + 1, $failed);
        } else {
            $result = false;
            for ($j = $e + 1; $j < count($elements); $j++) {
                if (static::matchCompound($compounds, $combinators, $c - 1, $elements, $j, $failed)) {
                    $result = true;
                    break;
                }
            }
        }

        if (!$result) {
            $failed[$c][$e] = true;
        }

        return $result;
    }

    /**
     * Check if a parsed compound matches a single element
     *
     * @param  array $compound
     * @param  array $element
     * @return bool
     */
    protected static function compoundMatchesElement(array $compound, array $element): bool
    {
        if (($compound['tag'] !== null) && ($compound['tag'] !== strtolower((string)($element['tag'] ?? '')))) {
            return false;
        }

        foreach ($compound['ids'] as $id) {
            if ($id !== ($element['id'] ?? null)) {
                return false;
            }
        }

        foreach ($compound['classes'] as $class) {
            if (!in_array($class, $element['classes'] ?? [], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the specificity of a parsed branch, as [ids, classes, types]
     *
     * @param  array $compounds
     * @return array
     */
    protected static function branchSpecificity(array $compounds): array
    {
        $specificity = [0, 0, 0];

        foreach ($compounds as $compound) {
            $specificity[0] += count($compound['ids']);
            $specificity[1] += count($compound['classes']);
            $specificity[2] += ($compound['tag'] !== null) ? 1 : 0;
        }

        return $specificity;
    }

}
