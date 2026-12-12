import React from "react";
import { ActivityIndicator, Modal, Platform, StyleSheet, Text, TouchableOpacity, View } from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";

import { DarkColors, Layout } from "../constants/theme";
import { useAppTheme } from "../hooks/use-app-theme";

type IconName = React.ComponentProps<typeof Ionicons>["name"];

type AppDialogProps = {
  visible: boolean;
  icon: IconName;
  title: string;
  message: string;
  confirmLabel: string;
  confirmIcon?: IconName;
  cancelLabel?: string;
  danger?: boolean;
  // Set while the confirmed action runs, e.g. "Logging out...".
  busyLabel?: string | null;
  onConfirm: () => void;
  onCancel: () => void;
};

/** A pop-up with a question and two buttons. Unlike Alert.alert, it also works on the web. */
export function AppDialog({
  visible,
  icon,
  title,
  message,
  confirmLabel,
  confirmIcon,
  cancelLabel = "Cancel",
  danger = false,
  busyLabel = null,
  onConfirm,
  onCancel,
}: AppDialogProps) {
  const { isDark } = useAppTheme();
  const busy = busyLabel !== null;
  const accent = danger
    ? isDark ? DarkColors.danger : "#B42318"
    : isDark ? DarkColors.accent : "#0BA8BD";

  return (
    <Modal
      visible={visible}
      transparent
      animationType="fade"
      statusBarTranslucent
      onRequestClose={busy ? undefined : onCancel}
    >
      <View style={styles.backdrop}>
        <View
          style={[styles.card, isDark && darkStyles.card]}
          accessibilityRole="alert"
          accessibilityViewIsModal
        >
          <View
            style={[
              styles.iconCircle,
              danger && styles.iconCircleDanger,
              isDark && darkStyles.iconCircle,
              danger && isDark && darkStyles.iconCircleDanger,
            ]}
          >
            <Ionicons name={icon} size={26} color={accent} />
          </View>

          <Text style={[styles.title, isDark && darkStyles.text]}>{title}</Text>
          <Text style={[styles.message, isDark && darkStyles.mutedText]}>{message}</Text>

          <TouchableOpacity
            style={[styles.primaryButton, danger && styles.primaryButtonDanger, busy && styles.buttonBusy]}
            activeOpacity={0.85}
            disabled={busy}
            accessibilityRole="button"
            onPress={onConfirm}
          >
            {busy ? (
              <ActivityIndicator color="#FFFFFF" size="small" />
            ) : confirmIcon ? (
              <Ionicons name={confirmIcon} size={17} color="#FFFFFF" />
            ) : null}
            <Text style={styles.primaryButtonText}>{busyLabel ?? confirmLabel}</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.secondaryButton}
            activeOpacity={0.7}
            disabled={busy}
            accessibilityRole="button"
            onPress={onCancel}
          >
            <Text style={[styles.secondaryButtonText, isDark && darkStyles.mutedText]}>{cancelLabel}</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    padding: 24,
    backgroundColor: "rgba(16, 24, 22, 0.55)",
  },
  card: {
    width: "100%",
    maxWidth: Layout.maxFormWidth,
    alignItems: "center",
    backgroundColor: "#FFFFFF",
    borderRadius: 20,
    paddingHorizontal: 22,
    paddingTop: 26,
    paddingBottom: 14,
    ...Platform.select({
      web: { boxShadow: "0px 8px 24px rgba(0, 0, 0, 0.18)" },
      default: {
        shadowColor: "#000",
        shadowOffset: { width: 0, height: 8 },
        shadowOpacity: 0.18,
        shadowRadius: 24,
        elevation: 10,
      },
    }),
  },
  iconCircle: {
    width: 56,
    height: 56,
    borderRadius: 28,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#E6F7F9",
    marginBottom: 14,
  },
  iconCircleDanger: {
    backgroundColor: "#FEF3F2",
  },
  title: {
    fontSize: 18,
    fontWeight: "800",
    color: "#263447",
    marginBottom: 8,
    textAlign: "center",
  },
  message: {
    fontSize: 14,
    lineHeight: 20,
    color: "#5F6B70",
    textAlign: "center",
    marginBottom: 20,
  },
  primaryButton: {
    width: "100%",
    height: 47,
    borderRadius: 25,
    backgroundColor: "#0BA8BD",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  primaryButtonDanger: {
    backgroundColor: "#B42318",
  },
  buttonBusy: {
    opacity: 0.7,
  },
  primaryButtonText: {
    color: "#FFFFFF",
    fontSize: 15,
    fontWeight: "800",
  },
  secondaryButton: {
    width: "100%",
    height: 44,
    marginTop: 6,
    alignItems: "center",
    justifyContent: "center",
  },
  secondaryButtonText: {
    color: "#5F6B70",
    fontSize: 14,
    fontWeight: "700",
  },
});

const darkStyles = StyleSheet.create({
  card: {
    backgroundColor: DarkColors.surface,
  },
  iconCircle: {
    backgroundColor: DarkColors.selected,
  },
  iconCircleDanger: {
    backgroundColor: "rgba(240, 68, 56, 0.16)",
  },
  text: {
    color: DarkColors.text,
  },
  mutedText: {
    color: DarkColors.textMuted,
  },
});
