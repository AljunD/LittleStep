<?php

namespace App\Casts;

use App\Support\Capitalize;
use Illuminate\Contracts\Database\Eloquent\CastsInboundAttributes;
use Illuminate\Database\Eloquent\Model;

/** Saves text with consistent capital letters. The style is a method of App\Support\Capitalize: name, words or sentence. */
class Capitalized implements CastsInboundAttributes
{
    public function __construct(private string $style) {}

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return is_string($value) ? Capitalize::{$this->style}($value) : $value;
    }
}
