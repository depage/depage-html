<?php

use PHPUnit\Framework\TestCase;

/**
 * Tests for the HTML cleaner.
 **/
class CleanerTest extends TestCase
{
    private $cleaner;

    protected function setUp(): void
    {
        $this->cleaner = new \Depage\Html\Cleaner();
    }

    // {{{ testCollapsesMultipleSpaces()
    public function testCollapsesMultipleSpaces()
    {
        $this->assertSame(
            "hello world\n",
            $this->cleaner->clean("hello   world")
        );
    }
    // }}}

    // {{{ testTrimsLeadingAndTrailingWhitespace()
    public function testTrimsLeadingAndTrailingWhitespace()
    {
        $this->assertSame(
            "content\n",
            $this->cleaner->clean("   content   ")
        );
    }
    // }}}

    // {{{ testRemovesEmptyLines()
    public function testRemovesEmptyLines()
    {
        $input = "line1\n\n\nline2\n";
        $this->assertSame(
            "line1\nline2\n",
            $this->cleaner->clean($input)
        );
    }
    // }}}

    // {{{ testPreservesNonBreakingSpaces()
    public function testPreservesNonBreakingSpaces()
    {
        $nbsp = "\u{00A0}";

        // nbsp should be preserved, not collapsed or removed
        $this->assertSame(
            "foo{$nbsp}bar\n",
            $this->cleaner->clean("foo{$nbsp}bar")
        );

        // multiple nbsp should also be preserved
        $this->assertSame(
            "a{$nbsp}{$nbsp}b\n",
            $this->cleaner->clean("a{$nbsp}{$nbsp}b")
        );

        // nbsp mixed with regular spaces
        $this->assertSame(
            "a {$nbsp} b\n",
            $this->cleaner->clean("a  {$nbsp}  b")
        );
    }
    // }}}

    // {{{ testPreservesPreserveTags()
    public function testPreservesPreserveTags()
    {
        $input = "<pre>\n  line1\n    line2\n</pre>\n";
        $this->assertSame(
            $input,
            $this->cleaner->clean($input)
        );
    }
    // }}}

    // {{{ testPreservesTextareaTags()
    public function testPreservesTextareaTags()
    {
        $input = "<textarea>\n  text   with   spaces\n</textarea>\n";
        $this->assertSame(
            $input,
            $this->cleaner->clean($input)
        );
    }
    // }}}

    // {{{ testDoesNotAffectOutsidePreserveTags()
    public function testDoesNotAffectOutsidePreserveTags()
    {
        $input = "<div>\n  hello   world\n</div>\n";
        $expected = "<div>\nhello world\n</div>\n";
        $this->assertSame(
            $expected,
            $this->cleaner->clean($input)
        );
    }
    // }}}

    // {{{ testOpeningTagOnSeparateLine()
    public function testOpeningTagOnSeparateLine()
    {
        $input = "<div>\n<pre>\n  content\n</pre>\n</div>\n";
        $expected = "<div>\n<pre>\n  content\n</pre>\n</div>\n";
        $this->assertSame(
            $expected,
            $this->cleaner->clean($input)
        );
    }
    // }}}

    // {{{ testMultipleNestedPreserveTags()
    public function testMultipleNestedPreserveTags()
    {
        $input = "<pre>\n  outer\n<textarea>\n    inner\n  </textarea>\n</pre>\n";
        $this->assertSame(
            $input,
            $this->cleaner->clean($input)
        );
    }
    // }}}

    // {{{ testMultiplePreserveTagBlocks()
    public function testMultiplePreserveTagBlocks()
    {
        $input = "<pre>\n  first\n</pre>\n<div>cleaned</div>\n<pre>\n  second\n</pre>\n";
        $expected = "<pre>\n  first\n</pre>\n<div>cleaned</div>\n<pre>\n  second\n</pre>\n";
        $this->assertSame(
            $expected,
            $this->cleaner->clean($input)
        );
    }
    // }}}

    // {{{ testPreserveTagsWithContentOnSameLineAsTag()
    public function testPreserveTagsWithContentOnSameLineAsTag()
    {
        $input = "<pre>  inline content  </pre>\n";
        $this->assertSame(
            $input,
            $this->cleaner->clean($input)
        );
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */