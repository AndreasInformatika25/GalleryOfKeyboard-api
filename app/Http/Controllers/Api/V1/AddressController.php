<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest()->get();

        return ApiResponse::success(AddressResource::collection($addresses), 'Addresses list');
    }

    public function store(AddressRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();
        $data['is_default'] = !$user->addresses()->exists() || $request->boolean('is_default');

        if ($data['is_default']) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create($data);

        return ApiResponse::success(new AddressResource($address), 'Address created', Response::HTTP_CREATED);
    }

    public function show(Request $request, string $id)
    {
        $address = $request->user()->addresses()->find($id);

        if (!$address) {
            return ApiResponse::error(message: 'Address not found', status: Response::HTTP_NOT_FOUND);
        }

        return ApiResponse::success(new AddressResource($address), 'Address details');
    }

    public function update(AddressRequest $request, string $id)
    {
        $address = $request->user()->addresses()->find($id);

        if (!$address) {
            return ApiResponse::error(message: 'Address not found', status: Response::HTTP_NOT_FOUND);
        }

        $data = $request->validated();

        if ($request->boolean('is_default')) {
            $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
        } else {
            unset($data['is_default']); // harus selalu ada satu alamat utama
        }

        $address->update($data);

        return ApiResponse::success(new AddressResource($address), 'Address updated');
    }

    public function destroy(Request $request, string $id)
    {
        $address = $request->user()->addresses()->find($id);

        if (!$address) {
            return ApiResponse::error(message: 'Address not found', status: Response::HTTP_NOT_FOUND);
        }

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->latest()->first()?->update(['is_default' => true]);
        }

        return ApiResponse::success(null, 'Address deleted');
    }
}
