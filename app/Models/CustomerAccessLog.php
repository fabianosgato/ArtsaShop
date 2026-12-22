<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CustomerAccessLog
 *
 * @property int $log_id
 * @property int $user_id
 * @property int $customer_id
 * @property string $action
 * @property string|null $ip
 * @property \Carbon\Carbon|null $created_at
 *
 * @package App\Models
 */
class CustomerAccessLog extends Model
{
	protected $table = 'customer_access_log';
	protected $primaryKey = 'log_id';
	public $timestamps = false;

	protected $casts = [
		'user_id' => 'int',
		'customer_id' => 'int',
		'created_at' => 'datetime'
	];

	protected $fillable = [
		'user_id',
		'customer_id',
		'action',
		'ip'
	];

	public function sys_user()
	{
		return $this->belongsTo(User::class, 'user_id', 'user_id');
	}
}
