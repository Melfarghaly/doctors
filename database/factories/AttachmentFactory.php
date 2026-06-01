<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\MedicalCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    protected $model = Attachment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'medical_case_id' => MedicalCase::factory(),
            'patient_id' => null,
            'category' => $this->faker->randomElement(['image', 'xray', 'lab', 'pdf']),
            'original_name' => 'sample.jpg',
            'path' => 'attachments/sample.jpg',
            'mime_type' => 'image/jpeg',
            'size' => $this->faker->numberBetween(50_000, 2_000_000),
            'description' => null,
        ];
    }
}
