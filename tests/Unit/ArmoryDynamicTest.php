<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use sdo\Services\ArmoryService;
use sdo\Services\LogService;
use sdo\Models\Dominion;
use sdo\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;

class ArmoryDynamicTest extends TestCase
{
    private $logMock;

    protected function setUp(): void
    {
        parent::setUp();
        $capsule = new Capsule();
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
        $this->createTables();

        $this->logMock = $this->createMock(LogService::class);
    }

    private function createTables(): void
    {
        Capsule::schema()->create('users', function ($table) {
            $table->increments('id');
            $table->string('username');
            $table->string('email');
            $table->string('password');
            $table->boolean('is_bot')->default(false);
            $table->timestamps();
        });

        Capsule::schema()->create('game_settings', function ($table) { $table->string('setting_key')->unique(); $table->text('setting_value')->nullable(); });
        Capsule::schema()->create('races', function ($table) { $table->increments('id'); $table->string('name'); $table->string('slug'); $table->text('description')->nullable(); });
        
        Capsule::schema()->create('dominions', function ($table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->string('name');
            $table->bigInteger('credits')->default(1000);
            $table->integer('citizens')->default(50);
            $table->integer('turns')->default(100);
            $table->integer('xp')->default(0);
            $table->integer('current_mine_tier')->default(1);
            $table->integer('current_mine_level')->default(0);
            $table->integer('housing_level')->default(0);
            $table->integer('mercenary_market_level')->default(0);
            $table->integer('held_citizens')->default(0);
            $table->dateTime('last_untrained')->nullable();
            $table->timestamps();
        });

        Capsule::schema()->create('dominion_structures', function ($table) {
            $table->integer('dominion_id');
            $table->integer('structure_id');
            $table->integer('level')->default(0);
            $table->primary(['dominion_id', 'structure_id']);
        });

        Capsule::schema()->create('armory_unit_types', function ($table) {
            $table->increments('id');
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('title');
        });

        Capsule::schema()->create('armory_categories', function ($table) {
            $table->increments('id');
            $table->integer('unit_type_id')->unsigned();
            $table->string('slug')->unique();
            $table->string('name');
            $table->integer('slots')->default(1);
        });

        Capsule::schema()->create('armory_items', function ($table) {
            $table->increments('id');
            $table->integer('category_id')->unsigned();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('unit_type');
            $table->integer('cost');
            $table->integer('armory_level_req')->default(0);
            $table->integer('attack_bonus')->default(0);
            $table->integer('defense_bonus')->default(0);
        });

        Capsule::schema()->create('kingdom_armory_items', function ($table) {
            $table->integer('kingdom_id');
            $table->integer('item_id');
            $table->integer('quantity')->default(0);
            $table->boolean('is_equipped')->default(false);
            $table->primary(['kingdom_id', 'item_id']);
        });

        Capsule::schema()->create('units', function ($table) {
            $table->increments('id');
            $table->string('slug');
            $table->integer('production_credits')->default(0);
        });

        Capsule::schema()->create('dominion_manpower', function ($table) {
            $table->integer('dominion_id');
            $table->integer('unit_id');
            $table->integer('total_quantity');
            $table->primary(['dominion_id', 'unit_id']);
        });

        Capsule::schema()->create('structures', function ($table) {
            $table->increments('id');
            $table->string('slug');
        });
        
        Capsule::schema()->create('structure_levels', function ($table) {
            $table->integer('structure_id');
            $table->integer('level');
            $table->integer('cost');
            $table->primary(['structure_id', 'level']);
        });
    }

    public function testGetArmoryDataAssemblesCorrectStructure(): void
    {
        // 1. Seed Dynamic Config
        $utId = Capsule::table('armory_unit_types')->insertGetId(['slug' => 'soldiers', 'name' => 'Soldiers', 'title' => 'Title']);
        $catId = Capsule::table('armory_categories')->insertGetId(['unit_type_id' => $utId, 'slug' => 'weapon', 'name' => 'Weapon']);
        Capsule::table('armory_items')->insert([
            'category_id' => $catId, 'slug' => 'sword', 'name' => 'Sword', 'cost' => 100, 'unit_type' => 'soldiers'
        ]);

        // 2. Setup User
        $user = User::create(['username' => 'u', 'email' => 'e', 'password' => 'p']);
        $dominion = $user->dominion()->create(['name' => 'K']);

        Capsule::table('dominion_structures')->insert([
            'dominion_id' => $dominion->id,
            'structure_id' => 3,
            'level' => 1
        ]);

        $service = new ArmoryService(
            new \sdo\Repositories\Eloquent\EloquentDominionRepository(),
            new \sdo\Repositories\Eloquent\EloquentArmoryRepository(),
            new \sdo\Repositories\Eloquent\EloquentDominionArmoryRepository(),
            new \sdo\Repositories\Eloquent\EloquentManpowerRepository(),
            new \sdo\Repositories\Eloquent\EloquentStructureRepository(),
            new \sdo\Infrastructure\TransactionManager(),
            $this->logMock,
            new \sdo\Repositories\Eloquent\EloquentDominionStructureRepository()
        );
        $data = $service->getArmoryData($dominion->id);

        $this->assertArrayHasKey('soldiers', $data['loadouts']);
        $this->assertArrayHasKey('weapon', $data['loadouts']['soldiers']['categories']);
        $this->assertArrayHasKey('sword', $data['loadouts']['soldiers']['categories']['weapon']['items']);
        $this->assertEquals('Sword', $data['loadouts']['soldiers']['categories']['weapon']['items']['sword']['name']);
    }

    public function testUnlockLogicWithArmoryLevel(): void
    {
        $utId = Capsule::table('armory_unit_types')->insertGetId(['slug' => 'soldiers', 'name' => 'S', 'title' => 'T']);
        $catId = Capsule::table('armory_categories')->insertGetId(['unit_type_id' => $utId, 'slug' => 'w', 'name' => 'W']);
        
        Capsule::table('armory_items')->insert([
            'category_id' => $catId, 'slug' => 'adv', 'name' => 'Advanced', 'cost' => 50, 'unit_type' => 'soldiers', 'armory_level_req' => 2
        ]);

        $user = User::create(['username' => 'u', 'email' => 'e', 'password' => 'p']);
        $dominion = $user->dominion()->create(['name' => 'K']);

        Capsule::table('dominion_structures')->insert([
            'dominion_id' => $dominion->id,
            'structure_id' => 3,
            'level' => 1
        ]);

        $service = new ArmoryService(
            new \sdo\Repositories\Eloquent\EloquentDominionRepository(),
            new \sdo\Repositories\Eloquent\EloquentArmoryRepository(),
            new \sdo\Repositories\Eloquent\EloquentDominionArmoryRepository(),
            new \sdo\Repositories\Eloquent\EloquentManpowerRepository(),
            new \sdo\Repositories\Eloquent\EloquentStructureRepository(),
            new \sdo\Infrastructure\TransactionManager(),
            $this->logMock,
            new \sdo\Repositories\Eloquent\EloquentDominionStructureRepository()
        );
        
        // Initially, Advanced should be locked (Req 2, Level 1)
        $data = $service->getArmoryData($dominion->id);
        $this->assertFalse($data['loadouts']['soldiers']['categories']['w']['items']['adv']['unlocked']);

        // Upgrade Armory Level
        Capsule::table('dominion_structures')
            ->where('dominion_id', $dominion->id)
            ->where('structure_id', 3)
            ->update(['level' => 2]);

        // Now, Advanced should be unlocked
        $data = $service->getArmoryData($dominion->id);
        $this->assertTrue($data['loadouts']['soldiers']['categories']['w']['items']['adv']['unlocked']);
    }
}
