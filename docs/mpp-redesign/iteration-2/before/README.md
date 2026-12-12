# Rendered baseline

Captured from the local Laravel routes with their built assets and separate authenticated fixture accounts. The fixture has two 2027 batches with 108 synthetic positions each, six HO division or Store brand groups per batch, and overlapping HOD assignments. One batch is in preparation. The other has a baseline and one submitted group.

| Screen | Desktop · 1440 × 900 | Tablet · 768 × 1024 | Mobile · 390 × 844 |
| --- | --- | --- | --- |
| Login | [Desktop](guest-1440.png) | [Tablet](guest-768.png) | [Mobile](guest-390.png) |
| HROD dashboard | [Desktop](overview-1440.png) | [Tablet](overview-768.png) | [Mobile](overview-390.png) |
| HOD workspace | [Desktop](hod-home-1440.png) | [Tablet](hod-home-768.png) | [Mobile](hod-home-390.png) |
| HOD assignments | [Desktop](membership-1440.png) | [Tablet](membership-768.png) | [Mobile](membership-390.png) |
| My assigned positions | [Desktop](planning-1440.png) | [Tablet](planning-768.png) | [Mobile](planning-390.png) |
| Manage position | [Desktop](position-1440.png) | [Tablet](position-768.png) | [Mobile](position-390.png) |
| Submission monitoring | [Desktop](monitor-1440.png) | [Tablet](monitor-768.png) | [Mobile](monitor-390.png) |
| Baseline comparison and audit log | [Desktop](baseline-1440.png) | [Tablet](baseline-768.png) | [Mobile](baseline-390.png) |

[Expanded synthetic change event](baseline-expanded.png)

The desktop and mobile planning tables start 1,476 and 1,870 CSS pixels from the page top. The HROD group's status table starts at 723 and 1,056 pixels respectively. These are measurements for this fixture and these viewport sizes.

For the display discrepancy, the synthetic batch contains 108 positions in both snapshots. Direct read-only totals give 108 baseline December Y values and 107 current December Y values. The rendered comparison displays 1, 1 and variance 0. The HOD summary displays December headcount 1. Both aggregate queries use month attribute names with boolean Eloquent casts. Preserve the existing individual-position tri-state values when correcting aggregate presentation.
