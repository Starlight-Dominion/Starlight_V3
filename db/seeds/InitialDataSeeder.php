<?php
declare(strict_types=1);
use Phinx\Seed\AbstractSeed;

class InitialDataSeeder extends AbstractSeed {
    public function run(): void {
        $this->execute('SET FOREIGN_KEY_CHECKS=0;');
        $this->execute('TRUNCATE TABLE races;');
        $this->execute('TRUNCATE TABLE units;');
        $this->execute('TRUNCATE TABLE structures;');
        $this->execute('TRUNCATE TABLE structure_levels;');
        $this->execute('SET FOREIGN_KEY_CHECKS=1;');

        // Races
        $this->table('races')->insert([
            ['name' => 'Human', 'description' => 'Baseline adaptability.'],
            ['name' => 'Cyborg', 'description' => 'High-efficiency processing.'],
            ['name' => 'Shade', 'description' => 'Stealth-oriented biology.'],
            ['name' => 'Synthera', 'description' => 'Pure AI consciousness.']
        ])->saveData();

        // Units
        $this->table('units')->insert([
            ['slug' => 'guards', 'name' => 'Orbital Guards', 'description' => 'Defensive core.', 'cost_credits' => 50, 'cost_citizens' => 1, 'cost_turns' => 1, 'power_offense' => 5, 'power_defense' => 15],
            ['slug' => 'soldiers', 'name' => 'Soldiers', 'description' => 'Standard Infantry.', 'cost_credits' => 100, 'cost_citizens' => 1, 'cost_turns' => 2, 'power_offense' => 10, 'power_defense' => 10],
            ['slug' => 'spies', 'name' => 'Espionage Agents', 'description' => 'Intel gathered.', 'cost_credits' => 500, 'cost_citizens' => 1, 'cost_turns' => 5, 'power_offense' => 1, 'power_defense' => 1],
            ['slug' => 'sentries', 'name' => 'Detection Sentries', 'description' => 'Sentry link.', 'cost_credits' => 250, 'cost_citizens' => 1, 'cost_turns' => 3, 'power_offense' => 2, 'power_defense' => 25],
            ['slug' => 'workers', 'name' => 'Utility Workers', 'description' => 'Resource extraction and construction.', 'cost_credits' => 25, 'cost_citizens' => 1, 'cost_turns' => 1, 'power_offense' => 1, 'power_defense' => 2, 'production_credits' => 25],
        ])->saveData();

        // Structures
        $this->table('structures')->insert([
            ['id' => 1, 'slug' => 'foundation', 'name' => 'Planetary Foundation', 'description' => 'The Capital of your Dominion, the last line of defense.', 'max_level' => 20],
            ['id' => 2, 'slug' => 'economy', 'name' => 'Economic Hub', 'description' => 'The Economic center of your dominion.', 'max_level' => 20],
            ['id' => 3, 'slug' => 'armory', 'name' => 'Sector Armory', 'description' => 'Advanced military research and development facility for tactical equipment.', 'max_level' => 20],
            ['id' => 4, 'slug' => 'housing', 'name' => 'Civilian Housing', 'description' => 'Supports population growth and provides a baseline for mobilization.', 'max_level' => 5],
            ['id' => 5, 'slug' => 'mercenary_market', 'name' => 'Mercenary Market', 'description' => 'Recruit specialized reinforcements to bolster your frontline.', 'max_level' => 5]
        ])->saveData();

        // 1. Foundation Levels
        $foundation = $this->fetchRow("SELECT id FROM structures WHERE slug = 'foundation'");
        $fLevels = [];
        for ($i = 1; $i <= 20; $i++) {
            $fLevels[] = [
                'structure_id' => $foundation['id'],
                'level' => $i,
                'cost' => max(1, (int)floor((50000 * pow(1.9, $i - 1)) / 10000)),
                'buff_hp' => $i * 10000,
                'player_level_req' => $i,
                'buff_name' => "Rank {$i}"
            ];
        }
        $this->table('structure_levels')->insert($fLevels)->saveData();

        // 2. Economy Levels
        $economy = $this->fetchRow("SELECT id FROM structures WHERE slug = 'economy'");
        $eLevels = [
            1 => ['name' => 'Orbital Trade Post', 'cost' => 1, 'bonus' => 2],
            2 => ['name' => 'Asteroid Mining Colony', 'cost' => 1, 'bonus' => 2],
            3 => ['name' => 'Planetary Free Trade Zone', 'cost' => 1, 'bonus' => 3],
            4 => ['name' => 'Interplanetary Merchant Fleet', 'cost' => 1, 'bonus' => 3],
            5 => ['name' => 'System-Wide Exchange', 'cost' => 1, 'bonus' => 4],
            6 => ['name' => 'Automated Freight Network', 'cost' => 3, 'bonus' => 4],
            7 => ['name' => 'Helium-3 Extraction Syndicate', 'cost' => 6, 'bonus' => 5],
            8 => ['name' => 'Deep Space Commerce Hub', 'cost' => 10, 'bonus' => 5],
            9 => ['name' => 'Galactic Credit Reserve', 'cost' => 15, 'bonus' => 6],
            10 => ['name' => 'Quantum Logistics Grid', 'cost' => 25, 'bonus' => 6],
            11 => ['name' => 'Dyson Swarm Assembly', 'cost' => 40, 'bonus' => 7],
            12 => ['name' => 'Interstellar Banking Clan', 'cost' => 70, 'bonus' => 7],
            13 => ['name' => 'Antimatter Wealth Vault', 'cost' => 120, 'bonus' => 8],
            14 => ['name' => 'Dark Matter Refinery', 'cost' => 200, 'bonus' => 8],
            15 => ['name' => 'Wormhole Toll Authority', 'cost' => 350, 'bonus' => 25],
            16 => ['name' => 'Cosmic Megacorporation', 'cost' => 600, 'bonus' => 25],
            17 => ['name' => 'Stellar Engine Mint', 'cost' => 1000, 'bonus' => 25],
            18 => ['name' => 'Trans-Dimensional Market', 'cost' => 1500, 'bonus' => 25],
            19 => ['name' => 'Multiversal Trade Nexus', 'cost' => 2000, 'bonus' => 25],
            20 => ['name' => 'Omega Point Economy', 'cost' => 2500, 'bonus' => 25],
        ];

        $economyData = [];
        foreach ($eLevels as $lvl => $d) {
            $economyData[] = [
                'structure_id' => $economy['id'],
                'level' => $lvl,
                'cost' => $d['cost'],
                'buff_economy' => $d['bonus'],
                'buff_name' => $d['name'],
                'player_level_req' => floor($lvl / 1.5) + 1
            ];
        }
        $this->table('structure_levels')->insert($economyData)->saveData();

        // 3. Armory Levels
        $armory = $this->fetchRow("SELECT id FROM structures WHERE slug = 'armory'");
        $aLevels = [];
        for ($i = 1; $i <= 20; $i++) {
            $aLevels[] = [
                'structure_id' => $armory['id'],
                'level' => $i,
                'cost' => max(1, (int)floor((100000 * pow(2.1, $i - 1)) / 10000)),
                'buff_name' => "Tech Rank {$i}",
                'player_level_req' => $i
            ];
        }
        $this->table('structure_levels')->insert($aLevels)->saveData();

        // 4. Housing Levels
        $housing = $this->fetchRow("SELECT id FROM structures WHERE slug = 'housing'");
        $hLevels = [
            1 => ['cost' => 1, 'cit' => 15],
            2 => ['cost' => 1, 'cit' => 30],
            3 => ['cost' => 5, 'cit' => 45],
            4 => ['cost' => 20, 'cit' => 60],
            5 => ['cost' => 75, 'cit' => 75],
        ];
        $housingData = [];
        foreach ($hLevels as $lvl => $d) {
            $housingData[] = [
                'structure_id' => $housing['id'],
                'level' => $lvl,
                'cost' => $d['cost'],
                'buff_citizens_per_tick' => $d['cit'],
                'buff_name' => "Tier {$lvl}",
                'player_level_req' => $lvl
            ];
        }
        $this->table('structure_levels')->insert($housingData)->saveData();

        // 5. Mercenary Market Levels
        $merc = $this->fetchRow("SELECT id FROM structures WHERE slug = 'mercenary_market'");
        $mLevels = [
            1 => ['cost' => 1, 'g' => 4, 's' => 2, 'sp' => 1, 'se' => 1],
            2 => ['cost' => 1, 'g' => 8, 's' => 4, 'sp' => 2, 'se' => 2],
            3 => ['cost' => 4, 'g' => 16, 's' => 8, 'sp' => 4, 'se' => 4],
            4 => ['cost' => 10, 'g' => 32, 's' => 16, 'sp' => 8, 'se' => 8],
            5 => ['cost' => 25, 'g' => 64, 's' => 32, 'sp' => 16, 'se' => 16],
        ];
        $mercData = [];
        foreach ($mLevels as $lvl => $d) {
            $mercData[] = [
                'structure_id' => $merc['id'],
                'level' => $lvl,
                'cost' => $d['cost'],
                'buff_unit_guards' => $d['g'],
                'buff_unit_soldiers' => $d['s'],
                'buff_unit_spies' => $d['sp'],
                'buff_unit_sentries' => $d['se'],
                'buff_name' => "Rank {$lvl}",
                'player_level_req' => $lvl
            ];
        }
        $this->table('structure_levels')->insert($mercData)->saveData();
    }
}