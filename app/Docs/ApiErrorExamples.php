<?php

namespace App\Docs;

use Dedoc\Scramble\Support\Generator\Example;
use Dedoc\Scramble\Support\Generator\MediaType;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\NullType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;

class ApiErrorExamples
{
    /**
     * Replace Scramble's generic Laravel error schemas with this API envelope and real examples.
     */
    public static function apply(OpenApi $openApi): void
    {
        foreach ($openApi->paths as $path) {
            foreach ($path->operations as $operation) {
                $operationId = (string) $operation->operationId;
                $kept = [];

                foreach ($operation->responses ?? [] as $response) {
                    $resolved = $response instanceof Reference ? $response->resolve() : $response;

                    if (! $resolved instanceof Response || (int) $resolved->code < 400) {
                        $kept[] = $response;
                    }
                }

                $operation->responses = $kept;

                foreach (self::errorsFor($operationId) as $status => $error) {
                    $operation->addResponse(self::response($status, $error['description'], $error['examples']));
                }

                self::attachCartSuccessExamples($operation, $operationId);
                self::attachShippingRequestExample($operation, $operationId);
                self::attachCheckoutRequestExample($operation, $operationId);
                self::attachTransactionShowRequestExample($operation, $operationId);
                self::attachPaymentProofRequestExample($operation, $operationId);
            }
        }

        foreach (array_keys($openApi->components->responses) as $responseName) {
            $openApi->components->removeResponse($responseName);
        }
    }

    /**
     * @return array<int, array{description: string, examples: array<string, array{summary: string, value: array<string, mixed>}>}>
     */
    private static function errorsFor(string $operationId): array
    {
        $errors = [
            401 => [
                'description' => 'Unauthorized',
                'examples' => self::signatureExamples(),
            ],
        ];

        if (str_starts_with($operationId, 'user.')) {
            $errors[401]['examples']['unauthenticated'] = self::example(
                'Missing or invalid Sanctum token',
                'Unauthenticated.',
            );
        }

        return match ($operationId) {
            'products.list' => $errors + [
                422 => self::validation('Validation error', [
                    'invalid_sort' => self::fieldExample(
                        'Invalid sort',
                        'sort',
                        'The selected sort is invalid.',
                    ),
                ]),
            ],
            'auth.google.url' => $errors + [
                500 => [
                    'description' => 'Server error',
                    'examples' => [
                        'not_configured' => self::example(
                            'Google OAuth is not configured',
                            'Google sign-in is not configured.',
                        ),
                    ],
                ],
            ],
            'auth.google' => [
                401 => [
                    'description' => 'Unauthorized',
                    'examples' => self::signatureExamples() + [
                        'invalid_identity_token' => self::fieldExample(
                            'Google identity token failed verification',
                            'identity_token',
                            'The identity token is invalid.',
                        ),
                    ],
                ],
                422 => self::validation('Validation error', [
                    'identity_token_required' => self::fieldExample(
                        'Missing identity token',
                        'identity_token',
                        'The identity token is required.',
                    ),
                    'email_missing' => self::fieldExample(
                        'Identity token has no email',
                        'identity_token',
                        'The identity token did not include an email address.',
                    ),
                    'email_unverified' => self::fieldExample(
                        'Identity token email is not verified',
                        'identity_token',
                        'The identity token email is not verified.',
                    ),
                    'device_name_too_long' => self::fieldExample(
                        'Device name is too long',
                        'device_name',
                        'The device name field must not be greater than 255 characters.',
                    ),
                ]),
            ],
            'auth.register' => $errors + [
                422 => self::validation('Validation error', [
                    'email_required' => self::fieldExample(
                        'Missing email',
                        'email',
                        'The email is required.',
                    ),
                    'name_required' => self::fieldExample(
                        'Missing name',
                        'name',
                        'The name is required.',
                    ),
                    'email_invalid' => self::fieldExample(
                        'Invalid email',
                        'email',
                        'The email must be a valid email address.',
                    ),
                ]),
                429 => [
                    'description' => 'Too many requests',
                    'examples' => [
                        'throttled' => self::example(
                            'Register rate limit exceeded',
                            'Too Many Attempts.',
                        ),
                    ],
                ],
            ],
            'user.profile.update' => $errors + [
                422 => self::validation('Validation error', [
                    'name_required' => self::fieldExample(
                        'Missing name',
                        'name',
                        'The name is required.',
                    ),
                    'phone_required' => self::fieldExample(
                        'Missing phone',
                        'phone',
                        'The phone number is required.',
                    ),
                    'phone_invalid' => self::fieldExample(
                        'Phone is not an Indonesian mobile number',
                        'phone',
                        'The phone number must be an Indonesian mobile number.',
                    ),
                    'phone_taken' => self::fieldExample(
                        'Phone already belongs to another user',
                        'phone',
                        'The phone number has already been taken.',
                    ),
                    'birth_date_invalid' => self::fieldExample(
                        'Birth date is not Y-m-d',
                        'birth_date',
                        'The birth date must use Y-m-d.',
                    ),
                    'gender_invalid' => self::fieldExample(
                        'Invalid gender',
                        'gender',
                        'The selected gender is invalid.',
                    ),
                    'referral_invalid' => self::fieldExample(
                        'Referral code cannot be used',
                        'referral_code',
                        'The referral code is invalid.',
                    ),
                    'referral_already_applied' => self::fieldExample(
                        'A different referral code is already applied',
                        'referral_code',
                        'A referral code has already been applied.',
                    ),
                ]),
            ],
            'user.cart.add' => $errors + [
                422 => self::validation('Validation error', [
                    'product_required' => self::fieldExample(
                        'Missing product',
                        'product_id',
                        'The product is required.',
                    ),
                    'product_invalid' => self::fieldExample(
                        'Unknown product',
                        'product_id',
                        'The selected product is invalid.',
                    ),
                    'product_unavailable' => self::fieldExample(
                        'Product is not active',
                        'product_id',
                        'The selected product is not available.',
                    ),
                    'unit_required' => self::fieldExample(
                        'Missing unit',
                        'unit',
                        'The unit is required.',
                    ),
                    'unit_invalid' => self::fieldExample(
                        'Unit is not sold for this product',
                        'unit',
                        'The selected unit is invalid.',
                    ),
                    'quantity_required' => self::fieldExample(
                        'Missing quantity',
                        'quantity',
                        'The quantity is required.',
                    ),
                    'quantity_min' => self::fieldExample(
                        'Quantity is below 1',
                        'quantity',
                        'The quantity must be at least 1.',
                    ),
                    'not_enough_stock' => self::fieldExample(
                        'Requested quantity exceeds live stock',
                        'quantity',
                        'Not enough stock.',
                    ),
                ]),
            ],
            'user.cart.item.update' => $errors + [
                404 => self::notFound('Cart item was not found', ''),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing cart item',
                        'id',
                        'The cart item is required.',
                    ),
                    'id_invalid' => self::fieldExample(
                        'Cart item id is not a ULID',
                        'id',
                        'The cart item is invalid.',
                    ),
                    'quantity_required' => self::fieldExample(
                        'Missing quantity',
                        'quantity',
                        'The quantity is required.',
                    ),
                    'quantity_min' => self::fieldExample(
                        'Quantity is below 1',
                        'quantity',
                        'The quantity must be at least 1.',
                    ),
                    'product_unavailable' => self::fieldExample(
                        'Product is no longer active',
                        'product_id',
                        'The selected product is not available.',
                    ),
                    'not_enough_stock' => self::fieldExample(
                        'Requested quantity exceeds live stock',
                        'quantity',
                        'Not enough stock.',
                    ),
                ]),
            ],
            'user.cart.item.remove' => $errors + [
                404 => self::notFound('Cart item was not found', ''),
                422 => self::validation('Validation error', [
                    'ids_required' => self::fieldExample(
                        'Missing cart items',
                        'ids',
                        'The cart items are required.',
                    ),
                    'ids_array' => self::fieldExample(
                        'Cart items is not an array',
                        'ids',
                        'The cart items must be an array.',
                    ),
                    'id_invalid' => self::fieldExample(
                        'Cart item id is not a ULID',
                        'ids.0',
                        'The cart item is invalid.',
                    ),
                    'ids_distinct' => self::fieldExample(
                        'Duplicate cart item ids',
                        'ids.0',
                        'The cart items must be unique.',
                    ),
                ]),
            ],
            'user.cart.shipping' => $errors + [
                404 => self::notFound('Address was not found', ''),
                422 => self::validation('Validation error', [
                    'fulfillment_required' => self::fieldExample(
                        'Missing fulfillment',
                        'fulfillment',
                        'The fulfillment is required.',
                    ),
                    'fulfillment_invalid' => self::fieldExample(
                        'Fulfillment is not delivery or pickup',
                        'fulfillment',
                        'The selected fulfillment is invalid.',
                    ),
                    'shipping_slot_required' => self::fieldExample(
                        'Missing shipping slot for delivery',
                        'shipping_slot_id',
                        'The shipping slot is required.',
                    ),
                    'shipping_slot_invalid' => self::fieldExample(
                        'Shipping slot id is not priority or a scheduled stamp',
                        'shipping_slot_id',
                        'The selected shipping slot is invalid.',
                    ),
                    'address_required' => self::fieldExample(
                        'No delivery address is available',
                        'address_id',
                        'The delivery address is required.',
                    ),
                    'address_pin_missing' => self::fieldExample(
                        'Address has no map pin',
                        'address_id',
                        'The delivery address needs a map pin.',
                    ),
                    'out_of_range' => self::fieldExample(
                        'Address is outside the ongkir ranges',
                        'address_id',
                        'This address is outside the delivery range.',
                    ),
                    'store_location_missing' => self::fieldExample(
                        'Store location is not configured',
                        'fulfillment',
                        'The store location is not configured.',
                    ),
                    'slot_full' => self::fieldExample(
                        'Slot already has the maximum shipments',
                        'shipping_slot_id',
                        'This shipping slot is full.',
                    ),
                    'store_closed' => self::fieldExample(
                        'Selected delivery date is a closed day',
                        'shipping_slot_id',
                        'The store is closed on the selected delivery date.',
                    ),
                    'priority_closed' => self::fieldExample(
                        'Priority delivery on a closed day',
                        'shipping_slot_id',
                        'Priority delivery is unavailable because the store is closed today.',
                    ),
                ]),
            ],
            'user.cart.voucher' => $errors + [
                422 => self::validation('Validation error', [
                    'code_required' => self::fieldExample(
                        'Missing voucher code',
                        'code',
                        'The voucher code is required.',
                    ),
                    'voucher_invalid' => self::fieldExample(
                        'Unknown, expired, not started, or fully used voucher',
                        'code',
                        'The selected voucher is invalid.',
                    ),
                    'cart_requirements' => self::fieldExample(
                        'Cart does not meet the voucher',
                        'code',
                        'This voucher does not meet the cart requirements.',
                    ),
                ]),
            ],
            'user.addresses.store' => $errors + [
                422 => self::validation('Validation error', [
                    'label_required' => self::fieldExample(
                        'Missing address label',
                        'label',
                        'The address label is required.',
                    ),
                    'phone_invalid' => self::fieldExample(
                        'Phone is not an Indonesian mobile number',
                        'phone',
                        'The phone number must be an Indonesian mobile number.',
                    ),
                    'village_inactive' => self::fieldExample(
                        'Village is outside the delivery area',
                        'village_kode',
                        'This village is outside the delivery area.',
                    ),
                ]),
            ],
            'user.addresses.update' => $errors + [
                404 => self::notFound('Address was not found', ''),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing address',
                        'id',
                        'The address is required.',
                    ),
                    'id_invalid' => self::fieldExample(
                        'Address id is not a ULID',
                        'id',
                        'The address is invalid.',
                    ),
                    'village_inactive' => self::fieldExample(
                        'Village is outside the delivery area',
                        'village_kode',
                        'This village is outside the delivery area.',
                    ),
                ]),
            ],
            'user.addresses.default' => $errors + [
                404 => self::notFound('Address was not found', ''),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing address',
                        'id',
                        'The address is required.',
                    ),
                ]),
            ],
            'user.cart.checkout' => $errors + [
                404 => self::notFound('Cart was not found', ''),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing cart',
                        'id',
                        'The cart is required.',
                    ),
                    'id_invalid' => self::fieldExample(
                        'Cart id is not a ULID',
                        'id',
                        'The cart is invalid.',
                    ),
                    'cart_empty' => self::fieldExample(
                        'Cart has no items',
                        'cart',
                        'The cart is empty.',
                    ),
                    'cart_blocked' => self::fieldExample(
                        'A cart line cannot be checked out',
                        'cart',
                        'This cart cannot be checked out.',
                    ),
                    'shipping_required' => self::fieldExample(
                        'Delivery or pickup is not ready',
                        'fulfillment',
                        'Shipping is not available for this cart.',
                    ),
                    'bank_accounts_missing' => self::fieldExample(
                        'Store has no rekening',
                        'bank_accounts',
                        'The store bank account is not configured.',
                    ),
                    'voucher_unusable' => self::fieldExample(
                        'Applied voucher expired, fully used, or no longer eligible',
                        'coupon_code',
                        'The voucher can no longer be used. Remove it before checkout.',
                    ),
                ]),
            ],
            'user.transactions.show' => $errors + [
                404 => self::notFound('Transaction was not found', ''),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing transaction',
                        'id',
                        'The transaction is required.',
                    ),
                    'id_invalid' => self::fieldExample(
                        'Transaction id is not an order number',
                        'id',
                        'The transaction is invalid.',
                    ),
                ]),
            ],
            'user.transactions.payment-proof' => $errors + [
                404 => self::notFound('Transaction was not found', ''),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing transaction',
                        'id',
                        'The transaction is required.',
                    ),
                    'id_invalid' => self::fieldExample(
                        'Transaction id is not an order number',
                        'id',
                        'The transaction is invalid.',
                    ),
                    'image_required' => self::fieldExample(
                        'Missing payment proof',
                        'image',
                        'The payment proof is required.',
                    ),
                    'deadline_passed' => self::fieldExample(
                        'Payment deadline has passed',
                        'id',
                        'The payment deadline has passed.',
                    ),
                ]),
            ],
            'user.addresses.delete' => $errors + [
                404 => self::notFound('Address was not found', ''),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing address',
                        'id',
                        'The address is required.',
                    ),
                ]),
            ],
            'banners.show' => $errors + [
                404 => self::notFound(
                    'Banner is missing or outside its dates',
                    'The banner was not found.',
                ),
                422 => self::validation('Validation error', [
                    'id_required' => self::fieldExample(
                        'Missing banner',
                        'id',
                        'The banner is required.',
                    ),
                ]),
            ],
            'user.wilayah' => $errors + [
                422 => self::validation('Validation error', [
                    'parent_invalid' => self::fieldExample(
                        'Parent wilayah code is invalid',
                        'parent',
                        'The parent wilayah is invalid.',
                    ),
                ]),
            ],
            'user.referral.show' => $errors + [
                403 => self::marketingOnly(),
                404 => self::notFound(
                    'Marketing user has no issued code',
                    'A referral code has not been issued.',
                ),
            ],
            'user.referral.code-check' => $errors + [
                422 => self::validation('Validation error', [
                    'code_required' => self::fieldExample(
                        'Missing referral code',
                        'code',
                        'The referral code is required.',
                    ),
                ]),
            ],
            'user.referral.commission' => $errors + [
                403 => self::marketingOnly(),
            ],
            default => $errors,
        };
    }

    /**
     * @return array<string, array{summary: string, value: array<string, mixed>}>
     */
    private static function signatureExamples(): array
    {
        return [
            'missing_client_id' => self::fieldExample(
                'Missing X-Client-ID header',
                'api_signature',
                'The X-Client-ID header is required.',
            ),
            'missing_nonce' => self::fieldExample(
                'Missing X-Nonce header',
                'api_signature',
                'The X-Nonce header is required.',
            ),
            'missing_signature' => self::fieldExample(
                'Missing X-Api-Signature header',
                'api_signature',
                'The X-Api-Signature header is required.',
            ),
            'invalid_signature' => self::fieldExample(
                'Unknown client or signature mismatch',
                'api_signature',
                'The API signature is invalid.',
            ),
            'reused_signature' => self::fieldExample(
                'Signature was already used',
                'api_signature',
                'The API signature has already been used.',
            ),
        ];
    }

    /**
     * @return array{description: string, examples: array<string, array{summary: string, value: array<string, mixed>}>}
     */
    private static function marketingOnly(): array
    {
        return [
            'description' => 'Forbidden',
            'examples' => [
                'not_marketing' => self::example(
                    'Signed-in user is not marketing',
                    'Only marketing users can access this.',
                ),
            ],
        ];
    }

    /**
     * @return array{description: string, examples: array<string, array{summary: string, value: array<string, mixed>}>}
     */
    private static function notFound(string $summary, string $message): array
    {
        return [
            'description' => 'Not found',
            'examples' => [
                'not_found' => self::example($summary, $message),
            ],
        ];
    }

    /**
     * @param  array<string, array{summary: string, value: array<string, mixed>}>  $examples
     * @return array{description: string, examples: array<string, array{summary: string, value: array<string, mixed>}>}
     */
    private static function validation(string $description, array $examples): array
    {
        return [
            'description' => $description,
            'examples' => $examples,
        ];
    }

    /**
     * @param  array<string, array{summary: string, value: array<string, mixed>}>  $examples
     */
    private static function response(int $status, string $description, array $examples): Response
    {
        $schema = self::envelopeSchema();
        $schema->examples(array_map(
            fn (array $example): array => $example['value'],
            array_values($examples),
        ));

        $mediaType = (new MediaType(schema: Schema::fromType($schema)));

        foreach ($examples as $name => $example) {
            $mediaType->addExample($name, new Example(
                value: $example['value'],
                summary: $example['summary'],
            ));
        }

        return Response::make($status)
            ->setDescription($description)
            ->addContent('application/json', $mediaType);
    }

    private static function envelopeSchema(): ObjectType
    {
        $errors = (new ObjectType)
            ->additionalProperties((new ArrayType)->setItems(new StringType))
            ->nullable(true);

        return (new ObjectType)
            ->addProperty('success', (new BooleanType)->examples([false]))
            ->addProperty('message', new StringType)
            ->addProperty('data', new NullType)
            ->addProperty('errors', $errors)
            ->setRequired(['success', 'message', 'data', 'errors']);
    }

    /**
     * @return array{summary: string, value: array<string, mixed>}
     */
    private static function example(string $summary, string $message): array
    {
        return [
            'summary' => $summary,
            'value' => [
                'success' => false,
                'message' => $message,
                'data' => null,
                'errors' => null,
            ],
        ];
    }

    /**
     * @return array{summary: string, value: array<string, mixed>}
     */
    private static function fieldExample(string $summary, string $field, string $message): array
    {
        return [
            'summary' => $summary,
            'value' => [
                'success' => false,
                'message' => $message,
                'data' => null,
                'errors' => [
                    $field => [$message],
                ],
            ],
        ];
    }

    private static function attachCartSuccessExamples(Operation $operation, string $operationId): void
    {
        $examples = match ($operationId) {
            'user.cart' => [
                'scheduled' => [
                    'summary' => 'Scheduled delivery with the slot date',
                    'value' => self::cartEnvelope('Cart retrieved.', 'scheduled', [
                        'id' => 'scheduled_2612271000',
                        'date' => '2026-12-27',
                        'starts_at' => '10:00',
                        'ends_at' => '11:00',
                        'label' => '10.00–11.00',
                    ], 10000),
                ],
                'priority' => [
                    'summary' => 'Priority delivery is ASAP, so shipping_slot is null',
                    'value' => self::cartEnvelope('Cart retrieved.', 'priority', null, 15000),
                ],
            ],
            'user.cart.shipping' => [
                'scheduled' => [
                    'summary' => 'Scheduled delivery with the slot date',
                    'value' => self::cartEnvelope('Cart updated.', 'scheduled', [
                        'id' => 'scheduled_2612271000',
                        'date' => '2026-12-27',
                        'starts_at' => '10:00',
                        'ends_at' => '11:00',
                        'label' => '10.00–11.00',
                    ], 10000),
                ],
                'priority' => [
                    'summary' => 'Priority delivery is ASAP, so shipping_slot is null',
                    'value' => self::cartEnvelope('Cart updated.', 'priority', null, 15000),
                ],
            ],
            'user.cart.checkout' => [
                'priority' => [
                    'summary' => 'Pending payment after priority checkout',
                    'value' => self::checkoutEnvelope(),
                ],
            ],
            'user.transactions.show' => [
                'priority' => [
                    'summary' => 'Pending payment transaction detail',
                    'value' => self::transactionEnvelope('Transaction retrieved.'),
                ],
            ],
            'user.transactions.payment-proof' => [
                'uploaded' => [
                    'summary' => 'Payment proof stored and waiting for admin confirmation',
                    'value' => self::transactionEnvelope('Payment proof uploaded.', 'pending_confirmation', 'http://localhost:8120/storage/images/payment-proofs/20000/proof.webp'),
                ],
            ],
            default => [],
        };

        if ($examples === []) {
            return;
        }

        foreach ($operation->responses ?? [] as $response) {
            $resolved = $response instanceof Reference ? $response->resolve() : $response;

            if (! $resolved instanceof Response || (int) $resolved->code !== 200) {
                continue;
            }

            $mediaType = $resolved->getMediaType('application/json');

            if (! $mediaType instanceof MediaType) {
                continue;
            }

            foreach ($examples as $name => $example) {
                $mediaType->addExample($name, new Example(
                    value: $example['value'],
                    summary: $example['summary'],
                ));
            }

            $resolved->addContent('application/json', $mediaType);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function checkoutEnvelope(): array
    {
        return [
            'success' => true,
            'message' => 'Checkout created.',
            'data' => [
                'id' => 'SJ-20261227-0001',
                'created_at' => '2026-12-27T10:00:00+07:00',
                'payable_amount' => 89400,
                'payment_deadline_at' => '2026-12-27T11:00:00+07:00',
                'bank_accounts' => [
                    [
                        'id' => 1,
                        'bank_name' => 'BCA',
                        'account_number' => '1234567890',
                        'account_name' => 'Serba Jaya',
                        'logo_url' => null,
                    ],
                ],
            ],
            'errors' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function transactionEnvelope(string $message, string $status = 'pending_payment', ?string $paymentProofUrl = null): array
    {
        return [
            'success' => true,
            'message' => $message,
            'data' => [
                'id' => 'SJ-20261227-0001',
                'order_number' => 'SJ-20261227-0001',
                'status' => $status,
                'created_at' => '2026-12-27T10:00:00+07:00',
                'payment_deadline_at' => '2026-12-27T11:00:00+07:00',
                'payable_amount' => 89400,
                'fulfillment' => 'delivery',
                'merchandise_total' => 74400,
                'shipping_cost' => 15000,
                'coupon_code' => null,
                'discount_amount' => 0,
                'discount_applied_to' => null,
                'reward_points_used' => 0,
                'reward_discount' => 0,
                'shipping_method' => 'priority',
                'shipping_slot' => null,
                'distance_km' => 0,
                'address' => [
                    'recipient_name' => 'Nadia Putri',
                    'phone' => '6281234567890',
                    'full_address' => 'Jl. Melati No. 12',
                    'courier_note' => null,
                ],
                'pickup' => [
                    'address' => 'Jl. Ahmad Yani, Pontianak',
                ],
                'items' => [
                    [
                        'id' => '01k3exampletransactionitem01',
                        'product_id' => 1,
                        'code' => 'SMB0001',
                        'name' => 'BERAS PULEN 5 KG',
                        'image_url' => null,
                        'unit' => 'PCS',
                        'quantity' => 1,
                        'unit_price' => 74400,
                        'unit_promo_price' => null,
                        'line_total' => 74400,
                        'note' => null,
                    ],
                ],
                'bank_accounts' => [
                    [
                        'id' => 1,
                        'bank_name' => 'BCA',
                        'account_number' => '1234567890',
                        'account_name' => 'Serba Jaya',
                        'logo_url' => null,
                    ],
                ],
                'payment_proof_url' => $paymentProofUrl,
                'payment_rejection_reason' => null,
                'courier_name' => null,
                'courier_phone' => null,
            ],
            'errors' => null,
        ];
    }

    private static function attachShippingRequestExample(Operation $operation, string $operationId): void
    {
        if ($operationId !== 'user.cart.shipping') {
            return;
        }

        $requestBody = $operation->requestBodyObject;

        if ($requestBody instanceof Reference) {
            $requestBody = $requestBody->resolve();
        }

        if (! $requestBody instanceof RequestBodyObject) {
            return;
        }

        $mediaType = $requestBody->getContent('application/json');

        if (! $mediaType instanceof MediaType) {
            return;
        }

        $mediaType->addExample('scheduled', new Example(
            value: [
                'fulfillment' => 'delivery',
                'address_id' => '01k3exampleaddress00000001',
                'shipping_slot_id' => 'scheduled_2612271000',
            ],
            summary: 'Scheduled delivery with date and slot',
        ));
        $mediaType->addExample('priority', new Example(
            value: [
                'fulfillment' => 'delivery',
                'address_id' => '01k3exampleaddress00000001',
                'shipping_slot_id' => 'priority',
            ],
            summary: 'Priority delivery is ASAP',
        ));
        $mediaType->addExample('pickup', new Example(
            value: [
                'fulfillment' => 'pickup',
            ],
            summary: 'Store pickup',
        ));

        $requestBody->addContent('application/json', $mediaType);
    }

    private static function attachCheckoutRequestExample(Operation $operation, string $operationId): void
    {
        if ($operationId !== 'user.cart.checkout') {
            return;
        }

        $requestBody = $operation->requestBodyObject;

        if ($requestBody instanceof Reference) {
            $requestBody = $requestBody->resolve();
        }

        if (! $requestBody instanceof RequestBodyObject) {
            return;
        }

        $mediaType = $requestBody->getContent('application/json');

        if (! $mediaType instanceof MediaType) {
            return;
        }

        $mediaType->addExample('cart', new Example(
            value: [
                'id' => '01k3examplecart00000000001',
            ],
            summary: 'Cart id from GET /user/cart',
        ));

        $requestBody->addContent('application/json', $mediaType);
    }

    private static function attachTransactionShowRequestExample(Operation $operation, string $operationId): void
    {
        if ($operationId !== 'user.transactions.show') {
            return;
        }

        foreach ($operation->parameters ?? [] as $parameter) {
            $resolved = $parameter instanceof Reference ? $parameter->resolve() : $parameter;

            if (! $resolved instanceof Parameter) {
                continue;
            }

            if ($resolved->name !== 'id' || $resolved->in !== 'query') {
                continue;
            }

            $resolved->required(true)->example('SJ-20261227-0001');
        }
    }

    private static function attachPaymentProofRequestExample(Operation $operation, string $operationId): void
    {
        if ($operationId !== 'user.transactions.payment-proof') {
            return;
        }

        $requestBody = $operation->requestBodyObject;

        if ($requestBody instanceof Reference) {
            $requestBody = $requestBody->resolve();
        }

        if (! $requestBody instanceof RequestBodyObject) {
            return;
        }

        $mediaType = $requestBody->getContent('multipart/form-data')
            ?? $requestBody->getContent('application/json');

        if (! $mediaType instanceof MediaType) {
            return;
        }

        $mediaType->addExample('proof', new Example(
            value: [
                'id' => 'SJ-20261227-0001',
            ],
            summary: 'Transaction code. The image file is sent separately and is not signed.',
        ));

        $contentType = $requestBody->getContent('multipart/form-data') instanceof MediaType
            ? 'multipart/form-data'
            : 'application/json';

        $requestBody->addContent($contentType, $mediaType);
    }

    /**
     * @param  array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null  $shippingSlot
     * @return array<string, mixed>
     */
    private static function cartEnvelope(string $message, string $shippingMethod, ?array $shippingSlot, int $shippingCost): array
    {
        return [
            'success' => true,
            'message' => $message,
            'data' => [
                'id' => '01k3examplecart00000000001',
                'can_checkout' => true,
                'coupon_code' => null,
                'discount_amount' => 0,
                'discount_applied_to' => null,
                'reward_points_used' => 10,
                'reward_discount' => 1000,
                'reward_points_balance' => 25,
                'fulfillment' => 'delivery',
                'address_id' => '01k3exampleaddress00000001',
                'shipping_method' => $shippingMethod,
                'shipping_slot' => $shippingSlot,
                'distance_km' => 1.25,
                'shipping_cost' => $shippingCost,
                'shipping_quotes' => [
                    'priority' => 15000,
                    'scheduled' => 10000,
                ],
                'priority_available' => true,
                'pickup' => [
                    'address' => 'Jl. Ahmad Yani, Pontianak',
                    'latitude' => -0.02633,
                    'longitude' => 109.3425,
                ],
                'items' => [
                    [
                        'id' => '01gd4d3tgrrfqeda94gdbtdk5c',
                        'product_id' => 1,
                        'note' => 'tolong pilihkan stok beras yang paling baru',
                        'code' => 'SMB0001',
                        'name' => 'BERAS PULEN 5 KG',
                        'image_url' => null,
                        'unit' => 'PCS',
                        'quantity' => 2,
                        'available_quantity' => 415,
                        'unit_price' => 74400,
                        'unit_promo_price' => null,
                        'line_total' => 148800,
                        'can_checkout' => true,
                    ],
                ],
                'item_counts' => 2,
                'total' => 148800,
            ],
            'errors' => null,
        ];
    }
}
