<?php
declare(strict_types=1);

namespace sdo\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArmoryItem extends Model
{
    protected $table = 'armory_items';

    public $timestamps = false;

    protected $casts = [
        'category_id' => 'integer',
        'attack_bonus' => 'integer',
        'defense_bonus' => 'integer',
        'cost' => 'integer',
        'armory_level_req' => 'integer'
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArmoryCategory::class, 'category_id');
    }
}
