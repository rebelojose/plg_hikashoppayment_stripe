<?php
/**
 * Stripe Payment Plugin for HikaShop (Joomla 5) — v1.0.9
 *
 * Suporte: Cartão + Apple Pay + Google Pay, MB WAY, Multibanco, Revolut Pay, SEPA
 * Sem SDK externo — usa cURL direto para a API Stripe.
 *
 * @copyright (C) 2026 Rebellica Tech & Media
 * @license   GNU General Public License version 2 or later; see LICENSE
 */
defined('_JEXEC') or defined('ABSPATH') or die('Restricted access');

class plgHikashoppaymentStripe extends hikashopPaymentPlugin
{
	var $accepted_currencies = array('EUR');
	var $multiple            = true;
	var $name                = 'stripe';

	var $pluginConfig = array(

		// ---- Ambiente ----
		'test_mode' => array('Modo Teste (Sandbox)', 'boolean', '1'),

		// ---- Chaves de Teste ----
		'section_test' => array(
			'― Chaves de Teste (obtém em dashboard.stripe.com/test/apikeys) ―',
			'html', '<hr style="margin:8px 0"/>'
		),
		'publishable_key_test' => array('Chave Pública Teste (pk_test_...)', 'input', ''),
		'secret_key_test'      => array('Chave Secreta Teste (sk_test_...)', 'input', ''),
		'webhook_secret_test'  => array('Webhook Secret Teste (whsec_...)', 'input', ''),

		// ---- Chaves Live ----
		'section_live' => array(
			'― Chaves Live (obtém em dashboard.stripe.com/apikeys) ―',
			'html', '<hr style="margin:8px 0"/>'
		),
		'publishable_key_live' => array('Chave Pública Live (pk_live_...)', 'input', ''),
		'secret_key_live'      => array('Chave Secreta Live (sk_live_...)', 'input', ''),
		'webhook_secret_live'  => array('Webhook Secret Live (whsec_...)', 'input', ''),

		// ---- Métodos de pagamento ----
		'section_methods' => array(
			'― Métodos de Pagamento ―',
			'html', '<hr style="margin:8px 0"/>'
		),
		'enable_card' => array(
			'Cartão de Crédito / Débito (inclui Apple Pay e Google Pay quando disponíveis no browser)',
			'boolean', '1'
		),
		'enable_mbway'         => array('MB WAY', 'boolean', '1'),
		'enable_multibanco'    => array('Multibanco (voucher ATM — Portugal)', 'boolean', '1'),
		'enable_revolut'       => array('Revolut Pay', 'boolean', '1'),
		'enable_sepa'          => array('SEPA / IBAN (débito direto europeu)', 'boolean', '0'),

		// ---- Estados da encomenda ----
		'section_statuses' => array(
			'― Estados da Encomenda ―',
			'html', '<hr style="margin:8px 0"/>'
		),
		'pending_status'  => array('Estado — pagamento pendente', 'orderstatus', 'created'),
		'verified_status' => array('Estado — pagamento confirmado', 'orderstatus', 'confirmed'),
		'invalid_status'  => array('Estado — pagamento falhado/cancelado', 'orderstatus', 'cancelled'),

		// ---- Info Webhook ----
		'notify_url_info' => array('URLs do Webhook (registar no Stripe Dashboard)', 'html', ''),
	);

	// -------------------------------------------------------------------------
	// Construtor
	// -------------------------------------------------------------------------

	function __construct(&$subject, $config)
	{
		if (defined('HIKASHOP_LIVE')) {
			$base = HIKASHOP_LIVE . 'index.php?option=com_hikashop&ctrl=checkout&task=notify&notif_payment=stripe&tmpl=component';
			$this->pluginConfig['notify_url_info'][2] =
				'<div style="background:#f0f4ff;border:1px solid #c5d0f5;padding:10px 14px;border-radius:4px;font-size:12px;line-height:1.9;">'
				. '<strong>URL do Webhook (mesma para teste e live):</strong><br>'
				. '<code style="background:#e8ecfb;padding:2px 6px;border-radius:3px;word-break:break-all;font-size:11px;">'
				. htmlspecialchars($base) . '</code><br><br>'
				. '<strong>Como registar:</strong> Stripe Dashboard &rarr; Developers &rarr; Webhooks &rarr; Add endpoint<br>'
				. '<strong>Eventos obrigatórios:</strong> '
				. '<code>payment_intent.succeeded</code> &nbsp;·&nbsp; '
				. '<code>payment_intent.payment_failed</code> &nbsp;·&nbsp; '
				. '<code>payment_intent.requires_action</code><br>'
				. '<small style="color:#666;">⚠️ O Stripe gera um Webhook Secret diferente para cada endpoint. '
				. 'Copia o <strong>whsec_</strong> correto para o campo acima (teste ou live).</small>'
				. '</div>';
		}

		return parent::__construct($subject, $config);
	}

	// -------------------------------------------------------------------------
	// Valores por omissão
	// -------------------------------------------------------------------------

	function getPaymentDefaultValues(&$element)
	{
		$element->payment_name        = 'Stripe';
		$element->payment_description = 'Pague com cartão, MB WAY, Multibanco, Revolut Pay, Apple Pay ou Google Pay.';
		$element->payment_images      = 'MasterCard,VISA';

		$p = $element->payment_params;
		$p->test_mode             = 1;
		$p->publishable_key_test  = '';
		$p->secret_key_test       = '';
		$p->webhook_secret_test   = '';
		$p->publishable_key_live  = '';
		$p->secret_key_live       = '';
		$p->webhook_secret_live   = '';
		$p->enable_card           = 1;
		$p->enable_mbway          = 1;
		$p->enable_multibanco     = 1;
		$p->enable_revolut        = 1;
		$p->enable_sepa           = 0;
		$p->pending_status        = 'created';
		$p->verified_status       = 'confirmed';
		$p->invalid_status        = 'cancelled';
	}

	// -------------------------------------------------------------------------
	// Helpers privados
	// -------------------------------------------------------------------------

	private function isTestMode()
	{
		return !empty($this->payment_params->test_mode);
	}

	private function getSecretKey()
	{
		$p = $this->payment_params;
		return trim($this->isTestMode()
			? (isset($p->secret_key_test) ? $p->secret_key_test : '')
			: (isset($p->secret_key_live) ? $p->secret_key_live : ''));
	}

	private function getPublishableKey()
	{
		$p = $this->payment_params;
		return trim($this->isTestMode()
			? (isset($p->publishable_key_test) ? $p->publishable_key_test : '')
			: (isset($p->publishable_key_live) ? $p->publishable_key_live : ''));
	}

	private function getWebhookSecret()
	{
		$p = $this->payment_params;
		return trim($this->isTestMode()
			? (isset($p->webhook_secret_test) ? $p->webhook_secret_test : '')
			: (isset($p->webhook_secret_live) ? $p->webhook_secret_live : ''));
	}

	private function stripeRequest($method, $endpoint, $data = array())
	{
		$ch = curl_init('https://api.stripe.com' . $endpoint);
		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HTTPHEADER     => array(
				'Authorization: Bearer ' . $this->getSecretKey(),
				'Content-Type: application/x-www-form-urlencoded',
				'Stripe-Version: 2024-06-20',
			),
		));
		if (strtoupper($method) === 'POST') {
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
		}
		$body   = curl_exec($ch);
		$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		return array('status' => $status, 'body' => json_decode($body, true));
	}

	private function getPaymentMethodTypes()
	{
		$p = $this->payment_params;
		$t = array();
		// Cartão cobre também Apple Pay e Google Pay (mesmo tipo na API Stripe)
		if (!empty($p->enable_card))       $t[] = 'card';
		if (!empty($p->enable_mbway))      $t[] = 'mb_way';
		if (!empty($p->enable_multibanco)) $t[] = 'multibanco';
		if (!empty($p->enable_revolut))    $t[] = 'revolut_pay';
		if (!empty($p->enable_sepa))       $t[] = 'sepa_debit';
		return !empty($t) ? $t : array('card');
	}

	// -------------------------------------------------------------------------
	// PASSO 1 — Criar PaymentIntent e mostrar formulário Stripe
	// -------------------------------------------------------------------------

	public function onAfterOrderConfirm(&$order, &$methods, $method_id)
	{
		parent::onAfterOrderConfirm($order, $methods, $method_id);

		$secretKey      = $this->getSecretKey();
		$publishableKey = $this->getPublishableKey();

		// Validar chaves
		if (empty($secretKey) || empty($publishableKey)) {
			$this->app->enqueueMessage(
				'Stripe: Chaves API não configuradas. Vai a HikaShop &rsaquo; Configuração &rsaquo; Métodos de pagamento.',
				'error'
			);
			return false;
		}

		if (substr($secretKey, 0, 3) !== 'sk_' || substr($publishableKey, 0, 3) !== 'pk_') {
			$mode = $this->isTestMode() ? 'sk_test_ / pk_test_' : 'sk_live_ / pk_live_';
			$this->app->enqueueMessage(
				'Stripe: Chave inválida. Em modo ' . ($this->isTestMode() ? 'teste' : 'live')
				. ' as chaves devem começar por <strong>' . $mode . '</strong>. '
				. '<a href="https://dashboard.stripe.com/apikeys" target="_blank">Obter chaves &rarr;</a>',
				'error'
			);
			return false;
		}

		// URLs
		$notify_url = HIKASHOP_LIVE . 'index.php?option=com_hikashop&ctrl=checkout&task=notify&notif_payment=stripe&tmpl=component&lang=' . $this->locale . $this->url_itemid;
		$return_url = HIKASHOP_LIVE . 'index.php?option=com_hikashop&ctrl=checkout&task=after_end&order_id=' . $order->order_id . $this->url_itemid;
		$cancel_url = HIKASHOP_LIVE . 'index.php?option=com_hikashop&ctrl=order&task=cancel_order&order_id=' . $order->order_id . $this->url_itemid;

		// Criar PaymentIntent
		$amount   = (int) round($order->cart->full_total->prices[0]->price_value_with_tax * 100);
		$postData = array(
			'amount'                 => $amount,
			'currency'               => 'eur',
			'metadata[order_id]'     => $order->order_id,
			'metadata[order_number]' => $order->order_number,
		);
		foreach ($this->getPaymentMethodTypes() as $i => $type) {
			$postData['payment_method_types[' . $i . ']'] = $type;
		}

		$response = $this->stripeRequest('POST', '/v1/payment_intents', $postData);

		if (empty($response['body']['client_secret'])) {
			$err = isset($response['body']['error']['message']) ? $response['body']['error']['message'] : 'Erro desconhecido';
			$this->app->enqueueMessage('Stripe: ' . $err, 'error');
			return false;
		}

		// Marcar encomenda como pendente
		$this->modifyOrder($order->order_id, $this->payment_params->pending_status, false, false);

		// Guardar dados no payment_params para o template aceder via $this
		$this->payment_params->stripe_publishable_key = $publishableKey;
		$this->payment_params->stripe_client_secret   = $response['body']['client_secret'];
		$this->payment_params->stripe_notify_url      = $notify_url . '&order_id=' . $order->order_id;
		$this->payment_params->stripe_return_url      = $return_url;
		$this->payment_params->stripe_cancel_url      = $cancel_url;
		$this->payment_params->stripe_order_id        = $order->order_id;
		$this->payment_params->stripe_amount_display  = number_format(
			$order->cart->full_total->prices[0]->price_value_with_tax, 2, ',', ' '
		) . ' EUR';

		$this->vars = array(
			'publishable_key' => $publishableKey,
			'client_secret'   => $response['body']['client_secret'],
			'notify_url'      => $this->payment_params->stripe_notify_url,
			'return_url'      => $return_url,
			'order_id'        => $order->order_id,
			'amount_display'  => $this->payment_params->stripe_amount_display,
			'test_mode'       => $this->isTestMode(),
		);

		return $this->showPage('end');
	}

	// -------------------------------------------------------------------------
	// PASSO 2 — Processar resultado (redirect do Stripe ou webhook)
	// -------------------------------------------------------------------------

	public function onPaymentNotification(&$statuses)
	{
		$app = JFactory::getApplication();

		$vars   = array();
		$filter = JFilterInput::getInstance();
		foreach ($_REQUEST as $key => $value) {
			$key        = $filter->clean($key);
			$vars[$key] = $filter->clean($value);
		}

		$orderId         = (int)(isset($vars['order_id'])      ? $vars['order_id']      : 0);
		$paymentIntentId = isset($vars['payment_intent'])      ? trim($vars['payment_intent']) : '';

		// ------------------------------------------------------------------
		// CASO A — Redirect do Stripe após pagamento do cliente
		// ------------------------------------------------------------------
		if (!empty($paymentIntentId) && !empty($orderId)) {

			$dbOrder = $this->getOrder($orderId);
			if (empty($dbOrder)) {
				$app->redirect(HIKASHOP_LIVE . 'index.php?option=com_hikashop');
				return false;
			}

			$this->loadPaymentParams($dbOrder);
			if (empty($this->payment_params)) return false;
			$this->loadOrderData($dbOrder);

			$return_url = HIKASHOP_LIVE . 'index.php?option=com_hikashop&ctrl=checkout&task=after_end&order_id=' . $orderId . $this->url_itemid;
			$p = $this->payment_params;

			// Verificar estado real junto da API Stripe
			$response = $this->stripeRequest('GET', '/v1/payment_intents/' . $paymentIntentId);

			if (!empty($response['body']['status'])) {
				$metaOrderId = isset($response['body']['metadata']['order_id']) ? (int)$response['body']['metadata']['order_id'] : 0;

				if ($metaOrderId !== $orderId) {
					$app->redirect($return_url);
					return false;
				}

				switch ($response['body']['status']) {
					case 'succeeded':
						$this->modifyOrder($orderId, $p->verified_status, true, true);
						break;
					case 'processing':
						$this->modifyOrder($orderId, $p->pending_status, false, false);
						break;
					case 'requires_action':
						$this->modifyOrder($orderId, $p->pending_status, false, false);
						break;
					default:
						$this->modifyOrder($orderId, $p->invalid_status, false, true);
						break;
				}
			}

			$app->redirect($return_url);
			return true;
		}

		// ------------------------------------------------------------------
		// CASO B — Webhook Stripe (assíncrono)
		// ------------------------------------------------------------------
		$payload   = @file_get_contents('php://input');
		$sigHeader = isset($_SERVER['HTTP_STRIPE_SIGNATURE']) ? $_SERVER['HTTP_STRIPE_SIGNATURE'] : '';

		if (empty($payload)) {
			http_response_code(200);
			exit;
		}

		$event = json_decode($payload, true);
		if (empty($event['type'])) {
			http_response_code(400);
			exit;
		}

		$intent   = isset($event['data']['object']) ? $event['data']['object'] : array();
		$wOrderId = isset($intent['metadata']['order_id']) ? (int)$intent['metadata']['order_id'] : 0;

		if (!$wOrderId) {
			http_response_code(200);
			echo json_encode(array('received' => true));
			exit;
		}

		$dbOrder = $this->getOrder($wOrderId);
		$this->loadPaymentParams($dbOrder);
		if (empty($this->payment_params)) { http_response_code(200); exit; }
		$this->loadOrderData($dbOrder);

		// Verificar assinatura com o webhook secret correto (teste ou live)
		$webhookSecret = $this->getWebhookSecret();
		if (!empty($webhookSecret) && !$this->verifyWebhookSignature($payload, $sigHeader, $webhookSecret)) {
			http_response_code(400);
			echo json_encode(array('error' => 'Invalid signature'));
			exit;
		}

		$p = $this->payment_params;
		switch ($event['type']) {
			case 'payment_intent.succeeded':
				$this->modifyOrder($wOrderId, $p->verified_status, true, true);
				break;
			case 'payment_intent.requires_action':
				$this->modifyOrder($wOrderId, $p->pending_status, false, false);
				break;
			case 'payment_intent.payment_failed':
				$this->modifyOrder($wOrderId, $p->invalid_status, false, true);
				break;
		}

		http_response_code(200);
		echo json_encode(array('received' => true));
		exit;
	}

	// -------------------------------------------------------------------------
	// Verificação de assinatura HMAC-SHA256
	// -------------------------------------------------------------------------

	private function verifyWebhookSignature($payload, $sigHeader, $secret)
	{
		$parts = array();
		foreach (explode(',', $sigHeader) as $part) {
			$kv = explode('=', $part, 2);
			if (count($kv) === 2) $parts[$kv[0]][] = $kv[1];
		}
		$timestamp  = isset($parts['t'][0]) ? $parts['t'][0] : null;
		$signatures = isset($parts['v1'])    ? $parts['v1']   : array();
		if (!$timestamp || empty($signatures)) return false;
		if (abs(time() - (int)$timestamp) > 300) return false;
		$expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
		foreach ($signatures as $sig) {
			if (hash_equals($expected, $sig)) return true;
		}
		return false;
	}
}
