<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadCustomerImageRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CustomerImageController extends Controller
{
    public function store(UploadCustomerImageRequest $request, string $id)
    {
        $customer = Customer::find($id);

        if (!$customer) {
            return ApiResponse::error(
                message: 'Customer not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        if ($customer->image) {
            Storage::disk('public')->delete($customer->image);
        }

        $path = $request->file('image')->store('customers', 'public');
        $customer->update(['image' => $path]);

        return ApiResponse::success(
            new CustomerResource($customer),
            'Customer image uploaded'
        );
    }
}
