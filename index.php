<?php

include "layout.php";

require_login();

$search = trim($_GET["search"] ?? "");
$page = max(1, (int) ($_GET["page"] ?? 1));
$perPage = 5;
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) AS total FROM employees";
$listSql = "SELECT * FROM employees";
$types = "";
$params = [];

if ($search !== "") {
    $searchTerm = "%" . $search . "%";
    $whereClause = " WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? OR department LIKE ?";
    $countSql .= $whereClause;
    $listSql .= $whereClause;
    $types = "ssss";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

$countStmt = mysqli_prepare($conn, $countSql);

if ($countStmt && $types !== "") {
    bind_stmt_params($countStmt, $types, $params);
}

$totalEmployees = 0;

if ($countStmt) {
    mysqli_stmt_execute($countStmt);
    $countResult = mysqli_stmt_get_result($countStmt);
    $totalEmployees = $countResult ? (int) mysqli_fetch_assoc($countResult)["total"] : 0;
    mysqli_stmt_close($countStmt);
}

$totalPages = max(1, (int) ceil($totalEmployees / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listSql .= " ORDER BY id DESC LIMIT ? OFFSET ?";
$listStmt = mysqli_prepare($conn, $listSql);

if ($listStmt) {
    if ($types !== "") {
        $fullTypes = $types . "ii";
        $fullParams = array_merge($params, [$perPage, $offset]);
        bind_stmt_params($listStmt, $fullTypes, $fullParams);
    } else {
        mysqli_stmt_bind_param($listStmt, "ii", $perPage, $offset);
    }

    mysqli_stmt_execute($listStmt);
    $result = mysqli_stmt_get_result($listStmt);
} else {
    $result = false;
}

$stats = [
    "employees" => 0,
    "departments" => 0,
    "with_photos" => 0,
    "new_this_month" => 0,
];

$statsQuery = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS employees,
        COUNT(DISTINCT department) AS departments,
        SUM(CASE WHEN photo IS NOT NULL AND photo <> '' THEN 1 ELSE 0 END) AS with_photos,
        SUM(CASE WHEN MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE()) THEN 1 ELSE 0 END) AS new_this_month
     FROM employees"
);

if ($statsQuery) {
    $stats = mysqli_fetch_assoc($statsQuery);
}

$departmentLabels = [];
$departmentValues = [];
$departmentQuery = mysqli_query(
    $conn,
    "SELECT department, COUNT(*) AS total
     FROM employees
     GROUP BY department
     ORDER BY total DESC, department ASC
     LIMIT 6"
);

if ($departmentQuery) {
    while ($row = mysqli_fetch_assoc($departmentQuery)) {
        $departmentLabels[] = $row["department"];
        $departmentValues[] = (int) $row["total"];
    }
}

$monthlyLabels = [];
$monthlyValues = [];
$monthlyQuery = mysqli_query(
    $conn,
    "SELECT DATE_FORMAT(created_at, '%b %Y') AS month_label, COUNT(*) AS total
     FROM employees
     WHERE created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 5 MONTH)
     GROUP BY YEAR(created_at), MONTH(created_at)
     ORDER BY YEAR(created_at), MONTH(created_at)"
);

if ($monthlyQuery) {
    while ($row = mysqli_fetch_assoc($monthlyQuery)) {
        $monthlyLabels[] = $row["month_label"];
        $monthlyValues[] = (int) $row["total"];
    }
}

ob_start();
?>
<div class="page-actions-row">
    <a class="btn btn-secondary" href="export_excel.php">Export Excel</a>
    <a class="btn btn-secondary" href="export_pdf.php">Export PDF</a>
    <a class="btn btn-primary" href="add.php">Add Employee</a>
</div>
<?php
$actionsHtml = ob_get_clean();

render_app_start("Employee Dashboard", "Monitor employee data, filter records quickly, and manage the team from one workspace.", "dashboard", $actionsHtml);
?>

<section class="stats-grid">
    <article class="card stat-card">
        <span class="stat-label">Total Employees</span>
        <strong><?php echo (int) $stats["employees"]; ?></strong>
        <p>Active records stored in the database.</p>
    </article>

    <article class="card stat-card">
        <span class="stat-label">Departments</span>
        <strong><?php echo (int) $stats["departments"]; ?></strong>
        <p>Distinct departments represented in the company.</p>
    </article>

    <article class="card stat-card">
        <span class="stat-label">Photo Profiles</span>
        <strong><?php echo (int) $stats["with_photos"]; ?></strong>
        <p>Employees with an uploaded image profile.</p>
    </article>

    <article class="card stat-card">
        <span class="stat-label">New This Month</span>
        <strong><?php echo (int) $stats["new_this_month"]; ?></strong>
        <p>Records added during the current month.</p>
    </article>
</section>

<section class="charts-grid">
    <article class="card chart-card">
        <div class="chart-header">
            <div>
                <h2>Department Distribution</h2>
                <p>Employee count across the top departments.</p>
            </div>
        </div>
        <canvas id="departmentChart" class="chart-canvas" aria-label="Department chart"></canvas>
    </article>

    <article class="card chart-card">
        <div class="chart-header">
            <div>
                <h2>Hiring Trend</h2>
                <p>Employee records added over recent months.</p>
            </div>
        </div>
        <canvas id="monthlyChart" class="chart-canvas" aria-label="Monthly trend chart"></canvas>
    </article>
</section>

<section class="card panel-card">
    <div class="panel-toolbar">
        <div>
            <h2>Employee Directory</h2>
            <p>Search employees by name, email, phone number, or department.</p>
        </div>

        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="Search employee..." value="<?php echo e($search); ?>">
            <button type="submit">Search</button>
            <?php if ($search !== "") { ?>
                <a class="btn btn-secondary" href="index.php">Reset</a>
            <?php } ?>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Photo</th>
                    <th>Employee</th>
                    <th>Phone</th>
                    <th>Department</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && mysqli_num_rows($result) > 0) { ?>
                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                    <tr>
                        <td>#<?php echo (int) $row["id"]; ?></td>
                        <td>
                            <?php if (!empty($row["photo"])) { ?>
                                <img class="employee-avatar" src="<?php echo e($row["photo"]); ?>" alt="<?php echo e($row["name"]); ?>">
                            <?php } else { ?>
                                <div class="employee-avatar employee-avatar-fallback"><?php echo strtoupper(substr($row["name"], 0, 1)); ?></div>
                            <?php } ?>
                        </td>
                        <td>
                            <div class="employee-name"><?php echo e($row["name"]); ?></div>
                            <div class="employee-email"><?php echo e($row["email"]); ?></div>
                        </td>
                        <td><?php echo e($row["phone"]); ?></td>
                        <td><span class="badge"><?php echo e($row["department"]); ?></span></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-secondary" href="edit.php?id=<?php echo (int) $row["id"]; ?>">Edit</a>
                                <a class="btn btn-danger" href="delete.php?id=<?php echo (int) $row["id"]; ?>" onclick="return confirm('Delete this employee record?');">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="6" class="empty-state">
                        <h3>No matching employees found</h3>
                        <p>Try another search term or add a new employee record.</p>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <div class="pagination-bar">
        <span class="subtle">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
        <div class="pagination">
            <?php if ($page > 1) { ?>
                <a class="btn btn-secondary" href="?search=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>">Previous</a>
            <?php } ?>

            <?php if ($page < $totalPages) { ?>
                <a class="btn btn-secondary" href="?search=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>">Next</a>
            <?php } ?>
        </div>
    </div>
</section>

<?php
if ($listStmt) {
    mysqli_stmt_close($listStmt);
}
?>
<script>
const chartData = {
    departments: {
        labels: <?php echo json_encode($departmentLabels); ?>,
        values: <?php echo json_encode($departmentValues); ?>
    },
    monthly: {
        labels: <?php echo json_encode($monthlyLabels); ?>,
        values: <?php echo json_encode($monthlyValues); ?>
    }
};

(() => {
    const css = getComputedStyle(document.documentElement);
    const textColor = css.getPropertyValue("--text").trim() || "#122033";
    const mutedColor = css.getPropertyValue("--muted").trim() || "#667085";
    const lineColor = css.getPropertyValue("--line").trim() || "#d9e2ec";
    const primaryColor = css.getPropertyValue("--primary").trim() || "#0f766e";
    const secondaryColor = css.getPropertyValue("--secondary").trim() || "#1d4ed8";

    function setupCanvas(canvas) {
        const ratio = window.devicePixelRatio || 1;
        const width = canvas.clientWidth || 420;
        const height = canvas.clientHeight || 280;
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        const ctx = canvas.getContext("2d");
        ctx.scale(ratio, ratio);
        return { ctx, width, height };
    }

    function drawEmpty(ctx, width, height, message) {
        ctx.clearRect(0, 0, width, height);
        ctx.fillStyle = mutedColor;
        ctx.font = "14px Segoe UI";
        ctx.textAlign = "center";
        ctx.fillText(message, width / 2, height / 2);
    }

    function fillRoundedRect(ctx, x, y, width, height, radius) {
        const r = Math.min(radius, width / 2, height / 2);
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + width - r, y);
        ctx.quadraticCurveTo(x + width, y, x + width, y + r);
        ctx.lineTo(x + width, y + height - r);
        ctx.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
        ctx.lineTo(x + r, y + height);
        ctx.quadraticCurveTo(x, y + height, x, y + height - r);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
        ctx.fill();
    }

    function drawBarChart(canvas, labels, values) {
        if (!canvas) return;
        const { ctx, width, height } = setupCanvas(canvas);
        ctx.clearRect(0, 0, width, height);

        if (!values.length) {
            drawEmpty(ctx, width, height, "No department data available");
            return;
        }

        const padding = { top: 18, right: 18, bottom: 52, left: 38 };
        const chartWidth = width - padding.left - padding.right;
        const chartHeight = height - padding.top - padding.bottom;
        const maxValue = Math.max(...values, 1);
        const barWidth = chartWidth / values.length * 0.58;
        const gap = chartWidth / values.length;

        ctx.strokeStyle = lineColor;
        ctx.lineWidth = 1;
        for (let i = 0; i <= 4; i++) {
            const y = padding.top + chartHeight - (chartHeight / 4) * i;
            ctx.beginPath();
            ctx.moveTo(padding.left, y);
            ctx.lineTo(width - padding.right, y);
            ctx.stroke();
        }

        ctx.font = "12px Segoe UI";
        ctx.fillStyle = mutedColor;
        ctx.textAlign = "right";
        for (let i = 0; i <= 4; i++) {
            const value = Math.round((maxValue / 4) * i);
            const y = padding.top + chartHeight - (chartHeight / 4) * i + 4;
            ctx.fillText(String(value), padding.left - 8, y);
        }

        labels.forEach((label, index) => {
            const x = padding.left + gap * index + (gap - barWidth) / 2;
            const barHeight = (values[index] / maxValue) * chartHeight;
            const y = padding.top + chartHeight - barHeight;

            ctx.fillStyle = primaryColor;
            fillRoundedRect(ctx, x, y, barWidth, barHeight, 10);

            ctx.fillStyle = textColor;
            ctx.textAlign = "center";
            ctx.fillText(String(values[index]), x + barWidth / 2, y - 8);

            ctx.fillStyle = mutedColor;
            ctx.fillText(label, x + barWidth / 2, height - 18);
        });
    }

    function drawLineChart(canvas, labels, values) {
        if (!canvas) return;
        const { ctx, width, height } = setupCanvas(canvas);
        ctx.clearRect(0, 0, width, height);

        if (!values.length) {
            drawEmpty(ctx, width, height, "No monthly data available");
            return;
        }

        const padding = { top: 20, right: 18, bottom: 48, left: 38 };
        const chartWidth = width - padding.left - padding.right;
        const chartHeight = height - padding.top - padding.bottom;
        const maxValue = Math.max(...values, 1);
        const stepX = values.length > 1 ? chartWidth / (values.length - 1) : chartWidth;

        ctx.strokeStyle = lineColor;
        for (let i = 0; i <= 4; i++) {
            const y = padding.top + chartHeight - (chartHeight / 4) * i;
            ctx.beginPath();
            ctx.moveTo(padding.left, y);
            ctx.lineTo(width - padding.right, y);
            ctx.stroke();
        }

        ctx.beginPath();
        values.forEach((value, index) => {
            const x = padding.left + stepX * index;
            const y = padding.top + chartHeight - (value / maxValue) * chartHeight;
            if (index === 0) {
                ctx.moveTo(x, y);
            } else {
                ctx.lineTo(x, y);
            }
        });
        ctx.strokeStyle = secondaryColor;
        ctx.lineWidth = 3;
        ctx.stroke();

        values.forEach((value, index) => {
            const x = padding.left + stepX * index;
            const y = padding.top + chartHeight - (value / maxValue) * chartHeight;
            ctx.fillStyle = "#ffffff";
            ctx.beginPath();
            ctx.arc(x, y, 5, 0, Math.PI * 2);
            ctx.fill();
            ctx.strokeStyle = secondaryColor;
            ctx.lineWidth = 3;
            ctx.stroke();

            ctx.fillStyle = mutedColor;
            ctx.font = "12px Segoe UI";
            ctx.textAlign = "center";
            ctx.fillText(labels[index], x, height - 16);

            ctx.fillStyle = textColor;
            ctx.fillText(String(value), x, y - 12);
        });
    }

    const renderCharts = () => {
        drawBarChart(document.getElementById("departmentChart"), chartData.departments.labels, chartData.departments.values);
        drawLineChart(document.getElementById("monthlyChart"), chartData.monthly.labels, chartData.monthly.values);
    };

    renderCharts();
    window.addEventListener("resize", renderCharts);
    document.querySelector("[data-theme-toggle]")?.addEventListener("click", () => setTimeout(renderCharts, 0));
})();
</script>
<?php
render_app_end();
?>
