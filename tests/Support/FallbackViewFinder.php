<?php

namespace Tests\Support;

use Illuminate\View\FileViewFinder;
use InvalidArgumentException;

/**
 * Resolves application views that do not exist yet to a blank fixture.
 *
 * The Blade templates are delivered separately from the backend, so this lets
 * tests assert on the view name and data a controller returns. Once a real
 * template exists in resources/views it is used instead.
 */
class FallbackViewFinder extends FileViewFinder
{
    public function find($name)
    {
        try {
            return parent::find($name);
        } catch (InvalidArgumentException $exception) {
            if ($this->hasHintInformation($name)) {
                throw $exception;
            }

            return $this->views[$name] = base_path('tests/Fixtures/views/blank.blade.php');
        }
    }
}
