<?php

namespace App\Services;

use App\Models\SmsLog;
use App\Models\SmsQuota;
use App\Models\Quotation;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FitSmsService
{
    /**
     * Format any Sri Lankan phone number into standard 947XXXXXXXX format.
     */
    public static function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Keep only digits
        $digits = preg_replace('/[^\d]/', '', $phone);

        if (empty($digits)) {
            return null;
        }

        // If starts with 0094
        if (str_starts_with($digits, '0094')) {
            $digits = substr($digits, 4);
        }
        // If starts with 94
        elseif (str_starts_with($digits, '94')) {
            $digits = substr($digits, 2);
        }
        // If starts with 0
        elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        // Standard Sri Lankan mobile prefix checks (70, 71, 72, 74, 75, 76, 77, 78)
        if (strlen($digits) === 9) {
            return '94' . $digits;
        }

        if (strlen($digits) > 9) {
            return '94' . substr($digits, -9);
        }

        return null;
    }

    /**
     * Calculate SMS units based on character length.
     * 1 SMS = up to 125 characters (spaces, symbols, punctuation included).
     * Any character above 125 triggers the next SMS unit (e.g. 126 chars = 2 SMS).
     */
    public static function calculateSmsUnits(string $message): int
    {
        $length = mb_strlen($message, 'UTF-8');
        if ($length <= 0) {
            return 1;
        }

        return (int) ceil($length / 125);
    }

    /**
     * Send an SMS using Fit SMS Gateway and record the transaction in the database.
     * Enforces monthly quota limits and auto-deactivates when limit is reached.
     */
    public static function send(
        string $rawPhone,
        string $message,
        string $type = 'custom',
        ?int $customerId = null,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): SmsLog {
        $senderId = config('services.fitsms.sender_id', 'CEYLON WEDS');
        $apiUrl = config('services.fitsms.url', 'https://app.fitsms.lk/api/v4/sms/send');
        $apiToken = config('services.fitsms.token');

        // Enforce PDPA s.14 withdrawal/opt-out & processing restriction before sending
        if ($customerId) {
            $customer = \App\Models\Customer::find($customerId);
            if ($customer && ($customer->sms_opt_out || $customer->processing_restricted || $customer->erased_at)) {
                return SmsLog::create([
                    'recipient' => 'REDACTED',
                    'customer_id' => $customerId,
                    'type' => $type,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'sender_id' => $senderId,
                    'message' => '[Suppressed: customer opted out or processing restricted]',
                    'sms_count' => 0,
                    'status' => 'failed',
                    'response_code' => 403,
                    'error_message' => 'SMS suppressed under PDPA s.14 (customer opted out, restricted, or erased).',
                    'sent_at' => null,
                ]);
            }

            // Enforce PDPA s.27: promotional/marketing SMS requires active recorded consent
            if (in_array(strtolower($type), ['marketing', 'promotional'], true)) {
                $hasMarketingConsent = \App\Models\CustomerConsent::hasActiveConsent($customerId, 'marketing_sms');
                if (!$hasMarketingConsent) {
                    return SmsLog::create([
                        'recipient' => 'REDACTED',
                        'customer_id' => $customerId,
                        'type' => $type,
                        'reference_type' => $referenceType,
                        'reference_id' => $referenceId,
                        'sender_id' => $senderId,
                        'message' => '[Suppressed: no active marketing consent]',
                        'sms_count' => 0,
                        'status' => 'failed',
                        'response_code' => 403,
                        'error_message' => 'Promotional SMS blocked under PDPA s.27 (no active marketing_sms consent).',
                        'sent_at' => null,
                    ]);
                }
            }
        }

        if (empty($apiToken)) {
            Log::warning("FitSMS delivery aborted: FIT_SMS_API_TOKEN is not configured (customer #{$customerId}).");
            return SmsLog::create([
                'recipient' => 'REDACTED',
                'customer_id' => $customerId,
                'type' => $type,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'sender_id' => $senderId,
                'message' => $message,
                'sms_count' => 0,
                'status' => 'failed',
                'response_code' => 500,
                'error_message' => 'FIT_SMS_API_TOKEN is not configured in environment.',
                'sent_at' => null,
            ]);
        }

        $formattedPhone = self::formatPhoneNumber($rawPhone);

        // Convert any HTML line breaks <br>, <br/>, <br /> into real SMS newlines (\n)
        $message = str_ireplace(['<br />', '<br/>', '<br>'], "\n", $message);

        // Calculate consumed SMS units based on 125 characters per SMS
        $smsUnits = self::calculateSmsUnits($message);

        // Check SMS Quota limits
        $quota = SmsQuota::getCurrentQuota();
        $isQuotaExceeded = false;
        $quotaErrorMsg = null;

        if ($quota->status === 'deactive' || $quota->current_qty >= $quota->monthly_limit) {
            $isQuotaExceeded = true;
            if ($quota->status !== 'deactive') {
                $quota->update(['status' => 'deactive']);
            }
            $quotaErrorMsg = "SMS Quota Exceeded. Monthly limit reached ({$quota->current_qty}/{$quota->monthly_limit}). SMS sending is deactivated.";
        } elseif (($quota->current_qty + $smsUnits) > $quota->monthly_limit) {
            $isQuotaExceeded = true;
            $quota->update(['status' => 'deactive']);
            $quotaErrorMsg = "SMS Quota Exceeded. Message length requires {$smsUnits} SMS, which exceeds remaining monthly limit ({$quota->remaining}/{$quota->monthly_limit}). SMS sending is deactivated.";
        }

        // If quota is blocked/deactivated, log the failed attempt without calling Fit SMS API
        if ($isQuotaExceeded) {
            $log = SmsLog::create([
                'recipient' => $formattedPhone ?: ($rawPhone ?: 'NO_PHONE'),
                'customer_id' => $customerId,
                'type' => $type,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'sender_id' => $senderId,
                'message' => $message,
                'sms_count' => $smsUnits,
                'status' => 'failed',
                'response_code' => 429,
                'response_body' => null,
                'error_message' => $quotaErrorMsg,
                'sent_at' => null,
            ]);

            Log::warning("FitSMS delivery blocked due to quota: {$quotaErrorMsg} (customer #{$customerId})");
            return $log;
        }

        // If phone number is invalid
        if (!$formattedPhone) {
            $log = SmsLog::create([
                'recipient' => 'INVALID_PHONE',
                'customer_id' => $customerId,
                'type' => $type,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'sender_id' => $senderId,
                'message' => $message,
                'sms_count' => $smsUnits,
                'status' => 'failed',
                'response_code' => 400,
                'response_body' => null,
                'error_message' => 'Invalid Sri Lankan phone number format.',
                'sent_at' => null,
            ]);

            Log::warning("FitSMS delivery aborted: Invalid phone number for customer ID {$customerId}");
            return $log;
        }

        // Prepare database record as pending
        $log = SmsLog::create([
            'recipient' => $formattedPhone,
            'customer_id' => $customerId,
            'type' => $type,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'sender_id' => $senderId,
            'message' => $message,
            'sms_count' => $smsUnits,
            'status' => 'pending',
            'sent_at' => null,
        ]);

        try {
            // Fit SMS v4 Payload
            $payload = [
                'recipient' => $formattedPhone,
                'sender_id' => $senderId,
                'type' => 'plain',
                'message' => $message,
            ];

            $response = Http::withToken($apiToken)
                ->timeout(12)
                ->acceptJson()
                ->asJson()
                ->post($apiUrl, $payload);

            $statusCode = $response->status();
            $body = $response->body();
            $json = $response->json();

            // FitSMS returns HTTP 200 with JSON payload
            $isSuccess = $response->successful() && (!isset($json['status']) || in_array(strtolower((string)$json['status']), ['success', 'queued', 'sent', 'ok', '1']));

            if ($isSuccess) {
                $log->update([
                    'status' => 'sent',
                    'response_code' => $statusCode,
                    'response_body' => $body,
                    'error_message' => null,
                    'sent_at' => now(),
                ]);

                // Increment consumed SMS quota units in database
                $quota->increment('current_qty', $smsUnits);
                $quota->refresh();

                // If monthly limit is reached, automatically de-activate quota
                if ($quota->current_qty >= $quota->monthly_limit) {
                    $quota->update(['status' => 'deactive']);
                    Log::warning("FitSMS monthly quota reached ({$quota->current_qty}/{$quota->monthly_limit}). Status automatically changed to deactive.");
                }

                \App\Services\AuditLogger::log(
                    'sms_sent',
                    'SMS',
                    "SMS #{$log->id}",
                    "Sent {$type} SMS ({$smsUnits} units) for customer #{$customerId}",
                    $log->id,
                    null,
                    ['type' => $type, 'status' => 'sent', 'sms_count' => $smsUnits]
                );
            } else {
                $errMsg = $json['message'] ?? $json['error'] ?? "Gateway returned HTTP status {$statusCode}";
                $log->update([
                    'status' => 'failed',
                    'response_code' => $statusCode,
                    'response_body' => $body,
                    'error_message' => $errMsg,
                ]);

                Log::warning("FitSMS delivery failed for sms_log #{$log->id} (customer #{$customerId}): {$errMsg}");
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'response_code' => 500,
                'error_message' => 'Connection / Gateway Exception: ' . $e->getMessage(),
            ]);

            Log::error("FitSMS exception for sms_log #{$log->id} (customer #{$customerId}): " . $e->getMessage());
        }

        return $log;
    }

    /**
     * 1. Send SMS when a Quotation is created.
     */
    public static function sendQuotationCreatedSms(Quotation $quotation): ?SmsLog
    {
        $customer = $quotation->customer;
        $phone = $customer?->phone ?: $customer?->phone2;

        if (!$phone) {
            return null;
        }

        $custName = $customer?->name ?: 'Valued Client';
        $eventName = $quotation->event_name ?: 'Your Event';
        $totalFormatted = number_format((float)$quotation->total_amount, 2);
        $validUntil = $quotation->valid_until ? $quotation->valid_until->format('d M Y') : '14 days';

        $message = "Dear {$custName},\n"
            . "Quotation Number: {$quotation->quotation_no}\n"
            . "Total: Rs. {$totalFormatted}.\n"
            . "Valid: {$validUntil}.\n"
            . "CEYLON WEDS!\n"
            . "0777524937";

        return self::send(
            $phone,
            $message,
            'quotation_created',
            $quotation->customer_id,
            'Quotation',
            $quotation->id
        );
    }

    /**
     * 2. Send SMS when an Order is created (with invoice details).
     */
    public static function sendOrderCreatedSms(Order $order): ?SmsLog
    {
        $customer = $order->customer;
        $phone = $customer?->phone ?: $customer?->phone2;

        if (!$phone) {
            return null;
        }

        $custName = $customer?->name ?: 'Valued Client';
        $eventName = $order->event?->event_name ?: 'Event Service';
        $totalFormatted = number_format((float)$order->total_amount, 2);
        $paidFormatted = number_format((float)$order->paid_amount, 2);
        $balanceFormatted = number_format((float)$order->balance, 2);

        $message = "Dear {$custName},\n"
            . "Order Number: {$order->order_no}\n"
            . "Total: Rs. {$totalFormatted}.\n"
            . "Paid: Rs. {$paidFormatted}.\n"
            . "Balance: Rs. {$balanceFormatted}.\n"
            . "CEYLON WEDS!\n"
            . "0777524937";

        return self::send(
            $phone,
            $message,
            'order_created',
            $order->customer_id,
            'Order',
            $order->id
        );
    }

    /**
     * 3. Send SMS when a Payment is recorded.
     */
    public static function sendPaymentReceivedSms(Payment $payment): ?SmsLog
    {
        $payment->loadMissing(['customer', 'order']);
        $customer = $payment->customer;
        $order = $payment->order;
        $phone = $customer?->phone ?: $customer?->phone2;

        if (!$phone) {
            return null;
        }

        $custName = $customer?->name ?: 'Valued Client';
        $orderNo = $order?->order_no ?? 'Order';
        $paidAmountFormatted = number_format((float)$payment->amount, 2);
        $remainingBalanceFormatted = number_format((float)($order?->balance ?? 0), 2);
        $methodFormatted = ucfirst(str_replace('_', ' ', $payment->payment_method ?? 'cash'));

        $message = "Dear {$custName},\n"
            . "Receipt Number: #{$payment->payment_no}.\n"
            . "Paid Amount: Rs. {$paidAmountFormatted}.\n"
            . "Balance: Rs. {$remainingBalanceFormatted}.\n"
            . "CEYLON WEDS!\n"
            . "0777524937";

        return self::send(
            $phone,
            $message,
            'payment_received',
            $payment->customer_id,
            'Payment',
            $payment->id
        );
    }
}
