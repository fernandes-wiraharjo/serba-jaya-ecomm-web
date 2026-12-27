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
        $response->assertJsonPath('paths./user/cart/shipping.post.responses.422.content.application/json.examples.out_of_range.value.errors.address_id.0', 'This address is outside the delivery range.');
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.shipping_cost.examples.0', 15000);
        $response->assertJsonPath('paths./user/cart.get.responses.200.content.application/json.schema.properties.data.properties.fulfillment.examples.0', 'delivery');
        $response->assertJsonMissingPath('paths./user/cart/voucher.post.responses.403');
        $response->assertJsonPath('paths./user/referral/show.get.responses.403.content.application/json.examples.not_marketing.value.message', 'Only marketing users can access this.');
        $response->assertJsonPath('paths./user/referral/commission.get.responses.403.content.application/json.examples.not_marketing.value.message', 'Only marketing users can access this.');
        $response->assertJsonPath('paths./auth/google.post.responses.401.content.application/json.examples.invalid_identity_token.value.errors.identity_token.0', 'The identity token is invalid.');
        $response->assertJsonPath('paths./auth/register.post.responses.429.content.application/json.examples.throttled.value.message', 'Too Many Attempts.');
        $response->assertJsonPath('paths./auth/google/url.get.responses.500.content.application/json.examples.not_configured.value.message', 'Google sign-in is not configured.');
        $response->assertJsonMissingPath('components.responses.AuthorizationException');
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
