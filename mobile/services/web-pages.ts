import * as WebBrowser from "expo-web-browser";

import { getForgotPasswordUrl, getGuardianApiErrorMessage, getPrivacyPolicyUrl } from "./guardianApi";
import { showMessage } from "./message";

async function openWebPage(title: string, getUrl: () => string): Promise<void> {
  try {
    await WebBrowser.openBrowserAsync(getUrl());
  } catch (error) {
    showMessage(title, getGuardianApiErrorMessage(error));
  }
}

export function openPrivacyPolicy(): Promise<void> {
  return openWebPage("Privacy Policy", getPrivacyPolicyUrl);
}

/** The server's page that emails a link for choosing a new password. */
export function openForgotPassword(): Promise<void> {
  return openWebPage("Forgot Password", getForgotPasswordUrl);
}
