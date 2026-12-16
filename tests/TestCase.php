<?php

namespace Infernalmedia\CookieConsent\Tests;

use Infernalmedia\CookieConsent\CookieConsentServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [CookieConsentServiceProvider::class];
    }
}
