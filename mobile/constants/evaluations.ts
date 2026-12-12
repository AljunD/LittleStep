export const EVALUATION_ROUNDS = [1, 2, 3] as const;

export const ROUND_LABELS: Record<number, string> = {
  1: "1st Eval",
  2: "2nd Eval",
  3: "3rd Eval",
};

/** The round in a sentence, e.g. "1st evaluation". */
export function evaluationName(round: number): string {
  return ROUND_LABELS[round].replace(" Eval", " evaluation");
}
