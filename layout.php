<?php

include_once "auth.php";
include_once "helpers.php";

function render_page_start(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($title); ?></title>
<link rel="stylesheet" href="style.css">
<script>
(() => {
    const storedTheme = localStorage.getItem("employee-theme");
    const theme = storedTheme === "dark" ? "dark" : "light";
    document.documentElement.setAttribute("data-theme", theme);
})();
</script>
</head>
<body>
    <?php
}

function render_sidebar(string $active = "dashboard"): void
{
    $links = [
        "dashboard" => ["label" => "Dashboard", "href" => "index.php"],
        "add" => ["label" => "Add Employee", "href" => "add.php"],
        "excel" => ["label" => "Export Excel", "href" => "export_excel.php"],
        "pdf" => ["label" => "Export PDF", "href" => "export_pdf.php"],
    ];
    ?>
    <aside class="sidebar">
        <div class="brand-block">
            <div class="brand-mark">EM</div>
            <div>
                <h2>EmployeeHub</h2>
                <p>Admin Workspace</p>
            </div>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($links as $key => $link) { ?>
                <a class="sidebar-link <?php echo $active === $key ? "active" : ""; ?>" href="<?php echo e($link["href"]); ?>">
                    <?php echo e($link["label"]); ?>
                </a>
            <?php } ?>
        </nav>

        <div class="sidebar-footer">
            <span class="sidebar-user"><?php echo e(current_admin_name()); ?></span>
            <a class="btn btn-secondary btn-full" href="logout.php">Logout</a>
        </div>
    </aside>
    <?php
}

function render_app_start(string $title, string $subtitle, string $active = "dashboard", string $actionsHtml = ""): void
{
    render_page_start($title);
    ?>
<div class="app-layout">
    <?php render_sidebar($active); ?>
    <main class="app-main">
        <div class="topbar">
            <div class="topbar-meta">
                <span class="topbar-label">Signed in as</span>
                <strong><?php echo e(current_admin_name()); ?></strong>
            </div>
            <button type="button" class="btn btn-secondary theme-toggle" data-theme-toggle>Dark Mode</button>
        </div>
        <header class="page-header">
            <div>
                <span class="eyebrow">Management Suite</span>
                <h1><?php echo e($title); ?></h1>
                <p><?php echo e($subtitle); ?></p>
            </div>
            <?php if ($actionsHtml !== "") { ?>
                <div class="page-header-actions">
                    <?php echo $actionsHtml; ?>
                </div>
            <?php } ?>
        </header>
    <?php
}

function render_app_end(): void
{
    ?>
    </main>
</div>
<script>
(() => {
    const root = document.documentElement;
    const toggle = document.querySelector("[data-theme-toggle]");

    const applyTheme = (theme) => {
        root.setAttribute("data-theme", theme);
        if (toggle) {
            toggle.textContent = theme === "dark" ? "Light Mode" : "Dark Mode";
        }
    };

    applyTheme(root.getAttribute("data-theme") || "light");

    if (toggle) {
        toggle.addEventListener("click", () => {
            const nextTheme = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
            localStorage.setItem("employee-theme", nextTheme);
            applyTheme(nextTheme);
        });
    }
})();
</script>
</body>
</html>
    <?php
}

?>
