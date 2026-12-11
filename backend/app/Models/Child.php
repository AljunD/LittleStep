<?php

namespace App\Models;

use App\Casts\Capitalized;
use App\Support\FormRules;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Child extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'children';

    protected $fillable = [
        'guardian_id',
        'first_name',
        'middle_name',
        'last_name',
        'sex',
        'date_of_birth',
        'address',
        'handedness',
        'is_studying',
        'school_name',
        'fathers_name',
        'fathers_age',
        'fathers_occupation',
        'fathers_education',
        'mothers_name',
        'mothers_age',
        'mothers_occupation',
        'mothers_education',
        'number_of_siblings',
        'birth_order',
        'photo_path',
    ];

    protected $casts = [
        'first_name' => Capitalized::class.':name',
        'middle_name' => Capitalized::class.':name',
        'last_name' => Capitalized::class.':name',
        'address' => Capitalized::class.':words',
        'school_name' => Capitalized::class.':words',
        'fathers_name' => Capitalized::class.':name',
        'fathers_occupation' => Capitalized::class.':words',
        'mothers_name' => Capitalized::class.':name',
        'mothers_occupation' => Capitalized::class.':words',
    ];

    public function guardian()
    {
        return $this->belongsTo(Guardian::class);
    }

    public function progressRecords()
    {
        return $this->hasMany(ProgressRecord::class);
    }

    public function getBarangayAttribute(): string
    {
        return FormRules::splitAddress($this->address)['barangay'];
    }

    public function getCityAttribute(): string
    {
        return FormRules::splitAddress($this->address)['municipality'];
    }

    public function getProvinceAttribute(): string
    {
        return FormRules::splitAddress($this->address)['province'];
    }

    public function getRegionAttribute(): string
    {
        return FormRules::splitAddress($this->address)['region'];
    }
}
