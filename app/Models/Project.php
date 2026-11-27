<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'client_id',
        'address',
        'city',
        'state',
        'budget',
        'status',
        'progress',
        'started_at',
        'due_at',
        'description',
        'image',
    ];

    protected function casts(): array
    {
        return [
            'budget'     => 'decimal:2',
            'started_at' => 'date',
            'due_at'     => 'date',
            'progress'   => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('sort_order');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function totalExpenses(): float
    {
        return (float) $this->expenses()->sum('amount');
    }
}
