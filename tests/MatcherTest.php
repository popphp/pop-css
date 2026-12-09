<?php

namespace Pop\Css\Test;

use Pop\Css;
use PHPUnit\Framework\TestCase;

class MatcherTest extends TestCase
{

    protected function el(string $tag, ?string $id = null, array $classes = []): array
    {
        return ['tag' => $tag, 'id' => $id, 'classes' => $classes];
    }

    public function testTypeSelector()
    {
        $this->assertTrue(Css\Matcher::matches('p', [$this->el('p')]));
        $this->assertFalse(Css\Matcher::matches('div', [$this->el('p')]));
    }

    public function testUniversalSelector()
    {
        $this->assertTrue(Css\Matcher::matches('*', [$this->el('p')]));
        $this->assertEquals([0, 0, 0], Css\Matcher::specificity('*', [$this->el('p')]));
    }

    public function testIdSelector()
    {
        $this->assertTrue(Css\Matcher::matches('#x', [$this->el('p', 'x')]));
        $this->assertFalse(Css\Matcher::matches('#y', [$this->el('p', 'x')]));
    }

    public function testClassSelectorWithMultipleElementClasses()
    {
        $this->assertTrue(Css\Matcher::matches('.warning', [$this->el('p', null, ['note', 'warning'])]));
        $this->assertFalse(Css\Matcher::matches('.error', [$this->el('p', null, ['note', 'warning'])]));
    }

    public function testCompoundSelector()
    {
        $this->assertTrue(Css\Matcher::matches('p.note#x', [$this->el('p', 'x', ['note'])]));
        $this->assertFalse(Css\Matcher::matches('p.note#x', [$this->el('div', 'x', ['note'])]));
        $this->assertTrue(Css\Matcher::matches('.note.warning', [$this->el('p', null, ['note', 'warning'])]));
        $this->assertFalse(Css\Matcher::matches('.note.warning', [$this->el('p', null, ['note'])]));
    }

    public function testDescendantSelector()
    {
        $this->assertTrue(Css\Matcher::matches('.note p', [$this->el('p'), $this->el('div'), $this->el('div', null, ['note'])]));
        $this->assertFalse(Css\Matcher::matches('.note p', [$this->el('p'), $this->el('div')]));
    }

    public function testDescendantBacktracksToFartherAncestor()
    {
        $chain = [
            $this->el('p'), $this->el('div', null, ['y']), $this->el('div'),
            $this->el('div', null, ['y']), $this->el('div', null, ['x'])
        ];
        $this->assertTrue(Css\Matcher::matches('.x > .y p', $chain));
        $this->assertFalse(Css\Matcher::matches('.x > .y p', [$this->el('p'), $this->el('div', null, ['y']), $this->el('div')]));
    }

    public function testFailedDescendantMatchOnDeepChainIsNotExponential()
    {
        // Without remembering failed (compound, element) pairs, every descendant step retries
        // every ancestor combination: this took ~2s, and grows exponentially with depth/length
        $chain = [$this->el('p')];
        for ($i = 0; $i < 30; $i++) {
            $chain[] = $this->el('div');
        }

        $start = microtime(true);
        $this->assertFalse(Css\Matcher::matches('.z div div div div div div p', $chain));
        $this->assertLessThan(0.25, microtime(true) - $start);
    }

    public function testChildSelector()
    {
        $this->assertTrue(Css\Matcher::matches('div > p', [$this->el('p'), $this->el('div')]));
        $this->assertFalse(Css\Matcher::matches('div > p', [$this->el('p'), $this->el('span'), $this->el('div')]));
    }

    public function testCombinatorWhitespaceIsNormalized()
    {
        $chain = [$this->el('p'), $this->el('div')];
        $this->assertTrue(Css\Matcher::matches(' div>p ', $chain));
        $this->assertTrue(Css\Matcher::matches('div > p', $chain));
        $this->assertTrue(Css\Matcher::matches('div  p', $chain));
    }

    public function testCommaGroupUsesHighestMatchingBranch()
    {
        $chain = [$this->el('p'), $this->el('div', null, ['note'])];
        $this->assertEquals([0, 1, 1], Css\Matcher::specificity('p, .note p, #main', $chain));
    }

    public function testUnsupportedBranchIsSkippedNotFatal()
    {
        $this->assertEquals([0, 0, 1], Css\Matcher::specificity('a:hover, p', [$this->el('p')]));
        $this->assertNull(Css\Matcher::specificity('a:hover', [$this->el('a')]));
        $this->assertNull(Css\Matcher::specificity('a[href]', [$this->el('a')]));
        $this->assertNull(Css\Matcher::specificity('h1 + p', [$this->el('p'), $this->el('div')]));
        $this->assertNull(Css\Matcher::specificity('h1 ~ p', [$this->el('p'), $this->el('div')]));
    }

    public function testTagMatchIsCaseInsensitive()
    {
        $this->assertTrue(Css\Matcher::matches('P', [$this->el('p')]));
        $this->assertTrue(Css\Matcher::matches('p', [$this->el('P')]));
    }

    public function testIdAndClassMatchIsCaseSensitive()
    {
        $this->assertFalse(Css\Matcher::matches('.Note', [$this->el('p', null, ['note'])]));
        $this->assertFalse(Css\Matcher::matches('#X', [$this->el('p', 'x')]));
    }

    public function testMissingIdAndClassesKeys()
    {
        $this->assertFalse(Css\Matcher::matches('#x', [['tag' => 'p']]));
        $this->assertFalse(Css\Matcher::matches('.x', [['tag' => 'p']]));
        $this->assertTrue(Css\Matcher::matches('p', [['tag' => 'p', 'id' => null]]));
    }

    public function testEmptyChainMatchesNothing()
    {
        $this->assertFalse(Css\Matcher::matches('p', []));
    }

    public function testSpecificity()
    {
        $this->assertEquals([1, 1, 1], Css\Matcher::specificity('#a .b c', [$this->el('c'), $this->el('div', null, ['b']), $this->el('div', 'a')]));
        $this->assertEquals([0, 2, 2], Css\Matcher::specificity('ul li.x.y', [$this->el('li', null, ['x', 'y']), $this->el('ul')]));
    }

}
