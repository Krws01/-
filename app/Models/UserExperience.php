<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserExperience extends Model
{
    protected $fillable = ['user_id', 'exhibition_name', 'year', 'role', 'company'];
}
