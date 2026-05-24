<?php

namespace Database\Seeders;

use App\Services\FixtureServiceInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            TeamSeeder::class,
        ]);

        // Fikstür artık sabit değil; her seed'de rastgele üretilir.
        app(FixtureServiceInterface::class)->generateFixture();
    }
}
