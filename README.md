# Stripe Payment Plugin para HikaShop (Joomla 5)

Plugin de pagamento `plg_hikashoppayment_stripe`, nativo e sem dependências externas (sem SDK, sem Composer).
Usa a API REST do Stripe diretamente via cURL e o Payment Element do Stripe.js.

## Licença
GNU General Public License versão 2 ou posterior — ver [LICENSE](LICENSE).

## Estrutura do repositório
- `src/plg_hikashoppayment_stripe/` — ficheiros do plugin, tal como vão dentro do zip (`stripe.php`, `stripe_end.php`, `stripe.xml`)
- `build.sh` — gera `dist/plg_hikashoppayment_stripe-<versão>.zip` (versão lida de `stripe.xml`)

## Nova versão
1. Alterar a `<version>` em `src/plg_hikashoppayment_stripe/stripe.xml` (e o comentário no topo de `stripe.php`).
2. Acrescentar a entrada em `CHANGELOG.md`.
3. `./build.sh` e instalar o zip de `dist/`.

> As chaves Stripe (publishable, secret, webhook) configuram-se no HikaShop e **nunca** devem ser guardadas neste repositório.

---

## Métodos de pagamento suportados

| Método | Notas |
|---|---|
| Cartão Crédito/Débito | Visa, Mastercard, Amex, etc. Inclui Apple Pay e Google Pay quando o browser os suporta |
| MB WAY | Apenas disponível para contas Stripe Portugal |
| Multibanco | Voucher ATM (Portugal) |
| Revolut Pay | |
| SEPA Debit (IBAN) | Débito direto europeu |

---

## Requisitos

- Joomla 5.x
- HikaShop (qualquer edição, incluindo Starter)
- PHP 8.1+
- cURL ativo no servidor
- Conta Stripe (https://stripe.com)

---

## Instalação

1. `./build.sh` (ou usar o zip anexado à release no GitHub)
2. **Extensions → Install → Upload Package File** e enviar o zip
3. **Extensions → Plugins**, procurar "Stripe" e **ativar** o plugin

## Configurar no HikaShop

1. **HikaShop → Configuration → Payment methods**
2. **New** e escolher **Stripe**
3. Preencher: Modo Teste, chaves de teste e live (publishable, secret e webhook secret de cada ambiente), métodos de pagamento e estados da encomenda.

## Obter as chaves Stripe

1. Entrar em https://dashboard.stripe.com
2. **Developers → API keys**
3. Copiar a **Publishable key** e a **Secret key** (test ou live)


---

## Configurar o Webhook

O webhook é obrigatório para actualização automática do estado das encomendas.

1. No Stripe Dashboard → **Developers → Webhooks → Add endpoint**
2. URL do endpoint:
   ```
   https://o-teu-site.pt/index.php?option=com_hikashop&ctrl=checkout&task=notify&notif_payment=stripe&tmpl=component
   ```
3. Eventos a subscrever:
   - `payment_intent.succeeded`
   - `payment_intent.payment_failed`
   - `payment_intent.requires_action`
4. Copia o **Signing secret** (`whsec_...`) e cola no campo **Webhook Secret** (teste ou live) do plugin

---

## Testar pagamentos

### Cartão de crédito (teste)
| Número | Resultado |
|---|---|
| `4242 4242 4242 4242` | Pagamento aprovado |
| `4000 0000 0000 0002` | Cartão recusado |
| `4000 0025 0000 3155` | Requer autenticação 3D Secure |

- Data de validade: qualquer data futura (ex: 12/34)
- CVC: qualquer 3 dígitos
- Código postal: qualquer valor

### MB WAY (teste)
- Número de telefone: `+351 910 000 000`

### MULTIBANCO (teste)
- Entidade:    21724
- Referência:  123 456 789
- Montante:    25,90 EUR
- Válido até:  23/05/2026 23:59

### SEPA / IBAN (teste)
- IBAN: `DE89370400440532013000`

---

## Estrutura do código

```
stripe.php
├── getSecretKey()          — devolve a chave correta (test/live)
├── getPublishableKey()     — idem para a chave pública
├── stripeRequest()         — HTTP via cURL, sem SDK
├── getPaymentMethodTypes() — converte a configuração do plugin para tipos Stripe
├── onAfterOrderConfirm()   — cria o PaymentIntent e mostra o formulário
├── onPaymentNotification() — processa o webhook Stripe
├── verifyWebhookSignature()— valida a assinatura HMAC-SHA256 do webhook
└── onAfterCheckout()       — verifica o estado ao regressar do Stripe

stripe_end.php (template do HikaShop)
├── Stripe.js v3            — carregado do CDN da Stripe (PCI compliant)
├── Payment Element         — UI automática com todos os métodos
├── locale                  — idioma do Joomla mapeado para o Stripe (fallback "auto")
└── confirmPayment()        — submete e redireciona para o return_url
```

---

## Segurança

- As chaves secretas nunca saem do servidor (só a publishable key vai ao browser)
- O webhook é verificado por assinatura HMAC-SHA256
- Eventos com mais de 5 minutos são rejeitados (replay attack protection)
- O Stripe.js é carregado directamente do CDN da Stripe (requisito PCI DSS)

---

## Notas sobre MB WAY

O MB WAY via Stripe só está disponível para contas Stripe registadas em Portugal.
Se não aparecer no checkout, verifica em **Stripe Dashboard → Settings → Payment methods**
se o MB WAY está activado na tua conta.



---

## Próximos passos
- Workaround via plugin Joomla: intercetar o evento `onAfterCheckout` e manter a sessão ativa
- Personalizar os templates de e-mail
