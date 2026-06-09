<?php
require_once "includes/auth.php";
require_once "includes/db.php";
require_once "includes/config.php";

$user_id = $_SESSION["user_id"];
$generated_plan = "";
$responded_provider = "";
$errors = [];

$stmt = $pdo->prepare(
    "SELECT module_name, difficulty, career_importance, progress, understanding_level, exam_date
     FROM modules
     WHERE user_id = :user_id
     ORDER BY exam_date ASC"
);
$stmt->execute([
    "user_id" => $user_id
]);

$modules = $stmt->fetchAll();

// --- Offline fallback: builds a plan from the student's actual modules ---
function generate_offline_plan($modules) {
    // Sort by urgency: nearest exam + lowest progress + highest difficulty
    usort($modules, function($a, $b) {
        $da = strtotime($a["exam_date"]) - time();
        $db = strtotime($b["exam_date"]) - time();
        $score_a = $da - ($a["progress"] * 100) + ($a["difficulty"] * 200);
        $score_b = $db - ($b["progress"] * 100) + ($b["difficulty"] * 200);
        return $score_a - $score_b;
    });

    // Take top 3 modules (or fewer)
    $top = array_slice($modules, 0, min(3, count($modules)));
    $names = array_map(function($m) { return $m["module_name"]; }, $top);

    // Calculate time splits based on urgency
    $total_weight = 0;
    $weights = [];
    foreach ($top as $m) {
        $days_left = max(1, (strtotime($m["exam_date"]) - time()) / 86400);
        $w = (100 - $m["progress"]) * $m["difficulty"] / $days_left;
        $weights[] = $w;
        $total_weight += $w;
    }
    $splits = [];
    foreach ($weights as $w) {
        $splits[] = max(15, round(($w / max(1, $total_weight)) * 100));
    }
    // Normalize to 100
    $sum = array_sum($splits);
    if ($sum > 0) {
        foreach ($splits as &$s) { $s = round($s / $sum * 100); }
        unset($s);
    }

    $n = count($names);
    $splitLine = "";
    for ($i = 0; $i < $n; $i++) {
        $splitLine .= $names[$i] . " " . $splits[$i] . "%";
        if ($i < $n - 1) $splitLine .= " | ";
    }

    $m1 = $names[0] ?? "Module A";
    $m2 = $names[1] ?? ($names[0] ?? "Module B");
    $m3 = $names[2] ?? ($names[1] ?? $names[0] ?? "Module C");

    $plan = "7-DAY REVISION SPRINT
Goal: Maximize retention for upcoming exams through active recall, timed practice, and strategic prioritization of weak areas.
Daily study time: 3-3.5 hours + breaks
Time split: {$splitLine}

---

DAY 1 - Foundations & Quick Wins

Time        | Module           | Task                                          | Purpose
0:00-0:10   | Prep             | Clear desk, write today's three goals on paper | Set focus
0:10-1:10   | {$m1} (1h)       | Review all lecture notes and rewrite 10 key definitions on flashcards | Active recall, build memory anchors
1:10-1:20   | Break (10m)      | Stretch, hydrate                              |
1:20-2:10   | {$m2} (50m)      | Summarize main concepts in bullet points; teach summary aloud to an imaginary peer | Deep processing through verbalization
2:10-2:20   | Break (10m)      | Walk around, eye rest                         |
2:20-2:55   | {$m3} (35m)      | Solve 5 practice problems from the weakest topic area | Practice application
2:55-3:05   | Break (10m)      | Light snack                                   |
3:05-3:30   | {$m3} (25m)      | Create a one-page cheat-sheet of key formulas and concepts | Consolidate resources
3:30-3:35   | Wrap-up          | Note which tasks felt hardest; set tomorrow's micro-goal | Metacognition

Takeaway: Every small win builds momentum toward the exam.

---

DAY 2 - Deep Dive

Time        | Module           | Task                                          | Purpose
0:00-0:10   | Prep             | Review yesterday's flashcards (quick self-quiz) | Spaced repetition
0:10-1:10   | {$m2} (1h)       | Read chapter on weakest topic, create a mind-map linking all key relationships | Visual encoding for complex concepts
1:10-1:20   | Break (10m)      | Deep breathing exercises                      |
1:20-2:10   | {$m1} (50m)      | Attempt 8 practice questions without notes, then check answers | Self-testing under pressure
2:10-2:20   | Break (10m)      | Hydrate, listen to music                      |
2:20-2:55   | {$m3} (35m)      | Re-read lecture slides and write 3 potential exam questions with model answers | Anticipate exam format
2:55-3:05   | Break (10m)      | Stretch, walk                                 |
3:05-3:30   | {$m1} (25m)      | Organize all notes into a clean summary document | Consolidation
3:30-3:35   | Wrap-up          | Rate your confidence 1-10 for each module today | Self-assessment

Takeaway: Understanding comes from wrestling with the material, not just reading it.

---

DAY 3 - Integrated Review

Time        | Module           | Task                                          | Purpose
0:00-0:10   | Prep             | Shuffle and review all flashcards from Days 1-2 | Spaced repetition
0:10-1:00   | {$m1} (50m)      | Complete a timed mini-quiz: 15 questions in 30 min, then review mistakes for 20 min | Exam simulation
1:00-1:10   | Break (10m)      | Eye rest, hydrate                             |
1:10-2:00   | {$m3} (50m)      | Work through a full problem set, noting every mistake pattern | Identify weak spots
2:00-2:10   | Break (10m)      | Walk, stretch                                 |
2:10-2:50   | {$m2} (40m)      | Create flashcards for all new terms learned this week | Active recall preparation
2:50-3:00   | Break (10m)      | Light snack, deep breathing                   |
3:00-3:30   | {$m2} (30m)      | Teach the hardest topic aloud as if explaining to a classmate | Feynman technique
3:30-3:35   | Wrap-up          | List 3 things you now understand better than Monday | Track growth

Takeaway: Mistakes are data, not failures. Each one shows you exactly where to focus next.

---

DAY 4 - Timed Past-Paper Practice

Time        | Module           | Task                                          | Purpose
0:00-0:10   | Prep             | Set up exam conditions: clear desk, timer ready, no phone | Simulate real exam
0:10-1:10   | {$m1} (1h)       | Complete a full past paper or practice exam under timed conditions (45 min) + mark answers (15 min) | Exam readiness check
1:10-1:20   | Break (10m)      | Walk, decompress                              |
1:20-2:05   | {$m2} (45m)      | Solve the 5 hardest problems from your notes; if stuck for 5 min, check solution then redo from scratch | Targeted difficulty training
2:05-2:15   | Break (10m)      | Hydrate, stretch                              |
2:15-2:55   | {$m3} (40m)      | Write a 1-page summary connecting all major topics into one narrative | See the big picture
2:55-3:05   | Break (10m)      | Deep breathing, light snack                   |
3:05-3:30   | Mixed (25m)      | Review all mistakes from today and create a "mistake log" with corrections | Learn from errors
3:30-3:35   | Wrap-up          | Identify the #1 topic per module that still needs work | Prioritize remaining days

Takeaway: A past paper is the closest thing to a crystal ball for your exam.

---

DAY 5 - Targeted Fixes

Time        | Module           | Task                                          | Purpose
0:00-0:10   | Prep             | Review mistake log from Day 4; plan targeted attacks | Strategic focus
0:10-1:00   | {$m3} (50m)      | Rework every problem you got wrong this week, plus 5 new similar ones | Overcome weak spots
1:00-1:10   | Break (10m)      | Stretch, hydrate                              |
1:10-2:00   | {$m1} (50m)      | Create a comprehensive mind-map of the entire syllabus from memory, then fill gaps with notes | Memory mapping
2:00-2:10   | Break (10m)      | Walk, music                                   |
2:10-2:50   | {$m2} (40m)      | Self-quiz: cover your notes, write everything you remember, compare with source | Retrieval practice
2:50-3:00   | Break (10m)      | Deep breathing                                |
3:00-3:30   | Mixed (30m)      | Update all cheat-sheets and flashcards with new insights from this week | Consolidate learning
3:30-3:35   | Wrap-up          | Rate confidence 1-10 again; compare with Day 2 ratings | Measure progress

Takeaway: The topics you avoid are usually the ones worth the most marks.

---

DAY 6 - Full Practice Exam

Time        | Module           | Task                                          | Purpose
0:00-0:10   | Prep             | Set exam conditions: timed, no aids, quiet space | Full simulation
0:10-1:25   | {$m1} (75m)      | Full-length practice exam covering all topics (60 min) + detailed self-marking (15 min) | Final readiness assessment
1:25-1:35   | Break (10m)      | Walk, decompress, hydrate                     |
1:35-2:20   | {$m2} (45m)      | Timed problem set: 20 questions in 35 min + review (10 min) | Speed and accuracy check
2:20-2:30   | Break (10m)      | Stretch, snack                                |
2:30-3:05   | {$m3} (35m)      | Final practice set focusing only on topics flagged in mistake log | Close remaining gaps
3:05-3:15   | Break (10m)      | Deep breathing, relax                         |
3:15-3:30   | Mixed (15m)      | Write down every mistake made today; categorize as "silly error" vs "knowledge gap" | Honest self-assessment
3:30-3:35   | Wrap-up          | Create a 5-item "must review tomorrow" list per module | Prep for final day

Takeaway: Treat this like the real thing. The pressure you feel now saves you from panic tomorrow.

---

DAY 7 - Light Review & Exam Prep

Time        | Module           | Task                                          | Purpose
0:00-0:10   | Prep             | Read your "must review" lists from Day 6 | Targeted final review
0:10-0:40   | {$m1} (30m)      | Quick flashcard run + review cheat-sheet; re-read any definitions you hesitated on | Last-minute reinforcement
0:40-0:50   | Break (10m)      | Calm walk, hydrate                            |
0:50-1:20   | {$m2} (30m)      | Skim mind-maps and summaries; quiz yourself on 5 key concepts | Confidence building
1:20-1:30   | Break (10m)      | Light snack, relax                            |
1:30-1:55   | {$m3} (25m)      | Review only the problems from your mistake log; confirm you can solve them now | Verify fixes
1:55-2:05   | Break (10m)      | Deep breathing, stretching                    |
2:05-2:25   | Logistics (20m)  | Pack exam bag: ID, pens, pencils, calculator, water, snack; check exam time and room | Eliminate day-of stress
2:25-2:30   | Wrap-up          | Set alarm, put phone away, go to bed early | Rest is the final study tool

Takeaway: You have done the work. Trust your preparation, rest well, and walk into that exam with confidence.";

    return $plan;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($modules)) {
        $errors[] = "Add modules before generating a revision plan.";
    } else {

        // --- Build the prompt from module data ---
        $module_lines = [];
        foreach ($modules as $m) {
            $days_left = max(0, (int)((strtotime($m["exam_date"]) - time()) / 86400));
            $module_lines[] = "- " . $m["module_name"]
                . ": Difficulty=" . $m["difficulty"]
                . ", Career Importance=" . $m["career_importance"]
                . ", Progress=" . $m["progress"] . "%"
                . ", Understanding=" . $m["understanding_level"]
                . ", Exam in " . $days_left . " days (" . $m["exam_date"] . ")";
        }

        $prompt = "Create a 7-day revision plan for these modules:\n\n"
            . implode("\n", $module_lines) . "\n\n"
            . "Rules: prioritize nearest exam, lowest progress, hardest difficulty. Daily study: 3-3.5h + breaks. "
            . "Give more time to struggling modules. Plain text only, no markdown symbols.\n\n"
            . "Follow this EXACT example format (copy the style precisely, adapt content to the student's modules):\n\n"
            . "7-DAY REVISION SPRINT\n"
            . "Goal: Maximize retention for the imminent exams while accelerating progress on weak modules through active recall and timed practice.\n"
            . "Daily study time: 3-3.5 hours + breaks\n"
            . "Time split: ModuleA 30%% | ModuleB 35%% | ModuleC 35%%\n\n"
            . "---\n\n"
            . "DAY 1 - Foundations & Quick Wins\n\n"
            . "Time        | Module           | Task                                          | Purpose\n"
            . "0:00-0:10   | Prep             | Clear desk, write today's three goals         | Set focus\n"
            . "0:10-1:10   | ModuleA (1h)     | Review lecture slides + rewrite key definitions on flashcards (10 cards) | Active recall, boost memory\n"
            . "1:10-1:20   | Break (10m)      | Stretch, hydrate                              |\n"
            . "1:20-2:10   | ModuleB (50m)    | Summarise Chapter 2 in bullet points; teach the summary aloud to an imaginary peer | Deep processing\n"
            . "2:10-2:20   | Break (10m)      | Walk around, eye rest                         |\n"
            . "2:20-2:55   | ModuleC (35m)    | Solve 5 problems from chapter 3 on weak concepts | Practice application\n"
            . "2:55-3:05   | Break (10m)      | Light snack                                   |\n"
            . "3:05-3:30   | ModuleC (25m)    | Create a one-page cheat-sheet of formulas used in the solved problems | Consolidate resources\n"
            . "3:30-3:35   | Wrap-up          | Note which tasks felt hardest; set tomorrow's micro-goal | Metacognition\n\n"
            . "Takeaway: Every small win builds momentum toward the exam.\n\n"
            . "---\n\n"
            . "Continue with DAY 2 through DAY 7 in the same format. Important:\n"
            . "- Each day gets a unique theme name (e.g. Deep Dive, Integrated Review, Timed Past-Paper Practice, Targeted Fixes, Full Practice Exam, Light Review & Exam Prep)\n"
            . "- Tasks must be SPECIFIC (e.g. 'Solve 5 problems from chapter 3', 'Create mind-map of Chapter 3 linking cause-effect relationships', 'Complete a timed past-paper 45 min then mark answers')\n"
            . "- Use techniques: active recall, teach-out-loud, timed practice, past papers, cheat-sheet writing, mind-maps, flashcards, self-quizzing\n"
            . "- Day 4: include timed past-paper practice for the nearest exam\n"
            . "- Day 6: full-length practice exam under real conditions\n"
            . "- Day 7: light review only, fix mistakes from Day 6, pack bag (exam IDs, pens, water), set alarm, sleep early\n"
            . "- Break activities should vary: stretch, walk, hydrate, eye rest, deep breathing, light snack\n"
            . "- Each Takeaway should be a different motivating insight\n"
            . "- Keep table columns aligned and readable";

        // --- Try providers one by one (sequential curl for shared hosting compatibility) ---
        $winner_text = "";
        $winner_name = "";
        $debug_log = [];
        $has_keys = false;

        foreach ($AI_PROVIDERS as $provider) {
            if (empty($provider["key"])) {
                continue;
            }
            $has_keys = true;

            $body_data = [
                "model"       => $provider["model"],
                "messages"    => [
                    ["role" => "user", "content" => $prompt]
                ],
                "max_tokens"  => 4096,
                "temperature" => 0.7,
                "top_p"       => 0.95,
                "stream"      => false,
            ];

            if (strpos($provider["model"], "gpt-oss") !== false || strpos($provider["model"], "nemotron") !== false) {
                $body_data["max_tokens"] = 8192;
            }

            $payload = json_encode($body_data);

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $provider["url"],
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 90,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_HTTPHEADER     => [
                    "Content-Type: application/json",
                    "Accept: application/json",
                    "Authorization: Bearer " . $provider["key"],
                ],
            ]);

            $body = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);
            curl_close($ch);

            $name = $provider["name"];

            if (!empty($curl_error)) {
                $debug_log[] = $name . ": cURL error - " . $curl_error;
                continue;
            }

            if ($http_code < 200 || $http_code >= 300) {
                $error_msg = "";
                $json = json_decode($body, true);
                if (isset($json["error"]["message"])) {
                    $error_msg = $json["error"]["message"];
                } elseif (isset($json["detail"])) {
                    $error_msg = is_string($json["detail"]) ? $json["detail"] : json_encode($json["detail"]);
                } else {
                    $error_msg = substr($body, 0, 200);
                }
                $debug_log[] = $name . ": HTTP " . $http_code . " - " . $error_msg;
                continue;
            }

            $json = json_decode($body, true);
            $text = "";

            if (isset($json["choices"][0]["message"]["content"]) && $json["choices"][0]["message"]["content"] !== null) {
                $text = trim($json["choices"][0]["message"]["content"]);
            } elseif (isset($json["choices"][0]["message"]["reasoning_content"]) && $json["choices"][0]["message"]["reasoning_content"] !== null) {
                $text = trim($json["choices"][0]["message"]["reasoning_content"]);
            }

            if (!empty($text)) {
                $winner_text = $text;
                $winner_name = $name;
                $debug_log[] = $name . ": SUCCESS";
                break; // first success wins
            } else {
                $debug_log[] = $name . ": HTTP 200 but empty content - " . substr($body, 0, 200);
            }
        }

        if (!$has_keys) {
            $errors[] = "No API keys configured. Open includes/config.php and add at least one key.";
        }

        // --- If all AI providers failed, use offline fallback ---
        if (empty($winner_text) && $has_keys) {
            $winner_text = generate_offline_plan($modules);
            $winner_name = "Offline Planner (No Internet)";
            $debug_log[] = "All providers failed. Using built-in offline plan generator.";
        }

        if (!empty($winner_text)) {
            $generated_plan = $winner_text;
            $responded_provider = $winner_name;

            // Save to database
            $stmt = $pdo->prepare(
                "INSERT INTO study_plans (user_id, generated_plan)
                 VALUES (:user_id, :generated_plan)"
            );
            $stmt->execute([
                "user_id" => $user_id,
                "generated_plan" => $generated_plan
            ]);
        } else {
            $errors[] = "All AI providers failed to respond.";
            foreach ($debug_log as $log) {
                $errors[] = $log;
            }
        }
    }
}
?>

<?php require_once "includes/header.php"; ?>
<?php require_once "includes/nav.php"; ?>

<main>
    <h2>Generate AI Revision Plan</h2>
    <p>This page sends your module data to an AI and generates a personalized 7-day revision plan.</p>

    <?php if (!empty($errors)): ?>
        <section>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section>
        <form action="generate_plan.php" method="post">
            <button type="submit">Generate 7-Day Revision Plan</button>
        </form>
    </section>

    <section>
        <h3>Module Data Used</h3>
        <?php if (empty($modules)): ?>
            <p>No modules found. Add modules first.</p>
        <?php else: ?>
            <table>
                <caption>Module Priority Data</caption>
                <thead>
                    <tr>
                        <th scope="col">Module</th>
                        <th scope="col">Difficulty</th>
                        <th scope="col">Career Importance</th>
                        <th scope="col">Progress</th>
                        <th scope="col">Understanding</th>
                        <th scope="col">Exam Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modules as $module): ?>
                        <tr>
                            <th scope="row"><?php echo htmlspecialchars($module["module_name"]); ?></th>
                            <td><?php echo htmlspecialchars($module["difficulty"]); ?></td>
                            <td><?php echo htmlspecialchars($module["career_importance"]); ?></td>
                            <td><?php echo htmlspecialchars($module["progress"]); ?>%</td>
                            <td><?php echo htmlspecialchars($module["understanding_level"]); ?></td>
                            <td><?php echo htmlspecialchars($module["exam_date"]); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <?php if (!empty($generated_plan)): ?>
        <section class="plan-output">
            <h3>Generated 7-Day Plan</h3>
            <?php if (!empty($responded_provider)): ?>
                <p><span class="ai-badge"><?php echo htmlspecialchars($responded_provider); ?></span></p>
            <?php endif; ?>

            <?php
            // --- Parse plain-text plan into styled HTML ---
            $lines = explode("\n", $generated_plan);
            $in_table = false;
            $header_printed = false;

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Skip empty lines
                if ($trimmed === "") {
                    if ($in_table) {
                        echo "</tbody></table></div>\n";
                        $in_table = false;
                        $header_printed = false;
                    }
                    continue;
                }

                // Separator
                if (preg_match('/^-{3,}$/', $trimmed)) {
                    if ($in_table) {
                        echo "</tbody></table></div>\n";
                        $in_table = false;
                        $header_printed = false;
                    }
                    echo '<hr class="plan-divider">' . "\n";
                    continue;
                }

                // Main title: 7-DAY REVISION SPRINT
                if (preg_match('/^7.DAY REVISION SPRINT/i', $trimmed)) {
                    echo '<div class="plan-title">' . htmlspecialchars($trimmed) . '</div>' . "\n";
                    continue;
                }

                // DAY header
                if (preg_match('/^DAY\s+\d/i', $trimmed)) {
                    if ($in_table) {
                        echo "</tbody></table></div>\n";
                        $in_table = false;
                        $header_printed = false;
                    }
                    echo '<div class="plan-day-title">' . htmlspecialchars($trimmed) . '</div>' . "\n";
                    continue;
                }

                // Takeaway line
                if (preg_match('/^Takeaway:/i', $trimmed)) {
                    if ($in_table) {
                        echo "</tbody></table></div>\n";
                        $in_table = false;
                        $header_printed = false;
                    }
                    echo '<div class="plan-takeaway">' . htmlspecialchars($trimmed) . '</div>' . "\n";
                    continue;
                }

                // Goal / Daily study / Time split lines
                if (preg_match('/^(Goal:|Daily study|Time split)/i', $trimmed)) {
                    echo '<div class="plan-meta">' . htmlspecialchars($trimmed) . '</div>' . "\n";
                    continue;
                }

                // Table row (contains pipes)
                if (strpos($trimmed, '|') !== false) {
                    // Skip separator rows like "--- | --- | ---"
                    if (preg_match('/^[\-\s\|]+$/', $trimmed)) {
                        continue;
                    }

                    $cells = array_map('trim', explode('|', $trimmed));
                    // Remove empty first/last if line starts/ends with |
                    if (isset($cells[0]) && $cells[0] === '') array_shift($cells);
                    if (!empty($cells) && end($cells) === '') array_pop($cells);

                    // Pad to 4 columns
                    while (count($cells) < 4) {
                        $cells[] = "";
                    }

                    // Is this the header row? (contains "Time" and "Module")
                    if (!$header_printed && preg_match('/Time/i', $cells[0]) && preg_match('/Module/i', $cells[1])) {
                        echo '<div class="plan-table-wrap"><table class="plan-table">' . "\n";
                        echo "<thead><tr>";
                        foreach ($cells as $cell) {
                            echo "<th>" . htmlspecialchars($cell) . "</th>";
                        }
                        echo "</tr></thead>\n<tbody>\n";
                        $in_table = true;
                        $header_printed = true;
                        continue;
                    }

                    // Data row — start table if header was missed
                    if (!$in_table) {
                        echo '<div class="plan-table-wrap"><table class="plan-table">' . "\n";
                        echo "<thead><tr><th>Time</th><th>Module</th><th>Task</th><th>Purpose</th></tr></thead>\n<tbody>\n";
                        $in_table = true;
                        $header_printed = true;
                    }

                    // Determine row type for styling
                    $row_class = "";
                    $mod = strtolower($cells[1]);
                    if (strpos($mod, 'prep') !== false) {
                        $row_class = "row-prep";
                    } elseif (strpos($mod, 'break') !== false) {
                        $row_class = "row-break";
                    } elseif (strpos($mod, 'wrap') !== false) {
                        $row_class = "row-wrapup";
                    } elseif (strpos($mod, 'mock') !== false || strpos($mod, 'marking') !== false || strpos($mod, 'targeted') !== false || strpos($mod, 'logistics') !== false || strpos($mod, 'relax') !== false) {
                        $row_class = "row-special";
                    } else {
                        $row_class = "row-study";
                    }

                    echo '<tr class="' . $row_class . '">';
                    echo '<td class="col-time">' . htmlspecialchars($cells[0]) . '</td>';
                    echo '<td class="col-module">' . htmlspecialchars($cells[1]) . '</td>';
                    echo '<td class="col-task">' . htmlspecialchars($cells[2]) . '</td>';
                    echo '<td class="col-purpose">' . htmlspecialchars($cells[3]) . '</td>';
                    echo "</tr>\n";
                    continue;
                }

                // Any other line (fallback)
                if ($in_table) {
                    echo "</tbody></table></div>\n";
                    $in_table = false;
                    $header_printed = false;
                }
                echo '<div class="plan-text">' . htmlspecialchars($trimmed) . '</div>' . "\n";
            }

            // Close any open table
            if ($in_table) {
                echo "</tbody></table></div>\n";
            }
            ?>
        </section>
    <?php endif; ?>
</main>

<?php require_once "includes/footer.php"; ?>
