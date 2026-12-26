<?php

namespace Tests;

use App\Models\Lab;
use App\Models\User;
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

    /**
     * Create a technician assigned to the given labs, under a new supervisor of those labs.
     */
    protected function technicianIn(Lab ...$labs): User
    {
        $supervisor = User::factory()->supervisor()->create();

        foreach ($labs as $lab) {
            $lab->update(['supervisor_id' => $supervisor->id]);
        }

        return User::factory()->assignedToLabs(...array_map(fn (Lab $lab) => $lab->refresh(), $labs))->create();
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
