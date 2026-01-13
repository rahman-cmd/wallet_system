<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class BkashService
{
    private $client;
    private $baseUrl;
    private $appKey;
    private $appSecret;
    private $username;
    private $password;
    private $token = null;

    public function __construct()
    {
        $this->baseUrl = config('services.bkash.base_url', env('BKASH_BASE_URL'));
        $this->appKey = config('services.bkash.app_key', env('BKASH_APP_KEY'));
        $this->appSecret = config('services.bkash.app_secret', env('BKASH_APP_SECRET'));
        $this->username = config('services.bkash.username', env('BKASH_USERNAME'));
        $this->password = config('services.bkash.password', env('BKASH_PASSWORD'));

        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 30,
            'verify' => false,
        ]);
    }

    private function getToken()
    {
        if ($this->token) {
            return $this->token;
        }

        try {
            $response = $this->client->post('/tokenized/checkout/token/grant', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'username' => $this->username,
                    'password' => $this->password,
                ],
                'json' => [
                    'app_key' => $this->appKey,
                    'app_secret' => $this->appSecret,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            $this->token = $data['id_token'] ?? null;

            return $this->token;
        } catch (\Exception $e) {
            Log::error('Bkash token error: ' . $e->getMessage());
            throw new \Exception('Failed to get bKash token');
        }
    }

    public function createAgreement($payerReference, $callbackUrl)
    {
        try {
            $token = $this->getToken();

            $response = $this->client->post('/tokenized/checkout/payment/create', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => $token,
                    'X-App-Key' => $this->appKey,
                ],
                'json' => [
                    'mode' => '0000',
                    'payerReference' => $payerReference,
                    'callbackURL' => $callbackUrl,
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error('Bkash create agreement error: ' . $e->getMessage());
            throw new \Exception('Failed to create agreement: ' . $e->getMessage());
        }
    }

    public function executeAgreement($paymentID)
    {
        try {
            $token = $this->getToken();

            $response = $this->client->post('/tokenized/checkout/payment/execute', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => $token,
                    'X-App-Key' => $this->appKey,
                ],
                'json' => [
                    'paymentID' => $paymentID,
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error('Bkash execute agreement error: ' . $e->getMessage());
            throw new \Exception('Failed to execute agreement: ' . $e->getMessage());
        }
    }

    public function createPaymentWithAgreement($agreementId, $amount, $merchantInvoiceNumber, $callbackUrl)
    {
        try {
            $token = $this->getToken();

            $response = $this->client->post('/tokenized/checkout/payment/create', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => $token,
                    'X-App-Key' => $this->appKey,
                ],
                'json' => [
                    'mode' => '0001',
                    'agreementID' => $agreementId,
                    'amount' => $amount,
                    'currency' => 'BDT',
                    'intent' => 'sale',
                    'merchantInvoiceNumber' => $merchantInvoiceNumber,
                    'callbackURL' => $callbackUrl,
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error('Bkash payment with agreement error: ' . $e->getMessage());
            throw new \Exception('Failed to create payment: ' . $e->getMessage());
        }
    }

    public function executePayment($paymentID)
    {
        try {
            $token = $this->getToken();

            $response = $this->client->post('/tokenized/checkout/payment/execute', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => $token,
                    'X-App-Key' => $this->appKey,
                ],
                'json' => [
                    'paymentID' => $paymentID,
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error('Bkash execute payment error: ' . $e->getMessage());
            throw new \Exception('Failed to execute payment: ' . $e->getMessage());
        }
    }

    public function refundPayment($paymentId, $trxId, $amount, $reason)
    {
        try {
            $token = $this->getToken();

            $response = $this->client->post('/tokenized/checkout/payment/refund', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => $token,
                    'X-App-Key' => $this->appKey,
                ],
                'json' => [
                    'paymentID' => $paymentId,
                    'trxID' => $trxId,
                    'amount' => $amount,
                    'reason' => $reason,
                    'sku' => 'wallet-refund',
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error('Bkash refund error: ' . $e->getMessage());
            throw new \Exception('Failed to process refund: ' . $e->getMessage());
        }
    }

    public function queryPayment($paymentId, $trxId)
    {
        try {
            $token = $this->getToken();

            $response = $this->client->get('/tokenized/checkout/payment/query', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Authorization' => $token,
                    'X-App-Key' => $this->appKey,
                ],
                'query' => [
                    'paymentID' => $paymentId,
                    'trxID' => $trxId,
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error('Bkash query payment error: ' . $e->getMessage());
            throw new \Exception('Failed to query payment: ' . $e->getMessage());
        }
    }
}
