<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetEmployeesRequest;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class EmployeeController extends Controller
{
    public function index(GetEmployeesRequest $request)
    {
        $employees = User::where('role', 'pekerja')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
            ->paginate($request->limit ?? 10);

        return ApiResponse::success(
            new PaginatedResource($employees, UserResource::class),
            'Employees list'
        );
    }

    public function store(StoreEmployeeRequest $request)
    {
        $employee = User::create([...$request->validated(), 'role' => 'pekerja']);

        return ApiResponse::success(new UserResource($employee), 'Employee created successfully', Response::HTTP_CREATED);
    }

    public function show(string $id)
    {
        $employee = User::where('role', 'pekerja')->find($id);

        if (!$employee) {
            return ApiResponse::error(message: 'Employee not found', status: Response::HTTP_NOT_FOUND);
        }

        return ApiResponse::success(new UserResource($employee), 'Employee details');
    }

    public function update(UpdateEmployeeRequest $request, string $id)
    {
        $employee = User::where('role', 'pekerja')->find($id);

        if (!$employee) {
            return ApiResponse::error(message: 'Employee not found', status: Response::HTTP_NOT_FOUND);
        }

        $data = $request->validated();
        $employee->update($data);

        // Password diganti: paksa login ulang
        if (isset($data['password'])) {
            $employee->tokens()->delete();
        }

        return ApiResponse::success(new UserResource($employee), 'Employee updated successfully');
    }

    public function destroy(string $id)
    {
        $employee = User::where('role', 'pekerja')->find($id);

        if (!$employee) {
            return ApiResponse::error(message: 'Employee not found', status: Response::HTTP_NOT_FOUND);
        }

        $employee->tokens()->delete();
        $employee->delete();

        return ApiResponse::success(null, 'Employee deleted successfully');
    }
}
