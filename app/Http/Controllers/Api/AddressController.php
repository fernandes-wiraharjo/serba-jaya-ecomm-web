<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\DeleteAddressRequest;
use App\Http\Requests\Api\SetDefaultAddressRequest;
use App\Http\Requests\Api\StoreAddressRequest;
use App\Http\Requests\Api\UpdateAddressRequest;
use App\Models\Address;
use App\Models\User;
use App\Support\AddressBook;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Addresses')]
class AddressController extends ApiController
{
    public function __construct(private AddressBook $addresses) {}

    /**
     * List the signed-in buyer's saved addresses.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * The default address is first. Checkout uses that default automatically.
     */
    public function index(Request $request): JsonResponse
    {
        $buyer = $this->buyer($request);

        return $this->success(
            data: [
                'addresses' => $this->addresses->listFor($buyer)
                    ->map(fn (Address $address): array => $this->addresses->payload($address))
                    ->values()
                    ->all(),
            ],
            message: 'Addresses retrieved.',
        );
    }

    /**
     * Save a new address for the signed-in buyer.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * The first address is always the default. Later addresses become the default when `is_default` is true. The village must be an active delivery area.
     */
    public function store(StoreAddressRequest $request): JsonResponse
    {
        $address = $this->addresses->create($this->buyer($request), $request->addressData());

        return $this->success(
            data: $this->addresses->payload($address),
            message: 'Address saved.',
        );
    }

    /**
     * Update one of the signed-in buyer's addresses.
     *
     * Send the address `id` in the payload. Setting `is_default` to true makes this the checkout address. The current default stays default when `is_default` is false. The only saved address stays the default.
     */
    public function update(UpdateAddressRequest $request): JsonResponse
    {
        $address = $this->ownedAddress($request, (string) $request->validated('id'));
        $address = $this->addresses->update($address, $request->addressData());

        return $this->success(
            data: $this->addresses->payload($address),
            message: 'Address updated.',
        );
    }

    /**
     * Make one saved address the default checkout address.
     *
     * Send the address `id` in the payload.
     */
    public function makeDefault(SetDefaultAddressRequest $request): JsonResponse
    {
        $address = $this->ownedAddress($request, (string) $request->validated('id'));
        $address = $this->addresses->makeDefault($address);

        return $this->success(
            data: $this->addresses->payload($address),
            message: 'Default address updated.',
        );
    }

    /**
     * Delete one of the signed-in buyer's addresses.
     *
     * Send the address `id` in the payload. If the deleted address was the default, the oldest remaining address becomes the default.
     */
    public function destroy(DeleteAddressRequest $request): JsonResponse
    {
        $address = $this->ownedAddress($request, (string) $request->validated('id'));
        $this->addresses->delete($address);

        return $this->success(
            data: [
                'addresses' => $this->addresses->listFor($this->buyer($request))
                    ->map(fn (Address $item): array => $this->addresses->payload($item))
                    ->values()
                    ->all(),
            ],
            message: 'Address deleted.',
        );
    }

    private function buyer(Request $request): User
    {
        $buyer = $request->user();

        if (! $buyer instanceof User) {
            abort(401);
        }

        return $buyer;
    }

    private function ownedAddress(Request $request, string $id): Address
    {
        $address = Address::query()
            ->where('user_id', $this->buyer($request)->id)
            ->whereKey($id)
            ->first();

        if (! $address instanceof Address) {
            abort(404);
        }

        return $address;
    }
}
