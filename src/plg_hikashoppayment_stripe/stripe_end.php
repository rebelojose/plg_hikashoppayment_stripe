<?php
/**
 * stripe_end.php — Template do formulário de pagamento Stripe
 *
 * Corre no contexto do objeto $this (hikashopPaymentPlugin).
 * Variáveis disponíveis:
 *   $this->payment_params->stripe_publishable_key
 *   $this->payment_params->stripe_client_secret
 *   $this->payment_params->stripe_notify_url
 *   $this->payment_params->stripe_return_url
 *   $this->payment_params->stripe_order_id
 *   $this->payment_params->stripe_amount_display
 *   $this->payment_params->test_mode
 *   $this->vars  (array com os mesmos dados, para compatibilidade)
 */
defined('_JEXEC') or defined('ABSPATH') or die('Restricted access');

$publishable_key = isset($this->payment_params->stripe_publishable_key) ? $this->payment_params->stripe_publishable_key : '';
$client_secret   = isset($this->payment_params->stripe_client_secret)   ? $this->payment_params->stripe_client_secret   : '';
$notify_url      = isset($this->payment_params->stripe_notify_url)      ? $this->payment_params->stripe_notify_url      : '';
$return_url      = isset($this->payment_params->stripe_return_url)      ? $this->payment_params->stripe_return_url      : '';
$order_id        = isset($this->payment_params->stripe_order_id)        ? $this->payment_params->stripe_order_id        : 0;
$amount_display  = isset($this->payment_params->stripe_amount_display)  ? $this->payment_params->stripe_amount_display  : '';
$test_mode       = !empty($this->payment_params->test_mode);

// Fallback para $this->vars se payment_params não tiver os dados
if (empty($publishable_key) && !empty($this->vars['publishable_key'])) {
	$publishable_key = $this->vars['publishable_key'];
	$client_secret   = $this->vars['client_secret'];
	$notify_url      = $this->vars['notify_url'];
	$return_url      = $this->vars['return_url'];
	$order_id        = $this->vars['order_id'];
	$amount_display  = $this->vars['amount_display'];
	$test_mode       = !empty($this->vars['test_mode']);
}

if (empty($publishable_key) || empty($client_secret)) {
	echo '<div style="color:#c0392b;padding:12px 16px;border:1px solid #c0392b;border-radius:6px;margin:12px 0;">'
		. '<strong>Erro Stripe:</strong> Chaves API em falta. Verifica a configuração do método de pagamento em HikaShop &rsaquo; Configuração &rsaquo; Métodos de pagamento.'
		. '</div>';
	return;
}

// Detetar idioma do Joomla e mapear para locale do Stripe
// Stripe suporta: auto, bg, cs, da, de, el, en, es, et, fi, fil, fr, hr, hu, id, it, ja, ko, lt, lv, ms, mt, nb, nl, pl, pt, pt-BR, ro, ru, sk, sl, sv, th, tr, vi, zh
$joomla_lang    = substr(JFactory::getLanguage()->getTag(), 0, 2); // ex: "pt", "en", "fr"
$stripe_locales = array(
    "pt" => "pt", "en" => "en", "fr" => "fr", "de" => "de", "es" => "es",
    "it" => "it", "nl" => "nl", "pl" => "pl", "ro" => "ro", "ru" => "ru",
    "sv" => "sv", "da" => "da", "fi" => "fi", "nb" => "nb", "cs" => "cs",
    "sk" => "sk", "hu" => "hu", "hr" => "hr", "sl" => "sl", "bg" => "bg",
    "el" => "el", "et" => "et", "lv" => "lv", "lt" => "lt", "tr" => "tr",
    "ja" => "ja", "ko" => "ko", "zh" => "zh", "th" => "th", "vi" => "vi",
    "id" => "id", "ms" => "ms", "mt" => "mt", "fil" => "fil",
);
$stripe_locale = isset($stripe_locales[$joomla_lang]) ? $stripe_locales[$joomla_lang] : "auto";

hikaInput::get()->set('noform', 1);
?>

<?php if ($test_mode): ?>
<div style="background:#fff3cd;border:1px solid #ffc107;padding:10px 14px;border-radius:6px;margin-bottom:16px;font-size:13px;line-height:1.7;">
	⚠️ <strong>Modo de teste ativo.</strong><br>
	Cartão: <code>4242 4242 4242 4242</code> · CVC: qualquer 3 dígitos · Data: qualquer futura<br>
	MB WAY: <code>+351 910 000 000</code><br>
	Multibanco (teste): qualquer email
</div>
<?php endif; ?>

<div id="hikashop_stripe_end" style="max-width:540px;margin:0 auto;font-family:system-ui,sans-serif;color:#30313d;">

	<p style="margin:0 0 16px;font-size:15px;">
		Total a pagar: <strong><?php echo htmlspecialchars($amount_display); ?></strong>
	</p>

	<!-- Formulário de pagamento Stripe -->
	<div id="hikashop_stripe_form">
		<div id="payment-element" style="margin-bottom:20px;min-height:64px;"></div>

		<div id="hikashop_stripe_message"
			 style="display:none;padding:10px 14px;border-radius:6px;margin-bottom:16px;font-size:14px;">
		</div>

		<button id="hikashop_stripe_btn" type="button" style="
			width:100%;padding:14px;background:#635bff;color:#fff;
			border:none;border-radius:6px;font-size:16px;font-weight:600;
			cursor:pointer;transition:background .2s;">
			<span id="hikashop_stripe_btn_text"><?php echo JText::_('PAY_NOW'); ?></span>
			<span id="hikashop_stripe_btn_spinner" style="display:none;">A processar…</span>
		</button>
	</div>

	<!-- Voucher Multibanco (aparece inline após confirmação) -->
	<div id="hikashop_stripe_multibanco" style="display:none;">
		<div style="background:#f0fff4;border:2px solid #38a169;border-radius:8px;padding:20px;">
			<h3 style="margin:0 0 12px;color:#276749;font-size:18px;">🏦 Dados para pagamento Multibanco</h3>
			<p style="margin:0 0 16px;font-size:14px;color:#555;">
				Utilize estes dados no homebanking ou num ATM para completar o pagamento:
			</p>
			<table style="width:100%;border-collapse:collapse;font-size:15px;">
				<tr style="border-bottom:1px solid #c6f6d5;">
					<td style="padding:10px 8px;color:#666;font-size:13px;width:35%;">Entidade</td>
					<td id="mb_entity" style="padding:10px 8px;font-weight:700;font-size:22px;letter-spacing:4px;color:#276749;font-family:monospace;">—</td>
				</tr>
				<tr style="border-bottom:1px solid #c6f6d5;">
					<td style="padding:10px 8px;color:#666;font-size:13px;">Referência</td>
					<td id="mb_reference" style="padding:10px 8px;font-weight:700;font-size:22px;letter-spacing:4px;color:#276749;font-family:monospace;">—</td>
				</tr>
				<tr style="border-bottom:1px solid #c6f6d5;">
					<td style="padding:10px 8px;color:#666;font-size:13px;">Montante</td>
					<td style="padding:10px 8px;font-weight:700;"><?php echo htmlspecialchars($amount_display); ?></td>
				</tr>
				<tr>
					<td style="padding:10px 8px;color:#666;font-size:13px;">Válido até</td>
					<td id="mb_expires" style="padding:10px 8px;">—</td>
				</tr>
			</table>
			<div id="mb_voucher_wrap" style="margin-top:14px;display:none;">
				<a id="mb_voucher_link" href="#" target="_blank"
				   style="display:inline-block;padding:10px 18px;background:#276749;color:#fff;
						  border-radius:6px;text-decoration:none;font-size:14px;font-weight:600;">
					📄 Ver / Imprimir voucher
				</a>
			</div>
			<p style="margin:16px 0 0;font-size:13px;color:#718096;background:#ebf8ff;border:1px solid #bee3f8;padding:10px;border-radius:4px;">
				ℹ️ A confirmação pode demorar até 3 dias úteis após o pagamento no ATM ou homebanking.
				A encomenda será atualizada automaticamente.
			</p>
		</div>
		<div style="margin-top:16px;text-align:center;">
			<a href="<?php echo htmlspecialchars($return_url); ?>"
			   style="color:#635bff;font-size:14px;text-decoration:none;">
				← Ver encomenda
			</a>
		</div>
	</div>

</div>

<!-- Stripe.js CDN oficial (obrigatório para conformidade PCI) -->
<script src="https://js.stripe.com/v3/"></script>
<script type="text/javascript">
(function () {
	var PK         = <?php echo json_encode($publishable_key); ?>;
	var STRIPE_LOCALE = <?php echo json_encode($stripe_locale); ?>;
	var CS         = <?php echo json_encode($client_secret); ?>;
	var NOTIFY_URL = <?php echo json_encode($notify_url); ?>;
	var RETURN_URL = <?php echo json_encode($return_url); ?>;

	var stripe   = Stripe(PK, { locale: STRIPE_LOCALE });
	var elements = stripe.elements({
		clientSecret: CS,
		locale: STRIPE_LOCALE,
		appearance: {
			theme: 'stripe',
			variables: {
				colorPrimary:    '#635bff',
				colorBackground: '#ffffff',
				colorText:       '#30313d',
				colorDanger:     '#c0392b',
				fontFamily:      'system-ui, -apple-system, sans-serif',
				borderRadius:    '6px',
			},
		},
	});

	var paymentElement = elements.create('payment', {
		layout: { type: 'tabs', defaultCollapsed: false },
	});
	paymentElement.mount('#payment-element');

	var btn     = document.getElementById('hikashop_stripe_btn');
	var btnText = document.getElementById('hikashop_stripe_btn_text');
	var spinner = document.getElementById('hikashop_stripe_btn_spinner');

	btn.addEventListener('click', async function () {
		setLoading(true);

		var result = await stripe.confirmPayment({
			elements: elements,
			confirmParams: {
				return_url: NOTIFY_URL,
			},
			redirect: 'if_required',
		});

		var error  = result.error;
		var intent = result.paymentIntent;

		if (error) {
			var msg = (error.type === 'card_error' || error.type === 'validation_error')
				? error.message
				: 'Ocorreu um erro inesperado. Por favor tente novamente.';
			showMsg(msg, 'error');
			setLoading(false);
			return;
		}

		if (intent) {
			if (intent.status === 'succeeded') {
				window.location.href = NOTIFY_URL + '&payment_intent=' + intent.id + '&redirect_status=succeeded';
				return;
			}
			if (intent.status === 'requires_action') {
				var na = intent.next_action || {};
				if (na.type === 'multibanco_display_details') {
					showMultibanco(na.multibanco_display_details, intent.id);
					setLoading(false);
					return;
				}
			}
			if (intent.status === 'processing') {
				showMsg('✅ Pedido enviado! Aguardamos confirmação bancária. Será notificado assim que o pagamento for processado.', 'info');
				setLoading(false);
				setTimeout(function () {
					window.location.href = NOTIFY_URL + '&payment_intent=' + intent.id + '&redirect_status=processing';
				}, 4000);
				return;
			}
		}

		window.location.href = NOTIFY_URL;
	});

	function showMultibanco(d, intentId) {
		document.getElementById('hikashop_stripe_form').style.display       = 'none';
		document.getElementById('hikashop_stripe_multibanco').style.display = 'block';
		if (d.entity)    document.getElementById('mb_entity').textContent    = d.entity;
		if (d.reference) {
			var ref = d.reference.toString().replace(/\s/g, '').replace(/(\d{3})(?=\d)/g, '$1 ');
			document.getElementById('mb_reference').textContent = ref;
		}
		if (d.expires_at) {
			var dt = new Date(d.expires_at * 1000);
			document.getElementById('mb_expires').textContent =
				dt.toLocaleDateString('pt-PT') + ' às ' +
				dt.toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit' });
		}
		if (d.hosted_voucher_url) {
			document.getElementById('mb_voucher_link').href = d.hosted_voucher_url;
			document.getElementById('mb_voucher_wrap').style.display = 'block';
		}
		// Notificar HikaShop em background
		fetch(NOTIFY_URL + '&payment_intent=' + intentId + '&redirect_status=requires_action', { mode: 'no-cors' });
	}

	function setLoading(on) {
		btn.disabled           = on;
		btnText.style.display  = on ? 'none'   : 'inline';
		spinner.style.display  = on ? 'inline' : 'none';
	}

	function showMsg(text, type) {
		var box = document.getElementById('hikashop_stripe_message');
		box.innerHTML = text;
		if (type === 'error') {
			box.style.cssText = 'display:block;padding:10px 14px;border-radius:6px;margin-bottom:16px;font-size:14px;color:#c0392b;background:#fdecea;border:1px solid #e74c3c;';
			setTimeout(function () { box.style.display = 'none'; }, 8000);
		} else {
			box.style.cssText = 'display:block;padding:10px 14px;border-radius:6px;margin-bottom:16px;font-size:14px;color:#276749;background:#f0fff4;border:1px solid #38a169;';
		}
	}

	btn.addEventListener('mouseover', function () { if (!btn.disabled) btn.style.background = '#4f46e5'; });
	btn.addEventListener('mouseout',  function () { if (!btn.disabled) btn.style.background = '#635bff'; });
})();
</script>
