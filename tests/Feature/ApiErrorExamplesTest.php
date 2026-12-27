<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiErrorExamplesTest extends TestCase
{
    public function test_docs_json_includes_envelope_error_examples(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get(route('scramble.docs.document'));

        $response->assertOk();
        $response->assertJsonPath('paths./server-time.get.responses.401.content.application/json.examples.missing_client_id.value.message', 'The X-Client-ID header is required.');
        $response->assertJsonPath('paths./server-time.get.responses.401.content.application/json.schema.properties.success.examples.0', false);
        $response->assertJsonPath('paths./user/cart/voucher.post.responses.401.content.application/json.examples.unauthenticated.value.message', 'Unauthenticated.');
        $response->assertJsonPath('paths./user/cart/voucher.post.responses.422.content.application/json.examples.code_required.value.errors.code.0', 'The voucher code is required.');
        $response->assertJsonPath('paths./user/addresses.post.responses.422.content.application/json.examples.village_inactive.value.errors.village_kode.0', 'This village is outside the delivery area.');
        $response->assertJsonPath('paths./user/cart/voucher.post.responses.422.content.application/json.examples.voucher_invalid.value.message', 'The selected voucher is invalid.');
        $response->assertJsonPath('paths./user/cart/voucher.post.responses.422.content.application/json.examples.cart_requirements.value.message', 'This voucher does not meet the cart requirements.');
        $response->assertJsonPath('paths./user/cart/shipping.post.responses.422.content.application/json.examples.fulfillment_required.value.errors.fulfillment.0', 'The fulfillment is required.');
        $response->assertJsonPath('paths./user/cart/shipping.post.requestBody.content.application/json.examples.scheduled.value.shipping_slot_id', 'scheduled_2612271000');
        $response->assertJsonPath('paths./user/cart/shipping.post.requestBody.content.application/json.examples.priority.value.shipping_slot_id', 'priority');
        $response->assertJsonPath('paths./user/cart/shipping.post.responses.422.content.application/json.examples.shipping_slot_required.value.errors.shipping_slot_id.0', 'The shipping slot is required.');
        $response->assertJsonPath('paths./user/cart/shipping.post.responses.200.content.application/json.examples.priority.value.data.shipping_slot', null);
        $response->assertJsonPath('paths./user/cart/shipping.post.responses.422.content.application/json.examples.out_of_range.value.errors.address_id.0', 'This address is outside the delivery range.');
        $response->assertJsonPath('paths./user/cart/checkout.post.tags.0', 'Cart');
        $response->assertJsonPath('paths./user/cart/checkout.post.requestBody.content.application/json.examples.cart.value.id', '01k3examplecart00000000001');
        $response->assertJsonPath('paths./user/cart/checkout.post.responses.422.content.application/json.examples.id_required.value.errors.id.0', 'The cart is required.');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.priority.value.data.id', '01k3examplecart00000000001');
        $response->assertJsonPath('paths./user/cart/checkout.post.responses.200.content.application/json.examples.priority.value.data.created_at', '2026-12-27T10:00:00+07:00');
        $response->assertJsonPath('paths./user/cart/checkout.post.responses.200.content.application/json.examples.priority.value.data.payable_amount', 89400);
        $response->assertJsonPath('paths./user/cart/checkout.post.responses.200.content.application/json.examples.priority.value.data.bank_accounts.0.bank_name', 'BCA');
        $response->assertJsonMissingPath('paths./user/cart/checkout.post.responses.200.content.application/json.examples.priority.value.data.items');
        $response->assertJsonMissingPath('paths./user/cart/checkout.post.responses.200.content.application/json.examples.priority.value.data.status');
        $response->assertJsonPath('paths./user/cart/checkout.post.responses.422.content.application/json.examples.cart_empty.value.errors.cart.0', 'The cart is empty.');
        $response->assertJsonPath('paths./user/cart/checkout.post.responses.422.content.application/json.examples.voucher_unusable.value.errors.coupon_code.0', 'The voucher can no longer be used. Remove it before checkout.');
        $response->assertJsonPath('paths./user/transactions/show.get.responses.422.content.application/json.examples.id_required.value.errors.id.0', 'The transaction is required.');
        $response->assertJsonPath('paths./user/transactions/show.get.parameters.0.name', 'id');
        $response->assertJsonPath('paths./user/transactions/show.get.parameters.0.in', 'query');
        $response->assertJsonPath('paths./user/transactions/show.get.parameters.0.example', 'SJ-20261227-0001');
        $response->assertJsonMissingPath('paths./user/transactions/show.post');
        $response->assertJsonPath('paths./user/transactions/payment-proof.post.responses.422.content.application/json.examples.image_required.value.errors.image.0', 'The payment proof is required.');
        $response->assertJsonPath('paths./user/transactions/payment-proof.post.responses.200.content.application/json.examples.uploaded.value.data.status', 'pending_confirmation');
        $response->assertJsonPath('paths./user/transactions/show.get.responses.200.content.application/json.examples.priority.value.data.payment_proof_url', null);
        $response->assertJsonPath('paths./user/transactions/show.get.responses.200.content.application/json.examples.priority.value.data.payment_rejection_reason', null);
        $response->assertJsonPath('paths./user/transactions/show.get.responses.200.content.application/json.examples.priority.value.data.created_at', '2026-12-27T10:00:00+07:00');
        $response->assertJsonPath('paths./user/transactions/show.get.responses.200.content.application/json.examples.priority.value.data.courier_name', null);
        $response->assertJsonPath('paths./user/transactions/show.get.responses.200.content.application/json.examples.priority.value.data.courier_phone', null);
        $response->assertJsonPath('paths./user/cart/checkout.post.responses.200.content.application/json.examples.priority.value.data.id', 'SJ-20261227-0001');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.shipping_cost.examples.0', 10000);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.fulfillment.examples.0', 'delivery');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.shipping_slot.properties.date.examples.0', '2026-12-27');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.scheduled.value.data.shipping_method', 'scheduled');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.scheduled.value.data.shipping_slot.id', 'scheduled_2612271000');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.scheduled.value.data.shipping_slot.date', '2026-12-27');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.priority.value.data.shipping_method', 'priority');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.priority.value.data.shipping_slot', null);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.priority.value.data.shipping_cost', 15000);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.examples.priority.value.data.shipping_quotes.priority', 15000);
        $response->assertJsonMissingPath('paths./user/cart.get.responses.200.content.application/json.examples.scheduled.value.data.shipping_ready');
        $response->assertJsonMissingPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.shipping_ready');
        $response->assertJsonMissingPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.scheduled_on');
        $response->assertJsonMissingPath('paths./user/cart/shipping/schedule');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.priority_id.examples.0', 'priority');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.priority_available.examples.0', true);
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.slots.items.properties.id.examples.0', 'scheduled_2612270800');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.delivery_starts_at.examples.0', '08:00');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.delivery_ends_at.examples.0', '21:00');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.slot_capacity.examples.0', 5);
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.date.examples.0', '2026-12-27');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.slots.items.properties.starts_at.examples.0', '08:00');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.slots.items.properties.label.examples.0', '08.00–09.00');
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.slots.items.properties.capacity.examples.0', 5);
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.slots.items.properties.booked.examples.0', 0);
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.slots.items.properties.remaining.examples.0', 5);
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.slots.items.properties.available.examples.0', true);
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.200.content.application/json.schema.properties.data.properties.days.items.properties.closed.examples.0', false);
        $response->assertJsonPath('paths./user/cart/shipping/slots.get.responses.401.content.application/json.examples.unauthenticated.value.message', 'Unauthenticated.');
        $response->assertJsonMissingPath('paths./user/cart/voucher.post.responses.403');
        $response->assertJsonPath('paths./user/referral/show.get.responses.403.content.application/json.examples.not_marketing.value.message', 'Only marketing users can access this.');
        $response->assertJsonPath('paths./user/referral/commission.get.responses.403.content.application/json.examples.not_marketing.value.message', 'Only marketing users can access this.');
        $response->assertJsonPath('paths./auth/google.post.responses.401.content.application/json.examples.invalid_identity_token.value.errors.identity_token.0', 'The identity token is invalid.');
        $response->assertJsonPath('paths./auth/register.post.responses.429.content.application/json.examples.throttled.value.message', 'Too Many Attempts.');
        $response->assertJsonPath('paths./auth/google/url.get.responses.500.content.application/json.examples.not_configured.value.message', 'Google sign-in is not configured.');
        $response->assertJsonMissingPath('components.responses.AuthorizationException');
    }

    public function test_docs_json_includes_list_item_schemas_for_banners_cart_vouchers_and_wilayah(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get(route('scramble.docs.document'));

        $response->assertOk();
        $response->assertJsonPath('paths./banners.get.responses.200.content.application/json.schema.properties.data.properties.banners.type', 'array');
        $response->assertJsonPath('paths./banners.get.responses.200.content.application/json.schema.properties.data.properties.banners.items.properties.title.examples.0', 'Kebutuhan keluarga, harga bersahabat');
        $response->assertJsonPath('paths./banners.get.responses.200.content.application/json.schema.properties.data.properties.banners.items.properties.sort_order.examples.0', 1);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.items.items.properties.id.examples.0', '01gd4d3tgrrfqeda94gdbtdk5c');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.items.items.properties.product_id.examples.0', 1);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.items.items.properties.unit.examples.0', 'PCS');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.items.items.properties.quantity.examples.0', 2);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.items.items.properties.unit_price.examples.0', 74400);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.items.items.properties.available_quantity.examples.0', 415);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.items.items.properties.note.examples.0', 'tolong pilihkan stok beras yang paling baru');
        $response->assertJsonPath('paths./user/vouchers.get.responses.200.content.application/json.schema.properties.data.properties.vouchers.items.properties.code.examples.0', 'SJNEWYEAR10K');
        $response->assertJsonPath('paths./user/vouchers.get.responses.200.content.application/json.schema.properties.data.properties.vouchers.items.properties.value.examples.0', 10000);
        $response->assertJsonPath('paths./user/vouchers.get.responses.200.content.application/json.schema.properties.data.properties.vouchers.items.properties.min_purchase.examples.0', 100000);
        $response->assertJsonPath('paths./user/vouchers.get.responses.200.content.application/json.schema.properties.data.properties.vouchers.items.properties.eligible.examples.0', true);
        $response->assertJsonPath('paths./user/vouchers.get.responses.200.content.application/json.schema.properties.data.properties.vouchers.items.properties.selected.examples.0', false);
        $response->assertJsonPath('paths./user/wilayah.get.parameters.0.example', '61.71');
        $response->assertJsonPath('paths./user/wilayah.get.responses.200.content.application/json.schema.properties.data.properties.wilayah.items.properties.kode.examples.0', '61');
        $response->assertJsonPath('paths./user/wilayah.get.responses.200.content.application/json.schema.properties.data.properties.wilayah.items.properties.nama.examples.0', 'Kalimantan Barat');

        $wilayahDescription = $response->json('paths./user/wilayah.get.description');

        $this->assertIsString($wilayahDescription);
        $this->assertStringContainsString('parent=61', $wilayahDescription);
        $this->assertStringContainsString('Kota Pontianak', $wilayahDescription);
        $this->assertStringContainsString('Pontianak Selatan', $wilayahDescription);
        $this->assertStringContainsString('Benuamelayu Laut', $wilayahDescription);
    }

    public function test_docs_json_includes_distinct_address_wilayah_examples(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get(route('scramble.docs.document'));

        $response->assertOk();
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.province.properties.kode.examples.0', '61');
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.province.properties.nama.examples.0', 'Kalimantan Barat');
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.city.properties.kode.examples.0', '61.71');
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.city.properties.nama.examples.0', 'Kota Pontianak');
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.district.properties.kode.examples.0', '61.71.01');
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.district.properties.nama.examples.0', 'Pontianak Selatan');
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.village.properties.kode.examples.0', '61.71.01.1002');
        $response->assertJsonPath('paths./user/addresses.get.responses.200.content.application/json.schema.properties.data.properties.addresses.items.properties.village.properties.nama.examples.0', 'Benuamelayu Laut');
        $response->assertJsonPath('paths./user/addresses.post.responses.200.content.application/json.schema.properties.data.properties.city.properties.nama.examples.0', 'Kota Pontianak');
        $response->assertJsonPath('paths./user/addresses.post.responses.200.content.application/json.schema.properties.data.properties.village.properties.kode.examples.0', '61.71.01.1002');
    }

    public function test_docs_ui_includes_the_voucher_error_example(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get(route('scramble.docs.ui'));

        $response->assertOk();
        $response->assertSee('This voucher does not meet the cart requirements.', false);
        $response->assertSee('Only marketing users can access this.', false);
        $response->assertSee('The API signature has already been used.', false);
    }
}
