import React from "react";
import {
  RefreshControl,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { DarkColors, Layout } from "../../constants/theme";
import { ECCD_DOMAINS } from "../../constants/eccd-domains";
import { evaluationName } from "../../constants/evaluations";
import { useAppTheme } from "../../hooks/use-app-theme";
import { useApiResource } from "../../hooks/use-api-resource";
import { BottomMenu } from "../../components/bottom-menu";
import { EmptyState, ErrorState, LoadingState, RefreshNotice } from "../../components/screen-state";
import { getGuardianProgressUpdates } from "../../services/guardianApi";
import { formatDate } from "../../services/format";
import { toStudent } from "../../services/student";

function formatUpdateTime(value: string): string {
  const date = new Date(value);

  if (!value.includes("T") || Number.isNaN(date.getTime())) {
    return formatDate(value) ?? "";
  }

  return date.toLocaleString(undefined, {
    month: "short",
    day: "numeric",
    year: "numeric",
    hour: "numeric",
    minute: "2-digit",
  });
}

export default function NotificationScreen({ navigation, route }: any) {
  const insets = useSafeAreaInsets();
  const { isDark } = useAppTheme();
  const student = route?.params?.student;
  const updates = useApiResource(getGuardianProgressUpdates);

  const renderBody = () => {
    if (updates.loading && !updates.data) {
      return <LoadingState message="Loading updates..." />;
    }

    if (!updates.data) {
      return (
        <ErrorState
          message={updates.error ?? "Updates could not be loaded."}
          onRetry={updates.retry}
        />
      );
    }

    if (updates.data.length === 0) {
      return (
        <EmptyState
          icon="notifications-outline"
          title="No updates yet"
          message="You'll see an update here when your child's teacher records an evaluation."
        />
      );
    }

    return (
      <>
        <RefreshNotice message={updates.error} onRetry={updates.retry} />

        <View style={[styles.listCard, isDark && darkStyles.card]}>
          {updates.data.map(({ child, round, scoredDomains, updatedAt }, index) => {
            const isFinished = scoredDomains === ECCD_DOMAINS.length;

            return (
              <React.Fragment key={`${child.id}-${round}`}>
                {index > 0 && <View style={[styles.divider, isDark && darkStyles.divider]} />}
                <TouchableOpacity
                  style={styles.updateRow}
                  activeOpacity={0.7}
                  accessibilityRole="button"
                  onPress={() => navigation.navigate("Insights", { student: toStudent(child), round })}
                >
                  <View style={[styles.updateIcon, { backgroundColor: isFinished ? "#A8D8B9" : "#F9C96B" }]}>
                    <Ionicons
                      name={isFinished ? "checkmark-circle-outline" : "clipboard-outline"}
                      size={20}
                      color="#365C55"
                    />
                  </View>

                  <View style={styles.updateText}>
                    <Text style={[styles.updateTitle, isDark && darkStyles.text]}>
                      {child.first_name}&apos;s {evaluationName(round)} is {isFinished ? "finished" : "in progress"}
                    </Text>
                    {isFinished ? null : (
                      <Text style={[styles.updateTime, isDark && darkStyles.mutedText]}>
                        {scoredDomains} of {ECCD_DOMAINS.length} areas scored so far
                      </Text>
                    )}
                    <Text style={[styles.updateTime, isDark && darkStyles.mutedText]}>
                      {formatUpdateTime(updatedAt)}
                    </Text>
                  </View>

                  <Ionicons
                    name="chevron-forward"
                    size={19}
                    color={isDark ? DarkColors.textMuted : "#89918F"}
                  />
                </TouchableOpacity>
              </React.Fragment>
            );
          })}
        </View>
      </>
    );
  };

  return (
    <View style={[styles.container, isDark && darkStyles.container]}>
      <StatusBar
        barStyle={isDark ? "light-content" : "dark-content"}
      />

      <View style={[styles.header, isDark && darkStyles.container, { paddingTop: insets.top + 10 }]}>
        <TouchableOpacity
          style={styles.backButton}
          onPress={() => navigation.goBack()}
          activeOpacity={0.7}
          accessibilityRole="button"
          accessibilityLabel="Go back"
        >
          <Ionicons name="chevron-back" size={26} color={isDark ? DarkColors.text : "#263447"} />
        </TouchableOpacity>

        <Text style={[styles.headerTitle, isDark && darkStyles.text]}>Notifications</Text>

        <View style={styles.headerSpacer} />
      </View>

      <ScrollView
        style={styles.scrollView}
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={updates.refreshing}
            onRefresh={updates.refresh}
            tintColor="#0BA8BD"
            colors={["#0BA8BD"]}
          />
        }
      >
        <Text style={[styles.pageTitle, isDark && darkStyles.text]}>Teacher updates</Text>
        <Text style={[styles.pageDescription, isDark && darkStyles.mutedText]}>
          The evaluations recorded for your children, newest first.
        </Text>

        {renderBody()}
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
    marginBottom: 22,
  },

  listCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 18,
    borderWidth: 1,
    borderColor: "#E9EEEC",
    paddingHorizontal: 14,
  },

  updateRow: {
    minHeight: 76,
    flexDirection: "row",
    alignItems: "center",
    paddingVertical: 12,
  },

  updateIcon: {
    width: 42,
    height: 42,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    marginRight: 12,
  },

  updateText: {
    flex: 1,
    paddingRight: 8,
  },

  updateTitle: {
    fontSize: 14,
    fontWeight: "600",
    lineHeight: 19,
    color: "#263447",
  },

  updateTime: {
    fontSize: 12,
    color: "#66756F",
    marginTop: 3,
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

  divider: {
    backgroundColor: DarkColors.border,
  },
});
