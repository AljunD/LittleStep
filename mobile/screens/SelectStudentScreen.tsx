import React, { useEffect, useState } from "react";
import {
  View,
  Text,
  StyleSheet,
  ImageBackground,
  TouchableOpacity,
  StatusBar,
  Platform,
  ScrollView,
  useWindowDimensions,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import Ionicons from "@expo/vector-icons/Ionicons";
import { CommonActions, useIsFocused } from "@react-navigation/native";
import { ChildPhoto } from "../components/child-photo";
import { PasswordReminder } from "../components/password-reminder";
import { EmptyState, ErrorState, LoadingState } from "../components/screen-state";
import { DarkColors, Layout } from "../constants/theme";
import { useApiResource } from "../hooks/use-api-resource";
import { useAppTheme } from "../hooks/use-app-theme";
import { useLogout } from "../hooks/use-logout";
import { fullName } from "../services/format";
import {
  dismissPasswordReminder,
  getGuardianChildren,
  GuardianChild,
  shouldShowPasswordReminder,
} from "../services/guardianApi";
import { toStudent } from "../services/student";

export default function SelectStudentScreen({ navigation, route }: any) {
  const { isDark } = useAppTheme();
  const { height } = useWindowDimensions();
  const compact = height < Layout.compactHeight;
  const isFocused = useIsFocused();
  const { askToLogOut, logoutDialog } = useLogout();
  const children = useApiResource(getGuardianChildren);
  const [showPasswordReminder, setShowPasswordReminder] = useState(shouldShowPasswordReminder);

  const closePasswordReminder = (openChangePassword: boolean) => {
    dismissPasswordReminder();
    setShowPasswordReminder(false);
    if (openChangePassword) {
      navigation.navigate("ChangePassword");
    }
  };

  // With one child there is nothing to choose, unless the guardian came here through Switch Student.
  const onlyChild = children.data?.length === 1 && !route?.params?.choose && !showPasswordReminder
    ? children.data[0]
    : null;

  useEffect(() => {
    if (onlyChild && isFocused && navigation.isFocused()) {
      navigation.replace("Dashboard", { student: toStudent(onlyChild) });
    }
  }, [isFocused, navigation, onlyChild]);

  // Closes the previous child's screens, so Back from the Dashboard returns here.
  const openDashboard = (child: GuardianChild) => {
    navigation.dispatch((state: any) => CommonActions.reset({
      ...state,
      routes: [
        state.routes.find((entry: any) => entry.name === "SelectStudent"),
        { name: "Dashboard", params: { student: toStudent(child) } },
      ],
      index: 1,
    }));
  };

  const renderChildren = () => {
    if (children.loading || onlyChild) {
      return (
        <View style={[styles.stateCard, isDark && darkStyles.surface]}>
          <LoadingState message="Loading your children..." />
        </View>
      );
    }

    if (!children.data) {
      return (
        <View style={[styles.stateCard, isDark && darkStyles.surface]}>
          <ErrorState
            message={children.error ?? "Your children could not be loaded."}
            onRetry={children.retry}
          />
        </View>
      );
    }

    if (children.data.length === 0) {
      return (
        <View style={styles.emptyContainer}>
          <EmptyState
            icon="people-outline"
            title="No child linked yet"
            message="Ask your child's teacher to add your child to this account, then check again."
          />
          <TouchableOpacity
            style={styles.checkAgainButton}
            activeOpacity={0.85}
            accessibilityRole="button"
            onPress={children.retry}
          >
            <Text style={styles.checkAgainText}>Check again</Text>
          </TouchableOpacity>
        </View>
      );
    }

    return children.data.map((child) => (
      <TouchableOpacity
        key={child.id}
        style={[styles.studentCard, isDark && darkStyles.surface]}
        activeOpacity={0.85}
        accessibilityRole="button"
        onPress={() => openDashboard(child)}
      >
        <ChildPhoto photoUrl={child.photo_url} name={fullName(child)} size={55} borderRadius={28} />

        <View style={styles.studentInfo}>
          <Text style={[styles.studentName, isDark && darkStyles.text]}>{fullName(child)}</Text>
          <Text style={[styles.progress, isDark && darkStyles.mutedText]}>View Progress Records</Text>
        </View>

        <Ionicons
          name="chevron-forward"
          size={22}
          color={isDark ? DarkColors.textMuted : "#98A29F"}
        />
      </TouchableOpacity>
    ));
  };

  return (
    <View style={[styles.container, isDark && darkStyles.container]}>
      <StatusBar
        barStyle={isDark ? "light-content" : "dark-content"}
      />

      <ImageBackground
        source={require("../assets/images/back.jpg")}
        style={[styles.background, isDark && darkStyles.container]}
        imageStyle={isDark ? darkStyles.backgroundImage : undefined}
        resizeMode="cover"
        resizeMethod="resize"
      >
        <SafeAreaView style={styles.safeArea}>
          <View style={styles.skySpace}>
            {navigation.canGoBack() ? (
              <TouchableOpacity
                style={[styles.skyButton, isDark && darkStyles.surface]}
                activeOpacity={0.8}
                accessibilityRole="button"
                accessibilityLabel="Go back"
                onPress={() => navigation.goBack()}
              >
                <Ionicons name="chevron-back" size={22} color={isDark ? DarkColors.text : "#284F47"} />
              </TouchableOpacity>
            ) : (
              <View />
            )}

            <TouchableOpacity
              style={[styles.skyButton, isDark && darkStyles.surface]}
              activeOpacity={0.8}
              accessibilityRole="button"
              onPress={askToLogOut}
            >
              <Ionicons name="log-out-outline" size={19} color={isDark ? DarkColors.text : "#284F47"} />
              <Text style={[styles.skyButtonText, isDark && darkStyles.text]}>Log Out</Text>
            </TouchableOpacity>
          </View>

          <View style={styles.header}>
            <Text style={styles.portalLabel}>WELCOME!</Text>
            <Text style={styles.title}>Who’s learning today?</Text>
          </View>

          <ScrollView
            style={styles.studentList}
            contentContainerStyle={[
              styles.studentContainer,
              compact && styles.compactStudentContainer,
            ]}
            showsVerticalScrollIndicator={false}
          >
            {renderChildren()}
          </ScrollView>
        </SafeAreaView>
      </ImageBackground>

      <PasswordReminder
        visible={showPasswordReminder}
        onChangePassword={() => closePasswordReminder(true)}
        onRemindLater={() => closePasswordReminder(false)}
      />

      {logoutDialog}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#FFFFFF",
  },
  background: {
    flex: 1,
    width: "100%",
    height: "100%",
  },
  safeArea: {
    flex: 1,
  },
  skySpace: {
    height: 65,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingHorizontal: 18,
  },
  skyButton: {
    minWidth: 44,
    height: 44,
    borderRadius: 22,
    paddingHorizontal: 12,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    backgroundColor: "rgba(255, 255, 255, 0.88)",
  },
  skyButtonText: {
    color: "#284F47",
    fontSize: 14,
    fontWeight: "700",
  },
  header: {
    backgroundColor: "#0BA8BD",
    paddingHorizontal: 28,
    paddingTop: 20,
    paddingBottom: 27,
  },
  portalLabel: {
    color: "#FFFFFF",
    fontSize: 12,
    fontWeight: "800",
    letterSpacing: 0.5,
    marginBottom: 9,
  },
  title: {
    color: "#FFFFFF",
    fontSize: 27,
    fontWeight: "800",
  },
  studentList: {
    flex: 1,
  },
  studentContainer: {
    flexGrow: 1,
    alignItems: "center",
    paddingTop: 80,
    paddingBottom: 24,
  },
  compactStudentContainer: {
    paddingTop: 40,
  },
  studentCard: {
    width: "76%",
    maxWidth: Layout.maxFormWidth,
    minHeight: 90,
    backgroundColor: "#FFFFFF",
    borderRadius: 18,
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 18,
    paddingVertical: 14,
    marginBottom: 24,
    ...Platform.select({
      web: { boxShadow: "0px 5px 8px rgba(0, 0, 0, 0.16)" },
      default: {
        shadowColor: "#000",
        shadowOffset: { width: 0, height: 5 },
        shadowOpacity: 0.16,
        shadowRadius: 8,
        elevation: 6,
      },
    }),
  },
  studentInfo: {
    flex: 1,
    marginLeft: 15,
    marginRight: 8,
  },
  studentName: {
    color: "#222222",
    fontSize: 16,
    fontWeight: "800",
    marginBottom: 5,
  },
  progress: {
    color: "#66756F",
    fontSize: 13,
  },
  stateCard: {
    width: "76%",
    maxWidth: Layout.maxFormWidth,
    borderRadius: 18,
    backgroundColor: "#FFFFFF",
  },
  emptyContainer: {
    width: "76%",
    maxWidth: Layout.maxFormWidth,
    gap: 14,
  },
  checkAgainButton: {
    height: 47,
    borderRadius: 25,
    backgroundColor: "#0BA8BD",
    alignItems: "center",
    justifyContent: "center",
  },
  checkAgainText: {
    color: "#FFFFFF",
    fontSize: 15,
    fontWeight: "800",
  },
});

const darkStyles = StyleSheet.create({
  container: {
    backgroundColor: DarkColors.background,
  },

  backgroundImage: {
    opacity: 0.15,
  },

  surface: {
    backgroundColor: DarkColors.surface,
  },

  text: {
    color: DarkColors.text,
  },

  mutedText: {
    color: DarkColors.textMuted,
  },
});
