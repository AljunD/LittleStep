import { fullName } from "./format";
import type { GuardianChild } from "./guardianApi";

/** The child the screens are about, passed along as the "student" param. */
export type Student = {
  id: number;
  name: string;
  firstName: string;
  lastName: string;
  photo_url: string | null;
};

export function toStudent(child: GuardianChild): Student {
  return {
    id: child.id,
    name: fullName(child),
    firstName: child.first_name,
    lastName: child.last_name,
    photo_url: child.photo_url,
  };
}
