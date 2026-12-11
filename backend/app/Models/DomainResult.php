<?php

namespace App\Models;

use App\Casts\Capitalized;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DomainResult extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'domain_results';

    protected $fillable = [
        'domain_id',
        'present',
        'comments',
    ];

    protected $casts = [
        'comments' => Capitalized::class.':sentence',
    ];

    public function domain()
    {
        return $this->belongsTo(Domain::class);
    }
}
