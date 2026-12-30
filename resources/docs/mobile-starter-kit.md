The fastest way to a phone app with Fancy Dev Kit. The mobile starter kit is an [Expo](https://expo.dev) app for iOS and Android built on [`react-native-fancy`](/packages/react-native-fancy), and it works with any backend. The app you get is yours to change; it is not a dependency.

## Create the app

```bash
npx create-expo-app@latest my-app --template https://github.com/Particle-Academy/fancy-mobile-starter-kit
cd my-app
npm run android
```

`npm run ios` does the same on a Mac. You need Node 22.13 or newer and what [Expo asks for](https://docs.expo.dev/get-started/set-up-your-environment/): an emulator, a simulator, or the Expo Go app on your phone.

The command names the app after its folder. Its identifiers start with `com.example`: change that in `app.json` before you put the app in a store, because it cannot be changed afterwards.

## What's inside

- **Four tabs** with expo-router: Home, a list with a detail screen, a form, and Settings.
- **Light, dark, or the same as the phone**, and one file for your colours: `src/theme/brand.ts`.
- **A list** with pull to refresh, a filter, and its loading, empty and error states.
- **A form** that checks what is filled in, shows the server's errors at their fields and stays clear of the keyboard.
- **A small API client** with a timeout and readable errors. A release build talks https only.
- **An example backend**, one Node file for development. `npm run android` starts it for you.
- **All words in one file**, `src/labels.ts`, ready for a translation.
- **Tests** for all of this: `npm test`.

Not in it: sign-in, notifications, chat, and publishing to the stores.

## Connect your backend

The app talks to an ordinary JSON API, so Laravel, Node, Python or anything else can serve it. The app's own `AGENTS.md` describes the requests it makes, how to set the address, and what never belongs in an app, such as secret keys.

## Components

The screens use `Text`, `Button`, `Input`, `Textarea`, `List`, `Card`, `Sheet` and `Icon` from `@particle-academy/react-native-fancy`. Their names, props and theme tokens follow react-fancy, the web package. The web packages themselves do not run in a React Native app.

## Next steps

- Making a web app fit a phone instead? See [Mobile & responsive](/docs/mobile).
- Need the server side? See the [Laravel starter kit](/docs/starter-kit).
