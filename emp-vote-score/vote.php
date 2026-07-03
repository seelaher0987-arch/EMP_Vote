<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/Config.PHP';

// ---- Validate the employee ID server-side --------------------------
// The entrance page's ID list is a UX shortcut only; this is the real gate.
$rawId = $_GET['id'] ?? '';
$employee = null;

if (ctype_digit((string) $rawId)) {
    $employeeId = (int) $rawId;
    $stmt = $conn->prepare("SELECT id, name, role, avatar_path FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employeeId);
    $stmt->execute();
    $employee = $stmt->get_result()->fetch_assoc();
}

if (!$employee) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
        <title>Employee Not Found</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    </head>
    <body class="font-['Inter'] bg-slate-50 min-h-screen flex items-center justify-center p-6">
        <div class="max-w-sm w-full bg-white rounded-3xl shadow-xl border border-slate-100 p-8 text-center space-y-4">
            <div class="text-5xl">🔍</div>
            <h1 class="text-xl font-bold text-slate-800">We couldn't find that employee</h1>
            <p class="text-sm text-slate-500">The ID you scanned or entered doesn't match anyone active in our system. Please check the badge and try again.</p>
            <a href="index.html" class="inline-block w-full px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-2xl text-sm">Back to Entrance</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/**
 * Renders an employee photo with an automatic fallback: if the image
 * fails to load (missing file, bad path) or no avatar_path is set,
 * a generic blue "person" icon is shown instead of a broken image.
 */
function avatar_html(?string $src, string $alt, string $sizeClasses, string $iconTextSize, string $extraImgClasses = ''): string
{
    $altSafe = htmlspecialchars($alt);
    $fallback = "<div class=\"$sizeClasses rounded-full bg-primary flex items-center justify-center\">"
        . "<span class=\"material-symbols-outlined text-white $iconTextSize filled-icon\">person</span></div>";

    if (empty($src)) {
        return "<div class=\"$sizeClasses shrink-0\">$fallback</div>";
    }

    $srcSafe = htmlspecialchars($src);
    return "<div class=\"relative $sizeClasses shrink-0\">"
        . "<img src=\"$srcSafe\" alt=\"$altSafe\" "
        . "onerror=\"this.style.display='none'; this.nextElementSibling.style.display='flex';\" "
        . "class=\"$sizeClasses rounded-full object-cover $extraImgClasses\"/>"
        . "<div class=\"hidden $sizeClasses rounded-full bg-primary items-center justify-center absolute inset-0\">"
        . "<span class=\"material-symbols-outlined text-white $iconTextSize filled-icon\">person</span></div>"
        . "</div>";
}

// CSRF token for the submit_feedback.PHP POST.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Safe payload handed to script.js — never trust raw PHP vars in inline JS.
$appDataJson = json_encode([
    'employee'   => [
        'id'     => (int) $employee['id'],
        'name'   => $employee['name'],
        'role'   => $employee['role'],
        'avatar' => $employee['avatar_path'],
    ],
    'csrfToken'  => $_SESSION['csrf_token'],
    'apiBase'    => 'api',
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Vote for <?= htmlspecialchars($employee['name']) ?> — Star Employee</title>

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"/>

    <script>
        // Must run before the Tailwind CDN script scans the page,
        // so this stays inline rather than moving into script.js.
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "on-primary-fixed-variant": "#003fa4",
                        "on-primary": "#ffffff",
                        "secondary-container": "#dae4ee",
                        "surface-container": "#e5eeff",
                        "surface-container-low": "#eff4ff",
                        "outline-variant": "#c2c6d8",
                        "on-secondary-container": "#5c666e",
                        "on-surface-variant": "#424656",
                        "on-background": "#0b1c30",
                        "surface-container-lowest": "#ffffff",
                        "outline": "#727687",
                        "primary-container": "#0066ff",
                        "primary": "#0050cb",
                        "on-surface": "#0b1c30",
                        "background": "#f8f9ff",
                        "surface": "#f8f9ff",
                        "on-primary-container": "#001a41",
                        "primary-fixed": "#dae4ee"
                    },
                    borderRadius: { xl: "0.75rem", full: "9999px" },
                    spacing: { md: "16px", lg: "24px", xl: "32px", gutter: "16px", xs: "8px", sm: "12px", "container-margin": "20px" },
                    fontFamily: {
                        "headline-sm": ["Inter"], "label-md": ["Inter"], "body-md": ["Inter"],
                        "label-lg": ["Inter"], "headline-md": ["Inter"], "headline-lg-mobile": ["Inter"]
                    },
                    fontSize: {
                        "headline-sm": ["20px", { lineHeight: "28px", fontWeight: "600" }],
                        "label-md": ["12px", { lineHeight: "16px", letterSpacing: "0.02em", fontWeight: "500" }],
                        "body-md": ["14px", { lineHeight: "20px", fontWeight: "400" }],
                        "label-lg": ["14px", { lineHeight: "20px", fontWeight: "600" }],
                        "headline-md": ["24px", { lineHeight: "32px", letterSpacing: "-0.01em", fontWeight: "600" }],
                        "headline-lg-mobile": ["26px", { lineHeight: "32px", fontWeight: "700" }]
                    }
                }
            }
        };
    </script>
</head>
<body class="bg-background text-on-background">

<div class="max-w-md mx-auto min-h-screen flex flex-col">

    <!-- ============================================================ -->
    <!-- VIEW 1 — RATING                                               -->
    <!-- ============================================================ -->
    <section id="view-1" class="flex-1 flex flex-col items-center justify-center px-lg py-xl space-y-lg text-center">
        <div class="space-y-xs">
            <h1 class="font-headline-md text-headline-md text-on-surface">How was your experience?</h1>
            <p class="font-body-md text-body-md text-on-surface-variant">Your feedback helps us provide a better service.</p>
        </div>

        <div class="w-full bg-surface-container-lowest rounded-xl p-lg shadow-sm border border-outline-variant/40 flex flex-col items-center space-y-sm">
            <?= avatar_html($employee['avatar_path'], $employee['name'], 'w-16 h-16', 'text-3xl', 'border-2 border-surface-container-lowest shadow') ?>
            <div>
                <p class="font-label-lg text-label-lg text-on-surface"><?= htmlspecialchars($employee['name']) ?></p>
                <p class="font-label-md text-label-md text-on-surface-variant"><?= htmlspecialchars($employee['role']) ?></p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <?php for ($i = 0; $i < 5; $i++): ?>
                <button type="button" class="v1-star-btn p-1 rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary" aria-label="Rate <?= $i + 1 ?> star<?= $i === 0 ? '' : 's' ?>">
                    <span class="material-symbols-outlined text-4xl text-outline-variant">star</span>
                </button>
            <?php endfor; ?>
        </div>
        <p id="v1-rating-label" class="font-label-lg text-label-lg text-primary opacity-0 transition-opacity h-5">&nbsp;</p>

        <button id="v1-next-btn" disabled
            class="w-full max-w-xs px-8 py-3.5 bg-primary text-on-primary font-semibold rounded-2xl text-sm shadow-md transition-all opacity-50 cursor-not-allowed">
            Continue Feedback
        </button>
    </section>

    <!-- ============================================================ -->
    <!-- VIEW 2 — FEEDBACK DETAIL                                      -->
    <!-- ============================================================ -->
    <section id="view-2" class="hidden-view flex-1 flex flex-col">
        <header class="flex items-center justify-between px-lg py-md border-b border-outline-variant/40">
            <button id="v2-back" class="text-primary" aria-label="Back">
                <span class="material-symbols-outlined">arrow_back</span>
            </button>
            <h2 class="font-label-lg text-label-lg text-primary">Feedback</h2>
            <button id="v2-close" class="text-on-surface-variant" aria-label="Close">
                <span class="material-symbols-outlined">close</span>
            </button>
        </header>

        <div class="flex-1 px-lg py-lg space-y-lg overflow-y-auto">
            <div class="flex items-center gap-sm bg-surface-container-lowest rounded-xl p-md border-l-4 border-primary shadow-sm">
                <?= avatar_html($employee['avatar_path'], $employee['name'], 'w-10 h-10', 'text-lg') ?>
                <div>
                    <p class="font-label-lg text-label-lg text-on-surface">Your rating for <?= htmlspecialchars($employee['name']) ?></p>
                    <div id="v2-stars-display" class="flex items-center gap-0.5"></div>
                </div>
            </div>

            <p class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wide">Tell us more about your experience</p>

            <div id="tag-container" class="flex flex-wrap gap-xs"></div>

            <div class="space-y-xs">
                <p class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wide">Quick Suggestions</p>
                <div id="comment-suggestions" class="space-y-xs"></div>
            </div>

            <div class="relative">
                <textarea id="feedback-comment" maxlength="500" rows="5"
                    placeholder="Share any specific details that stood out to you..."
                    class="w-full bg-surface-container-low border border-outline-variant/60 rounded-xl p-md font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant resize-none focus:border-primary focus:ring-1 focus:ring-primary"></textarea>
                <span class="absolute bottom-3 right-3 font-label-md text-label-md text-outline"><span id="char-count">0</span>/500</span>
            </div>
        </div>

        <div class="px-lg py-lg">
            <button id="submit-btn" class="w-full px-8 py-3.5 bg-primary text-on-primary font-semibold rounded-2xl text-sm shadow-md transition-all">
                Submit Feedback
            </button>
        </div>
    </section>

    <!-- ============================================================ -->
    <!-- VIEW 3 — EMPLOYEE PERFORMANCE DASHBOARD                       -->
    <!-- ============================================================ -->
    <section id="view-3" class="hidden-view flex-1 flex flex-col">
        <header class="flex items-center gap-sm px-lg py-md">
            <button id="v3-reset" class="text-primary" aria-label="Vote for another employee">
                <span class="material-symbols-outlined">arrow_back</span>
            </button>
            <h2 class="font-label-lg text-label-lg text-primary">Employee Performance</h2>
        </header>

        <div class="px-lg space-y-lg pb-xl">
            <div class="bg-primary-container text-on-primary rounded-xl p-lg flex items-center gap-md shadow">
                <?= avatar_html($employee['avatar_path'], $employee['name'], 'w-16 h-16', 'text-3xl', 'border-2 border-white/60') ?>
                <div class="space-y-0.5">
                    <p class="font-headline-sm text-headline-sm"><?= htmlspecialchars($employee['name']) ?></p>
                    <p class="font-body-md text-body-md opacity-90"><?= htmlspecialchars($employee['role']) ?></p>
                    <div class="flex items-center gap-1.5">
                        <div id="dash-hero-stars" class="flex text-yellow-300"></div>
                        <span id="dash-hero-avg" class="font-label-lg text-label-lg">0.0</span>
                        <span id="dash-hero-count" class="font-label-md text-label-md opacity-80">(0 Reviews)</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-sm">
                <div class="bg-surface-container-lowest rounded-xl p-md border border-outline-variant/40">
                    <p class="font-label-md text-label-md text-on-surface-variant">Live Avg Score</p>
                    <p id="dash-box-avg" class="font-headline-sm text-headline-sm text-primary">0.0</p>
                </div>
                <div class="bg-surface-container-lowest rounded-xl p-md border border-outline-variant/40">
                    <p class="font-label-md text-label-md text-on-surface-variant">Total Database</p>
                    <p id="dash-box-count" class="font-headline-sm text-headline-sm text-on-surface">0 Reviews</p>
                </div>
            </div>

            <div class="space-y-sm">
                <p class="font-label-lg text-label-lg text-on-surface">Customer Input &amp; Comments Feed</p>
                <div id="feedback-stream" class="space-y-sm"></div>
            </div>
        </div>
    </section>

</div>

<script>
    // Handed off to script.js — never trust raw PHP vars in inline JS,
    // so this is JSON-encoded with HEX escaping above.
    window.__APP_DATA__ = <?= $appDataJson ?>;
</script>
<script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>" defer></script>
</body>
</html>