<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class RemoveCostTurnsFromUnits extends AbstractMigration
{
    public function up(): void
    {
        $this->table('units')
             ->removeColumn('cost_turns')
             ->update();
    }

    public function down(): void
    {
        $this->table('units')
             ->addColumn('cost_turns', 'integer', ['default' => 0])
             ->update();
    }
}
