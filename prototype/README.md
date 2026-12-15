# HGRM MIS clickable prototype

A static, click-through prototype with made-up sample data. It needs no server and saves nothing.

- `index.html`: the start page, with the mobile app shown in a phone frame.
- `portal/`: the staff portal. These are snapshots of the real Laravel pages, taken as a call-centre supervisor (admin screens as the administrator). Links between captured pages work. Forms show a note instead of saving.
- `app/`: the Expo web build of the field app. Tap "Explore with sample data".
- `channels/`: USSD, SMS and WhatsApp simulators. They use the bot texts from `backend/lang/{en,ny}/bot.php`.

The **Prototype on GitHub Pages** workflow publishes this folder. To refresh the portal snapshots, run the app with demo data and capture the pages again.
