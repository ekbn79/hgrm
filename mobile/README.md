# HGRM mobile app

Field-officer app for registering and following up grievances, built with Expo (React Native, TypeScript). Dark, card-based "wallet-style" interface: a balance-style home card with open / overdue / resolved counts and a trend line, a floating tab bar with a central **+** button, and a five-step case wizard.

## Features

- Sign in with the same account as the web portal; offline sign-in after one online sign-in on the phone.
- Register cases offline (with GPS and photos), add actions, move cases through the workflow.
- Encrypted local database (SQLCipher, key kept in the device keystore) and an outbox that syncs automatically when the phone is back online; failed items can be retried or discarded from **Profile**.
- Alerts list and push notifications.
- Signing out is blocked while unsynced work exists, and wipes local data.

## Run

```bash
npm ci
EXPO_PUBLIC_API_URL=https://hgrm.example.mw/api npx expo start   # or http://<lan-ip>:8000/api in development
npm run typecheck
```

## Build for devices

```bash
npm i -g eas-cli
eas init                       # links the project and adds the projectId used for push notifications
eas build -p android --profile production
```

Set `EXPO_PUBLIC_API_URL` in the EAS build profile's `env`. On the server, set `EXPO_PUSH_ENABLED=true` (and `EXPO_ACCESS_TOKEN` if push security is enabled) to send push alerts.
