import React, { useCallback } from "react";
import {
  RefreshControl,
  View,
  Text,
  ImageBackground,
  TouchableOpacity,
  StyleSheet,
  StatusBar,
  Platform,
  ScrollView,
  useWindowDimensions,
} from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { BottomMenu } from "../components/bottom-menu";
import { ChildPhoto } from "../components/child-photo";
import { ErrorState, LoadingState, RefreshNotice } from "../components/screen-state";
import { getGuardianDashboard, GuardianApiError, GuardianDashboard, standardScoreText } from "../services/guardianApi";
import { formatDate, fullName } from "../services/format";
import { DarkColors, Layout } from "../constants/theme";
import { ECCD_DOMAINS, getEccdDomain } from "../constants/eccd-domains";
import { EVALUATION_ROUNDS, evaluationName } from "../constants/evaluations";
import { useApiResource } from "../hooks/use-api-resource";
import { useAppTheme } from "../hooks/use-app-theme";
import { useLogout } from "../hooks/use-logout";

const RECENT_ACTIVITY_COUNT = 3;

/**
 * The evaluation the result card is about: the latest finished one, so a result doesn't disappear when the next
 * evaluation starts. Until one is finished, the one in progress.
 */
function resultRounds({ latest_round: latest, rounds }: GuardianDashboard["progress"]) {
  const finished = [...EVALUATION_ROUNDS].reverse()
    .find((round) => rounds[round]?.completed_domains === ECCD_DOMAINS.length) ?? null;

  return {
    shown: finished ?? latest,
    isFinished: finished !== null,
    nextInProgress: finished !== null && latest !== null && latest > finished ? latest : null,
  };
}

export default function DashboardScreen({
  navigation,
  route,
}: any) {
  const insets = useSafeAreaInsets();
  const { width, height, fontScale } = useWindowDimensions();
  const { isDark } = useAppTheme();
  const { askToLogOut, logoutDialog } = useLogout();

  const compact = height < Layout.compactHeight;
  const small = width < Layout.smallWidth;
  // On a phone the sections spread out to fill the screen. Taller screens keep them together at the top,
  // or a tablet held upright shows big empty gaps between them.
  const tall = height >= Layout.tallHeight;
  // The score column grows with the phone's text size, so a large text setting never splits "Standard" in two.
  const scoreColumnWidth = 62 * Math.max(1, fontScale);

  const student = route?.params?.student;
  const studentId: unknown = student?.id;

  const loadDashboard = useCallback(
    () => typeof studentId === "number"
      ? getGuardianDashboard(studentId)
      : Promise.reject(new GuardianApiError("No child was selected.")),
    [studentId],
  );
  const dashboard = useApiResource(loadDashboard);
  const child = dashboard.data?.child;
  const studentName = child ? fullName(child) : student?.name ?? "";

  const iconColor = isDark ? DarkColors.icon : "#365C55";

  const quickActions = [
    {
      title: "Display",
      icon: "desktop-outline" as const,
      color: "#DCEBFF",
      onPress: () =>
        navigation.navigate("Display", { student }),
    },
    {
      title: "Switch Student",
      icon: "people-outline" as const,
      color: "#E5DDFB",
      onPress: () => navigation.navigate("SelectStudent", { choose: true }),
    },
    {
      title: "Logout",
      icon: "log-out-outline" as const,
      color: "#FFE5D2",
      onPress: askToLogOut,
    },
  ];

  const renderSectionTitle = (title: string) => (
    <View style={styles.sectionHeading}>
      <Text
        style={[
          styles.sectionTitle,
          compact && styles.compactSectionTitle,
          isDark && darkStyles.text,
        ]}
      >
        {title}
      </Text>
    </View>
  );

  const renderResult = (progress: GuardianDashboard["progress"]) => {
    const { shown, isFinished, nextInProgress } = resultRounds(progress);
    const cardStyle = [styles.resultCard, compact && styles.compactResultCard, isDark && darkStyles.surface];
    const icon = (
      <View style={[styles.resultIcon, isDark && darkStyles.surfaceMuted]}>
        <Ionicons name="analytics-outline" size={22} color={iconColor} />
      </View>
    );

    if (shown === null) {
      return (
        <View style={cardStyle}>
          {icon}
          <View style={styles.resultText}>
            <Text style={[styles.resultValue, isDark && darkStyles.text]}>No results yet</Text>
            <Text style={[styles.resultNote, isDark && darkStyles.mutedText]}>
              Results appear here once the teacher records the first evaluation.
            </Text>
          </View>
        </View>
      );
    }

    const result = progress.rounds[shown];
    const standardScore = standardScoreText(result);
    const scoredSoFar = `${result.completed_domains} of ${ECCD_DOMAINS.length} areas scored so far`;
    const date = formatDate(result.date);

    return (
      <TouchableOpacity
        style={cardStyle}
        activeOpacity={0.85}
        accessibilityRole="button"
        onPress={() => navigation.navigate("Insights", { student, round: shown })}
      >
        {icon}
        <View style={styles.resultText}>
          <Text style={[styles.resultLabel, isDark && darkStyles.mutedText]}>
            {evaluationName(shown).toUpperCase()}{isFinished ? " RESULT" : " IN PROGRESS"}
          </Text>
          <Text style={[styles.resultValue, isDark && darkStyles.text]}>
            {isFinished ? result.interpretation ?? "All areas scored" : scoredSoFar}
          </Text>
          {date ? <Text style={[styles.resultNote, isDark && darkStyles.mutedText]}>{date}</Text> : null}
          {nextInProgress !== null && (
            <Text style={[styles.resultNote, isDark && darkStyles.mutedText]}>
              {evaluationName(nextInProgress)} in progress: {progress.rounds[nextInProgress].completed_domains} of{" "}
              {ECCD_DOMAINS.length} areas scored
            </Text>
          )}
          <Text style={[styles.resultLink, isDark && darkStyles.accentText]}>
            {isFinished ? "Why this result? ›" : "See the details ›"}
          </Text>
        </View>
        {isFinished && standardScore !== null && (
          <View style={[styles.resultScore, { width: scoreColumnWidth }]}>
            <Text
              style={[
                styles.resultScoreValue,
                result.standard_score === null && styles.resultScoreWords,
                isDark && darkStyles.text,
              ]}
            >
              {standardScore}
            </Text>
            <Text style={[styles.resultScoreCaption, isDark && darkStyles.mutedText]}>Standard score</Text>
          </View>
        )}
      </TouchableOpacity>
    );
  };

  const renderRecentActivities = (progress: GuardianDashboard["progress"]) => {
    const recent = (progress.recent_activity ?? []).flatMap((entry) => {
      const domain = getEccdDomain(entry.domain);
      const updated = formatDate(entry.last_updated_at);

      return domain && updated ? [{ domain, updated }] : [];
    }).slice(0, RECENT_ACTIVITY_COUNT);

    const cards = [
      ...recent.map(({ domain, updated }) => ({
        key: domain.key as string,
        title: domain.title,
        subtitle: domain.label,
        detail: `Updated ${updated}`,
        icon: domain.icon,
        color: domain.color,
        onPress: () => navigation.navigate("Domain", { student, domainKey: domain.key }),
      })),
      {
        key: "checklist",
        title: "View Full",
        subtitle: "ECCD Checklist",
        detail: null,
        icon: "clipboard-outline" as const,
        color: "#CDEBE4",
        onPress: () => navigation.navigate("ECCDChecklist", { student }),
      },
    ];

    return (
      <View style={styles.section}>
        {renderSectionTitle("Recent Activities")}

        {recent.length === 0 && (
          <Text style={[styles.emptyText, isDark && darkStyles.text]}>
            Nothing recorded yet. New results from the teacher appear here.
          </Text>
        )}

        <View style={styles.activityGrid}>
          {cards.map((card) => (
            <TouchableOpacity
              key={card.key}
              style={[
                styles.activityCard,
                {
                  backgroundColor: card.color,
                },
                compact && styles.compactActivityCard,
                cards.length === 1 && styles.onlyActivityCard,
              ]}
              activeOpacity={0.8}
              accessibilityRole="button"
              onPress={card.onPress}
            >
              <View style={styles.activityCardTop}>
                <View style={styles.activityIcon}>
                  <Ionicons
                    name={card.icon}
                    size={compact ? 21 : 24}
                    color="#365C55"
                  />
                </View>
                <Ionicons
                  name="arrow-forward-circle-outline"
                  size={20}
                  color="#496E65"
                />
              </View>

              <View style={styles.activityTextContainer}>
                <Text
                  style={[
                    styles.activityTitle,
                    compact && styles.compactActivityTitle,
                  ]}
                  numberOfLines={2}
                  adjustsFontSizeToFit
                >
                  {card.title}
                </Text>
                <Text style={styles.activitySubtitle}>{card.subtitle}</Text>
                {card.detail ? <Text style={styles.activitySubtitle}>{card.detail}</Text> : null}
              </View>
            </TouchableOpacity>
          ))}
        </View>
      </View>
    );
  };

  return (
    <View style={[styles.screen, isDark && darkStyles.screen]}>
      <StatusBar
        barStyle={isDark ? "light-content" : "dark-content"}
      />

      <View
        style={[
          styles.header,
          isDark && darkStyles.header,
          {
            paddingTop: Math.max(insets.top, 8),
            paddingHorizontal: small ? 16 : 22,
          },
        ]}
      >
        <View style={styles.headerTextContainer}>
          <Text style={[styles.headerTitle, compact && styles.compactHeaderTitle, isDark && darkStyles.text]}>
            Dashboard
          </Text>
        </View>

      </View>

      <ImageBackground
        source={require("../assets/images/back.jpg")}
        style={styles.background}
        imageStyle={[styles.backgroundImage, isDark && darkStyles.backgroundImage]}
        resizeMode="cover"
        resizeMethod="resize"
      >
        <ScrollView
          style={styles.scrollView}
          contentContainerStyle={[
            styles.content,
            {
              justifyContent: dashboard.data && !tall ? "space-evenly" : "flex-start",
              paddingHorizontal: small ? 12 : 18,
              paddingTop: compact ? 6 : 10,
              paddingBottom: 6,
            },
          ]}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={dashboard.refreshing}
              onRefresh={dashboard.refresh}
              tintColor="#0BA8BD"
              colors={["#0BA8BD"]}
            />
          }
        >
          <View
            style={[
              styles.studentCard,
              compact && styles.compactStudentCard,
              isDark && darkStyles.surface,
            ]}
          >
            <ChildPhoto
              photoUrl={child ? child.photo_url : student?.photo_url ?? null}
              name={studentName}
              size={compact ? 52 : 64}
              borderRadius={compact ? 12 : 14}
            />

            <View style={styles.studentInfo}>
              <Text style={[styles.studentLabel, isDark && darkStyles.mutedText]}>CURRENT STUDENT</Text>
              <Text
                style={[
                  styles.studentName,
                  compact && styles.compactStudentName,
                  isDark && darkStyles.text,
                ]}
                numberOfLines={2}
              >
                {studentName}
              </Text>
            </View>

          </View>

          {dashboard.data ? (
            <>
              <RefreshNotice message={dashboard.error} onRetry={dashboard.retry} />
              {renderResult(dashboard.data.progress)}
              {renderRecentActivities(dashboard.data.progress)}
            </>
          ) : (
            <View style={[styles.stateCard, isDark && darkStyles.surface]}>
              {dashboard.loading ? (
                <LoadingState message="Loading the latest results..." />
              ) : (
                <ErrorState
                  message={dashboard.error ?? "The results could not be loaded."}
                  onRetry={dashboard.retry}
                />
              )}
            </View>
          )}

          <View style={styles.section}>
            {renderSectionTitle("Quick Actions")}

            <View style={styles.quickActionsRow}>
              {quickActions.map((action) => (
                <TouchableOpacity
                  key={action.title}
                  style={[
                    styles.quickActionCard,
                    {
                      backgroundColor: action.color,
                    },
                    compact && styles.compactQuickActionCard,
                  ]}
                  onPress={action.onPress}
                  activeOpacity={0.8}
                  accessibilityRole="button"
                >
                  <Ionicons
                    name={action.icon}
                    size={compact ? 22 : 25}
                    color="#365C55"
                  />
                  <Text
                    style={[
                      styles.quickActionText,
                      compact && styles.compactQuickActionText,
                    ]}
                    numberOfLines={2}
                    adjustsFontSizeToFit
                  >
                    {action.title}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>
          </View>
        </ScrollView>
      </ImageBackground>

      <BottomMenu active="Dashboard" student={student} />

      {logoutDialog}
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: "#FFFFFF",
  },

  header: {
    backgroundColor: "#FFFFFF",
    minHeight: 86,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingBottom: 12,
    borderBottomWidth: 1,
    borderBottomColor: "#F0F2F0",
  },

  headerTextContainer: {
    flex: 1,
  },

  headerTitle: {
    fontSize: 20,
    fontWeight: "800",
    color: "#284F47",
  },

  compactHeaderTitle: {
    fontSize: 21,
  },

  background: {
    flex: 1,
  },

  // The size is for the web, where the picture is otherwise wider than the screen.
  backgroundImage: {
    width: "100%",
    height: "100%",
    opacity: 0.35,
  },

  scrollView: {
    flex: 1,
  },

  content: {
    flexGrow: 1,
    width: "100%",
    maxWidth: Layout.maxContentWidth,
    alignSelf: "center",
  },

  studentCard: {
    minHeight: 94,
    backgroundColor: "#FFFFFF",
    borderRadius: 18,
    padding: 13,
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 6,
    ...Platform.select({
      web: { boxShadow: "0px 3px 8px rgba(49, 87, 79, 0.08)" },
      default: {
        shadowColor: "#31574F",
        shadowOpacity: 0.08,
        shadowRadius: 8,
        shadowOffset: { width: 0, height: 3 },
        elevation: 2,
      },
    }),
  },

  compactStudentCard: {
    minHeight: 78,
    padding: 10,
  },

  studentInfo: {
    flex: 1,
    marginLeft: 13,
    marginRight: 8,
  },

  studentLabel: {
    fontSize: 12,
    fontWeight: "800",
    letterSpacing: 1,
    color: "#5B7F75",
    marginBottom: 4,
  },

  studentName: {
    fontSize: 18,
    fontWeight: "800",
    color: "#284F47",
  },

  compactStudentName: {
    fontSize: 16,
  },
  section: {
    marginTop: 4,
    marginBottom: 4,
  },
  resultCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 18,
    padding: 13,
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    marginTop: 6,
    marginBottom: 6,
    ...Platform.select({
      web: { boxShadow: "0px 3px 8px rgba(49, 87, 79, 0.08)" },
      default: {
        shadowColor: "#31574F",
        shadowOpacity: 0.08,
        shadowRadius: 8,
        shadowOffset: { width: 0, height: 3 },
        elevation: 2,
      },
    }),
  },
  compactResultCard: {
    padding: 10,
  },
  stateCard: {
    backgroundColor: "#FFFFFF",
    borderRadius: 18,
    marginTop: 6,
    marginBottom: 6,
  },
  resultIcon: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: "#EEF5F1",
    alignItems: "center",
    justifyContent: "center",
  },
  resultText: {
    flex: 1,
  },
  resultLabel: {
    fontSize: 12,
    fontWeight: "700",
    letterSpacing: 0.4,
    color: "#66756F",
  },
  resultValue: {
    fontSize: 15,
    fontWeight: "700",
    color: "#263447",
    marginTop: 2,
  },
  resultNote: {
    fontSize: 13,
    lineHeight: 18,
    color: "#66756F",
    marginTop: 3,
  },
  resultLink: {
    fontSize: 13,
    fontWeight: "600",
    color: "#0B7F8F",
    marginTop: 5,
  },
  resultScore: {
    alignItems: "center",
  },
  resultScoreValue: {
    fontSize: 24,
    fontWeight: "800",
    color: "#263447",
  },
  // "below 37" / "above 138", for a sum of scaled scores outside the official table.
  resultScoreWords: {
    fontSize: 15,
  },
  resultScoreCaption: {
    fontSize: 12,
    color: "#66756F",
    textAlign: "center",
  },

  sectionHeading: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 9,
  },

  sectionTitle: {
    fontSize: 18,
    fontWeight: "800",
    color: "#284F47",
  },

  compactSectionTitle: {
    fontSize: 16,
  },

  emptyText: {
    fontSize: 14,
    lineHeight: 20,
    color: "#3F5750",
    marginBottom: 10,
  },

  activityGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    justifyContent: "space-between",
  },

  activityCard: {
    width: "48.5%",
    minHeight: 112,
    borderRadius: 16,
    padding: 12,
    marginBottom: 9,
    justifyContent: "space-between",
  },

  compactActivityCard: {
    minHeight: 88,
    padding: 9,
    marginBottom: 7,
  },

  onlyActivityCard: {
    width: "100%",
  },

  activityCardTop: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },

  activityIcon: {
    width: 36,
    height: 36,
    borderRadius: 12,
    backgroundColor: "rgba(255, 255, 255, 0.65)",
    alignItems: "center",
    justifyContent: "center",
  },

  activityTextContainer: {
    marginTop: 7,
  },

  activityTitle: {
    fontSize: 13,
    fontWeight: "800",
    color: "#294E46",
  },

  compactActivityTitle: {
    fontSize: 12,
  },

  activitySubtitle: {
    fontSize: 12,
    color: "#4E6860",
    marginTop: 3,
  },

  quickActionsRow: {
    flexDirection: "row",
    justifyContent: "space-between",
  },

  quickActionCard: {
    width: "31.5%",
    minHeight: 82,
    borderRadius: 15,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 5,
    paddingVertical: 9,
  },

  compactQuickActionCard: {
    minHeight: 65,
    paddingVertical: 6,
  },

  quickActionText: {
    fontSize: 12,
    fontWeight: "700",
    color: "#365C55",
    marginTop: 7,
    textAlign: "center",
  },

  compactQuickActionText: {
    marginTop: 4,
  },
});

const darkStyles = StyleSheet.create({
  screen: {
    backgroundColor: DarkColors.background,
  },

  header: {
    backgroundColor: DarkColors.surface,
    borderBottomColor: DarkColors.border,
  },

  text: {
    color: DarkColors.text,
  },

  mutedText: {
    color: DarkColors.textMuted,
  },

  backgroundImage: {
    opacity: 0.08,
  },

  surface: {
    backgroundColor: DarkColors.surface,
  },

  surfaceMuted: {
    backgroundColor: DarkColors.surfaceMuted,
  },

  accentText: {
    color: DarkColors.accent,
  },
});
