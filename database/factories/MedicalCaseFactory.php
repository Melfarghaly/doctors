<?php

namespace Database\Factories;

use App\Models\MedicalCase;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalCase>
 */
class MedicalCaseFactory extends Factory
{
    protected $model = MedicalCase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $diagnoses = [
            'التهاب في الحلق',
            'حساسية موسمية',
            'ألم في أسفل الظهر',
            'صداع مزمن',
            'حساسية صدرية',
            'متابعة نتائج التحاليل',
            'ارتفاع في درجة الحرارة',
            'كحة مستمرة',
        ];

        $symptoms = [
            'ألم وحرقان عند البلع، ارتفاع في درجة الحرارة',
            'عطس متكرر، حكة في العين، انسداد بالأنف',
            'ألم أسفل الظهر منذ 3 أيام يزداد عند الحركة',
            'صداع نصفي مستمر مع غثيان',
            'كحة وضيق في التنفس عند المجهود',
        ];

        $plans = [
            'مضاد حيوي 500 مج كل 8 ساعات لمدة 5 أيام، خافض حرارة عند الحاجة',
            'مضاد هيستامين يومياً + بخاخ أنف، تجنب المهيجات',
            'مسكن + مرخي عضلات، راحة + جلسات علاج طبيعي',
            'بخاخ موسع للشعب، متابعة بعد أسبوع',
        ];

        return [
            'patient_id' => Patient::factory(),
            'visit_date' => $this->faker->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'title' => $this->faker->randomElement($diagnoses),
            'diagnosis' => $this->faker->randomElement($diagnoses),
            'symptoms' => $this->faker->randomElement($symptoms),
            'treatment_plan' => $this->faker->randomElement($plans),
            'prescription' => null,
            'doctor_notes' => $this->faker->boolean(40) ? 'متابعة بعد أسبوع.' : null,
            'status' => $this->faker->randomElement(['active', 'active', 'active', 'closed']),
            'cost' => $this->faker->randomElement([null, 200, 300, 500, 700]),
        ];
    }

    public function active(): self
    {
        return $this->state(fn () => ['status' => 'active']);
    }

    public function closed(): self
    {
        return $this->state(fn () => ['status' => 'closed']);
    }
}
