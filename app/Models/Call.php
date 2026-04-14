<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo; ////\\ relación para definir una relación belongsTo con el modelo User

class Call extends Model
{
    use HasFactory;

    protected $casts = [ ////\\ convierte campos de fecha en instancias Carbon automáticamente
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function agent(): BelongsTo ////\\ relación que indica que una llamada pertenece a un agente
    {
        return $this->belongsTo(User::class, 'agent_id'); ////\\ enlaza el campo agent_id con el modelo User
    }
}
