<?php

namespace App\Models;

use Database\Factories\CustomerRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'work_type', 'message', 'privacy_accepted_at'])]
class CustomerRequest extends Model
{
    /** @use HasFactory<CustomerRequestFactory> */
    use HasFactory;

    public const WORK_TYPES = [
        'sito_nuovo' => 'Sito nuovo',
        'modifica' => 'Modifica',
        'e-commerce' => 'E-commerce',
        'altro' => 'Altro',
    ];

    public const STATUSES = [
        'nuova' => 'Nuova',
        'in_lavorazione' => 'In lavorazione',
        'chiusa' => 'Chiusa',
    ];

    /**
     * @return array{privacy_accepted_at: string}
     */
    protected function casts(): array
    {
        return ['privacy_accepted_at' => 'datetime'];
    }
}
