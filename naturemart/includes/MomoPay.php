<?php
/**
 * MTN MoMo Collections API — Rwanda
 *
 * Configure via Admin › Settings:
 *   momo_env               sandbox | production
 *   momo_subscription_key  Ocp-Apim-Subscription-Key (from developer.mtn.com)
 *   momo_api_user          API User UUID
 *   momo_api_key           API Key
 *
 * Sandbox base: https://sandbox.momoapi.mtn.com
 * Production:   https://proxy.momoapi.mtn.com
 */
class MomoPay
{
    private string $baseUrl;
    private string $subscriptionKey;
    private string $apiUser;
    private string $apiKey;
    private string $environment;

    public function __construct()
    {
        $this->environment     = $_ENV['MOMO_ENV'] ?? 'sandbox';
        $this->subscriptionKey = $_ENV['MOMO_SUBSCRIPTION_KEY'] ?? '';
        $this->apiUser         = $_ENV['MOMO_API_USER'] ?? '';
        $this->apiKey          = $_ENV['MOMO_API_KEY'] ?? '';
        $this->baseUrl         = $this->environment === 'production'
            ? 'https://proxy.momoapi.mtn.com'
            : 'https://sandbox.momoapi.mtn.com';
    }

    /** Returns true when API credentials are present */
    public function isConfigured(): bool
    {
        return !empty($this->subscriptionKey)
            && !empty($this->apiUser)
            && !empty($this->apiKey);
    }

    /**
     * Normalise any Rwandan phone number to 250XXXXXXXXX (MSISDN format).
     * Accepts: 078XXXXXXX, +250788XXXXXX, 250788XXXXXX
     */
    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (substr($phone, 0, 3) !== '250') {
            $phone = substr($phone, 0, 1) === '0'
                ? '250' . substr($phone, 1)
                : '250' . $phone;
        }
        return $phone;
    }

    /** Fetch an OAuth bearer token from the Collections API */
    private function getToken(): string
    {
        $credentials = base64_encode($this->apiUser . ':' . $this->apiKey);
        $ch = curl_init($this->baseUrl . '/collection/token/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => '',
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . $credentials,
                'Ocp-Apim-Subscription-Key: ' . $this->subscriptionKey,
            ],
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($resp ?: '{}', true);
        return $data['access_token'] ?? '';
    }

    /**
     * Initiate a Collections request-to-pay (USSD push to customer).
     *
     * @param string $phone       Customer phone (any format)
     * @param float  $amount      Amount in RWF
     * @param string $referenceId UUID v4 — use generate_uuid()
     * @param string $note        Short note shown to customer
     * @return array ['success'=>bool, 'code'=>int, 'message'=>string]
     */
    public function requestToPay(string $phone, float $amount, string $referenceId, string $note = ''): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'MoMo API not configured'];
        }

        $token = $this->getToken();
        if (!$token) {
            return ['success' => false, 'message' => 'Could not authenticate with MoMo API'];
        }

        $phone = self::normalizePhone($phone);
        $body  = json_encode([
            'amount'       => (string)(int)round($amount),
            'currency'     => 'RWF',
            'externalId'   => $referenceId,
            'payer'        => ['partyIdType' => 'MSISDN', 'partyId' => $phone],
            'payerMessage' => 'NatureMart payment',
            'payeeNote'    => $note ?: ('Order ' . $referenceId),
        ]);

        $ch = curl_init($this->baseUrl . '/collection/v1_0/requesttopay');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer '          . $token,
                'X-Reference-Id: '                . $referenceId,
                'X-Target-Environment: '          . $this->environment,
                'Ocp-Apim-Subscription-Key: '     . $this->subscriptionKey,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $resp     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // 202 Accepted = payment request received by MTN
        return [
            'success'  => $httpCode === 202,
            'code'     => $httpCode,
            'message'  => $httpCode === 202 ? 'Request accepted' : ('HTTP ' . $httpCode . ': ' . $resp),
        ];
    }

    /**
     * Check the status of a previously initiated request.
     *
     * @return string  PENDING | SUCCESSFUL | FAILED
     */
    public function checkStatus(string $referenceId): string
    {
        if (!$this->isConfigured()) {
            return 'PENDING';
        }

        $token = $this->getToken();
        if (!$token) {
            return 'PENDING';
        }

        $ch = curl_init($this->baseUrl . '/collection/v1_0/requesttopay/' . $referenceId);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer '      . $token,
                'X-Target-Environment: '      . $this->environment,
                'Ocp-Apim-Subscription-Key: ' . $this->subscriptionKey,
            ],
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($resp ?: '{}', true);
        return $data['status'] ?? 'PENDING'; // PENDING | SUCCESSFUL | FAILED
    }
}
