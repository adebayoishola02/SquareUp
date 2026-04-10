<?php

namespace App\Services;

use App\Models\SquareupAccount;
use App\Models\SquareupCard;
use App\Models\SquareupCustomerProfile;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use Square\Cards\Requests\CreateCardRequest;
use Square\SquareClient;
use Square\Types\Address;
use Square\Types\Card;

class SquareupCardService
{
    public function getAll($user, array $filters = [])
    {
        $query = SquareupCard::where('company_uuid', $user->company_uuid);

        if (!empty($filters['search'])) {
            $query->where('last_4', 'like', "%{$filters['search']}%")
                ->orWhere('card_brand', 'like', "%{$filters['search']}%")
                ->orWhere('cardholder_name', 'like', "%{$filters['search']}%");
        }

        return $query->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data, $user)
    {
        return DB::transaction(function () use ($data, $user) {

            // 1. Get the merchant account (you need this for the access token)
            $account = SquareupAccount::where('uuid', $data['account_uuid'] ?? null)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->access_token)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            // 2. Get or create the Square customer profile first
            $customerProfile = SquareupCustomerProfile::where('uuid', $data['customer_profile_uuid'])
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$customerProfile) {
                throw new \Exception('Customer profile not found.');
            }

            if (empty($customerProfile->square_customer_id)) {
                throw new \Exception('Square customer ID is missing. Please create the customer on Square first.');
            }

            // 3. If setting this card as default, remove default from other cards of this customer
            if (!empty($data['is_default'])) {
                SquareupCard::where('company_uuid', $user->company_uuid)
                    ->where('account_uuid', $data['account_uuid'])
                    ->where('customer_profile_uuid', $data['customer_profile_uuid'])
                    ->update(['is_default' => false]);
            }

            // 4. Prepare Square Client
            $squareClient = new SquareClient(
                token: $account->access_token,
                options: [
                    'baseUrl' => ($account->environment ?? 'sandbox') === 'production'
                        ? \Square\Environments::Production->value
                        : \Square\Environments::Sandbox->value,
                ]
            );

            // Required for cnon:card-nonce-ok in sandbox
            $postalCode = $account->environment == "sandbox" ? '94103' : $data['postal_code'];
            $billingAddress = new Address([
                // 'addressLine1' => $data['address'] ?? ($customerProfile->address),
                'postalCode' => $postalCode,           // ← This is the key fix
                'country'    => 'US',           // recommended
                // You can add more if you want: 
                // 'locality'   => 'San Francisco',
            ]);

            // 5. Create the card on file using Cards API (recommended way)
            $card = new Card([
                'customerId'        => $customerProfile->square_customer_id,
                // 'cardholderName' => $data['cardholder_name'] ?? ($customerProfile->first_name . ' ' . $customerProfile->last_name),
                // 'billingAddress'    => $billingAddress,
            ]);

            $createCardRequest = new CreateCardRequest([
                'idempotencyKey' => Uuid::uuid4()->toString(),   // Critical for safety
                'sourceId'       => $data['card_token'], //cnon:card-nonce-ok         // This is the token/nonce from Square Web Payments SDK (or In-App)
                'card'           => $card,
            ]);

            // echo json_encode($createCardRequest->jsonSerialize(), JSON_PRETTY_PRINT);

            try {

                // This is the correct call for SDK 45+
                $apiResponse = $squareClient->cards->create($createCardRequest);

                $savedCard = $apiResponse->getCard();   // or ->getResult()->getCard() in some cases

                if (!$savedCard || !$savedCard->getId()) {
                    throw new \Exception('Failed to save card on Square');
                }

                // 6. Save card locally in your database
                $localCard = SquareupCard::create([
                    'uuid'                  => Uuid::uuid4()->toString(),
                    'company_uuid'          => $user->company_uuid,
                    'created_by_uuid'       => $user->uuid,
                    'account_uuid'          => $data['account_uuid'], //Square account uid
                    'customer_profile_uuid' => $data['customer_profile_uuid'],
                    'square_customer_id'    => $customerProfile->square_customer_id,
                    'card_id'               => $savedCard->getId(),        // This is the important one (ccof_...)
                    'last_4'                => $savedCard->getLast4(),
                    'card_brand'            => $savedCard->getCardBrand(),
                    'exp_month'             => $savedCard->getExpMonth(),
                    'exp_year'              => $savedCard->getExpYear(),
                    'cardholder_name'       => $data['cardholder_name'] ?? ($customerProfile->first_name . ' ' . $customerProfile->last_name),
                    'is_default'            => $data['is_default'] ?? false,
                    'status'                => 'active',
                ]);

                return $localCard;
            } catch (\Exception $e) {
                throw new \Exception('Failed to save card on Square: ' . $e->getMessage());
            } catch (\Exception $e) {
                throw $e;
            }
        });
    }

    public function findByUuid($user, string $uuid)
    {
        return SquareupCard::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function delete(SquareupCard $card, $user)
    {
        return DB::transaction(function () use ($card, $user) {

            // 1. Get the merchant account
            $account = SquareupAccount::where('uuid', $card->account_uuid)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->access_token)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            // 2. Disable the card on Square (this is the official way)
            if (!empty($card->square_card_id)) {
                $squareClient = new SquareClient(
                    token: $account->access_token,
                    options: [
                        'baseUrl' => ($account->environment ?? 'sandbox') === 'production'
                            ? \Square\Environments::Production->value
                            : \Square\Environments::Sandbox->value,
                    ]
                );

                try {
                    // Correct method for SDK v45+
                    $disableResponse = $squareClient->cards->disable($card->square_card_id);

                    // Optional: You can check the response
                    // $disabledCard = $disableResponse->getCard();

                } catch (\Exception $e) {
                    // Decide how strict you want to be.
                    // You can still delete locally even if Square fails, or throw.
                    throw new \Exception('Failed to disable card on Square: ' . $e->getMessage());
                } catch (\Exception $e) {
                    throw $e; // or continue
                }
            }

            // 3. Hard delete from your local database
            $card->delete();   // This performs a hard delete (removes the row)

            // Alternative (if you prefer soft delete):
            // $card->update(['status' => 'deleted']);

            return true; // or return $card->fresh() if needed
        });
    }

    public function setAsDefault(SquareupCard $card, $user)
    {
        return DB::transaction(function () use ($card, $user) {

            // 1. Unset ALL cards for this customer profile (including the one we're setting as default)
            SquareupCard::where('company_uuid', $user->company_uuid)
                ->where('account_uuid', $card['account_uuid'])
                ->where('customer_profile_uuid', $card['customer_profile_uuid'])
                ->update(['is_default' => false]);

            // 2. Set the specific card as default
            $updated = SquareupCard::where('company_uuid', $user->company_uuid)
                ->where('account_uuid', $card['account_uuid'])
                ->where('customer_profile_uuid', $card['customer_profile_uuid'])
                ->where('uuid', $card['uuid'])
                ->update(['is_default' => true]);

            if ($updated === 0) {
                throw new \Exception('Card not found or could not be set as default.');
            }

            // Optional: return the updated card
            return SquareupCard::where('uuid', $card['uuid'])
                ->where('company_uuid', $user->company_uuid)
                ->first();
        });
    }
}
