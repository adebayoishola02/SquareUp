<?php

namespace App\Services;

use App\Models\SquareupAccount;
use App\Models\SquareupCustomerProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Ramsey\Uuid\Uuid;
use Square\Customers\Requests\CreateCustomerRequest;
use Square\Customers\Requests\DeleteCustomersRequest;
use Square\Customers\Requests\GetCustomersRequest;
use Square\Customers\Requests\UpdateCustomerRequest;
use Square\Legacy\Exceptions\ApiException;
use Square\SquareClient;

class SquareupCustomerProfileService
{

    public function getAll($user, array $filters = [])
    {
        $query = SquareupCustomerProfile::where('company_uuid', $user->company_uuid);

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('first_name', 'like', "%{$filters['search']}%")
                    ->orWhere('last_name', 'like', "%{$filters['search']}%")
                    ->orWhere('email_address', 'like', "%{$filters['search']}%")
                    ->orWhere('phone_number', 'like', "%{$filters['search']}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data, $user, $account)
    {
        return DB::transaction(function () use ($data, $user, $account) {

            if (!$account || empty($account->access_token) || empty($account->location_id)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            // Create SquareClient dynamically using this merchant's token
            $squareClient = new SquareClient(
                token: $account->access_token,
                options: [
                    'baseUrl' => ($account->environment ?? 'sandbox') === 'production'
                        ? \Square\Environments::Production->value
                        : \Square\Environments::Sandbox->value,
                ]
            );

            $givenName  = $data['first_name'] ?? null;
            $familyName = $data['last_name']  ?? null;

            // 1. Prepare data for Square API  
            $customerRequest = new CreateCustomerRequest([
                'givenName'     => $givenName,
                'familyName'    => $familyName,
                'companyName'   => $data['company_name'] ?? null,
                'nickname'       => $data['nickname'] ?? null,
                'emailAddress'  => $data['email_address'] ?? null,
                'phoneNumber'   => $data['phone_number'] ?? null,
                'note'           => $data['note'] ?? null,
                'birthday'       => $data['birthday'] ?? null,
                'address'        => !empty($data['address']) ? $data['address'] : null,
                'referenceId'   => $data['reference_id'], // Recommended: link to your internal user
            ]);

            try {
                // 2. Call Square API to create customer
                $apiResponse = $squareClient->customers->create($customerRequest);

                //Get created customer
                $squareCustomer = $apiResponse->getCustomer();

                if (!$squareCustomer) {
                    throw new \Exception('Failed to create customer on Square');
                }

                $square_customer_id = $squareCustomer->getId();
                $square_reference_id = $squareCustomer->getReferenceId();

                $localCustomer = SquareupCustomerProfile::create([
                    'uuid'              => Uuid::uuid4()->toString(),
                    'company_uuid'      => $user->company_uuid,
                    'created_by_uuid'   => $user->uuid,
                    'account_uuid'      => $data['account_uuid'],
                    'first_name'        => $data['first_name'] ?? null,
                    'last_name'         => $data['last_name'] ?? null,
                    'company_name'      => $data['company_name'] ?? null,
                    'nickname'          => $data['nickname'] ?? null,
                    'email_address'     => $data['email_address'] ?? null,
                    'phone_number'      => $data['phone_number'] ?? null,
                    'note'              => $data['note'] ?? null,
                    'birthday'          => $data['birthday'] ?? null,
                    'address'           => $data['address'] ?? null,
                    'square_reference_id' => $square_reference_id,
                    'square_customer_id' => $square_customer_id,
                    'status'            => 'active',
                ]);

                return $localCustomer;
            } catch (ApiException $e) {
                Log::error('Square API Exception while creating customer', [
                    'message' => $e->getMessage(),
                    'response' => $e->getHttpResponse()
                ]);
                throw new \Exception('Square API error: ' . $e->getMessage());
            } catch (\Exception $e) {
                Log::error('Failed to create Square customer', ['error' => $e->getMessage()]);
                throw $e;
            }
        });
    }

    public function findByUuid($user, string $uuid)
    {
        return SquareupCustomerProfile::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function update(array $data, $customer, $account)
    {
        return DB::transaction(function () use ($data, $customer, $account) {

            if (!$account || empty($account->access_token) || empty($account->location_id)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            // 2. Create SquareClient for this merchant
            $squareClient = new SquareClient(
                token: $account->access_token,
                options: [
                    'baseUrl' => ($account->environment ?? 'sandbox') === 'production'
                        ? \Square\Environments::Production->value
                        : \Square\Environments::Sandbox->value,
                ]
            );

            // 3. Prepare data for Square Update (Note: Square uses camelCase in some versions, but snake_case works too)
            $givenName  = $data['first_name'] ?? $customer->first_name;
            $familyName = $data['last_name']  ?? $customer->last_name;

            $updateRequest = new UpdateCustomerRequest([
                'customerId'    => $customer->square_customer_id,
                'givenName'     => $givenName,
                'familyName'    => $familyName,
                'companyName'   => $data['company_name'] ?? $customer->company_name,
                'nickname'      => $data['nickname'] ?? $customer->nickname,
                'emailAddress'  => $data['email_address'] ?? $customer->email_address,
                'phoneNumber'   => $data['phone_number'] ?? $customer->phone_number,
                'note'          => $data['note'] ?? $customer->note,
                'birthday'      => $data['birthday'] ?? $customer->birthday,
                'address'       => !empty($data['address']) ? $data['address'] : $customer->address,
            ]);

            try {
                // 4. Update on Square
                $response = $squareClient->customers->update($updateRequest);

                $updatedSquareCustomer = $response->getCustomer();

                if (!$updatedSquareCustomer) {
                    throw new \Exception('Failed to update customer on Square.');
                }

                // Update version from Square response
                // $newVersion = $updatedSquareCustomer->getVersion();

                // 5. Update locally
                $customer->update([
                    'first_name'      => $givenName,
                    'last_name'       => $familyName,
                    'company_name'    => $data['company_name'] ?? $customer->company_name,
                    'nickname'        => $data['nickname'] ?? $customer->nickname,
                    'email_address'   => $data['email_address'] ?? $customer->email_address,
                    'phone_number'    => $data['phone_number'] ?? $customer->phone_number,
                    'note'            => $data['note'] ?? $customer->note,
                    'birthday'        => $data['birthday'] ?? $customer->birthday,
                    'address'         => $data['address'] ?? $customer->address,
                    'status'          => $data['status'] ?? $customer->status,
                ]);

                return $customer->fresh();
            } catch (\Exception $e) {
                throw new \Exception('Failed to update customer on Square: ' . $e->getMessage());
            } catch (\Exception $e) {
                Log::error('Failed to update Square customer locally', ['error' => $e->getMessage()]);
                throw $e;
            }
        });
    }

    public function delete(SquareupCustomerProfile $customer, $account)
    {
        return DB::transaction(function () use ($customer, $account) {

            if (!$account || empty($account->access_token) || empty($account->location_id)) {
                throw new \Exception('Merchant account not found or access token is missing..');
            }

            // 1. Create SquareClient for this merchant
            $squareClient = new SquareClient(
                token: $account->access_token,
                options: [
                    'baseUrl' => ($account->environment ?? 'sandbox') === 'production'
                        ? \Square\Environments::Production->value
                        : \Square\Environments::Sandbox->value,
                ]
            );

            try {

                $deleteRequest = new DeleteCustomersRequest(['customerId' => $customer->square_customer_id]);

                // 2. Delete from Square (hard delete)
                $response = $squareClient->customers->delete($deleteRequest);

                // Optional: You can check the response if needed
                // $deletedCustomer = $response->getCustomer(); // usually null on successful delete

                // 3. Delete or soft-delete locally
                // Option A: Hard delete (recommended if you want to fully sync with Square)
                $customer->delete();

                // Option B: Soft delete (if you prefer to keep the record with status)
                // $customer->update(['status' => 'deleted']);

                return true; // or return $customer->fresh() if you use soft delete
            } catch (\Exception $e) {
                throw new \Exception('Failed to delete customer on Square: ' . $e->getMessage());
            } catch (\Exception $e) {
                throw $e;
            }
        });
    }

    public function retrieveCustomerFromSquare($account, string $squareCustomerId)
    {
        if (!$account || empty($account->access_token)) {
            throw new \Exception('Merchant account or access token missing.');
        }

        $squareClient = new SquareClient(
            token: $account->access_token,
            options: [
                'baseUrl' => ($account->environment ?? 'sandbox') === 'production'
                    ? \Square\Environments::Production->value
                    : \Square\Environments::Sandbox->value,
            ]
        );

        try {

            // Correct way for v45: Use GetCustomerRequest
            $request = new GetCustomersRequest([
                'customer_id' => $squareCustomerId
            ]);

            $response = $squareClient->customers->get($request);
            $customer = $response->getCustomer();

            return $customer;   // This will show full details if it exists

        } catch (\Exception $e) {
            throw new \Exception('Customer not found on Square or API error: ' . $e->getMessage());
        }
    }
}
