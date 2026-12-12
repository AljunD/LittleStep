import React, { useState } from "react";
import { useNavigation } from "@react-navigation/native";

import { AppDialog } from "../components/app-dialog";
import { logoutGuardian } from "../services/guardianApi";

/** Log out, after asking. Render `logoutDialog` in the screen and call `askToLogOut` from its button. */
export function useLogout() {
  const navigation = useNavigation<any>();
  const [asking, setAsking] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);

  const logOut = async () => {
    setLoggingOut(true);
    // The sign-in is removed from this device even if the server can't be reached.
    await logoutGuardian().catch(() => undefined);
    setAsking(false);
    navigation.reset({ index: 0, routes: [{ name: "Login" }] });
  };

  return {
    askToLogOut: () => setAsking(true),
    logoutDialog: (
      <AppDialog
        visible={asking}
        icon="log-out-outline"
        title="Log out?"
        message="You will need your email and password to log in again."
        confirmLabel="Log Out"
        busyLabel={loggingOut ? "Logging out..." : null}
        danger
        onConfirm={() => void logOut()}
        onCancel={() => setAsking(false)}
      />
    ),
  };
}
