<?php

declare(strict_types=1);

namespace CodeSample\Tests;

use CodeSample\Tests\Fixtures\Sample;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['view']->addLocation(__DIR__ . '/Fixtures/views');
        Blade::component('sample', Sample::class);
    }

    protected function document(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString($html, LIBXML_NOERROR);
    }
}
