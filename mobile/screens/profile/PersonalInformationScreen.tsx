
import React from "react";
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  StatusBar,
  ScrollView,
} from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { BottomMenu } from "../../components/bottom-menu";
import { DarkColors, Layout } from "../../constants/theme";
import { useAppTheme } from "../../hooks/use-app-theme";
import { useApiResource } from "../../hooks/use-api-resource";
import { getGuardianAccount } from "../../services/guardianApi";
import { fullName } from "../../services/format";

export default function PersonalInformationScreen({
  navigation,
  route,
}: any) {
  const insets = useSafeAreaInsets();
  const { isDark } = useAppTheme();
  const student = route?.params?.student;
  const account = useApiResource(getGuardianAccount);
  const guardianName = fullName(account.data);
  const childName: string = student?.name ?? "";

  const openDetails = (type: "GuardianDetails" | "ChildDetails") => {
    navigation.navigate(type, { student });
  };

  return (
    <View style={[styles.container, isDark && darkStyles.container]}>
      <StatusBar
        barStyle={isDark ? "light-content" : "dark-content"}
      />

      <View
        style={[
          styles.header,
          isDark && darkStyles.container,
          { paddingTop: insets.top + 10 },
        ]}
      >
        <TouchableOpacity
          style={styles.backButton}
          onPress={() => navigation.goBack()}
          activeOpacity={0.7}
          accessibilityRole="button"
          accessibilityLabel="Go back"
        >
          <Ionicons
            name="chevron-back"
            size={26}
            color={isDark ? DarkColors.text : "#263447"}
          />
        </TouchableOpacity>

        <Text style={[styles.headerTitle, isDark && darkStyles.text]}>
          Personal Information
        </Text>

        <View style={styles.headerSpacer} />
      </View>

      <ScrollView
        style={styles.scrollView}
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
      >
        <Text style={[styles.pageTitle, isDark && darkStyles.text]}>
          Personal Information
        </Text>

        <Text style={[styles.pageDescription, isDark && darkStyles.mutedText]}>
          View your child's and guardian's information.
        </Text>

        <View style={[styles.optionsCard, isDark && darkStyles.card]}>
          <TouchableOpacity
            style={styles.optionRow}
            activeOpacity={0.7}
            onPress={() => openDetails("GuardianDetails")}
          >
            <View style={[styles.optionIcon, isDark && darkStyles.surfaceMuted]}>
              <Ionicons
                name="people-outline"
                size={22}
                color={isDark ? DarkColors.icon : "#365C55"}
              />
            </View>

            <View style={styles.optionTextContainer}>
              <Text style={[styles.optionTitle, isDark && darkStyles.text]}>
                Guardian Details
              </Text>

              <Text style={[styles.optionDescription, isDark && darkStyles.mutedText]}>
                {guardianName || "View guardian information and contact details"}
              </Text>
            </View>

            <Ionicons
              name="chevron-forward"
              size={21}
              color={isDark ? DarkColors.textMuted : "#89918F"}
            />
          </TouchableOpacity>

          <View style={[styles.divider, isDark && darkStyles.divider]} />

          <TouchableOpacity
            style={styles.optionRow}
            activeOpacity={0.7}
            onPress={() => openDetails("ChildDetails")}
          >
            <View style={[styles.optionIcon, isDark && darkStyles.surfaceMuted]}>
              <Ionicons
                name="person-outline"
                size={22}
                color={isDark ? DarkColors.icon : "#365C55"}
              />
            </View>

            <View style={styles.optionTextContainer}>
              <Text style={[styles.optionTitle, isDark && darkStyles.text]}>
                Child Details
              </Text>

              <Text style={[styles.optionDescription, isDark && darkStyles.mutedText]}>
                {childName || "View your child's personal and school information"}
              </Text>
            </View>

            <Ionicons
              name="chevron-forward"
              size={21}
              color={isDark ? DarkColors.textMuted : "#89918F"}
            />
          </TouchableOpacity>
        </View>
      </ScrollView>

      <BottomMenu active="Profile" student={student} />
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#FFFFFF",
  },

  header: {
    minHeight: 95,
    paddingHorizontal: 20,
    paddingBottom: 15,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    backgroundColor: "#FFFFFF",
  },

  backButton: {
    width: 40,
    height: 40,
    borderRadius: 20,
    alignItems: "center",
    justifyContent: "center",
  },

  headerTitle: {
    flex: 1,
    textAlign: "center",
    fontSize: 20,
    fontWeight: "700",
    color: "#263447",
  },

  headerSpacer: {
    width: 40,
  },

  scrollView: {
    flex: 1,
  },

  content: {
    width: "100%",
    maxWidth: Layout.maxContentWidth,
    alignSelf: "center",
    paddingHorizontal: 22,
    paddingTop: 20,
    paddingBottom: 30,
  },

  pageTitle: {
    fontSize: 25,
    fontWeight: "700",
    color: "#263447",
    marginBottom: 8,
  },

  pageDescription: {
    fontSize: 14,
    lineHeight: 21,
    color: "#66756F",
    marginBottom: 25,
  },

  optionsCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 18,
    borderWidth: 1,
    borderColor: "#E9EEEC",
    paddingHorizontal: 16,
    marginBottom: 22,
  },

  optionRow: {
    minHeight: 88,
    flexDirection: "row",
    alignItems: "center",
    paddingVertical: 14,
  },

  optionIcon: {
    width: 46,
    height: 46,
    borderRadius: 14,
    backgroundColor: "#EEF5F1",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 13,
  },

  optionTextContainer: {
    flex: 1,
    paddingRight: 8,
  },

  optionTitle: {
    fontSize: 16,
    fontWeight: "600",
    color: "#263447",
    marginBottom: 5,
  },

  optionDescription: {
    fontSize: 12,
    lineHeight: 18,
    color: "#66756F",
  },

  divider: {
    height: 1,
    backgroundColor: "#EDF0EF",
  },
});

const darkStyles = StyleSheet.create({
  container: {
    backgroundColor: DarkColors.background,
  },

  text: {
    color: DarkColors.text,
  },

  mutedText: {
    color: DarkColors.textMuted,
  },

  card: {
    backgroundColor: DarkColors.surface,
    borderColor: DarkColors.border,
  },

  surfaceMuted: {
    backgroundColor: DarkColors.surfaceMuted,
  },

  divider: {
    backgroundColor: DarkColors.border,
  },
});
