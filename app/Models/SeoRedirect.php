<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class SeoRedirect
 *
 * @property int $redirect_id
 * @property string $from_path
 * @property string $to_path
 * @property int $status_code
 * @property bool $is_active
 *
 * @package App\Models
 */
class SeoRedirect extends Model
{
	protected $table = 'seo_redirects';
	protected $primaryKey = 'redirect_id';

	protected $casts = [
		'status_code' => 'int',
		'is_active' => 'bool'
	];

	protected $fillable = [
		'from_path',
		'to_path',
		'status_code',
		'is_active'
	];
}
