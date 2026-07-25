<?php

namespace Tests;

use App\Http\Controllers\SitemapController;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * The cached sitemap.xml is a real file on disk, shared across every
     * test run regardless of which (isolated, per-test) database is
     * active — a stale copy left over from an earlier test (or a manual
     * request during local dev) can make an unrelated test see content
     * that doesn't match its own DB state. Confirmed cause of a real false
     * failure during development; start every test with a clean slate.
     */
    protected function setUp(): void
    {
        parent::setUp();

        @unlink(SitemapController::cachePath());
    }
}
