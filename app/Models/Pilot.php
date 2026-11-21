<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;


#[Fillable(['user_id', 'airline_id', 'location'])]
class Pilot extends Model
{
    protected $table = "airline_user";
}
