
<?php

require_once __DIR__ . '/../config/sms.php';

function sendSMS(string $number, string $message): array
{
    if (!function_exists('curl_init')) {
        return [
            'success' => false,
            'message' => 'PHP cURL extension is not installed.'
        ];
    }

    if (!preg_match('/^639\d{9}$/', $number)) {
        return [
            'success' => false,
            'message' => 'Invalid Philippine mobile number.'
        ];
    }

    if (trim($message) === '') {
        return [
            'success' => false,
            'message' => 'SMS message cannot be empty.'
        ];
    }

    try {
        $token = getIprogApiToken();

        $data = [
            'api_token' => $token,
            'phone_number' => $number,
            'message' => $message
        ];

        $ch = curl_init(IPROG_SMS_API_URL);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);

            return [
                'success' => false,
                'message' => 'Connection error: ' . $error
            ];
        }

        curl_close($ch);

        $result = json_decode($response, true);

        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success' => true,
                'message' => 'Request accepted by SMS provider.',
                'response' => $result ?? $response
            ];
        }

        return [
            'success' => false,
            'message' => 'SMS provider rejected the request.',
            'http_code' => $httpCode,
            'response' => $result ?? $response
        ];

    } catch (Throwable $e) {
        error_log($e->getMessage());

        return [
            'success' => false,
            'message' => 'SMS configuration error.'
        ];
    }
}
