<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\DataSubjectRequest;
use App\Services\AuditLogger;
use App\Services\FitSmsService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class PdpaControlsTest extends TestCase
{
    public function test_working_days_calculator_skips_weekends_for_21_day_sla(): void
    {
        // Monday 2026-12-28 + 21 working days (4 full weeks + 1 day) = Tuesday 2027-01-26
        $due = DataSubjectRequest::addWorkingDays(Carbon::parse('2026-12-28'), 21);
        $this->assertSame('2027-01-26', $due->toDateString());
    }

    public function test_audit_logger_sanitizes_pii_fields(): void
    {
        $method = new ReflectionMethod(AuditLogger::class, 'sanitize');
        $method->setAccessible(true);

        $cleaned = $method->invoke(null, [
            'name' => 'Jane',
            'nic' => '199012345678',
            'dob' => '1990-01-01',
            'phone' => '0771234567',
            'email' => 'jane@example.com',
            'address' => 'Colombo',
            'password' => 'secret',
            'is_active' => true,
        ]);

        $this->assertArrayNotHasKey('nic', $cleaned);
        $this->assertArrayNotHasKey('dob', $cleaned);
        $this->assertArrayNotHasKey('phone', $cleaned);
        $this->assertArrayNotHasKey('email', $cleaned);
        $this->assertArrayNotHasKey('address', $cleaned);
        $this->assertArrayNotHasKey('password', $cleaned);
        $this->assertTrue($cleaned['is_active']);
    }

    public function test_fitsms_phone_formatter_normalizes_sri_lankan_numbers(): void
    {
        $this->assertSame('94771234567', FitSmsService::formatPhoneNumber('077 123 4567'));
        $this->assertSame('94771234567', FitSmsService::formatPhoneNumber('+94771234567'));
        $this->assertNull(FitSmsService::formatPhoneNumber('123'));
    }

    public function test_services_config_has_no_hardcoded_fitsms_token(): void
    {
        $source = file_get_contents(__DIR__ . '/../../config/services.php');
        $this->assertIsString($source);
        $this->assertStringContainsString("env('FIT_SMS_API_TOKEN')", $source);
        $this->assertStringNotContainsString('537|', $source);
    }

    public function test_customer_nic_hash_helper_handles_empty_input(): void
    {
        $this->assertNull(Customer::hashNic(null));
        $this->assertNull(Customer::hashNic('   '));
    }
}
