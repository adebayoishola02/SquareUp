<?php

namespace App\Services;

use App\Models\SquareupAccount;
use App\Models\SquareupCard;
use App\Models\SquareupPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;
use Ramsey\Uuid\Uuid;
use Square\Payments\Requests\CreatePaymentRequest as RequestsCreatePaymentRequest;
use Square\SquareClient;
use Square\Types\Money;

class SquareupPaymentService
{


    public function getAll($user, array $filters = [])
    {
        $query = SquareupPayment::where('company_uuid', $user->company_uuid);

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('customer_profile_uuid', 'like', "%{$filters['search']}%")
                    ->orWhere('card_uuid', 'like', "%{$filters['search']}%")
                    ->orWhere('square_payment_id', 'like', "%{$filters['search']}%")
                    ->orWhere('square_account_uuid', 'like', "%{$filters['search']}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Process payment - supports both:
     * 1. Card on File (using saved card_uuid)
     * 2. Straight charge (using nonce from frontend)
     */
    public function processPayment(array $data, $user)
    {
        return DB::transaction(function () use ($data, $user) {

            // 1. Get the merchant account (you need this for the access token)
            $account = SquareupAccount::where('uuid', $data['account_uuid'] ?? null)
                ->where('company_uuid', $user->company_uuid)
                ->first();

            if (!$account || empty($account->access_token)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            // 2. Prepare Square Client
            $squareClient = new SquareClient(
                token: $account->access_token,
                options: [
                    'baseUrl' => ($account->environment ?? 'sandbox') === 'production'
                        ? \Square\Environments::Production->value
                        : \Square\Environments::Sandbox->value,
                ]
            );


            $idempotencyKey = $data['idempotency_key'] ?? (string) Str::uuid();

            $payment = new SquareupPayment();
            $payment->uuid                  = Uuid::uuid4()->toString();
            $payment->company_uuid          = $user->company_uuid;
            $payment->created_by_uuid       = $user->uuid;
            $payment->square_account_uuid   = $data['account_uuid'];
            $payment->customer_profile_uuid = $data['customer_profile_uuid'];
            $payment->amount                = $data['amount'];
            $payment->currency              = strtoupper($data['currency']);
            $payment->note                  = $data['note'] ?? null;
            $payment->idempotency_key       = $idempotencyKey;

            $sourceId = null;
            $square_customer_id = null;

            if (!empty($data['card_uuid'])) {
                // === CARD ON FILE FLOW ===
                $card = SquareupCard::where('company_uuid', $user->company_uuid)
                    ->where('account_uuid', $data['account_uuid'])
                    ->where('customer_profile_uuid', $data['customer_profile_uuid'])
                    ->where('uuid', $data['card_uuid'])
                    ->firstOrFail();


                $sourceId = $card->card_id;
                $square_customer_id = $card->square_customer_id;
                $payment->card_uuid = $card->uuid;
                $payment->source_id = $sourceId;
            } elseif (!empty($data['nonce'])) {
                // === STRAIGHT / ONE-TIME CHARGE FLOW (Nonce from frontend) ===
                $sourceId = $data['nonce'];
                $payment->source_id = $sourceId;
                // Optionally: you can also save this card on file here if you want (future enhancement)
            } else {
                throw new Exception('Either card_uuid or nonce must be provided.');
            }

            // === REAL SQUARE PAYMENT CALL (SDK 45 style) ===
            $createPaymentRequest = new RequestsCreatePaymentRequest([
                'idempotencyKey' => $idempotencyKey,
                'sourceId'       => $sourceId,
                'amountMoney'    => new Money([
                    'amount'   => (int) round($data['amount'] * 100),   // convert to minor units
                    'currency' => $payment->currency,
                ]),
                'note'           => $payment->note,
                'customerId'   => $square_customer_id ?? null,   // Use real Square customer_id if you have it 
            ]);

            // Make the API call
            try {
                $apiResponse = $squareClient->payments->create(
                    request: $createPaymentRequest
                );
            } catch (\Square\Exceptions\SquareException $e) {
                throw new \Exception('Square API exception: ' . $e->getMessage());
            }

            // Check for errors (new SDK pattern)
            if (!empty($apiResponse->getErrors())) {
                throw new \Exception('Square payment failed: ' . json_encode($apiResponse->getErrors()));
            }

            // Get the payment object
            $squarePayment = $apiResponse->getPayment();   // This is the correct method in v45+

            // Populate model with real data from Square
            $payment->square_payment_id = $squarePayment->getId();
            $payment->status            = $squarePayment->getStatus();
            $payment->receipt_url       = $squarePayment->getReceiptUrl();

            $payment->save();

            return $payment;
        });
    }

    public function findByUuid($user, string $uuid)
    {
        return SquareupPayment::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }
}
