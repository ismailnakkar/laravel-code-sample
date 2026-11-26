<?php

declare(strict_types=1);

namespace CodeSample\Tests\Fixtures;

use Closure;
use CodeSample\CodeSample;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** An app's component as the README shows it: the package's sample, drawn in the app's own view. */
final class Sample extends Component
{
    /** @param  array<string, string>  $placeholders */
    public function __construct(public string $language, public string $id, private array $placeholders = []) {}

    public function render(): Closure
    {
        return fn (array $data): View => view('sample', [
            'sample' => CodeSample::fromSlot((string)$data['slot'], $this->language, $this->placeholders),
        ]);
    }
}
