<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetCustomersRequest;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\PaginatedResource;
use App\Models\Customer;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(GetCustomersRequest $request)
    {
        $customers = Customer::with('user')
            ->search($request->search)
            ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
            ->paginate($request->limit ?? 10);

        return ApiResponse::success(
            new PaginatedResource($customers, CustomerResource::class),
            'Customers list'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        return ApiResponse::success(
            new CustomerResource($customer),
            'Customer created successfully',
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $customer = Customer::with('user')->find($id);

        if (!$customer) {
            return ApiResponse::error(
                message: 'Customer not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        return ApiResponse::success(
            new CustomerResource($customer),
            'Customer details'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCustomerRequest $request, string $id)
    {
        $customer = Customer::find($id);

        if (!$customer) {
            return ApiResponse::error(
                message: 'Customer not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        $customer->update($request->validated());

        return ApiResponse::success(
            new CustomerResource($customer),
            'Customer updated successfully'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $customer = Customer::find($id);

        if (!$customer) {
            return ApiResponse::error(
                message: 'Customer not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        if ($customer->user_id) {
            return ApiResponse::error(
                message: 'Customer with a login account cannot be deleted',
                status: Response::HTTP_CONFLICT
            );
        }

        if ($customer->transactions()->exists()) {
            return ApiResponse::error(
                message: 'Customer cannot be deleted because they have transactions',
                status: Response::HTTP_CONFLICT
            );
        }

        $image = $customer->image;
        $customer->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return ApiResponse::success(null, 'Customer deleted successfully');
    }

    public function options(GetCustomersRequest $request)
    {
        $customers = Customer::select('id', 'image', 'name', 'phone')
            ->search($request->search)
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            CustomerResource::collection($customers),
            'Customers list'
        );
    }
}
