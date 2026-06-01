<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $arabicNames = [
            'محمد أحمد علي', 'سارة محمود حسن', 'علي حسن إبراهيم', 'فاطمة إبراهيم سعيد',
            'يوسف خالد محمود', 'مريم محمد علي', 'أحمد مصطفى محمود', 'خالد يوسف عبدالله',
            'نور الدين سعيد', 'هدى عبدالرحمن', 'ليلى السيد', 'كريم حسين',
            'ياسمين عمر', 'عمر فاروق', 'رنا محمد', 'طارق عبدالحميد',
        ];

        $blood = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        $gender = $this->faker->randomElement(['male', 'female']);

        return [
            'full_name' => $this->faker->randomElement($arabicNames),
            'phone' => '01'.$this->faker->randomElement(['0', '1', '2', '5']).$this->faker->numerify('########'),
            'age' => $this->faker->numberBetween(5, 80),
            'gender' => $gender,
            'address' => $this->faker->randomElement(['القاهرة', 'الجيزة', 'الإسكندرية', 'المنصورة', 'طنطا', 'أسيوط']),
            'national_id' => $this->faker->numerify('##############'),
            'blood_type' => $this->faker->randomElement($blood),
            'allergies' => $this->faker->boolean(30) ? 'حساسية من البنسلين' : null,
            'chronic_diseases' => $this->faker->boolean(20) ? 'ضغط الدم' : null,
            'notes' => null,
        ];
    }
}
