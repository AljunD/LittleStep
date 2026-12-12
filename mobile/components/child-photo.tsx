import React, { useEffect, useState } from "react";
import { ActivityIndicator, Image, StyleSheet, View } from "react-native";
import Ionicons from "@expo/vector-icons/Ionicons";

import { DarkColors } from "../constants/theme";
import { useAppTheme } from "../hooks/use-app-theme";
import { getGuardianChildPhotoSource, GuardianPhotoSource } from "../services/guardianApi";

type ChildPhotoProps = {
  photoUrl: string | null;
  name: string;
  size: number;
  borderRadius: number;
};

/** The child's photo, or a person icon when there is none or it can't be loaded. Never holds up the screen it is on. */
export function ChildPhoto({ photoUrl, name, size, borderRadius }: ChildPhotoProps) {
  const { isDark } = useAppTheme();
  const [loaded, setLoaded] = useState<{ photoUrl: string; source: GuardianPhotoSource | null } | null>(null);

  useEffect(() => {
    if (!photoUrl) {
      return undefined;
    }

    let isMounted = true;

    void getGuardianChildPhotoSource(photoUrl)
      .catch(() => null)
      .then((source) => {
        if (isMounted) {
          setLoaded({ photoUrl, source });
        }
      });

    return () => {
      isMounted = false;
    };
  }, [photoUrl]);

  const photo = loaded?.photoUrl === photoUrl ? loaded : null;
  const shape = { width: size, height: size, borderRadius };
  const iconColor = isDark ? DarkColors.icon : "#6F9A8F";

  if (photo?.source) {
    return (
      <Image
        source={photo.source}
        style={[styles.photo, shape]}
        resizeMode="cover"
        // Android: decode at the shown size, not the full photo (a 1200 px photo is about 4 MB in memory).
        resizeMethod="resize"
        accessibilityLabel={`Photo of ${name}`}
        onError={() => setLoaded({ photoUrl: photo.photoUrl, source: null })}
      />
    );
  }

  return (
    <View style={[styles.photo, styles.placeholder, shape, isDark && darkStyles.placeholder]}>
      {photoUrl && !photo ? (
        <ActivityIndicator size="small" color={iconColor} />
      ) : (
        <Ionicons name="person" size={Math.round(size * 0.44)} color={iconColor} />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  photo: {
    backgroundColor: "#E7EFEB",
  },

  placeholder: {
    alignItems: "center",
    justifyContent: "center",
  },
});

const darkStyles = StyleSheet.create({
  placeholder: {
    backgroundColor: DarkColors.surfaceMuted,
  },
});
