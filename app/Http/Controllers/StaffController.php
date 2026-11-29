<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staff)
    {
    }

    // GET /admin/staff
    public function index(): JsonResponse
    {
        return response()->json(User::where('is_staff', true)->with('shifts')->paginate());
    }

    // POST /admin/staff
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8',
        ]);

        return response()->json($this->staff->create($data), 201);
    }

    // GET /staff/schedule
    public function schedule(Request $request): JsonResponse
    {
        return response()->json($this->staff->schedule($request->user()));
    }
}
