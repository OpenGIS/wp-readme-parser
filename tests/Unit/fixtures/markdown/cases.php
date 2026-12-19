<?php
/**
 * Representative Markdown inputs for library parity verification.
 *
 * Each case is transformed by Michelf Markdown Extra and its exact output is
 * stored as a committed golden file under golden/<name>.html.
 *
 * @package Artiss-README-Parser
 */

return array(
	'headers' => <<<'MD'
# Heading One
## Heading Two
### Heading Three

Setext One
==========

Setext Two
----------
MD,

	'lists' => <<<'MD'
* First bullet
* Second bullet
    * Nested bullet
    * Another nested bullet

1. First ordered
2. Second ordered
3. Third ordered

* Mixed list with paragraph

    Second paragraph in item.
MD,

	'emphasis' => <<<'MD'
Plain **bold**, *italic*, ***bold italic*** and `inline <code>` text.

Line one  
Line two with ~~strikethrough~~ and _underscore emphasis_.
MD,

	'links' => <<<'MD'
An [inline link](https://example.com/docs "Documentation") and an [escaped
title](https://example.com/a?b=1&c=2 'Single quoted title').

A [reference link][ref] and an autolink <https://example.com/autolink>.

[ref]: https://example.com/reference "Reference title"
MD,

	'images' => <<<'MD'
![Sample image](https://example.com/image.png "Image title")

![Reference image][img]

[img]: https://example.com/reference.png "Reference image title"
MD,

	'blockquote' => <<<'MD'
> A quoted note with **bold** text.
>
> > A nested quote.
>
> Back to the outer quote.

After the quote.
MD,

	'table' => <<<'MD'
| Feature | Status | Notes |
| :------ | :----: | ----: |
| Tables  | Yes    | Right |
| Code    | Yes    | Plain |

| Left | Centre | Right |
| ---- | :----: | ----: |
| a    | b      | c     |
MD,

	'fenced_code' => <<<'MD'
Before code.

```php
<?php
echo 'rich <tag> & "quoted"';
```

After code.
MD,

	'footnotes' => <<<'MD'
A sentence with a footnote reference.[^note]

Another footnote.[^second]

[^note]: The first footnote text.
[^second]: The second footnote text with *emphasis*.
MD,

	'raw_markdown_div' => <<<'MD'
<div markdown="1" class="np-example">
## Heading inside div

This is **markdown** inside a raw HTML block.

* Item one
* Item two
</div>

Outside the div.
MD,

	'pre_code_html' => <<<'MD'
<pre><code class="language-php">&lt;?php echo 'preformatted'; ?&gt;
</code></pre>

    indented code line
    second indented line
MD,

	'definition_lists' => <<<'MD'
Term
:   Definition one
:   Definition two

Second term
:   Definition with **bold** text.
MD,
);
