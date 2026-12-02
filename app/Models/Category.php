<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    public function contact(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
