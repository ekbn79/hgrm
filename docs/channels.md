# Citizen channels: USSD, SMS and WhatsApp

All three channels share one dialogue engine (`ConversationEngine`) and create cases through `CaseWorkflow`, so cases from any channel look the same to staff. Texts are in `backend/lang/en/bot.php` and `backend/lang/ny/bot.php` (Chichewa); the person can switch language from the menu.

Menu: **1** report a complaint, **2** ask a question, **3** give a suggestion, **4** check my case, **5** change language. Reporting asks for the programme, district, a short description and an optional programme / form number, then confirms and returns a case number. Status checks only work from the phone number that reported the case.

## USSD (Africa's Talking)

1. In the Africa's Talking dashboard create a USSD service code and set the callback URL to
   `https://<your-domain>/api/channels/ussd?token=<CHANNEL_WEBHOOK_TOKEN>`.
2. Set `CHANNEL_WEBHOOK_TOKEN` in `.env` to a long random value (the same one in the URL).
3. The endpoint answers with `CON …` / `END …` as Africa's Talking expects. Ask the mobile network operators to zero-rate the code so it is free for callers.

## Two-way SMS (Africa's Talking)

1. Get a shortcode (ideally toll-free / zero-rated) and set its incoming-message callback to
   `https://<your-domain>/api/channels/sms/inbound?token=<CHANNEL_WEBHOOK_TOKEN>`.
2. Set `SMS_DRIVER=africastalking`, `AT_USERNAME`, `AT_API_KEY` and, if approved, `AT_SENDER_ID`.
3. Anyone can send `HI` to start the menu. A first free-text SMS of 15 characters or more opens a complaint straight away and the reply gives the case number, which suits deaf and hard-of-hearing complainants. Officers' updates and resolution notices are sent back by SMS.

## WhatsApp chatbot (Meta WhatsApp Cloud API)

1. In Meta for Developers create an app with the WhatsApp product and a business phone number.
2. Set `WHATSAPP_DRIVER=meta`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_ACCESS_TOKEN` (a permanent system-user token), `WHATSAPP_APP_SECRET` and a random `WHATSAPP_VERIFY_TOKEN`.
3. Set the webhook URL to `https://<your-domain>/api/channels/whatsapp/webhook` with the same verify token and subscribe to `messages`. Every POST is checked against the `X-Hub-Signature-256` header.
4. Replies outside the 24-hour customer-service window need approved message templates; register templates for "case registered", "case resolved" and "rate our service".

## Testing without a gateway

With `SMS_DRIVER=log` and `WHATSAPP_DRIVER=log` outgoing messages are written to the application log, and every inbound and outbound message is stored in `channel_messages` for audit. `tests/Feature/ChannelsTest.php` shows example requests for each channel.
