<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function isSpeaker(): bool
    {
        return $this->name === RoleName::SPEAKER->value;
    }

    public function isReviewer(): bool
    {
        return $this->name === RoleName::REVIEWER->value;
    }

    public function isAdministrator(): bool
    {
        return $this->name === RoleName::ADMINISTRATOR->value;
    }

    public static function getByName(RoleName $roleName): ?self
    {
        return self::where('name', $roleName->value)->first();
    }
}
