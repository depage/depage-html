# depage-html

**A very simple template library.**

depage-html renders a template with php in it. There is no template language to
learn and no compiler — a template is a php file, the arguments are properties
of the object, and the class prints the result.

## Features

- **Templates are php.** No delimiters, no filters, no escaping rules to
  remember. `<?php self::t($this->name); ?>` is the whole syntax.
- **Escaping by default.** `Html::t()` prints `htmlspecialchars()`-escaped text,
  so a template does not open an xss hole.
- **Arguments are properties.** `$this->name` reads them in the template, and
  setting `$html->name` changes them afterwards.
- **Templates nest.** A template can take another `Html` as an argument and
  render it, so a page is built from boxes and boxes from rows.
- **Options go to the children.** `template_path` and `clean` are passed down
  through the whole tree, so a nested template does not need them repeated.
- **Output can be cleaned.** With `clean`, `Cleaner` drops the empty lines and
  collapses the whitespace, but leaves `pre` and `textarea` alone.
- **Include js and css.** `includeJs()` and `includeCss()` write the tags, with
  the modification time as a query so a changed file bypasses the cache.
- **Text helpers.** `truncate()`, `textContent()` and `isEmpty()` do the string
  work that a template keeps needing.
- **Localization.** `Link` builds the url of a page in the locale of the
  application.

## Requirements

- **PHP >= 8.3** with the `mbstring` extension
- [depage/formatters](https://github.com/depage/depage-formatters)

`depage/cache` is suggested: `includeJs()` uses it to bundle the files when it
is installed and references them directly when it is not.

## Installation

```sh
composer require depage/html
```

## Usage

A template, `hello.tpl`:

```php
<p>Hello <?php self::t($this->name); ?></p>
```

Render it with an argument:

```php
use Depage\Html\Html;

$html = new Html(
    'hello.tpl',
    ['name' => 'frank'],
    ['template_path' => __DIR__ . '/tpl/'],
);

echo $html;          // "<p>Hello frank</p>"
```

The argument is escaped: a name of `<b>x</b>` prints as `&lt;b&gt;x&lt;/b&gt;`.

The third argument holds the options. `template_path` is joined with the
template name, so it ends with a slash. `clean` passes the output through the
`Cleaner`:

```php
$html = new Html('hello.tpl', ['name' => 'frank'], [
    'template_path' => __DIR__ . '/tpl/',
    'clean' => true,
]);
```

An argument can be changed after the template was built:

```php
$html->name = 'frank';
$html->addArg('name', 'hellenkamp');
```

Templates nest, by passing one as an argument:

```php
// box.tpl
<div class="box"><?php self::e($this->content); ?></div>
```

```php
$content = new Html('hello.tpl', ['name' => 'frank']);
$box = new Html('box.tpl', ['content' => $content], $options);
```

The options of the outer template reach every nested one, so `template_path`
and `clean` are only written once.

Without a template file, an `Html` renders its arguments:

```php
$html = new Html(['<p>first</p>', '<p>second</p>']);
echo $html;
```

### Escaping

```php
Html::t('<b>x</b>');            // "&lt;b&gt;x&lt;/b&gt;"
Html::t($text, true);           // the line breaks become <br>
Html::sp('hi %s', 'frank');     // sprintf() and then escape
Html::e(['<a>', '<b>']);        // every argument of the array
```

`self::e()` is what a template uses for values that are already html, such as a
nested template.

### Including javascript and css

```php
$html->includeJs('app', ['/path/to/app.js']);
$html->includeCss('app', ['/path/to/app.css'], 'screen');
$html->includeCss('app', ['/path/to/app.css'], 'screen', true);   // inline
```

The files are printed with their modification time as a query. `@require` in a
javascript header pulls in further files.

### Text

`truncate()`, `textContent()` and `isEmpty()` are static and take a string:

```php
echo Html::truncate($html, 200);            // cut at 200 characters
echo Html::truncate($html, 200, "...");     // with a repetition
echo Html::textContent($html);              // the text without the tags
var_dump(Html::isEmpty($html));             // whether there is any text at all
```

A string that is already short is returned unchanged.

### Cleaning

```php
use Depage\Html\Cleaner;

$cleaner = new Cleaner();
echo $cleaner->clean($html);
```

`pre` and `textarea` are left untouched.

### Links

`Link` needs the constants the application defines — `DEPAGE_BASE`,
`DEPAGE_LANG` and `DEPAGE_URL_HAS_LOCALE`. `Html::link()` builds one:

```php
echo Html::link('about');                        // "en/about"
echo Html::link('about', 'auto');                // "https://example.com/about"
echo Html::link('about', 'auto', 'de_DE');       // "https://example.com/de/about"
```

`new Link('about')` does the same and can be kept around:

```php
use Depage\Html\Link;

$link = new Link('about');
echo $link;
```

The locale is only used when `DEPAGE_URL_HAS_LOCALE` is true, and the protocol
only when the url of the application carries a language. Without either, the
link is relative to the current page.

## Development

```sh
make test       # run the PHPUnit test suite
make cs         # check the code style
make compat     # check the PHP version compatibility
make doc        # generate the API documentation
```

## License (dual)

- GPL-2.0: <https://www.gnu.org/licenses/gpl-2.0.html>
- MIT: <https://opensource.org/licenses/MIT>