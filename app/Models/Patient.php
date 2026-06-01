<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Patient extends Model
{
    /** @use HasFactory<\Database\Factories\PatientFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'full_name',
        'phone',
        'age',
        'age_unit',
        'gender',
        'address',
        'national_id',
        'blood_type',
        'allergies',
        'chronic_diseases',
        'notes',
        'avatar',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'age' => 'integer',
        ];
    }

    public function ageLabel(): string
    {
        if ($this->age === null) {
            return '—';
        }

        [$one, $two, $few, $many] = match ($this->age_unit ?? 'years') {
            'months' => ['شهر', 'شهران', 'أشهر', 'شهراً'],
            'days'   => ['يوم', 'يومان', 'أيام', 'يوماً'],
            default  => ['سنة', 'سنتان', 'سنوات', 'سنة'],
        };

        $label = match (true) {
            $this->age === 1 => $one,
            $this->age === 2 => $two,
            $this->age <= 10 => $few,
            default          => $many,
        };

        return $this->age . ' ' . $label;
    }

    /** @return HasMany<MedicalCase, $this> */
    public function cases(): HasMany
    {
        return $this->hasMany(MedicalCase::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasMany<Attachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function initials(): string
    {
        return Str::of($this->full_name)
            ->explode(' ')
            ->take(2)
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }

    public function genderLabel(): string
    {
        return match ($this->gender) {
            'male' => 'ذكر',
            'female' => 'أنثى',
            default => '—',
        };
    }
}
