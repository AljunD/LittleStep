<?php

namespace App\Models;

use App\Casts\Capitalized;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'guardians';

    protected $fillable = [
        'user_id',
        'first_name',
        'middle_name',
        'last_name',
        'sex',
        'contact_number',
        'address',
        'relationship_to_child',
        'barangay',
        'municipality',
        'province',
        'region',
    ];

    protected $casts = [
        'first_name' => Capitalized::class.':name',
        'middle_name' => Capitalized::class.':name',
        'last_name' => Capitalized::class.':name',
        'address' => Capitalized::class.':words',
        'relationship_to_child' => Capitalized::class.':words',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function children()
    {
        return $this->hasMany(Child::class);
    }
}
