import React from "react";
import {
  ActivityIndicator,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";
import { DarkColors } from "../constants/theme";
import { useAppTheme } from "../hooks/use-app-theme";

export function LoadingState({ message = "Loading..." }: { message?: string }) {
  const { isDark } = useAppTheme();

  return (
    <View style={styles.box}>
      <ActivityIndicator color="#0BA8BD" />
      <Text style={[styles.message, isDark && darkStyles.mutedText]}>{message}</Text>
    </View>
  );
}

export function ErrorState({ message, onRetry }: { message: string; onRetry: () => void }) {
  const { isDark } = useAppTheme();

  return (
    <View style={styles.box}>
      <Ionicons
        name="cloud-offline-outline"
        size={36}
        color={isDark ? DarkColors.textMuted : "#8A9692"}
      />
      <Text accessibilityRole="alert" style={[styles.error, isDark && darkStyles.danger]}>
        {message}
      </Text>
      <TouchableOpacity
        style={styles.retryButton}
        activeOpacity={0.8}
        accessibilityRole="button"
        onPress={onRetry}
      >
        <Text style={styles.retryText}>Try again</Text>
      </TouchableOpacity>
    </View>
  );
}

/** Above what is already on screen, when getting the newest version of it failed. */
export function RefreshNotice({ message, onRetry }: { message: string | null; onRetry: () => void }) {
  const { isDark } = useAppTheme();

  if (message === null) {
    return null;
  }

  return (
    <View style={[styles.notice, isDark && darkStyles.notice]}>
      <Ionicons name="cloud-offline-outline" size={18} color={isDark ? "#F5C76B" : "#8A6D1F"} />
      <View style={styles.noticeBody}>
        <Text accessibilityRole="alert" style={[styles.noticeText, isDark && darkStyles.text]}>
          This may be out of date. {message}
        </Text>
        <TouchableOpacity style={styles.noticeButton} accessibilityRole="button" onPress={onRetry}>
          <Text style={[styles.noticeLink, isDark && darkStyles.accentText]}>Try again</Text>
        </TouchableOpacity>
      </View>
    </View>
  );
}

export function EmptyState({
  icon,
  title,
  message,
}: {
  icon: React.ComponentProps<typeof Ionicons>["name"];
  title: string;
  message: string;
}) {
  const { isDark } = useAppTheme();

  return (
    <View style={[styles.emptyCard, isDark && darkStyles.card]}>
      <View style={[styles.emptyIcon, isDark && darkStyles.surfaceMuted]}>
        <Ionicons name={icon} size={30} color={isDark ? DarkColors.icon : "#365C55"} />
      </View>
      <Text style={[styles.emptyTitle, isDark && darkStyles.text]}>{title}</Text>
      <Text style={[styles.message, styles.centered, isDark && darkStyles.mutedText]}>{message}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    alignItems: "center",
    justifyContent: "center",
    paddingVertical: 40,
    paddingHorizontal: 24,
    gap: 12,
  },

  message: {
    fontSize: 13,
    lineHeight: 19,
    color: "#66756F",
  },

  centered: {
    textAlign: "center",
  },

  error: {
    color: "#B42318",
    fontSize: 13,
    lineHeight: 19,
    textAlign: "center",
  },

  retryButton: {
    backgroundColor: "#0BA8BD",
    borderRadius: 20,
    paddingHorizontal: 22,
    paddingVertical: 10,
  },

  retryText: {
    color: "#FFFFFF",
    fontSize: 13,
    fontWeight: "700",
  },

  notice: {
    flexDirection: "row",
    gap: 9,
    backgroundColor: "#FFF7E3",
    borderRadius: 14,
    borderWidth: 1,
    borderColor: "#F6E3B4",
    paddingHorizontal: 12,
    paddingTop: 10,
    paddingBottom: 4,
    marginBottom: 12,
  },

  noticeBody: {
    flex: 1,
  },

  noticeText: {
    fontSize: 13,
    lineHeight: 18,
    color: "#6B5417",
  },

  noticeButton: {
    alignSelf: "flex-start",
    paddingVertical: 8,
    paddingRight: 16,
  },

  noticeLink: {
    fontSize: 13,
    fontWeight: "700",
    color: "#0B7F8F",
  },

  emptyCard: {
    alignItems: "center",
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "#E9EEEC",
    backgroundColor: "#FFFFFF",
    paddingHorizontal: 22,
    paddingVertical: 28,
  },

  emptyIcon: {
    width: 60,
    height: 60,
    borderRadius: 18,
    backgroundColor: "#EEF5F1",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 12,
  },

  emptyTitle: {
    fontSize: 16,
    fontWeight: "800",
    color: "#284F47",
    marginBottom: 6,
  },
});

const darkStyles = StyleSheet.create({
  text: {
    color: DarkColors.text,
  },

  mutedText: {
    color: DarkColors.textMuted,
  },

  danger: {
    color: DarkColors.danger,
  },

  accentText: {
    color: DarkColors.accent,
  },

  notice: {
    backgroundColor: DarkColors.surfaceMuted,
    borderColor: DarkColors.border,
  },

  card: {
    backgroundColor: DarkColors.surface,
    borderColor: DarkColors.border,
  },

  surfaceMuted: {
    backgroundColor: DarkColors.surfaceMuted,
  },
});
