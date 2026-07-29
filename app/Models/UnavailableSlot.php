<?php

namespace App\Models;

use App\Http\Resources\V1\Admin\UnavailableSlotResource;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;

#[UseResource(UnavailableSlotResource::class)]
class UnavailableSlot extends Model
{
    protected $guarded = ['id'];
}
