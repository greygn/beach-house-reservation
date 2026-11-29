<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    public function __construct(private readonly ShiftService $shifts)
    {
    }

    // POST /admin/shifts
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('is_staff', true)],
            'time_start' => 'required|date',
            'time_end' => 'required|date|after:time_start',
        ]);

        return response()->json($this->shifts->create($data), 201);
    }

    // DELETE /admin/shifts/{shift}
    public function destroy(Shift $shift): JsonResponse
    {
        $this->shifts->delete($shift);

        return response()->json(null, 204);
    }
}
