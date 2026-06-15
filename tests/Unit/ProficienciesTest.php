<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use sdo\Models\Dominion;
use sdo\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;
use sdo\Services\TacticalService;

class ProficienciesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $capsule = new Capsule;
        $capsule->addConnection([
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $this->createSchema();
    }

    private function createSchema(): void
    {
        $schema = Capsule::schema();

        $schema->create('users', function($table) {
            $table->increments('id');
            $table->string('username');
            $table->string('avatar_path')->nullable();
        });

        $schema->create('dominions', function($table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->string('name');
            $table->integer('credits')->default(0);
            $table->integer('xp')->default(0);
            $table->integer('strength_points')->default(0);
            $table->integer('constitution_points')->default(0);
            $table->integer('dexterity_points')->default(0);
            $table->integer('charisma_points')->default(0);
            
            // Proficiency columns
            $table->integer('proficiency_charisma')->default(0);
            $table->integer('proficiency_attack')->default(0);
            $table->integer('proficiency_defense')->default(0);
            $table->integer('proficiency_spy_offense')->default(0);
            $table->integer('proficiency_spy_defense')->default(0);
            $table->integer('proficiency_wealth')->default(0);

            $table->timestamps();
        });

        $schema->create('units', function($table) {
            $table->increments('id');
            $table->string('slug');
            $table->integer('power_offense')->default(10);
            $table->integer('power_defense')->default(10);
            $table->integer('power_spy_offense')->default(10);
            $table->integer('power_spy_defense')->default(10);
        });

        $schema->create('dominion_manpower', function($table) {
            $table->integer('dominion_id');
            $table->integer('unit_id');
            $table->integer('total_quantity');
            $table->primary(['dominion_id', 'unit_id']);
        });

        $schema->create('dominion_structures', function($table) {
            $table->integer('dominion_id');
            $table->integer('structure_id');
            $table->integer('level')->default(0);
            $table->primary(['dominion_id', 'structure_id']);
        });

        $schema->create('structure_levels', function($table) {
            $table->integer('structure_id');
            $table->integer('level');
            $table->integer('cost')->default(0);
            $table->integer('buff_offense')->default(0);
            $table->integer('buff_defense')->default(0);
            $table->primary(['structure_id', 'level']);
        });

        $schema->create('armory_items', function($table) {
            $table->increments('id');
            $table->integer('category_id');
            $table->string('slug');
            $table->string('name');
            $table->string('unit_type');
            $table->integer('attack_bonus')->default(0);
            $table->integer('defense_bonus')->default(0);
            $table->integer('cost')->default(0);
            $table->integer('armory_level_req')->default(0);
        });

        $schema->create('kingdom_armory_items', function($table) {
            $table->integer('kingdom_id');
            $table->integer('item_id');
            $table->integer('quantity')->default(0);
            $table->boolean('is_equipped')->default(false);
            $table->primary(['kingdom_id', 'item_id']);
        });
    }

    public function test_player_level_and_points_calculation(): void
    {
        Capsule::table('users')->insert(['id' => 1, 'username' => 'Dominus']);
        Capsule::table('dominions')->insert([
            'id' => 1,
            'user_id' => 1,
            'name' => 'Nexus Prime',
            'xp' => 900 // Level is floor(sqrt(900 / 100)) + 1 = floor(3) + 1 = 4
        ]);

        $dom = Dominion::find(1);
        $this->assertEquals(4, $dom->getPlayerLevel());
        $this->assertEquals(0, $dom->getSpentProficiencyPoints());
        $this->assertEquals(4, $dom->getUnspentProficiencyPoints());

        // Allocate points
        $dom->proficiency_charisma = 2;
        $dom->proficiency_attack = 1;
        $dom->save();

        $dom = Dominion::find(1);
        $this->assertEquals(3, $dom->getSpentProficiencyPoints());
        $this->assertEquals(1, $dom->getUnspentProficiencyPoints());
    }

    public function test_charisma_multiplier_and_caps(): void
    {
        Capsule::table('users')->insert(['id' => 1, 'username' => 'Dominus']);
        Capsule::table('dominions')->insert([
            'id' => 1,
            'user_id' => 1,
            'name' => 'Nexus Prime',
            'xp' => 5000,
            'proficiency_charisma' => 10 // 10% discount
        ]);

        $dom = Dominion::find(1);
        $this->assertEquals(0.90, $dom->getCharismaDiscountMultiplier());
        $this->assertEquals(1.10, $dom->getCharismaSellMultiplier());

        // Exceed cap (30%)
        $dom->proficiency_charisma = 40;
        $dom->save();

        $dom = Dominion::find(1);
        $this->assertEquals(0.70, $dom->getCharismaDiscountMultiplier());
        $this->assertEquals(1.30, $dom->getCharismaSellMultiplier());
    }

    public function test_tactical_ratings_proficiency_modifiers(): void
    {
        Capsule::table('users')->insert(['id' => 1, 'username' => 'Dominus']);
        Capsule::table('dominions')->insert([
            'id' => 1,
            'user_id' => 1,
            'name' => 'Nexus Prime',
            'xp' => 1000,
            'strength_points' => 10,
            'proficiency_attack' => 5 // 10% legacy STR bonus + 5% proficiency attack bonus = 15%
        ]);

        Capsule::table('units')->insert(['id' => 1, 'slug' => 'soldiers', 'power_offense' => 10]);
        Capsule::table('dominion_manpower')->insert(['dominion_id' => 1, 'unit_id' => 1, 'total_quantity' => 100]);

        $logMock = $this->createMock(\sdo\Services\LogService::class);
        $tacticalService = new TacticalService(
            new \sdo\Repositories\Eloquent\EloquentDominionRepository(),
            new \sdo\Repositories\Eloquent\EloquentManpowerRepository(),
            new \sdo\Repositories\Eloquent\EloquentDominionStructureRepository(),
            new \sdo\Repositories\Eloquent\EloquentDominionArmoryRepository(),
            new \sdo\Repositories\Eloquent\EloquentUnitRepository()
        );

        $ratings = $tacticalService->calculateTacticalRatings(1);
        // Base power: 100 * 10 = 1000
        // Multiplier: 1.15
        // Expected: 1150
        $this->assertEquals(1150, $ratings['offense']);
    }
}
