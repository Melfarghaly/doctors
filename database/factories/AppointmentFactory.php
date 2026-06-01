<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'medical_case_id' => null,
            'scheduled_at' => $this->faker->dateTimeBetween('-1 week', '+2 weeks'),
            'status' => $this->faker->randomElement(['scheduled', 'scheduled', 'done', 'cancelled']),
            'reason' => $this->faker->randomElement([
                'متابعة عامة',
                'متابعة نتائج التحاليل',
                'كشف جديد',
                'تجديد روشتة',
                'إعادة كشف',
            ]),
            'notes' => null,
        ];
    }

    public function today(): self
    {
        return $this->state(fn () => [
            'scheduled_at' => now()->setHour(rand(9, 17))->setMinute(rand(0, 3) * 15),
            'status' => 'scheduled',
        ]);
    }
}
