<?php

namespace App\Models;

use App\Http\Resources\V1\Admin\UnavailableDateResource;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;

#[UseResource(UnavailableDateResource::class)]
class UnavailableDate extends Model
{
    protected $guarded = ['id'];
}
