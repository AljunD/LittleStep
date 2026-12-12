import React from "react";

import { AppDialog } from "./app-dialog";

type PasswordReminderProps = {
  visible: boolean;
  onChangePassword: () => void;
  onRemindLater: () => void;
};

export function PasswordReminder({ visible, onChangePassword, onRemindLater }: PasswordReminderProps) {
  return (
    <AppDialog
      visible={visible}
      icon="lock-closed"
      title="Change your password"
      message="You signed in with the temporary password your child's teacher gave you. For your security, please change it to a password only you know."
      confirmLabel="Change Password"
      confirmIcon="key-outline"
      cancelLabel="Remind me later"
      onConfirm={onChangePassword}
      onCancel={onRemindLater}
    />
  );
}
