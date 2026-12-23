<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /**
     * No test ever reaches the internet: an un-faked HTTP request (the AI mentor's Gemini call, Google, ...)
     * fails the test. Mail goes to the array mailer (phpunit.xml MAIL_MAILER=array), never to Gmail.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }
}
