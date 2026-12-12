import React from "react";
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
import Ionicons from "@expo/vector-icons/Ionicons";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { BottomMenu } from "../components/bottom-menu";
import { DarkColors, Layout } from "../constants/theme";
import { ECCD_DOMAINS } from "../constants/eccd-domains";
import { useAppTheme } from "../hooks/use-app-theme";

export default function ECCDChecklistScreen({
  navigation,
  route,
}: any) {
  const { width, height } = useWindowDimensions();
  const insets = useSafeAreaInsets();
  const { isDark } = useAppTheme();

  const compact = height < Layout.compactHeight;
  const small = width < Layout.smallWidth;
  const student = route?.params?.student;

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
          <Ionicons
            name="chevron-back"
            size={25}
            color={isDark ? DarkColors.text : "#284F47"}
          />
        </TouchableOpacity>

        <Text
          style={[
            styles.headerTitle,
            compact && styles.compactHeaderTitle,
          isDark && darkStyles.text,
          ]}
        >
          ECCD Checklist
        </Text>

        <View style={styles.headerSpacer} />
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
            styles.listContent,
            {
              paddingHorizontal: small ? 16 : 22,
              paddingTop: compact ? 10 : 16,
              paddingBottom: 16,
            },
          ]}
          showsVerticalScrollIndicator={false}
        >
          <Text
            style={[
              styles.sectionTitle,
              compact && styles.compactSectionTitle,
            isDark && darkStyles.text,
            ]}
          >
            Development Areas
          </Text>

          <Text style={[styles.sectionSubtitle, isDark && darkStyles.mutedText]}>
            Choose an area to view developmental skills.
          </Text>

          {ECCD_DOMAINS.map((category) => (
            <TouchableOpacity
              key={category.key}
              style={[
                styles.categoryCard,
                {
                  backgroundColor: category.color,
                },
                compact && styles.compactCategoryCard,
              ]}
              activeOpacity={0.8}
              accessibilityRole="button"
              onPress={() =>
                navigation.navigate("Domain", { student, domainKey: category.key })
              }
            >
              <View
                style={[
                  styles.iconCircle,
                  compact && styles.compactIconCircle,
                ]}
              >
                <Ionicons
                  name={category.icon}
                  size={compact ? 21 : 24}
                  color="#365C55"
                />
              </View>

              <View style={styles.categoryInfo}>
                <Text
                  style={[
                    styles.categoryTitle,
                    compact && styles.compactCategoryTitle,
                  ]}
                  numberOfLines={2}
                  adjustsFontSizeToFit
                >
                  {category.title}
                </Text>

                <Text style={styles.categorySubtitle}>
                  {category.label}
                </Text>
              </View>

              <Ionicons
                name="chevron-forward"
                size={20}
                color="#496E65"
              />
            </TouchableOpacity>
          ))}
        </ScrollView>
      </ImageBackground>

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
    fontSize: 21,
  },

  headerSpacer: {
    width: 40,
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

  listContent: {
    width: "100%",
    maxWidth: Layout.maxContentWidth,
    alignSelf: "center",
    flexGrow: 1,
  },

  sectionTitle: {
    fontSize: 20,
    fontWeight: "800",
    color: "#284F47",
    marginBottom: 4,
  },

  compactSectionTitle: {
    fontSize: 18,
  },

  sectionSubtitle: {
    fontSize: 13,
    color: "#4E6860",
    marginBottom: 15,
  },

  categoryCard: {
    width: "100%",
    minHeight: 82,
    borderRadius: 18,
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 13,
    paddingVertical: 11,
    marginBottom: 11,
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

  compactCategoryCard: {
    minHeight: 70,
    paddingVertical: 8,
    marginBottom: 8,
  },

  iconCircle: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: "rgba(255,255,255,0.65)",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 13,
  },

  compactIconCircle: {
    width: 38,
    height: 38,
    borderRadius: 12,
    marginRight: 11,
  },

  categoryInfo: {
    flex: 1,
    marginRight: 8,
  },

  categoryTitle: {
    fontSize: 14,
    fontWeight: "800",
    color: "#294E46",
  },

  compactCategoryTitle: {
    fontSize: 13,
  },

  categorySubtitle: {
    fontSize: 12,
    color: "#3F5B53",
    marginTop: 4,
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

  mutedText: {
    color: DarkColors.textMuted,
  },

  backgroundImage: {
    opacity: 0.08,
  },
});
