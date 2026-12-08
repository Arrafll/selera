<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class ModelRelationTest extends TestCase
{
    /** Catches relations that point at a class which does not exist. */
    public function test_every_declared_relation_points_at_an_existing_model(): void
    {
        $checked = 0;

        foreach (File::files(app_path('Models')) as $file) {
            $class = 'App\\Models\\' . $file->getFilenameWithoutExtension();
            $source = file($file->getPathname());

            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getFileName() !== $file->getRealPath()) {
                    continue;
                }

                $body = implode('', array_slice(
                    $source,
                    $method->getStartLine() - 1,
                    $method->getEndLine() - $method->getStartLine() + 1
                ));

                if (! preg_match('/\$this->(hasOne|hasMany|belongsTo|belongsToMany)\(/', $body)) {
                    continue;
                }

                $this->assertInstanceOf(Relation::class, (new $class)->{$method->name}(), "{$class}::{$method->name}()");
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked);
    }
}
