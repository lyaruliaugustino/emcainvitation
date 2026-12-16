<?php

namespace App\Models;

use App\Support\TanzanianPhone;
use App\UserContactDetailKind;
use Database\Factories\UserContactDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'kind', 'value'])]
class UserContactDetail extends Model
{
    /** @use HasFactory<UserContactDetailFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => UserContactDetailKind::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function displayValue(): string
    {
        if ($this->kind !== UserContactDetailKind::Phone) {
            return $this->value;
        }

        return TanzanianPhone::toLocal($this->value).' ('.$this->value.')';
    }
}
