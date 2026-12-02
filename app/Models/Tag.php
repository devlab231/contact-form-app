<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class);
    }
}
