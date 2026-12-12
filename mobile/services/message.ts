import { Alert, Platform } from "react-native";

/** Alert.alert shows nothing on the web, so the browser's own message box is used there. */
export function showMessage(title: string, message: string): void {
  if (Platform.OS === "web") {
    window.alert(`${title}\n\n${message}`);
  } else {
    Alert.alert(title, message);
  }
}
