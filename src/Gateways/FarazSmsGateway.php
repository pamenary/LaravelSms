<?php

namespace Pamenary\LaravelSms\Gateways;

/**
 * Faraz SMS gateway.
 *
 * Uses the official Faraz SMS REST web service (https://api.iranpayamak.com)
 * authenticated with an API key sent in the "Api-Key" header.
 *
 * @see https://docs.farazsms.com
 */
class FarazSmsGateway extends GatewayAbstract {

	const DEFAULT_BASE_URL = 'https://api.iranpayamak.com';

	/**
	 * API key of the Faraz SMS panel.
	 *
	 * @var string
	 */
	public $apiKey;

	/**
	 * Last error message returned by the web service, if any.
	 *
	 * @var string|null
	 */
	public $lastError;

	/**
	 * FarazSmsGateway constructor.
	 */
	public function __construct() {

		$this->webService = config('sms.gateway.farazsms.webService');
		$this->apiKey     = config('sms.gateway.farazsms.api_key');
		$this->from       = config('sms.gateway.farazsms.from');
		$this->lastError  = null;
	}


	/**
	 * Send a simple text message to one or more recipients.
	 *
	 * @param array $numbers
	 * @param       $text
	 * @param bool  $isflash Not supported by the Faraz SMS REST API (kept for interface compatibility).
	 *
	 * @return mixed Decoded JSON response on success, false on failure.
	 * @internal param $to | array
	 */
	public function sendSMS( array $numbers, $text, $isflash = false ) {

		$recipients = array_values(array_filter(array_map('trim', array_map('strval', $numbers)), 'strlen'));

		if (empty($recipients)) {
			$this->lastError = 'No recipient numbers provided.';
			return false;
		}

		return $this->request('POST', '/ws/v1/sms/simple', array(
			'text'          => $text,
			'recipients'    => $recipients,
			'line_number'   => (string) $this->from,
			'number_format' => 'english',
		));
	}


	/**
	 * Send a pattern (template) based message to a single recipient.
	 *
	 * @param string $recipient  Recipient mobile number, e.g. 09120000000
	 * @param string $code       Pattern code created in the Faraz SMS panel.
	 * @param array  $attributes Pattern variables, e.g. array('code' => '12345')
	 *
	 * @return mixed Decoded JSON response on success, false on failure.
	 */
	public function sendPattern( $recipient, $code, array $attributes = array() ) {

		$body = array(
			'code'          => (string) $code,
			'recipient'     => (string) $recipient,
			'line_number'   => (string) $this->from,
			'number_format' => 'english',
		);

		if (!empty($attributes)) {
			$body['attributes'] = (object) $attributes;
		}

		return $this->request('POST', '/ws/v1/sms/pattern', $body);
	}


	/**
	 * Get the account balance.
	 *
	 * @return mixed Balance amount on success, false on failure.
	 */
	public function getCredit() {

		if (!$this->apiKey) {
			$this->lastError = 'Blank API key';
			return false;
		}

		$response = $this->request('GET', '/ws/v1/account/balance');

		if ($response === false) {
			return false;
		}

		if (isset($response['data']['balanceAmount'])) {
			return $response['data']['balanceAmount'];
		}

		if (isset($response['data']) && is_numeric($response['data'])) {
			return $response['data'];
		}

		return isset($response['data']) ? $response['data'] : true;
	}


	/**
	 * Perform an HTTP request against the Faraz SMS web service.
	 *
	 * @param string     $method
	 * @param string     $path
	 * @param array|null $body
	 *
	 * @return array|false Decoded JSON body on success, false on failure.
	 */
	protected function request( $method, $path, array $body = null ) {

		$this->lastError = null;

		if (!$this->apiKey) {
			$this->lastError = 'Blank API key';
			return false;
		}

		$baseUrl = $this->webService ? rtrim($this->webService, '/') : self::DEFAULT_BASE_URL;

		$headers = array(
			'Api-Key: ' . $this->apiKey,
			'Content-Type: application/json',
			'Accept: application/json',
		);

		$process = curl_init($baseUrl . $path);
		curl_setopt($process, CURLOPT_CUSTOMREQUEST, $method);
		curl_setopt($process, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($process, CURLOPT_TIMEOUT, 30);
		curl_setopt($process, CURLOPT_RETURNTRANSFER, true);

		if ($body !== null) {
			curl_setopt($process, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
		}

		$result   = curl_exec($process);
		$httpCode = curl_getinfo($process, CURLINFO_HTTP_CODE);
		$curlErr  = curl_error($process);
		curl_close($process);

		if ($result === false) {
			$this->lastError = $curlErr;
			return false;
		}

		$decoded = json_decode($result, true);
		$status  = is_array($decoded) && isset($decoded['status']) ? $decoded['status'] : null;

		if ($httpCode < 200 || $httpCode >= 300 || $status === 'error') {
			if (is_array($decoded) && isset($decoded['message'])) {
				$this->lastError = is_string($decoded['message']) ? $decoded['message'] : json_encode($decoded['message']);
			} else {
				$this->lastError = 'HTTP ' . $httpCode;
			}
			return false;
		}

		return is_array($decoded) ? $decoded : array('raw' => $result);
	}

}
