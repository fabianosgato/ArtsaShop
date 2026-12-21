<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SalesDiscountRuleTarget
 *
 * @property int $target_id
 * @property int $rule_id
 * @property string $target_type
 * @property int $entity_id
 * @property bool $include_children
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class SalesDiscountRuleTarget extends Model
{
	protected $table = 'sales_discount_rule_target';
	protected $primaryKey = 'target_id';

	protected $casts = [
		'rule_id' => 'int',
		'entity_id' => 'int',
		'include_children' => 'bool'
	];

	protected $fillable = [
		'rule_id',
		'target_type',
		'entity_id',
		'include_children'
	];

	public function sales_discount_rule()
	{
		return $this->belongsTo(SalesDiscountRule::class, 'rule_id');
	}
}
