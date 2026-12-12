import React, { useMemo } from "react";
import {
  Linking,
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
import { useAppTheme } from "../../hooks/use-app-theme";
import { useApiResource } from "../../hooks/use-api-resource";
import { BottomMenu } from "../../components/bottom-menu";
import { EmptyState, ErrorState, LoadingState, RefreshNotice } from "../../components/screen-state";
import { getGuardianContacts, GuardianContact } from "../../services/guardianApi";
import { fullName } from "../../services/format";
import { showMessage } from "../../services/message";

type TeacherGroup = {
  key: string;
  teacher: NonNullable<GuardianContact["teacher"]>;
  childNames: string[];
};

function groupByTeacher(contacts: GuardianContact[]) {
  const groups = new Map<string, TeacherGroup>();
  const unassigned: string[] = [];

  for (const { child, teacher } of contacts) {
    if (!teacher) {
      unassigned.push(child.first_name);
      continue;
    }

    const key = `${fullName(teacher)}|${teacher.contact_number ?? ""}`;
    const group = groups.get(key) ?? { key, teacher, childNames: [] };
    group.childNames.push(child.first_name);
    groups.set(key, group);
  }

  return { teachers: [...groups.values()], unassigned };
}

function joinNames(names: string[]): string {
  return names.length <= 1
    ? names.join("")
    : `${names.slice(0, -1).join(", ")} and ${names[names.length - 1]}`;
}

export default function ContactUsScreen({ navigation, route }: any) {
  const insets = useSafeAreaInsets();
  const { isDark } = useAppTheme();
  const student = route?.params?.student;
  const contacts = useApiResource(getGuardianContacts);
  const grouped = useMemo(() => groupByTeacher(contacts.data ?? []), [contacts.data]);

  const openPhone = async (scheme: "tel" | "sms", number: string) => {
    const url = `${scheme}:${number.replace(/[^\d+]/g, "")}`;
    try {
      await Linking.openURL(url);
    } catch {
      showMessage(
        scheme === "tel" ? "Unable to call" : "Unable to send a message",
        `This device can't open the ${scheme === "tel" ? "phone" : "messages"} app. The number is ${number}.`,
      );
    }
  };

  const iconColor = isDark ? DarkColors.icon : "#365C55";

  const renderBody = () => {
    if (contacts.loading && !contacts.data) {
      return <LoadingState message="Loading contacts..." />;
    }

    if (!contacts.data) {
      return (
        <ErrorState
          message={contacts.error ?? "Contacts could not be loaded."}
          onRetry={contacts.retry}
        />
      );
    }

    if (grouped.teachers.length === 0) {
      return (
        <EmptyState
          icon="people-outline"
          title="No teacher assigned yet"
          message="Contact details appear here once a teacher starts recording your child's progress."
        />
      );
    }

    return (
      <>
        <RefreshNotice message={contacts.error} onRetry={contacts.retry} />

        {grouped.teachers.map(({ key, teacher, childNames }) => (
          <View key={key} style={[styles.card, isDark && darkStyles.card]}>
            <View style={styles.cardTop}>
              <View style={[styles.cardIcon, isDark && darkStyles.surfaceMuted]}>
                <Ionicons name="school-outline" size={22} color={iconColor} />
              </View>
              <View style={styles.cardText}>
                <Text style={[styles.cardTitle, isDark && darkStyles.text]}>{fullName(teacher)}</Text>
                <Text style={[styles.cardSubtitle, isDark && darkStyles.mutedText]}>
                  Teacher of {joinNames(childNames)}
                </Text>
              </View>
            </View>

            {teacher.contact_number ? (
              <>
                <View style={[styles.divider, isDark && darkStyles.divider]} />
                <View style={styles.phoneRow}>
                  <Ionicons name="call-outline" size={18} color={iconColor} />
                  <Text style={[styles.phoneText, isDark && darkStyles.text]} selectable>
                    {teacher.contact_number}
                  </Text>
                </View>
                <View style={styles.actions}>
                  <TouchableOpacity
                    style={styles.actionButton}
                    activeOpacity={0.8}
                    accessibilityRole="button"
                    accessibilityLabel={`Call ${fullName(teacher)}`}
                    onPress={() => void openPhone("tel", teacher.contact_number as string)}
                  >
                    <Ionicons name="call" size={16} color="#FFFFFF" />
                    <Text style={styles.actionText}>Call</Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={[styles.actionButton, styles.actionButtonSecondary, isDark && darkStyles.secondaryButton]}
                    activeOpacity={0.8}
                    accessibilityRole="button"
                    accessibilityLabel={`Send a text message to ${fullName(teacher)}`}
                    onPress={() => void openPhone("sms", teacher.contact_number as string)}
                  >
                    <Ionicons name="chatbubble-outline" size={16} color={isDark ? DarkColors.accent : "#0B7F8F"} />
                    <Text style={[styles.actionText, styles.actionTextSecondary, isDark && darkStyles.accentText]}>
                      Text
                    </Text>
                  </TouchableOpacity>
                </View>
              </>
            ) : (
              <Text style={[styles.noPhone, isDark && darkStyles.mutedText]}>
                No contact number on file.
              </Text>
            )}
          </View>
        ))}

        {grouped.unassigned.length > 0 && (
          <Text style={[styles.note, isDark && darkStyles.mutedText]}>
            No teacher has been assigned to {joinNames(grouped.unassigned)} yet.
          </Text>
        )}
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

        <Text style={[styles.headerTitle, isDark && darkStyles.text]}>Contact Us</Text>

        <View style={styles.headerSpacer} />
      </View>

      <ScrollView
        style={styles.scrollView}
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={contacts.refreshing}
            onRefresh={contacts.refresh}
            tintColor="#0BA8BD"
            colors={["#0BA8BD"]}
          />
        }
      >
        <Text style={[styles.pageTitle, isDark && darkStyles.text]}>Get in touch</Text>
        <Text style={[styles.pageDescription, isDark && darkStyles.mutedText]}>
          Reach your child's teacher for questions about their progress.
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

  card: {
    backgroundColor: "#FFFFFF",
    borderRadius: 18,
    borderWidth: 1,
    borderColor: "#E9EEEC",
    padding: 16,
    marginBottom: 14,
  },

  cardTop: {
    flexDirection: "row",
    alignItems: "center",
  },

  cardIcon: {
    width: 46,
    height: 46,
    borderRadius: 14,
    backgroundColor: "#EEF5F1",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 13,
  },

  cardText: {
    flex: 1,
  },

  cardTitle: {
    fontSize: 16,
    fontWeight: "600",
    color: "#263447",
  },

  cardSubtitle: {
    fontSize: 12,
    lineHeight: 18,
    color: "#66756F",
    marginTop: 3,
  },

  divider: {
    height: 1,
    backgroundColor: "#EDF0EF",
    marginVertical: 14,
  },

  phoneRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    marginBottom: 14,
  },

  phoneText: {
    fontSize: 15,
    fontWeight: "600",
    color: "#263447",
  },

  actions: {
    flexDirection: "row",
    gap: 10,
  },

  actionButton: {
    flex: 1,
    height: 46,
    borderRadius: 23,
    backgroundColor: "#0BA8BD",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 7,
  },

  actionButtonSecondary: {
    backgroundColor: "#E6F7F9",
  },

  actionText: {
    color: "#FFFFFF",
    fontSize: 14,
    fontWeight: "700",
  },

  actionTextSecondary: {
    color: "#0B7F8F",
  },

  noPhone: {
    fontSize: 12,
    color: "#66756F",
    marginTop: 12,
  },

  note: {
    fontSize: 12,
    lineHeight: 18,
    color: "#66756F",
    marginTop: 4,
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

  accentText: {
    color: DarkColors.accent,
  },

  card: {
    backgroundColor: DarkColors.surface,
    borderColor: DarkColors.border,
  },

  surfaceMuted: {
    backgroundColor: DarkColors.surfaceMuted,
  },

  secondaryButton: {
    backgroundColor: DarkColors.surfaceMuted,
  },

  divider: {
    backgroundColor: DarkColors.border,
  },
});
