<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddProficiencyColumnsToDominions extends AbstractMigration
{
    public function up(): void
    {
        $this->table('dominions')
             ->addColumn('proficiency_charisma', 'integer', ['default' => 0])
             ->addColumn('proficiency_attack', 'integer', ['default' => 0])
             ->addColumn('proficiency_defense', 'integer', ['default' => 0])
             ->addColumn('proficiency_spy_offense', 'integer', ['default' => 0])
             ->addColumn('proficiency_spy_defense', 'integer', ['default' => 0])
             ->addColumn('proficiency_wealth', 'integer', ['default' => 0])
             ->update();
    }

    public function down(): void
    {
        $this->table('dominions')
             ->removeColumn('proficiency_charisma')
             ->removeColumn('proficiency_attack')
             ->removeColumn('proficiency_defense')
             ->removeColumn('proficiency_spy_offense')
             ->removeColumn('proficiency_spy_defense')
             ->removeColumn('proficiency_wealth')
             ->update();
    }
}
