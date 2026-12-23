# Prep Log

Prep Log tracks one person's progress toward a fitness goal and suggests changes to their targets as the evidence comes in.

## Language

### Goals

**Goal**:
What a person is currently training and eating for: a cut, bulk, recomp, maintenance or strength goal. A person has one active goal at a time; earlier ones are kept as history.
_Avoid_: Program, phase, plan

**Cut**:
A goal to lose fat at a controlled rate while keeping strength.
_Avoid_: Diet, prep, shred

**Bulk**:
A goal to gain weight slowly to build muscle.
_Avoid_: Mass phase, surplus

**Recomp**:
A goal to hold weight roughly steady while the waist shrinks or lifts improve.
_Avoid_: Body recomposition, lean bulk

**Maintenance**:
A goal to hold weight within a range.
_Avoid_: Diet break

**Strength goal**:
A goal to raise e1RM on key lifts, with weight steady or rising slightly.
_Avoid_: Powerlifting, peaking

### Tracking

**Target**:
The daily calories, protein, carbs and fat a person aims for under their active goal.
_Avoid_: Limit, budget, macro goal

**Food entry**:
One logged item with a name, calories, protein, carbs and fat. A day's totals are the sum of its food entries.
_Avoid_: Meal, food, daily totals

**Tracking-only**:
The state of a person who can log everything but gets no calorie targets or suggestions, because a health screening answer makes general formulas unsafe for them.
_Avoid_: Restricted user, limited mode

**Maintenance calories**:
The estimated daily calories at which a person's weight holds steady. Targets are set relative to it.
_Avoid_: TDEE, maintenance (that is a goal)

**Calorie floor**:
The lowest calorie target a person may have, however it is set.
_Avoid_: Minimum, limit

**Cut limit**:
The lowest target Prep Log works out for a cut: 30% below maintenance calories by the formula. The calorie floor counts instead when it is higher, and a target set by hand may go below the cut limit.
_Avoid_: Calorie floor, maximum deficit

**7-day average**:
The mean of a person's weigh-ins over the last seven days. Trends are read from it, never from a single weigh-in.
_Avoid_: Current weight, trend weight

**Weekly rate**:
How fast a person's weekly average weight is changing, as a percentage of body weight per week. Negative means losing.
_Avoid_: Trend, pace, speed

**e1RM**:
The heaviest single repetition a set suggests a person could lift. Only sets of 1 to 12 repetitions count.
_Avoid_: 1RM, max, PR

**Key lift**:
An exercise a person has chosen to judge their strength by. A person has at most six.
_Avoid_: Main lift, compound

**Measurement**:
A dated waist, chest, arm or thigh circumference.
_Avoid_: Body stats, body composition

### Body

**BMI**:
Weight in kg divided by the square of height in metres. It can't tell muscle from fat.
_Avoid_: Body score, healthy weight

**Ideal weight**:
What four old formulas give for a height. They inform, and nobody has to reach them.
_Avoid_: Goal weight, target weight

**Muscular potential**:
Roughly the most a man may weigh at a given body fat after years of lifting without drugs, by a rule of thumb.
_Avoid_: Genetic limit, goal physique

**Example macros**:
Three ways to split the calories that a goal would start with. They are never a person's target.
_Avoid_: Suggested macros, target

**Progress photo**:
A photo of a person in one pose on one date, which only they can open.
_Avoid_: Picture, selfie, before and after

**Pose**:
How a person stands in a progress photo, one of ten. Only photos in the same pose are compared.
_Avoid_: Angle, view

**Photo review**:
What Claude describes in a person's chosen progress photos: a rough body fat range, muscle groups, changes, and what makes the photos hard to compare. No calculation uses it.
_Avoid_: Assessment, score, diagnosis

**Muscle group**:
One of the 13 parts of the body that the muscle map shows and a photo review can name.
_Avoid_: Body part, muscle

**Main group**:
The muscle group an exercise trains most. Each set counts as one for it.
_Avoid_: Primary muscle, target muscle

**Helping group**:
A muscle group that works along in an exercise. Each set counts as a half for it. Only starter exercises have them.
_Avoid_: Secondary muscle, synergist

**Muscle map**:
The sets each muscle group got in the last 7 days, as a list and on a drawing of a general body.
_Avoid_: Heat map, body scan

### Guidance

**Check-in**:
A review, at most every 14 days, that compares recent logs with the active goal and may suggest a target change, which the person accepts or rejects.
_Avoid_: Review, report, weigh-in

**Falling lift**:
A key lift whose best weekly e1RM has dropped by more than 1% two weeks in a row.
_Avoid_: Stalled lift, regression

**Coach**:
The AI that answers questions from a person's own logs and writes drafts. It never sets targets or saves entries.
_Avoid_: Assistant, bot, trainer

**Draft**:
Log entries the coach has read from typed text and the person has not yet confirmed. A draft is not part of the log.
_Avoid_: Suggestion, pending entry
