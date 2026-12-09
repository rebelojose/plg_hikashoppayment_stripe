# Changelog — Stripe Payment Plugin para HikaShop

## 1.0.8 — 2026-05-18
- **Idioma do Stripe automático:** o formulário de pagamento passa a usar o idioma do Joomla (34 idiomas suportados pelo Stripe), com `auto` como alternativa quando o idioma não é suportado.

## 1.0.7 — 2026-05-18
- Formulário de pagamento do Stripe (Stripe.js e Payment Element) em português (`pt-PT`).

## 1.0.6 — 2026-05-16
- **Webhook secret separado por ambiente:** campos *Webhook Secret Teste* e *Webhook Secret Live*; o plugin usa o do modo ativo para validar a assinatura.
- Configuração organizada por secções: Chaves de Teste, Chaves Live, Métodos de Pagamento, Estados da Encomenda e URL do Webhook (com instruções para o registar no Stripe Dashboard).
- O campo *Cartão de Crédito / Débito* passa a indicar que inclui Apple Pay e Google Pay; a opção separada "Apple Pay / Google Pay" foi removida (na API Stripe são o mesmo tipo `card`).
- Mensagem de chave inválida indica o prefixo esperado para o modo ativo (`sk_test_`/`pk_test_` ou `sk_live_`/`pk_live_`).

## 1.0.0 – 1.0.5 — 2026-05-14 a 2026-05-16
Primeiras versões: plugin nativo sem SDK, com Cartão, Apple Pay, Google Pay, MB WAY, Multibanco, Revolut Pay e SEPA,
webhook com verificação HMAC-SHA256, e correções de compatibilidade com o HikaShop (template `stripe_end.php`,
parâmetros lidos de `$this->payment_params`, manifesto `version="2.5"` e `noform`), seguindo a estrutura do plugin PayPal do HikaShop.
