# Changelog

Todas as alterações relevantes ao plugin **HikaShop Stripe Payment Plugin** (`plg_hikashoppayment_stripe`).

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-PT/1.1.0/).

## Compatibilidade

| Componente | Estado |
|---|---|
| Joomla 5.x | Testado |
| HikaShop Starter (gratuito) | Testado |
| HikaShop Essential / Business | Não testado |
| Joomla 6.x | Por validar |
| PHP | 8.1+ (cURL ativo) |

> Joomla 6: o código usa classes legadas (`JFactory`, `JText`, `JFilterInput`), como o próprio plugin PayPal do HikaShop. A compatibilidade depende de o HikaShop as manter disponíveis. Validar numa instalação Joomla 6 antes de a declarar.

---

## [1.0.9] - 2026-12-09

### Alterado
- Licença unificada: GNU GPL versão 2 ou posterior, no manifesto, no cabeçalho de `stripe.php` e no novo ficheiro `LICENSE`.
- Autor no manifesto passa a "Rebellica Tech & Media", com `authorUrl` e `copyright`.
- Sem alterações de funcionamento em relação à 1.0.8.

## [1.0.8] - 2026-05-16

### Adicionado
- Idioma do formulário Stripe segue automaticamente o idioma ativo do Joomla (sites multilingues PT/EN/FR/etc.).
- Mapeamento para os 34 idiomas suportados pelo Stripe.js. Idiomas não suportados usam `auto` (idioma do browser).

## [1.0.7] - 2026-05-16

### Alterado
- Textos do Payment Element (cartão, MB WAY, Apple Pay, Revolut Pay, Multibanco) forçados a português (`locale`).

## [1.0.6] - 2026-05-16

### Adicionado
- Webhook Secret separado por ambiente: **Teste** e **Live**.
- Secções visuais no backend (Chaves de Teste, Chaves Live, Métodos, Estados).

### Alterado
- Campo "Cartão" clarificado: inclui Apple Pay e Google Pay quando disponíveis no browser.

### Removido
- Opção separada "Apple Pay / Google Pay" (é o mesmo tipo `card` na API Stripe).

## [1.0.5] - 2026-05-16

### Corrigido
- Formulário de pagamento não aparecia e a encomenda ficava só "criada".
- Template `stripe_end.php` movido para a raiz do plugin, tal como o PayPal.
- Template passa a ler os dados via `$this->payment_params` em vez de variáveis locais.
- Manifesto XML alinhado com o do PayPal; versão e data corretas.
- Adicionado `hikaInput::get()->set('noform', 1)` para evitar um `<form>` extra à volta do Stripe.js.

## [1.0.4] - 2026-05-16

### Alterado
- Fluxo de pagamento reescrito: o retorno do Stripe passa por `onPaymentNotification()`, que confirma o estado do PaymentIntent na API antes de redirecionar para a página de obrigado.
- Verificação de que o PaymentIntent pertence à encomenda.

## [1.0.3] - 2026-05-16

### Adicionado
- **Revolut Pay**.
- Validação do prefixo das chaves (`sk_` / `pk_`) com mensagem de erro clara.

## [1.0.2] - 2026-05-16

### Adicionado
- **Multibanco**: entidade, referência, montante e validade mostrados na própria página, com ligação ao voucher.
- Tratamento do evento de webhook `payment_intent.requires_action`.

## [1.0.1] - 2026-05-16

### Corrigido
- Erro `Attempt to assign property "payment_price_use_tax" on null` ao editar o método no backend.
- Passam a existir as opções de apagar e ordenar métodos.

### Adicionado
- `__construct`, `$pluginConfig`, `$multiple` e `getPaymentDefaultValues()`.

## [1.0.0] - 2026-05-16

### Adicionado
- Versão inicial: Cartão de crédito/débito, MB WAY, Apple Pay, Google Pay e SEPA/IBAN via Stripe Payment Intents.
- Chamadas diretas à API Stripe por cURL, sem SDK nem Composer.
- Verificação de assinatura do webhook (HMAC-SHA256, tolerância de 5 minutos).
- Modo teste/live com chaves separadas.

---

## Notas de instalação

1. Instalar o ZIP em *Extensões → Gerir → Instalar*.
2. Ativar o plugin em *Extensões → Plugins*.
3. Criar o método em *HikaShop → Configuração → Métodos de pagamento*.
4. Registar o webhook no Stripe Dashboard com os eventos `payment_intent.succeeded`, `payment_intent.payment_failed` e `payment_intent.requires_action`.
5. Para Apple Pay: verificar o domínio em *Stripe Dashboard → Settings → Payment methods → Apple Pay*.
