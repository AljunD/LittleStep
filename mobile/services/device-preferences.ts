import { Platform } from "react-native";
import * as SecureStore from "expo-secure-store";

const INTRO_SEEN_KEY = "littlestep.intro-seen";

export async function readDevicePreference(key: string): Promise<string | null> {
  try {
    return Platform.OS === "web"
      ? globalThis.localStorage?.getItem(key) ?? null
      : await SecureStore.getItemAsync(key);
  } catch {
    return null;
  }
}

export async function writeDevicePreference(key: string, value: string): Promise<boolean> {
  try {
    if (Platform.OS === "web") {
      globalThis.localStorage?.setItem(key, value);
    } else {
      await SecureStore.setItemAsync(key, value);
    }
    return true;
  } catch {
    return false;
  }
}

/** The Welcome pages are for the first launch only. */
export async function hasSeenIntro(): Promise<boolean> {
  return await readDevicePreference(INTRO_SEEN_KEY) === "1";
}

export function markIntroSeen(): void {
  void writeDevicePreference(INTRO_SEEN_KEY, "1");
}
