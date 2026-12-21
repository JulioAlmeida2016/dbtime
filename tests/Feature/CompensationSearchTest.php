<?php

namespace Tests\Feature;

use App\Models\CompensationRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompensationSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_compensations_can_be_filtered_by_employee_and_planned_date_range(): void
    {
        $admin = $this->createAdmin('compensation-search@example.test');
        $employee = Employee::create(['name' => 'Ana Compensação', 'registration' => 'COMP-1', 'active' => true]);
        $otherEmployee = Employee::create(['name' => 'Bia Compensação', 'registration' => 'COMP-2', 'active' => true]);
        CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-01-10',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
            'status' => 'pending',
        ]);
        CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-02-10',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
            'status' => 'pending',
        ]);
        CompensationRequest::create([
            'employee_id' => $otherEmployee->id,
            'requested_for' => '2026-01-15',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('compensations.index', [
                'employee_id' => $employee->id,
                'date_from' => '2026-01-01',
                'date_to' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee('Ana Compensação')
            ->assertSee('10/01/2026')
            ->assertDontSee('10/02/2026')
            ->assertDontSee('15/01/2026');
    }

    public function test_compensation_search_rejects_an_end_date_before_start_date(): void
    {
        $admin = $this->createAdmin('compensation-range@example.test');

        $this->actingAs($admin)
            ->from(route('compensations.index'))
            ->get(route('compensations.index', [
                'date_from' => '2026-02-01',
                'date_to' => '2026-01-31',
            ]))
            ->assertRedirect(route('compensations.index'))
            ->assertSessionHasErrors('date_to');
    }

    public function test_compensations_are_paginated_and_filters_are_kept_in_pagination_links(): void
    {
        $admin = $this->createAdmin('compensation-pagination@example.test');
        $employee = Employee::create(['name' => 'Colaborador Compensação', 'registration' => 'COMP-PAGE-1', 'active' => true]);

        for ($day = 1; $day <= 21; $day++) {
            CompensationRequest::create([
                'employee_id' => $employee->id,
                'requested_for' => sprintf('2026-01-%02d', $day),
                'requested_minutes' => 60,
                'kind' => 'partial_day',
                'status' => 'pending',
            ]);
        }

        $filters = ['employee_id' => $employee->id, 'date_from' => '2026-01-01', 'date_to' => '2026-01-31'];
        $this->actingAs($admin)
            ->get(route('compensations.index', $filters))
            ->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->count() === 20 && $requests->total() === 21)
            ->assertSee('employee_id='.$employee->id, false)
            ->assertSee('date_from=2026-01-01', false);

        $this->get(route('compensations.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->count() === 1 && $requests->total() === 21)
            ->assertSee('01/01/2026');
    }

    private function createAdmin(string $email): User
    {
        return User::create([
            'name' => 'Administrador',
            'email' => $email,
            'password' => 'secure-password-123',
            'role' => 'admin',
            'active' => true,
        ]);
    }
}
