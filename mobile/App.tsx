
import React, { useEffect, useState } from "react";
import { Platform } from "react-native";
import {
  DarkTheme,
  DefaultTheme,
  getStateFromPath,
  LinkingOptions,
  NavigationContainer,
  ParamListBase,
  useNavigationContainerRef,
} from "@react-navigation/native";
import { createStackNavigator } from "@react-navigation/stack";
import * as Linking from "expo-linking";
import { SafeAreaProvider } from "react-native-safe-area-context";

import { DarkColors } from "./constants/theme";
import { AppThemeProvider, useAppTheme } from "./hooks/use-app-theme";
import { useBrowserBack } from "./hooks/use-browser-back";
import { hasSeenIntro } from "./services/device-preferences";
import { hasGuardianSession, restoreGuardianSession } from "./services/guardianApi";
import SplashScreen from "./screens/SplashScreen";
import WelcomeScreen from "./screens/WelcomeScreen";
import LoginScreen from "./screens/LoginScreen";
import SelectStudentScreen from "./screens/SelectStudentScreen";
import DashboardScreen from "./screens/DashboardScreen";
import ECCDChecklistScreen from "./screens/ECCDChecklistScreen";
import DomainScreen from "./screens/DomainScreen";
import InsightsScreen from "./screens/InsightsScreen";
import ProfileScreen from "./screens/profile/ProfileScreen";
import PersonalInformationScreen from "./screens/profile/PersonalInformationScreen";
import ChildDetailsScreen from "./screens/ChildDetailsScreen";
import GuardianDetailsScreen from "./screens/GuardianDetailsScreen";
import DisplayScreen from "./screens/DisplayScreen";
import LanguageScreen from "./screens/profile/LanguageScreen";
import ContactUsScreen from "./screens/profile/ContactUsScreen";
import NotificationScreen from "./screens/profile/NotificationScreen";
import ChangePasswordScreen from "./screens/profile/ChangePasswordScreen";

const Stack = createStackNavigator();

// Keep the branded splash up long enough to read, even when the session restores instantly.
const MIN_SPLASH_MS = 1600;

const navigationDarkTheme = {
  ...DarkTheme,
  colors: {
    ...DarkTheme.colors,
    primary: DarkColors.accent,
    background: DarkColors.background,
    card: DarkColors.surface,
    text: DarkColors.text,
    border: DarkColors.border,
  },
};

const linking: LinkingOptions<ParamListBase> = {
  prefixes: [Linking.createURL("/"), "littlestep://"],
  config: {
    screens: {
      Login: "login",
    },
  },
  getStateFromPath(path, options) {
    if (hasGuardianSession()) {
      return undefined;
    }

    const state = getStateFromPath(path, options);
    const route = state?.routes.length === 1 ? state.routes[0] : undefined;
    if (route?.name !== "Login") {
      return undefined;
    }

    const verified = (route.params as Record<string, unknown> | undefined)?.verified === "1";
    return { routes: [{ name: "Login", params: verified ? { verified: true } : {} }] };
  },
};

async function findInitialRoute(): Promise<string> {
  // When the saved sign-in can't be checked, e.g. offline, Select Student shows the problem and a "Try again" button.
  await restoreGuardianSession().catch(() => null);

  if (hasGuardianSession()) {
    return "SelectStudent";
  }

  return await hasSeenIntro() ? "Login" : "Start";
}

export default function App() {
  return (
    <SafeAreaProvider>
      <AppThemeProvider>
        <AppNavigator />
      </AppThemeProvider>
    </SafeAreaProvider>
  );
}

function AppNavigator() {
  const { isDark } = useAppTheme();
  const [initialRoute, setInitialRoute] = useState<string | null>(null);
  const navigationRef = useNavigationContainerRef<ParamListBase>();
  const matchBrowserHistory = useBrowserBack(navigationRef);

  useEffect(() => {
    let isMounted = true;
    const splashShown = new Promise((resolve) => setTimeout(resolve, MIN_SPLASH_MS));

    void Promise.all([findInitialRoute(), splashShown]).then(([route]) => {
      if (isMounted) {
        setInitialRoute(route);
      }
    });

    return () => {
      isMounted = false;
    };
  }, []);

  if (initialRoute === null) {
    return <SplashScreen />;
  }

  return (
    <NavigationContainer
      ref={navigationRef}
      theme={isDark ? navigationDarkTheme : DefaultTheme}
      linking={Platform.OS === "web" ? undefined : linking}
      documentTitle={{ enabled: false }}
      onReady={matchBrowserHistory}
      onStateChange={matchBrowserHistory}
    >
      <Stack.Navigator
        initialRouteName={initialRoute}
        // flex: 1 keeps each screen as tall as the window; without it, screens can't scroll on the web.
        screenOptions={{ headerShown: false, cardStyle: { flex: 1 } }}
      >
        <Stack.Screen
          name="Start"
          component={SplashScreen}
          options={{ animation: "fade" }}
        />

        <Stack.Screen
          name="Welcome"
          component={WelcomeScreen}
        />

        <Stack.Screen
          name="Login"
          component={LoginScreen}
        />

        <Stack.Screen
          name="SelectStudent"
          component={SelectStudentScreen}
        />

        <Stack.Screen
          name="Dashboard"
          component={DashboardScreen}
        />

        <Stack.Screen
          name="ECCDChecklist"
          component={ECCDChecklistScreen}
        />

        <Stack.Screen
          name="Domain"
          component={DomainScreen}
        />

        <Stack.Screen
          name="Insights"
          component={InsightsScreen}
        />

        <Stack.Screen
          name="Profile"
          component={ProfileScreen}
        />
        <Stack.Screen
          name="PersonalInformation"
          component={PersonalInformationScreen}
          options={{ headerShown: false }}
        />

        <Stack.Screen
          name="ChildDetails"
          component={ChildDetailsScreen}
          options={{ headerShown: false }}
        />

        <Stack.Screen
          name="GuardianDetails"
          component={GuardianDetailsScreen}
          options={{ headerShown: false }}
        />
        <Stack.Screen
          name="Display"
          component={DisplayScreen}
          options={{ headerShown: false }}
        />
        <Stack.Screen
          name="Language"
          component={LanguageScreen}
          options={{ headerShown: false }}
        />
        <Stack.Screen
          name="ContactUs"
          component={ContactUsScreen}
        />
        <Stack.Screen
          name="Notifications"
          component={NotificationScreen}
        />
        <Stack.Screen
          name="ChangePassword"
          component={ChangePasswordScreen}
        />
      </Stack.Navigator>
    </NavigationContainer>
  );
}
