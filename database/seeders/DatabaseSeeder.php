<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Capsule\Manager;
use InvalidArgumentException;

class DatabaseSeeder
{
    /**
     * @var array<int, class-string>
     */
    private array $seeders = [
        SettingSeeder::class,
        DemoContentSeeder::class,
    ];

    public function __construct(private Manager $capsule)
    {
    }

    public function run(): void
    {
        $connection = $this->capsule->getConnection();

        $connection->transaction(function (): void {
            foreach ($this->seeders as $seederClass) {
                $seeder = $this->resolve($seederClass);
                $seeder->run();
            }
        });
    }

    /**
     * @param class-string $seederClass
     */
    private function resolve(string $seederClass): object
    {
        $seeder = new $seederClass();

        if (!method_exists($seeder, 'run')) {
            throw new InvalidArgumentException(sprintf('Seeder "%s" must define a run method.', $seederClass));
        }

        return $seeder;
    }
}
