<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use sdo\Services\TrainingService;
use sdo\Services\LogService;
use sdo\Models\Dominion;
use sdo\Models\User;
use sdo\Models\Unit;
use sdo\Models\DominionManpower;
use Illuminate\Database\Capsule\Manager as Capsule;

class TrainingServiceTest extends TestCase
{
    private TrainingService $service;
    private $logMock;

    protected function setUp(): void
    {
        parent::setUp();

        $capsule = new Capsule();
        $capsule->addConnection([
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $this->createSchema();
        $this->seedData();

        $this->logMock = $this->createMock(LogService::class);
        $this->service = new TrainingService(
            new \sdo\Repositories\Eloquent\EloquentDominionRepository(),
            new \sdo\Repositories\Eloquent\EloquentUnitRepository(),
            new \sdo\Repositories\Eloquent\EloquentManpowerRepository(),
            new \sdo\Infrastructure\TransactionManager(),
            $this->logMock ?? $logMock
        );
    }

    private function createSchema(): void
    {
        Capsule::schema()->create('users', function ($table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });

        Capsule::schema()->create('game_settings', function ($table) { $table->string('setting_key')->unique(); $table->text('setting_value')->nullable(); });
        Capsule::schema()->create('races', function ($table) { $table->increments('id'); $table->string('name'); $table->string('slug'); $table->text('description')->nullable(); });
        Capsule::schema()->create('dominions', function ($table) {
            $table->increments('id');
            $table->integer('user_id')->unsigned();
            $table->string('name')->unique();
            $table->bigInteger('credits')->default(10000);
            $table->integer('citizens')->default(500);
            $table->integer('turns')->default(100);
            $table->integer('xp')->default(0);
            $table->integer('armory_level')->default(0);
            $table->integer('current_mine_tier')->default(1);
            $table->integer('current_mine_level')->default(0);
            $table->integer('housing_level')->default(0);
            $table->integer('mercenary_market_level')->default(0);
            $table->integer('held_citizens')->default(0);
            $table->datetime('last_untrained')->nullable();
            $table->timestamps();
        });

        Capsule::schema()->create('units', function ($table) {
            $table->increments('id');
            $table->string('slug')->unique();
            $table->string('name');
            $table->integer('cost_credits');
            $table->integer('cost_citizens');
            $table->integer('power_offense');
            $table->integer('power_defense');
            $table->integer('production_credits')->default(0);
        });

        Capsule::schema()->create('dominion_manpower', function ($table) {
            $table->integer('dominion_id')->unsigned();
            $table->integer('unit_id')->unsigned();
            $table->integer('total_quantity')->default(0);
            $table->primary(['dominion_id', 'unit_id']);
        });
    }

    private function seedData(): void
    {
        Unit::create([
            'slug' => 'soldiers',
            'name' => 'Soldiers',
            'cost_credits' => 100,
            'cost_citizens' => 1,
            'power_offense' => 10,
            'power_defense' => 5
        ]);

        Unit::create([
            'slug' => 'guards',
            'name' => 'Guards',
            'cost_credits' => 150,
            'cost_citizens' => 1,
            'power_offense' => 5,
            'power_defense' => 15
        ]);
    }

    public function testGetUnitConfig(): void
    {
        $config = $this->service->getUnitConfig();
        $this->assertArrayHasKey('soldiers', $config);
        $this->assertEquals(100, $config['soldiers']['cost_credits']);
    }

    public function testTrainSuccess(): void
    {
        $user = User::create(['username' => 'player', 'email' => 'p@t.com', 'password' => 'p']);
        $dominion = $user->dominion()->create(['name' => 'D', 'credits' => 1000, 'citizens' => 100, 'turns' => 100]);

        $result = $this->service->train($dominion->id, 'soldiers', 5);

        $this->assertTrue($result['success']);
        $dominion->refresh();
        $this->assertEquals(500, $dominion->credits); // 1000 - (100 * 5)
        $this->assertEquals(95, $dominion->citizens);
        $this->assertEquals(100, $dominion->turns); // Turn count remains unchanged

        $workerUnit = Unit::where('slug', 'soldiers')->first();
        $manpower = DominionManpower::where('dominion_id', $dominion->id)
            ->where('unit_id', $workerUnit->id)
            ->first();
        $this->assertEquals(5, $manpower->total_quantity);
    }

    public function testTrainInsufficientCredits(): void
    {
        $user = User::create(['username' => 'player', 'email' => 'p@t.com', 'password' => 'p']);
        $dominion = $user->dominion()->create(['name' => 'D', 'credits' => 50]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Insufficient resources");

        $this->service->train($dominion->id, 'soldiers', 1);
    }

    public function testBatchTrainSuccess(): void
    {
        $user = User::create(['username' => 'player2', 'email' => 'p2@t.com', 'password' => 'p']);
        $dominion = $user->dominion()->create(['name' => 'D2', 'credits' => 1000, 'citizens' => 100, 'turns' => 100]);

        // Requesting 5 soldiers and 2 guards
        // Credits cost: (5 * 100) + (2 * 150) = 500 + 300 = 800
        // Citizens cost: (5 * 1) + (2 * 1) = 7
        $result = $this->service->train($dominion->id, [
            'soldiers' => 5,
            'guards' => 2
        ]);

        $this->assertTrue($result['success']);
        $dominion->refresh();
        $this->assertEquals(200, $dominion->credits); // 1000 - 800
        $this->assertEquals(93, $dominion->citizens); // 100 - 7

        $soldiersUnit = Unit::where('slug', 'soldiers')->first();
        $guardsUnit = Unit::where('slug', 'guards')->first();

        $soldiersManpower = DominionManpower::where('dominion_id', $dominion->id)
            ->where('unit_id', $soldiersUnit->id)
            ->first();
        $guardsManpower = DominionManpower::where('dominion_id', $dominion->id)
            ->where('unit_id', $guardsUnit->id)
            ->first();

        $this->assertEquals(5, $soldiersManpower->total_quantity);
        $this->assertEquals(2, $guardsManpower->total_quantity);
    }

    public function testBatchTrainInsufficientResourcesRollsBack(): void
    {
        $user = User::create(['username' => 'player3', 'email' => 'p3@t.com', 'password' => 'p']);
        $dominion = $user->dominion()->create(['name' => 'D3', 'credits' => 700, 'citizens' => 100, 'turns' => 100]);

        // Requesting 5 soldiers (500 credits) and 2 guards (300 credits) -> Total cost 800 credits.
        // Dominion has only 700 credits.
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Insufficient resources");

        try {
            $this->service->train($dominion->id, [
                'soldiers' => 5,
                'guards' => 2
            ]);
        } catch (\Exception $e) {
            // Confirm nothing was trained (credits and citizens remained unchanged)
            $dominion->refresh();
            $this->assertEquals(700, $dominion->credits);
            $this->assertEquals(100, $dominion->citizens);

            $soldiersUnit = Unit::where('slug', 'soldiers')->first();
            $soldiersManpower = DominionManpower::where('dominion_id', $dominion->id)
                ->where('unit_id', $soldiersUnit->id)
                ->first();
            $this->assertNull($soldiersManpower);

            throw $e;
        }
    }
}
