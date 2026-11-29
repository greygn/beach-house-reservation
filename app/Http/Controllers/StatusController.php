<?php

namespace App\Http\Controllers;

use App\Models\Status;
use App\Services\StatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function __construct(private readonly StatusService $statuses)
    {
    }

    // GET /admin/statuses
    public function index(): JsonResponse
    {
        return response()->json(Status::all());
    }

    // GET /admin/statuses/{status}
    public function show(Status $status): JsonResponse
    {
        return response()->json($status);
    }

    // POST /admin/statuses
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:statuses,name',
            'description' => 'nullable|string',
        ]);

        return response()->json(Status::create($data), 201);
    }

    // PUT/PATCH /admin/statuses/{status}
    public function update(Request $request, Status $status): JsonResponse
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:255|unique:statuses,name,' . $status->id,
            'description' => 'nullable|string',
        ]);

        return response()->json($this->statuses->update($status, $data));
    }

    // DELETE /admin/statuses/{status}
    public function destroy(Status $status): JsonResponse
    {
        $this->statuses->delete($status);

        return response()->json(null, 204);
    }
}
