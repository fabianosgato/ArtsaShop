<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Seo404Log
 *
 * @property int $log_id
 * @property string $path
 * @property int $hits
 * @property \Carbon\Carbon|null $last_seen_at
 *
 * @package App\Models
 */
class Seo404Log extends Model
{
	protected $table = 'seo_404_log';
	protected $primaryKey = 'log_id';
	public $timestamps = false;

	protected $casts = [
		'hits' => 'int',
		'last_seen_at' => 'datetime'
	];
}
