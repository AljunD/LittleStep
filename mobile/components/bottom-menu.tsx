import React from "react";
import { StyleSheet, Text, TouchableOpacity, View } from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";
import { CommonActions, useNavigation } from "@react-navigation/native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { DarkColors } from "../constants/theme";
import { useAppTheme } from "../hooks/use-app-theme";
import type { Student } from "../services/student";

const ITEMS = [
  { screen: "Dashboard", label: "Home", icon: "home-outline", activeIcon: "home" },
  { screen: "ECCDChecklist", label: "ECCD Checklist", icon: "clipboard-outline", activeIcon: "clipboard" },
  { screen: "Profile", label: "Profile", icon: "person-outline", activeIcon: "person" },
] as const;

type BottomMenuProps = {
  active: (typeof ITEMS)[number]["screen"];
  student: Student | undefined;
};

export function BottomMenu({ active, student }: BottomMenuProps) {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { isDark } = useAppTheme();

  // Goes to the screen that is already open instead of stacking a new copy on top at every tap.
  const open = (screen: string) => {
    navigation.dispatch((state: any) => {
      const routeFor = (name: string) => {
        const route = state.routes.find((entry: any) => entry.name === name) ?? { name };
        return { ...route, params: { ...route.params, student } };
      };
      const home = state.routes.findIndex((entry: any) => entry.name === "Dashboard");
      const routes = [...state.routes.slice(0, Math.max(home, 0)), routeFor("Dashboard")];

      if (screen !== "Dashboard") {
        routes.push(routeFor(screen));
      }

      return CommonActions.reset({ ...state, routes, index: routes.length - 1 });
    });
  };

  return (
    <View
      style={[styles.menu, isDark && darkStyles.menu, { paddingBottom: Math.max(insets.bottom, 8) }]}
      accessibilityRole="tablist"
    >
      {ITEMS.map((item) => {
        const selected = item.screen === active;
        const color = selected
          ? isDark ? DarkColors.accent : "#337D73"
          : isDark ? DarkColors.textMuted : "#66756F";

        return (
          <TouchableOpacity
            key={item.screen}
            style={styles.item}
            activeOpacity={0.7}
            accessibilityRole="tab"
            aria-selected={selected}
            onPress={() => open(item.screen)}
          >
            <Ionicons name={selected ? item.activeIcon : item.icon} size={23} color={color} />
            <Text style={[styles.label, { color }, selected && styles.labelSelected]}>{item.label}</Text>
          </TouchableOpacity>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  menu: {
    minHeight: 72,
    backgroundColor: "#FFFFFF",
    borderTopWidth: 1,
    borderTopColor: "#E9EEEB",
    flexDirection: "row",
    alignItems: "stretch",
  },

  item: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 3,
    paddingTop: 9,
  },

  label: {
    fontSize: 12,
    marginTop: 4,
    fontWeight: "600",
    textAlign: "center",
  },

  labelSelected: {
    fontWeight: "800",
  },
});

const darkStyles = StyleSheet.create({
  menu: {
    backgroundColor: DarkColors.surface,
    borderTopColor: DarkColors.border,
  },
});
