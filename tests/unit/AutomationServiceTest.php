<?php

use App\Libraries\AutomationService;
use App\Models\StoreProfileModel;
use CodeIgniter\Test\CIUnitTestCase;

final class AutomationServiceTest extends CIUnitTestCase
{
    public function testDefaultAutomationConfigLeavesFromEmailEmpty(): void
    {
        $defaults = StoreProfileModel::defaultAutomationConfig();

        $this->assertSame('', $defaults['from_email']);
        $this->assertSame(587, $defaults['smtp_port']);
        $this->assertSame('tls', $defaults['smtp_crypto']);
    }

    public function testResolveFromEmailFallsBackToSmtpUserWhenEmpty(): void
    {
        $resolved = AutomationService::resolveFromEmail([
            'from_email' => '',
            'smtp_user'  => 'seblaknyempil@gmail.com',
            'smtp_host'  => 'smtp.gmail.com',
        ]);

        $this->assertSame('seblaknyempil@gmail.com', $resolved);
    }

    public function testResolveFromEmailOverridesLegacyDefaultForGmail(): void
    {
        $resolved = AutomationService::resolveFromEmail([
            'from_email' => 'halo@seblaknyempil.id',
            'smtp_user'  => 'seblaknyempil@gmail.com',
            'smtp_host'  => 'smtp.gmail.com',
        ]);

        $this->assertSame('seblaknyempil@gmail.com', $resolved);
    }

    public function testResolveFromEmailKeepsExplicitCustomSender(): void
    {
        $resolved = AutomationService::resolveFromEmail([
            'from_email' => 'promo@seblaknyempil.id',
            'smtp_user'  => 'apikey-user',
            'smtp_host'  => 'smtp-relay.brevo.com',
        ]);

        $this->assertSame('promo@seblaknyempil.id', $resolved);
    }
}
