<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\MedicalCase;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Default doctor account
        $doctor = User::query()->updateOrCreate(
            ['email' => 'doctor@clinic.test'],
            [
                'name' => 'أحمد محمد',
                'password' => Hash::make('password'),
                'role' => User::ROLE_DOCTOR,
                'specialty' => 'طبيب عام',
                'phone' => '01000000001',
                'email_verified_at' => now(),
            ]
        );

        // Assistant account
        User::query()->updateOrCreate(
            ['email' => 'assistant@clinic.test'],
            [
                'name' => 'منى السكرتيرة',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ASSISTANT,
                'specialty' => 'سكرتيرة',
                'phone' => '01000000002',
                'email_verified_at' => now(),
            ]
        );

        // Skip demo data if patients already exist
        if (Patient::query()->exists()) {
            return;
        }

        // Demo data
        Patient::factory()
            ->count(15)
            ->state(['created_by' => $doctor->id])
            ->create()
            ->each(function (Patient $patient) use ($doctor) {
                MedicalCase::factory()
                    ->count(rand(1, 4))
                    ->state(fn () => [
                        'patient_id' => $patient->id,
                        'created_by' => $doctor->id,
                    ])
                    ->create();

                Appointment::factory()
                    ->count(rand(1, 3))
                    ->state(fn () => [
                        'patient_id' => $patient->id,
                        'created_by' => $doctor->id,
                    ])
                    ->create();
            });

        // Today's appointments — pick random patients
        Patient::query()->inRandomOrder()->limit(5)->get()->each(function (Patient $patient) use ($doctor) {
            Appointment::factory()
                ->today()
                ->state([
                    'patient_id' => $patient->id,
                    'created_by' => $doctor->id,
                ])
                ->create();
        });
    }
}
