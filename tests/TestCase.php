<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FallbackViewFinder;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('en');
        $this->useBlankViewForMissingTemplates();
    }

    private function useBlankViewForMissingTemplates(): void
    {
        $original = $this->app['view']->getFinder();
        $finder = new FallbackViewFinder($original->getFilesystem(), $original->getPaths(), $original->getExtensions());

        foreach ($original->getHints() as $namespace => $paths) {
            $finder->addNamespace($namespace, $paths);
        }

        $this->app['view']->setFinder($finder);
    }
}
