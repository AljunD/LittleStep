import React, { useCallback } from "react";
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  StatusBar,
  ScrollView,
  RefreshControl,
  useWindowDimensions,
} from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { BottomMenu } from "../components/bottom-menu";
import { EmptyState, ErrorState, LoadingState, RefreshNotice } from "../components/screen-state";
import { DarkColors, Layout } from "../constants/theme";
import { getEccdDomain } from "../constants/eccd-domains";
import { EVALUATION_ROUNDS, evaluationName, ROUND_LABELS } from "../constants/evaluations";
import { useApiResource } from "../hooks/use-api-resource";
import { useAppTheme } from "../hooks/use-app-theme";
import { formatDate } from "../services/format";
import {
  getGuardianChildDomain,
  GuardianApiError,
  GuardianDomainDetail,
  GuardianItemResult,
} from "../services/guardianApi";

/** The evaluation to open with: the latest scored one, so a result doesn't disappear when the next one starts. */
function firstRoundToShow({ latest_round: latest, rounds }: GuardianDomainDetail["progress"]): number {
  const newestFirst = [...EVALUATION_ROUNDS].reverse();

  return newestFirst.find((round) => rounds[round]?.scaled_score != null)
    ?? newestFirst.find((round) => rounds[round]?.assessed_items > 0)
    ?? latest
    ?? 1;
}

export default function DomainScreen({ navigation, route }: any) {
  const insets = useSafeAreaInsets();
  const { width, height } = useWindowDimensions();
  const { isDark } = useAppTheme();

  const compact = height < Layout.compactHeight;
  const small = width < Layout.smallWidth;

  const student = route?.params?.student;
  const studentId: unknown = student?.id;
  const domainMeta = getEccdDomain(route?.params?.domainKey);
  const domainKey = domainMeta?.key;

  const loadDetail = useCallback(
    () => typeof studentId === "number" && domainKey
      ? getGuardianChildDomain(studentId, domainKey)
      : Promise.reject(new GuardianApiError("No child or development area was selected.")),
    [studentId, domainKey],
  );
  const results = useApiResource(loadDetail);
  const detail = results.data;

  const round: number = route?.params?.round ?? (detail ? firstRoundToShow(detail.progress) : 1);
  const roundData = detail?.progress.rounds[round] ?? null;
  const hasResults = (roundData?.assessed_items ?? 0) > 0;
  const lastUpdated = formatDate(detail?.progress.last_updated_at ?? null);
  const domainLabel = detail?.domain.label ?? domainMeta?.label ?? "";

  const iconColor = isDark ? DarkColors.icon : "#365C55";
  const mutedIconColor = isDark ? DarkColors.textMuted : "#8A9692";

  const renderMark = (result: GuardianItemResult) => {
    if (result?.present === "check") {
      return (
        <View style={[styles.mark, styles.markPresent]} accessibilityLabel="Present">
          <Text style={[styles.markSymbol, styles.markPresentText]}>✓</Text>
        </View>
      );
    }

    if (result?.present === "hyphen") {
      return (
        <View
          style={[styles.mark, styles.markAbsent, isDark && darkStyles.markAbsent]}
          accessibilityLabel="Not present"
        >
          <Text style={[styles.markSymbol, styles.markAbsentText, isDark && darkStyles.mutedText]}>—</Text>
        </View>
      );
    }

    return (
      <View
        style={[styles.mark, styles.markPending, isDark && darkStyles.markPending]}
        accessibilityLabel="Not yet assessed"
      >
        <Ionicons name="time-outline" size={14} color={mutedIconColor} />
      </View>
    );
  };

  const renderBody = () => {
    if (!detail) {
      return results.loading
        ? <LoadingState message="Loading results..." />
        : <ErrorState message={results.error ?? "Results could not be loaded."} onRetry={results.retry} />;
    }

    return (
      <>
        <RefreshNotice message={results.error} onRetry={results.retry} />

        <View style={[styles.roundTabs, isDark && darkStyles.card]} accessibilityRole="tablist">
          {EVALUATION_ROUNDS.map((roundNumber) => {
            const selected = roundNumber === round;
            const date = formatDate(detail.progress.rounds[roundNumber]?.date ?? null);

            return (
              <TouchableOpacity
                key={roundNumber}
                style={[
                  styles.roundTab,
                  selected && styles.roundTabSelected,
                  selected && isDark && darkStyles.roundTabSelected,
                ]}
                activeOpacity={0.8}
                accessibilityRole="tab"
                aria-selected={selected}
                onPress={() => navigation.setParams({ round: roundNumber })}
              >
                <Text
                  style={[
                    styles.roundTabTitle,
                    isDark && darkStyles.mutedText,
                    selected && styles.roundTabTitleSelected,
                    selected && isDark && darkStyles.text,
                  ]}
                >
                  {ROUND_LABELS[roundNumber]}
                </Text>
                <Text style={[styles.roundTabDate, isDark && darkStyles.mutedText]} numberOfLines={1}>
                  {date ?? "Not yet"}
                </Text>
              </TouchableOpacity>
            );
          })}
        </View>

        <View style={styles.scoreRow}>
          {[
            { label: "Raw score", value: roundData?.raw_score },
            { label: "Scaled score", value: roundData?.scaled_score },
            {
              label: "Skills assessed",
              value: `${roundData?.assessed_items ?? 0}/${detail.items.length}`,
            },
          ].map((score) => (
            <View key={score.label} style={[styles.scoreCard, isDark && darkStyles.card]}>
              <Text style={[styles.scoreValue, isDark && darkStyles.text]}>
                {score.value ?? "—"}
              </Text>
              <Text style={[styles.scoreLabel, isDark && darkStyles.mutedText]}>{score.label}</Text>
            </View>
          ))}
        </View>

        {roundData?.interpretation ? (
          <TouchableOpacity
            style={[styles.interpretationCard, isDark && darkStyles.card]}
            activeOpacity={0.8}
            accessibilityRole="button"
            accessibilityLabel={`${roundData.interpretation}. Why this result?`}
            onPress={() => navigation.navigate("Insights", { student, round }, { pop: true })}
          >
            <Ionicons name="analytics-outline" size={20} color={iconColor} />
            <View style={styles.interpretationTextContainer}>
              <Text style={[styles.interpretationText, isDark && darkStyles.text]}>{roundData.interpretation}</Text>
              <Text style={[styles.interpretationLink, isDark && darkStyles.accentText]}>Why this result? ›</Text>
            </View>
          </TouchableOpacity>
        ) : null}

        {!hasResults ? (
          <EmptyState
            icon="document-text-outline"
            title="No results yet"
            message={detail.items.length === 0
              ? `The ${domainLabel} checklist is not available yet.`
              : `Your child's teacher hasn't recorded ${domainLabel} results for the ${evaluationName(round)} yet.`}
          />
        ) : (
          <View style={[styles.itemsCard, isDark && darkStyles.card]}>
            <View style={styles.legend}>
              <Text style={[styles.legendText, isDark && darkStyles.mutedText]}>✓ Present</Text>
              <Text style={[styles.legendText, isDark && darkStyles.mutedText]}>— Not present</Text>
            </View>

            {detail.items.map((item, index) => {
              const result = item.results[round] ?? null;

              return (
                <View key={item.id}>
                  {index > 0 && <View style={[styles.divider, isDark && darkStyles.divider]} />}
                  <View style={styles.itemRow}>
                    <Text style={[styles.itemNumber, isDark && darkStyles.mutedText]}>
                      {item.item_number ?? index + 1}
                    </Text>
                    <View style={styles.itemTextContainer}>
                      <Text style={[styles.itemActivity, isDark && darkStyles.text]}>{item.activity}</Text>
                      {result?.comments ? (
                        <Text style={[styles.itemComment, isDark && darkStyles.mutedText]}>
                          Teacher: {result.comments}
                        </Text>
                      ) : null}
                    </View>
                    {renderMark(result)}
                  </View>
                </View>
              );
            })}
          </View>
        )}

        {detail.skills_to_practice && detail.skills_to_practice.items.length > 0 && (
          <View style={[styles.itemsCard, styles.skillsCard, isDark && darkStyles.card]}>
            <Text style={[styles.skillsTitle, isDark && darkStyles.text]}>Things to try at home</Text>
            <Text style={[styles.skillsSubtitle, isDark && darkStyles.mutedText]}>
              Not yet observed in the {evaluationName(detail.skills_to_practice.round)}. Everyday play helps
              practise these.
            </Text>
            {detail.skills_to_practice.items.map((item) => (
              <View key={item.id} style={styles.skillRow}>
                <Ionicons name="sparkles-outline" size={15} color={iconColor} />
                <Text style={[styles.itemActivity, styles.skillText, isDark && darkStyles.text]}>{item.activity}</Text>
              </View>
            ))}
          </View>
        )}
      </>
    );
  };

  return (
    <View style={[styles.screen, isDark && darkStyles.container]}>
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
        <TouchableOpacity
          style={styles.backButton}
          onPress={() => navigation.goBack()}
          activeOpacity={0.75}
          accessibilityRole="button"
          accessibilityLabel="Go back"
        >
          <Ionicons name="chevron-back" size={25} color={isDark ? DarkColors.text : "#284F47"} />
        </TouchableOpacity>

        <Text
          style={[styles.headerTitle, compact && styles.compactHeaderTitle, isDark && darkStyles.text]}
          numberOfLines={1}
          adjustsFontSizeToFit
        >
          {domainMeta?.title ?? "Development Area"}
        </Text>

        <View style={styles.headerSpacer} />
      </View>

      <ScrollView
        style={styles.scrollView}
        contentContainerStyle={[
          styles.content,
          {
            paddingHorizontal: small ? 16 : 22,
            paddingTop: compact ? 12 : 18,
          },
        ]}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={results.refreshing}
            onRefresh={results.refresh}
            tintColor="#0BA8BD"
            colors={["#0BA8BD"]}
          />
        }
      >
        {domainMeta ? (
          <View style={[styles.summaryCard, { backgroundColor: domainMeta.color }]}>
            <View style={styles.summaryIcon}>
              <Ionicons name={domainMeta.icon} size={compact ? 24 : 28} color="#365C55" />
            </View>
            <View style={styles.summaryInfo}>
              <Text style={styles.summaryLabel}>{domainLabel.toUpperCase()}</Text>
              <Text style={styles.summaryTitle}>{domainMeta.title}</Text>
              {detail ? (
                <Text style={styles.summaryUpdated}>
                  {lastUpdated ? `Last updated ${lastUpdated}` : "No updates yet"}
                </Text>
              ) : null}
            </View>
          </View>
        ) : null}

        {renderBody()}
      </ScrollView>

      <BottomMenu active="ECCDChecklist" student={student} />
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: "#FFFFFF",
  },

  header: {
    minHeight: 86,
    backgroundColor: "#FFFFFF",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingBottom: 12,
    borderBottomWidth: 1,
    borderBottomColor: "#F0F2F0",
  },

  backButton: {
    width: 40,
    height: 43,
    justifyContent: "center",
    alignItems: "flex-start",
  },

  headerTitle: {
    flex: 1,
    textAlign: "center",
    fontSize: 20,
    fontWeight: "800",
    color: "#284F47",
  },

  compactHeaderTitle: {
    fontSize: 18,
  },

  headerSpacer: {
    width: 40,
  },

  scrollView: {
    flex: 1,
  },

  content: {
    flexGrow: 1,
    width: "100%",
    maxWidth: Layout.maxContentWidth,
    alignSelf: "center",
    paddingBottom: 24,
  },

  summaryCard: {
    flexDirection: "row",
    alignItems: "center",
    borderRadius: 18,
    padding: 14,
    marginBottom: 16,
  },

  summaryIcon: {
    width: 52,
    height: 52,
    borderRadius: 16,
    backgroundColor: "rgba(255,255,255,0.65)",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 13,
  },

  summaryInfo: {
    flex: 1,
  },

  summaryLabel: {
    fontSize: 12,
    fontWeight: "800",
    letterSpacing: 1,
    color: "#496E65",
  },

  summaryTitle: {
    fontSize: 17,
    fontWeight: "800",
    color: "#294E46",
    marginTop: 3,
  },

  summaryUpdated: {
    fontSize: 12,
    color: "#3F5B53",
    marginTop: 4,
  },

  roundTabs: {
    flexDirection: "row",
    backgroundColor: "#F4F8F6",
    borderRadius: 14,
    padding: 4,
    marginBottom: 14,
  },

  roundTab: {
    flex: 1,
    alignItems: "center",
    borderRadius: 11,
    paddingVertical: 8,
    paddingHorizontal: 4,
  },

  roundTabSelected: {
    backgroundColor: "#FFFFFF",
  },

  roundTabTitle: {
    fontSize: 13,
    fontWeight: "700",
    color: "#66756F",
  },

  roundTabTitleSelected: {
    color: "#284F47",
  },

  roundTabDate: {
    fontSize: 12,
    color: "#66756F",
    marginTop: 2,
  },

  scoreRow: {
    flexDirection: "row",
    gap: 10,
    marginBottom: 14,
  },

  scoreCard: {
    flex: 1,
    alignItems: "center",
    borderRadius: 14,
    borderWidth: 1,
    borderColor: "#E9EEEC",
    backgroundColor: "#FFFFFF",
    paddingVertical: 12,
    paddingHorizontal: 4,
  },

  scoreValue: {
    fontSize: 20,
    fontWeight: "800",
    color: "#284F47",
  },

  scoreLabel: {
    fontSize: 12,
    color: "#66756F",
    marginTop: 3,
    textAlign: "center",
  },

  itemsCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "#E9EEEC",
    backgroundColor: "#FFFFFF",
    paddingHorizontal: 14,
    paddingVertical: 6,
  },
  interpretationCard: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "#E9EEEC",
    backgroundColor: "#FFFFFF",
    paddingHorizontal: 14,
    paddingVertical: 12,
    marginBottom: 12,
  },
  interpretationTextContainer: {
    flex: 1,
  },
  interpretationText: {
    fontSize: 14,
    fontWeight: "700",
    color: "#294E46",
  },
  interpretationLink: {
    fontSize: 13,
    fontWeight: "600",
    color: "#0B7F8F",
    marginTop: 2,
  },
  skillsCard: {
    marginTop: 12,
    paddingVertical: 14,
  },
  skillsTitle: {
    fontSize: 15,
    fontWeight: "700",
    color: "#294E46",
  },
  skillsSubtitle: {
    fontSize: 12,
    lineHeight: 18,
    color: "#66756F",
    marginTop: 3,
    marginBottom: 4,
  },
  skillRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 9,
    marginTop: 8,
  },
  skillText: {
    flex: 1,
  },

  legend: {
    flexDirection: "row",
    justifyContent: "flex-end",
    gap: 14,
    paddingVertical: 8,
  },

  legendText: {
    fontSize: 12,
    color: "#66756F",
  },

  itemRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    paddingVertical: 12,
  },

  itemNumber: {
    width: 26,
    fontSize: 12,
    fontWeight: "700",
    color: "#66756F",
    paddingTop: 2,
  },

  itemTextContainer: {
    flex: 1,
    paddingRight: 10,
  },

  itemActivity: {
    fontSize: 13,
    lineHeight: 19,
    color: "#294E46",
  },

  itemComment: {
    fontSize: 12,
    lineHeight: 17,
    fontStyle: "italic",
    color: "#58736B",
    marginTop: 4,
  },

  mark: {
    width: 30,
    height: 30,
    borderRadius: 15,
    alignItems: "center",
    justifyContent: "center",
  },

  markSymbol: {
    fontSize: 15,
    fontWeight: "800",
  },

  markPresent: {
    backgroundColor: "#A8D8B9",
  },

  markPresentText: {
    color: "#1F5C45",
  },

  markAbsent: {
    backgroundColor: "#EEF1F0",
  },

  markAbsentText: {
    color: "#6B7A75",
  },

  markPending: {
    borderWidth: 1,
    borderColor: "#DCE3E0",
    borderStyle: "dashed",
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

  header: {
    backgroundColor: DarkColors.surface,
    borderBottomColor: DarkColors.border,
  },

  text: {
    color: DarkColors.text,
  },

  accentText: {
    color: DarkColors.accent,
  },

  mutedText: {
    color: DarkColors.textMuted,
  },

  card: {
    backgroundColor: DarkColors.surface,
    borderColor: DarkColors.border,
  },

  roundTabSelected: {
    backgroundColor: DarkColors.surfaceMuted,
  },

  markAbsent: {
    backgroundColor: DarkColors.surfaceMuted,
  },

  markPending: {
    borderColor: DarkColors.border,
  },

  divider: {
    backgroundColor: DarkColors.border,
  },
});
