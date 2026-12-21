<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    public function test_docs_homepage_includes_the_signature_tutorial(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get(route('scramble.docs.ui'));

        $response->assertOk();
        $response->assertSee('Store the secret key securely and never send it with a request.', false);
        $response->assertSee('How to build the signature', false);
        $response->assertSee('Uploaded files are excluded.', false);
        $response->assertSee('Leave every file out of the signature.', false);
        $response->assertSee('X-Client-ID', false);
        $response->assertSee('X-Nonce', false);
        $response->assertSee('X-Api-Signature', false);
        $response->assertSee('unique on each request to the same endpoint', false);
        $response->assertSee('rejected for one hour', false);
        $response->assertSee('The API signature has already been used.', false);
        $response->assertSee('api_signature', false);
        $response->assertSee('96c25359bf61c9c5745403c6da4bb1c2838f7d1d40dbadab865f274023378927', false);
        $response->assertSee('Google login URL', false);
        $response->assertSee('This endpoint is used when the frontend manages sign-in with the SDK.', false);
        $response->assertSee('For web-based login, see', false);
        $response->assertSee('scheme=serbajaya;package=com.serbajaya.app', false);
        $response->assertSee('GOOGLE_MOBILE_INTENT_PACKAGE', false);
        $response->assertSee('The Google browser callback is not signed', false);
        $response->assertSee('SDK login does not use a client secret.', false);
        $response->assertSee('Register by email', false);
        $response->assertSee('does not want to send a Google identity token', false);
        $response->assertSee('Update profile', false);
        $response->assertSee('The profile photo is not part of the signature.', false);
        $response->assertSee('Exclude `profile_photo` from the signed payload.', false);
        $response->assertSee('profile_photo` is not part of the signature.', false);
        $response->assertSee('returns `data.valid`', false);
    }

    public function test_docs_list_endpoints_in_route_order(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get(route('scramble.docs.ui'));

        $response->assertOk();
        $response->assertSeeInOrder([
            '"tags":["Miscellaneous"]',
            '"tags":["Product"]',
            '"tags":["Users"]',
            '"tags":["Referral"]',
        ], false);
    }

    public function test_docs_are_available_when_the_environment_is_development(): void
    {
        $this->app['env'] = 'development';

        $this->get(route('scramble.docs.ui'))->assertOk();
    }

    public function test_docs_are_forbidden_when_the_environment_is_production(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('scramble.docs.ui'))->assertForbidden();
    }
}
