<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class HttpsSchemeTest extends TestCase
{
    protected function tearDown(): void
    {
        URL::forceScheme(null);

        parent::tearDown();
    }

    public function test_trusted_proxy_headers_generate_https_urls(): void
    {
        Route::get('/_test/scheme-check', function () {
            return response()->json([
                'is_secure' => request()->isSecure(),
                'route' => route('login'),
                'url' => url('/'),
                'asset' => asset('storage/example.jpg'),
            ]);
        });

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => '12240056.simulasivps.com',
            'HTTP_X_FORWARDED_PORT' => '443',
        ])->get('http://12240056.simulasivps.com/_test/scheme-check');

        $response->assertOk();
        $response->assertJson([
            'is_secure' => true,
            'route' => 'https://12240056.simulasivps.com/login',
            'url' => 'https://12240056.simulasivps.com',
            'asset' => 'https://12240056.simulasivps.com/storage/example.jpg',
        ]);
    }

    public function test_https_app_url_forces_https_scheme(): void
    {
        config(['app.url' => 'https://12240056.simulasivps.com']);

        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', route('login'));
        $this->assertStringStartsWith('https://', url('/'));
        $this->assertStringStartsWith('https://', asset('storage/example.jpg'));
    }

    public function test_local_http_url_keeps_http_scheme_without_proxy_headers(): void
    {
        config(['app.url' => 'http://localhost']);

        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('http://', route('login'));
        $this->assertStringStartsWith('http://', url('/'));
        $this->assertStringStartsWith('http://', asset('storage/example.jpg'));
    }
}
