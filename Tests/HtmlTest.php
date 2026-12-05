<?php

use PHPUnit\Framework\TestCase;

/**
 * General tests for the html helper class.
 **/
class HtmlTest extends TestCase
{
    // {{{ capture()
    /**
     * @brief capture
     *
     * captures the output of the given callback
     *
     * @param callable $callback
     *
     * @return string
     **/
    protected function capture(callable $callback)
    {
        ob_start();
        try {
            $callback();
        } finally {
            return ob_get_clean();
        }
    }
    // }}}

    // {{{ testTruncateShortString()
    public function testTruncateShortString()
    {
        // strings shorter than the limit are returned unchanged
        $this->assertSame("short", \Depage\Html\Html::truncate("short", 50));
    }
    // }}}
    // {{{ testTruncateLongString()
    public function testTruncateLongString()
    {
        $this->assertSame("abcdefghijklmno", \Depage\Html\Html::truncate("abcdefghijklmnop", 15));
    }
    // }}}
    // {{{ testTruncateWithRepetition()
    public function testTruncateWithRepetition()
    {
        // the repetition counts towards the maximum length
        $this->assertSame("abcdefghijkl...", \Depage\Html\Html::truncate("abcdefghijklmnop", 15, "..."));
        $this->assertSame("abcdefg...", \Depage\Html\Html::truncate("abcdefghijklmnop", 10, "..."));
    }
    // }}}
    // {{{ testTruncateTrimsWhitespace()
    public function testTruncateTrimsWhitespace()
    {
        $this->assertSame("abc", \Depage\Html\Html::truncate("   abc   ", 50));
    }
    // }}}

    // {{{ testTextContent()
    public function testTextContent()
    {
        $this->assertSame(
            "hello world",
            \Depage\Html\Html::textContent("<p>hello   world</p>")
        );
    }
    // }}}
    // {{{ testTextContentDecodesEntities()
    public function testTextContentDecodesEntities()
    {
        $this->assertSame(
            "a & b",
            \Depage\Html\Html::textContent("<p>a &amp; b</p>")
        );
    }
    // }}}
    // {{{ testTextContentStripsTags()
    public function testTextContentStripsTags()
    {
        $this->assertSame(
            "bold text",
            \Depage\Html\Html::textContent("<p><strong>bold</strong> text</p>")
        );
    }
    // }}}

    // {{{ testIsEmpty()
    public function testIsEmpty()
    {
        $this->assertTrue(\Depage\Html\Html::isEmpty(""));
        $this->assertTrue(\Depage\Html\Html::isEmpty("<p>   </p>"));
        $this->assertFalse(\Depage\Html\Html::isEmpty("<p>content</p>"));
    }
    // }}}

    // {{{ testT()
    public function testT()
    {
        $this->assertSame(
            "&lt;script&gt;",
            $this->capture(fn () => \Depage\Html\Html::t("<script>"))
        );
    }
    // }}}
    // {{{ testSp()
    public function testSp()
    {
        $this->assertSame(
            "hello &lt;b&gt;",
            $this->capture(fn () => \Depage\Html\Html::sp("hello %s", "<b>"))
        );
    }
    // }}}
    // {{{ testAttr()
    public function testAttr()
    {
        $this->assertSame(
            ' class="test"',
            $this->capture(fn () => \Depage\Html\Html::attr("class", "test"))
        );
    }
    // }}}
    // {{{ testAttrEscapesValue()
    public function testAttrEscapesValue()
    {
        $this->assertSame(
            ' title="a &quot;quoted&quot; title"',
            $this->capture(fn () => \Depage\Html\Html::attr("title", 'a "quoted" title'))
        );
    }
    // }}}
    // {{{ testAttrSkipsEmpty()
    public function testAttrSkipsEmpty()
    {
        // empty, non numeric values are omitted entirely
        $this->assertSame("", $this->capture(fn () => \Depage\Html\Html::attr("disabled", "")));
        $this->assertSame("", $this->capture(fn () => \Depage\Html\Html::attr("hidden", null)));
    }
    // }}}
    // {{{ testAttrNumericZero()
    public function testAttrNumericZero()
    {
        // a zero is a valid attribute value and must not be dropped
        $this->assertSame(
            ' tabindex="0"',
            $this->capture(fn () => \Depage\Html\Html::attr("tabindex", 0))
        );
    }
    // }}}
    // {{{ testAttrArray()
    public function testAttrArray()
    {
        $this->assertSame(
            ' class="a" id="b"',
            $this->capture(fn () => \Depage\Html\Html::attr(["class" => "a", "id" => "b"]))
        );
    }
    // }}}

    // {{{ testHash()
    public function testHash()
    {
        $this->assertIsString(\Depage\Html\Html::hash("some text"));
        $this->assertSame("", \Depage\Html\Html::hash(""));
    }
    // }}}
    // {{{ testHashEscapesSpecialCharacters()
    public function testHashEscapesSpecialCharacters()
    {
        // the result must be safe to use inside an url
        $this->assertStringNotContainsString("<", \Depage\Html\Html::hash("<script>"));
    }
    // }}}

    // {{{ testEArray()
    public function testEArray()
    {
        $this->assertSame(
            "ab",
            $this->capture(fn () => \Depage\Html\Html::e(["a", "b"]))
        );
    }
    // }}}
    // {{{ testEEmpty()
    public function testEEmpty()
    {
        // empty values produce no output
        $this->assertSame("", $this->capture(fn () => \Depage\Html\Html::e("")));
        $this->assertSame("", $this->capture(fn () => \Depage\Html\Html::e(null)));
    }
    // }}}

    // {{{ testIncludeJsWithoutCache()
    /**
     * @brief testIncludeJsWithoutCache
     *
     * includeJs() references \Depage\Cache\Cache, which is not a dependency
     * of this package. The call was made unguarded, so an application
     * without depage/cache died with "Class not found" instead of getting
     * the plain file references the method documents.
     *
     * @return  void
     */
    public function testIncludeJsWithoutCache()
    {
        if (class_exists('\Depage\Cache\Cache')) {
            $this->markTestSkipped('depage/cache is installed');
        }

        $file = tempnam(sys_get_temp_dir(), 'depage-includejs') . '.js';
        file_put_contents($file, "// hello\n");

        try {
            $out = $this->capture(
                fn () => (new \Depage\Html\Html([], []))->includeJs('app', [$file]),
            );
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('<script src="' . $file . '?', $out);
    }
    // }}}

    // {{{ testIncludeCss()
    /**
     * @brief testIncludeCss
     *
     * @return  void
     */
    public function testIncludeCss()
    {
        $file = tempnam(sys_get_temp_dir(), 'depage-includecss') . '.css';
        file_put_contents($file, "a{}\n");

        try {
            $link = $this->capture(
                fn () => (new \Depage\Html\Html([], []))->includeCss('app', [$file], 'screen'),
            );

            $inline = $this->capture(
                fn () => (new \Depage\Html\Html([], []))->includeCss('app', [$file], 'screen', true),
            );
        } finally {
            unlink($file);
        }

        $this->assertStringContainsString('media="screen"', $link);
        $this->assertStringContainsString('href="' . $file . '?', $link);

        $this->assertStringContainsString('a{}', $inline);
        $this->assertStringContainsString('<style type="text/css" media="screen">', $inline);
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
