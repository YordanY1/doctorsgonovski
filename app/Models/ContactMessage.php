<?php

namespace App\Models;

use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A patient inquiry sent through the contact form.
 */
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'phone', 'email', 'doctor', 'message', 'handled_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    /**
     * Inquiries nobody has answered yet.
     *
     * @param  Builder<ContactMessage>  $query
     */
    public function scopeUnhandled(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    public function isHandled(): bool
    {
        return $this->handled_at !== null;
    }

    /**
     * "Д-р Кристиян Гоновски", or null when the patient did not pick a doctor.
     */
    public function doctorName(): ?string
    {
        return config("clinic.doctors.{$this->doctor}.name");
    }
}
