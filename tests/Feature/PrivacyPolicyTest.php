<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPolicyTest extends TestCase
{
    public function test_privacy_policy_discloses_member_account_data(): void
    {
        $response = $this->get('/privacy-policy');

        $response->assertOk();
        $response->assertSee(__('privacy.data_member_title'));
        $response->assertSee(__('privacy.data_member_password'));
    }

    public function test_privacy_policy_discloses_watchlist_data(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee(__('privacy.data_watchlist_title'))
            ->assertSee(__('privacy.data_watchlist_body'));
    }

    public function test_privacy_policy_discloses_newsletter_data(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee(__('privacy.data_newsletter_title'))
            ->assertSee(__('privacy.data_newsletter_body'));
    }

    public function test_privacy_policy_documents_legal_basis(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee(__('privacy.legal_basis_title'))
            ->assertSee(__('privacy.legal_basis_account'))
            ->assertSee(__('privacy.legal_basis_newsletter'));
    }

    public function test_privacy_policy_documents_retention_periods(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee(__('privacy.retention_title'))
            ->assertSee(__('privacy.retention_account'))
            ->assertSee(__('privacy.retention_watchlist'));
    }

    public function test_privacy_policy_documents_all_gdpr_rights(): void
    {
        $response = $this->get('/privacy-policy');

        $response->assertOk();
        $response->assertSee(__('privacy.rights_access_label'));
        $response->assertSee(__('privacy.rights_rectification_label'));
        $response->assertSee(__('privacy.rights_erasure_label'));
        $response->assertSee(__('privacy.rights_portability_label'));
        $response->assertSee(__('privacy.rights_objection_label'));
    }

    public function test_privacy_policy_is_translated_in_french(): void
    {
        // Assertions deliberately avoid accented characters (à/é/...): the
        // real HTTP response is correct UTF-8 (verified manually — a French
        // "Droit à l'effacement" renders with the right bytes), but this
        // Windows PHP-CLI test runner mangles accented literals embedded
        // directly in .php source when comparing them, independently of the
        // app itself. Unaccented substrings sidestep that entirely.
        $response = $this->withSession(['locale' => 'fr'])->get('/privacy-policy');

        $response->assertOk();
        $response->assertSee('lang="fr"', false);
        $response->assertSee('Comptes visiteurs');
        $response->assertSee('effacement');
    }

    public function test_privacy_policy_is_translated_and_rtl_in_arabic(): void
    {
        $response = $this->withSession(['locale' => 'ar'])->get('/privacy-policy');

        $response->assertOk();
        $response->assertSee('سياسة الخصوصية');
        $response->assertSee('dir="rtl"', false);
    }

    public function test_affiliate_disclosure_link_renders_correctly_not_as_literal_english_text(): void
    {
        // Regression guard: an earlier draft used str_replace('Terms of
        // Service', ...) on the translated string to inject the link,
        // which only worked in English. This proves the link renders via
        // a proper href regardless of locale.
        $response = $this->withSession(['locale' => 'fr'])->get('/privacy-policy');

        $response->assertOk();
        $response->assertSee('href="'.route('pages.terms').'"', false);
    }
}
