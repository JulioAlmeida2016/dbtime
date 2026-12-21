<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeSessionSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_filter_sessions_by_employee_and_start_date_range(): void
    {
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'search-admin@example.test',
            'password' => 'secure-password-123',
            'role' => 'admin',
            'active' => true,
        ]);
        $employee = Employee::create(['name' => 'Ana Busca', 'registration' => 'SEARCH-1', 'active' => true]);
        $otherEmployee = Employee::create(['name' => 'Bia Busca', 'registration' => 'SEARCH-2', 'active' => true]);
        WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-01-10 08:00',
            'ended_at' => '2026-01-10 09:00',
            'notes' => 'Atividade no período',
        ]);
        WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-02-10 08:00',
            'ended_at' => '2026-02-10 09:00',
            'notes' => 'Atividade fora do período',
        ]);
        WorkSession::create([
            'employee_id' => $otherEmployee->id,
            'started_at' => '2026-01-15 08:00',
            'ended_at' => '2026-01-15 09:00',
            'notes' => 'Atividade de outra pessoa',
        ]);

        $this->actingAs($admin)
            ->get(route('sessions.index', [
                'employee_id' => $employee->id,
                'date_from' => '2026-01-01',
                'date_to' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee('Atividade no período')
            ->assertDontSee('Atividade fora do período')
            ->assertDontSee('Atividade de outra pessoa');
    }

    public function test_session_search_rejects_a_date_range_with_end_before_start(): void
    {
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'invalid-range-admin@example.test',
            'password' => 'secure-password-123',
            'role' => 'admin',
            'active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('sessions.index'))
            ->get(route('sessions.index', [
                'date_from' => '2026-02-01',
                'date_to' => '2026-01-31',
            ]))
            ->assertRedirect(route('sessions.index'))
            ->assertSessionHasErrors('date_to');
    }

    public function test_sessions_are_paginated_and_search_filters_are_kept_in_pagination_links(): void
    {
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'pagination-admin@example.test',
            'password' => 'secure-password-123',
            'role' => 'admin',
            'active' => true,
        ]);
        $employee = Employee::create(['name' => 'Colaborador Paginação', 'registration' => 'PAGE-1', 'active' => true]);

        for ($day = 1; $day <= 21; $day++) {
            $date = sprintf('2026-01-%02d', $day);
            WorkSession::create([
                'employee_id' => $employee->id,
                'started_at' => $date.' 08:00',
                'ended_at' => $date.' 09:00',
            ]);
        }

        $filters = ['employee_id' => $employee->id, 'date_from' => '2026-01-01', 'date_to' => '2026-01-31'];
        $this->actingAs($admin)
            ->get(route('sessions.index', $filters))
            ->assertOk()
            ->assertViewHas('sessions', fn ($sessions) => $sessions->count() === 20 && $sessions->total() === 21)
            ->assertSee('employee_id='.$employee->id, false)
            ->assertSee('date_from=2026-01-01', false);

        $this->get(route('sessions.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertViewHas('sessions', fn ($sessions) => $sessions->count() === 1 && $sessions->total() === 21)
            ->assertSee('01/01/2026 08:00');
    }
}
