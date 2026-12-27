<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BodyCheckup extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'body_checkups';

    protected $fillable = [
        'user_id',
        'created_by',
        'date',
        'weight',
        'body_fat',
        'visceral_fat',
        'body_age',
        'muscle_mass',
        'rm',
        'bmi',
        'hip',
        'waist',
    ];

    protected $casts = [
        'date'         => 'date:Y-m-d',
        'weight'       => 'float',
        'body_fat'     => 'float',
        'visceral_fat' => 'float',
        'body_age'     => 'integer',
        'muscle_mass'  => 'float',
        'rm'           => 'float',
        'bmi'          => 'float',
        'hip'          => 'float',
        'waist'        => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Format checkup record consistently for API responses.
     *
     * @return array
     */
    public function toApiArray()
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->user_id,
            'date'         => $this->date ? $this->date->format('Y-m-d') : null,
            'weight'       => $this->weight !== null ? (float)$this->weight : null,
            'body_fat'     => $this->body_fat !== null ? (float)$this->body_fat : null,
            'visceral_fat' => $this->visceral_fat !== null ? (float)$this->visceral_fat : null,
            'body_age'     => $this->body_age !== null ? (int)$this->body_age : null,
            'muscle_mass'  => $this->muscle_mass !== null ? (float)$this->muscle_mass : null,
            'rm'           => $this->rm !== null ? (float)$this->rm : null,
            'bmi'          => $this->bmi !== null ? (float)$this->bmi : null,
            'hip'          => $this->hip !== null ? (float)$this->hip : null,
            'waist'        => $this->waist !== null ? (float)$this->waist : null,
            'created_at'   => $this->created_at ? $this->created_at->toDateTimeString() : null,
            'updated_at'   => $this->updated_at ? $this->updated_at->toDateTimeString() : null,
        ];
    }
}
