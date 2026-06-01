<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Attachment;
use App\Models\MedicalCase;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_user_has_role(): void
    {
        $user = User::factory()->create(['role' => 'doctor']);

        $this->assertTrue($user->isDoctor());
        $this->assertFalse($user->isAssistant());
        $this->assertSame('طبيب', $user->roleLabel());
    }

    public function test_patients_index_loads_for_authenticated_user(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor']);

        $this->actingAs($doctor);

        $response = $this->get(route('patients.index'));

        $response->assertStatus(200);
    }

    public function test_dashboard_loads_for_authenticated_user(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor']);

        $this->actingAs($doctor);

        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
    }

    public function test_patient_with_cases_appointments_attachments_relations_work(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor']);

        $patient = Patient::factory()->create(['created_by' => $doctor->id]);

        $case = MedicalCase::factory()->create([
            'patient_id' => $patient->id,
            'created_by' => $doctor->id,
        ]);

        Appointment::factory()->create([
            'patient_id' => $patient->id,
            'medical_case_id' => $case->id,
            'created_by' => $doctor->id,
        ]);

        Attachment::factory()->create([
            'medical_case_id' => $case->id,
            'patient_id' => $patient->id,
            'uploaded_by' => $doctor->id,
        ]);

        $this->assertCount(1, $patient->cases);
        $this->assertCount(1, $patient->appointments);
        $this->assertCount(1, $case->attachments);
        $this->assertSame($patient->id, $case->patient->id);
    }

    public function test_assistant_cannot_delete_via_policy(): void
    {
        $assistant = User::factory()->create(['role' => 'assistant']);
        $doctor = User::factory()->create(['role' => 'doctor']);

        $patient = Patient::factory()->create();

        $this->assertFalse($assistant->can('delete', $patient));
        $this->assertTrue($doctor->can('delete', $patient));
    }
}
