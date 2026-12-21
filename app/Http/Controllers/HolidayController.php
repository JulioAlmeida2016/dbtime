<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(): View { return view('holidays.index', ['holidays' => Holiday::orderBy('date')->get()]); }

    public function store(Request $request): RedirectResponse
    {
        $holiday = Holiday::create($request->validate([
            'date' => ['required', 'date'], 'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', 'in:national,state,municipal'],
            'municipality' => ['nullable', 'string', 'max:100'], 'state' => ['nullable', 'string', 'size:2'],
        ]));
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'holiday.created', 'subject_type' => Holiday::class, 'subject_id' => $holiday->id]);
        return back()->with('status', 'Feriado cadastrado.');
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'], 'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', 'in:national,state,municipal'],
            'municipality' => ['nullable', 'string', 'max:100'], 'state' => ['nullable', 'string', 'size:2'],
        ]);
        $before = $holiday->only(['date', 'name', 'scope', 'municipality', 'state']);
        $holiday->update($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'holiday.updated', 'subject_type' => Holiday::class, 'subject_id' => $holiday->id, 'details' => ['before' => $before, 'after' => $holiday->only(['date', 'name', 'scope', 'municipality', 'state'])]]);
        return back()->with('status', 'Feriado atualizado.');
    }

    public function destroy(Request $request, Holiday $holiday): RedirectResponse
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'holiday.deleted', 'subject_type' => Holiday::class, 'subject_id' => $holiday->id]);
        $holiday->delete();
        return back()->with('status', 'Feriado removido.');
    }
}
