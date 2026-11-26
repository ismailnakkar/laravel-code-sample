<?php

declare(strict_types=1);

namespace CodeSample\Tests;

use CodeSample\CodeSample;
use Illuminate\Support\Facades\Blade;

final class CodeSampleTest extends TestCase
{
    public function test_the_code_is_highlighted(): void
    {
        $code = $this->document('<code>' . CodeSample::fromSlot("\$api_url = 'x';\necho \$api_url;", 'php')->html . '</code>');

        $this->assertSame('$api_url', $code->querySelector('span.hl-variable')?->textContent);
        $this->assertNotNull($code->querySelector('span.hl-value'));
    }

    /** As a Blade slot holds it: trimmed by Blade, with Windows line ends. */
    public function test_the_text_is_exactly_the_code_and_lines_counts_it(): void
    {
        $html = Blade::render('<x-sample language="json" id="c">{{ $code }}</x-sample>', ['code' => "\r\n{\r\n    \"status\": \"success\"\r\n}\n"]);

        $this->assertSame("{\n    \"status\": \"success\"\n}", $this->document($html)->getElementById('c')?->textContent);
        $this->assertStringContainsString('data-lines="3"', $html);
    }

    public function test_code_written_in_a_view_prints_without_the_views_indentation_and_its_echoes_unescaped(): void
    {
        $html = Blade::render(<<<'BLADE'
            <div>
                <x-sample language="json" id="c">
                    {
                        "url": "{{ $url }}"
                    }
                </x-sample>
            </div>
            BLADE, ['url' => 'https://example.com/?a=1&b=<2>']);

        $this->assertSame("{\n    \"url\": \"https://example.com/?a=1&b=<2>\"\n}", $this->document($html)->getElementById('c')?->textContent);
        $this->assertStringContainsString('data-lines="3"', $html);
    }

    public function test_the_code_is_escaped_including_the_highlighters_own_markers(): void
    {
        // ❷ and ❸ are tempest's markers for < and >, {+ +} its addition annotation, and U+E000 the swap's own lead.
        $source = "echo '<script>alert(1)</script>';\n// ❷script❸alert(2)❷/script❸ {+kept+} {:hl-x:y:} \u{E000}\u{E001}";
        $html = Blade::render('<x-sample language="php" id="c">{{ $code }}</x-sample>', ['code' => $source]);

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertSame($source, $this->document($html)->getElementById('c')?->textContent);
    }

    public function test_a_placeholder_becomes_an_empty_element_inside_the_highlighted_code(): void
    {
        $html = Blade::render(
            '<x-sample language="html" id="c" :placeholders="[\'SLOT_VAR\' => \'data-var\']">{{ $code }}</x-sample>',
            ['code' => "<script>\n    var SLOT_VAR = 1;\n</script>"],
        );
        $code = $this->document($html)->getElementById('c');

        $this->assertSame('', $code?->querySelector('[data-var]')?->textContent);
        $this->assertSame("<script>\n    var  = 1;\n</script>", $code->textContent);
    }

    public function test_a_placeholders_attribute_is_escaped(): void
    {
        $html = CodeSample::fromSlot('var SLOT = 1;', 'javascript', ['SLOT' => 'data-x"><script>'])->html;

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('<span data-x&quot;&gt;&lt;script&gt;></span>', $html);
    }
}
