<?php
session_start();
include('config.php');

// 1. Security: Only allow Admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// --- ADDED: DIRECT DATABASE SEARCH LOGIC ---
$search_result = null;
$error_msg = "";

if (isset($_POST['search_btn'])) {
    $search_query = mysqli_real_escape_string($conn, $_POST['search_input']);
    if (!empty($search_query)) {
        // Search using the columns from your users table
        $sql = "SELECT * FROM users WHERE role = 'student' AND (id_number = '$search_query' OR first_name LIKE '%$search_query%' OR last_name LIKE '%$search_query%') LIMIT 1";
        $res = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($res) > 0) {
            $search_result = mysqli_fetch_assoc($res);
        } else {
            $error_msg = "Student not found.";
        }
    }
}

// 2. Handle New Announcement Submission
if (isset($_POST['submit_announcement'])) {
    $content = mysqli_real_escape_string($conn, $_POST['announcement_text']);
    if (!empty($content)) {
        $insert_query = "INSERT INTO announcements (content) VALUES ('$content')";
        if(mysqli_query($conn, $insert_query)) {
            echo "<script>alert('Announcement Posted Successfully!'); window.location.href='admin_dashboard.php';</script>";
        }
    }
}

// 3. Dynamic Statistics Queries
$res_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'student'");
$students_registered = mysqli_fetch_assoc($res_total)['total'];

$res_current = mysqli_query($conn, "SELECT COUNT(*) as current FROM reservations WHERE status = 'Active'");
$currently_in = mysqli_fetch_assoc($res_current)['current'] ?? 0;

$res_history = mysqli_query($conn, "SELECT COUNT(*) as history FROM reservations");
$total_sitin = mysqli_fetch_assoc($res_history)['history'] ?? 0;

$announcements_list = mysqli_query($conn, "SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin  | CCS Sit-in Monitoring System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ccs-purple-dark: #3a235c;
            --ccs-purple: #4b2c82;
            --ccs-purple-light: #6b4c9e;
            --ccs-gold: #ffcc00;
            --ccs-gold-dark: #e6b800;
            --ccs-gold-light: #fff0b5;
            --bg-gray: #f4f7f6;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 10px 25px -5px rgba(0,0,0,0.08), 0 8px 10px -6px rgba(0,0,0,0.02);
            --shadow-lg: 0 20px 35px -10px rgba(0,0,0,0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #eef2f5 100%);
            min-height: 100vh;
        }

        /* =============================================
           PROFESSIONAL HEADER WITH UC LOGO
           ============================================= */
        .professional-header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-bottom: 1px solid rgba(75, 44, 130, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 80px;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .uc-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }

        .system-title {
            display: flex;
            flex-direction: column;
        }

        .system-title h1 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--ccs-purple);
            letter-spacing: -0.3px;
            line-height: 1.3;
        }

        .system-title h1 span {
            font-weight: 400;
            color: var(--text-muted);
        }

        .system-title .college-name {
            font-size: 0.7rem;
            color: var(--text-muted);
            letter-spacing: 0.5px;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.2s ease;
            position: relative;
            padding: 4px 0;
            cursor: pointer;
        }

        .nav-links a:hover {
            color: var(--ccs-purple);
        }

        .nav-links a.active {
            color: var(--ccs-purple);
            font-weight: 600;
        }

        .nav-links a.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--ccs-gold);
            border-radius: 2px;
        }

        .btn-logout {
            background: var(--ccs-gold);
            color: var(--ccs-purple-dark) !important;
            padding: 8px 20px !important;
            border-radius: 40px;
            font-weight: 700 !important;
            transition: all 0.2s ease;
        }

        .btn-logout:hover {
            background: var(--ccs-gold-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        /* =============================================
           ADMIN DASHBOARD CONTAINER
           ============================================= */
        .dashboard-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 40px;
        }

        /* Stats Cards Row */
        .stats-row {
            display: flex;
            gap: 24px;
            margin-bottom: 32px;
        }

        .stat-card {
            flex: 1;
            background: white;
            border-radius: 24px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stat-header {
            background: linear-gradient(135deg, var(--ccs-purple) 0%, var(--ccs-purple-dark) 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .stat-header i {
            font-size: 2rem;
            color: var(--ccs-gold);
            margin-bottom: 8px;
        }

        .stat-header h3 {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
        }

        .stat-body {
            padding: 24px;
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--ccs-purple);
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 4px;
        }

        /* Two Column Layout */
        .two-columns {
            display: flex;
            gap: 24px;
        }

        .card {
            flex: 1;
            background: white;
            border-radius: 24px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            background: linear-gradient(135deg, var(--ccs-purple) 0%, var(--ccs-purple-dark) 100%);
            color: white;
            padding: 16px 20px;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .card-header i {
            margin-right: 8px;
            color: var(--ccs-gold);
        }

        .card-body {
            padding: 24px;
        }

        /* Announcement Form */
        .announcement-form textarea {
            width: 100%;
            padding: 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            resize: vertical;
            transition: all 0.2s ease;
        }

        .announcement-form textarea:focus {
            outline: none;
            border-color: var(--ccs-purple);
            box-shadow: 0 0 0 4px rgba(75, 44, 130, 0.08);
        }

        .btn-submit {
            background: var(--ccs-purple);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 12px;
            width: 100%;
        }

        .btn-submit:hover {
            background: #3a1f64;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(75, 44, 130, 0.2);
        }

        /* Announcements List */
        .announcements-list {
            margin-top: 24px;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--ccs-gold-light);
        }

        .announcement-item {
            padding: 16px;
            background: var(--ccs-gold-light);
            border-radius: 16px;
            margin-bottom: 12px;
            transition: transform 0.2s ease;
        }

        .announcement-item:hover {
            transform: translateX(4px);
        }

        .announcement-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }

        .announcement-meta i {
            color: var(--ccs-gold-dark);
            font-size: 0.9rem;
        }

        .announcement-date {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        .announcement-content {
            color: var(--text-dark);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 3rem;
            opacity: 0.5;
            margin-bottom: 12px;
        }

        /* MODAL STYLES */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background-color: #fff;
            margin: 8% auto;
            width: 550px;
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            animation: slideUp 0.3s ease;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--ccs-purple) 0%, var(--ccs-purple-dark) 100%);
            color: white;
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .modal-header h3 i {
            color: var(--ccs-gold);
            margin-right: 8px;
        }

        .close-btn {
            font-size: 28px;
            cursor: pointer;
            color: white;
            transition: opacity 0.2s;
        }

        .close-btn:hover {
            opacity: 0.8;
        }

        .modal-body {
            padding: 32px;
            text-align: center;
        }

        .search-group {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .search-input {
            flex: 1;
            padding: 14px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 40px;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--ccs-purple);
            box-shadow: 0 0 0 4px rgba(75, 44, 130, 0.08);
        }

        .search-btn {
            background: var(--ccs-purple);
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .search-btn:hover {
            background: #3a1f64;
            transform: translateY(-2px);
        }

        /* Search Result Card */
        .result-card {
            display: flex;
            gap: 20px;
            align-items: center;
            padding: 20px;
            border: 2px solid var(--ccs-purple-light);
            border-radius: 20px;
            background: white;
            text-align: left;
        }

        .result-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--ccs-gold);
        }

        .result-info h3 {
            margin: 0 0 8px 0;
            color: var(--ccs-purple);
            font-size: 1.1rem;
        }

        .result-info p {
            margin: 4px 0;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .result-info p i {
            width: 20px;
            color: var(--ccs-gold);
        }

        .error-message {
            color: #dc2626;
            font-weight: 600;
            padding: 12px;
            background: #fee2e2;
            border-radius: 12px;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .stats-row {
                flex-direction: column;
            }
            .two-columns {
                flex-direction: column;
            }
            .dashboard-container {
                padding: 0 20px;
            }
            .modal-content {
                width: 90%;
                margin: 20% auto;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                height: auto;
                padding: 12px 20px;
            }
            .nav-links {
                justify-content: center;
                margin-top: 12px;
            }
            .logo-area {
                justify-content: center;
            }
            .system-title h1 {
                font-size: 0.9rem;
                text-align: center;
            }
            .search-group {
                flex-direction: column;
            }
            .result-card {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .uc-logo {
                width: 40px;
                height: 40px;
            }
            .stat-number {
                font-size: 2rem;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeSlideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dashboard-container {
            animation: fadeSlideUp 0.5s ease-out;
        }
    </style>
</head>
<body>

<header class="professional-header">
    <div class="header-container">
        <div class="logo-area">
            <img src="uc.logo.png" alt="University of Cebu" class="uc-logo">
            <div class="system-title">
                <h1>College of Computer Studies <span>| Admin </span></h1>
            </div>
        </div>
        <div class="nav-links">
            <a href="admin_dashboard.php" class="active">Home</a>
            <a onclick="toggleSearch()">Search</a>
            <a href="manage_students.php">Students</a>
            <a href="sit_in.php">Sit-in</a>
            <a href="view_sitin.php">View Records</a>
            <a href="sitin_reports.php">Reports</a>
            <a href="feedback_reports.php">Feedback</a>
            <a href="reservation.php">Reservation</a>
            <a href="logout.php" class="btn-logout">Log out</a>
        </div>
    </div>
</header>

<div class="dashboard-container">
    <!-- Statistics Cards Row -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-header">
                <i class="fas fa-users"></i>
                <h3>Students Registered</h3>
            </div>
            <div class="stat-body">
                <div class="stat-number"><?php echo $students_registered; ?></div>
                <div class="stat-label">Total enrolled students</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <i class="fas fa-laptop"></i>
                <h3>Currently Sit-in</h3>
            </div>
            <div class="stat-body">
                <div class="stat-number"><?php echo $currently_in; ?></div>
                <div class="stat-label">Active sessions</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-header">
                <i class="fas fa-history"></i>
                <h3>Total Sit-in</h3>
            </div>
            <div class="stat-body">
                <div class="stat-number"><?php echo $total_sitin; ?></div>
                <div class="stat-label">All time reservations</div>
            </div>
        </div>
    </div>

    <!-- Two Column Layout -->
    <div class="two-columns">
        <!-- Announcement Card -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-bullhorn"></i> Post Announcement
            </div>
            <div class="card-body">
                <form method="POST" class="announcement-form">
                    <textarea name="announcement_text" placeholder="Write your message to students here..." required></textarea>
                    <button type="submit" name="submit_announcement" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Publish Announcement
                    </button>
                </form>
            </div>
        </div>

        <!-- Recent Announcements Card -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-newspaper"></i> Recent Announcements
            </div>
            <div class="card-body">
                <div class="announcements-list">
                    <?php if (mysqli_num_rows($announcements_list) > 0): ?>
                        <?php while($ann = mysqli_fetch_assoc($announcements_list)): ?>
                            <div class="announcement-item">
                                <div class="announcement-meta">
                                    <i class="fas fa-user-circle"></i>
                                    <span class="announcement-date"><?php echo date('F d, Y | h:i A', strtotime($ann['created_at'])); ?></span>
                                </div>
                                <div class="announcement-content">
                                    <?php echo htmlspecialchars($ann['content']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No announcements yet. Create your first announcement!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search Modal -->
<div id="searchModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-search"></i> Search Student</h3>
            <span class="close-btn" onclick="toggleSearch()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" class="search-group">
                <input type="text" name="search_input" class="search-input" placeholder="Enter Student Name or ID..." required autocomplete="off">
                <button type="submit" name="search_btn" class="search-btn"><i class="fas fa-search"></i> Search</button>
            </form>

            <div id="search_results">
                <?php if ($search_result): 
                    $photo = !empty($search_result['profile_photo']) ? 'uploads/'.$search_result['profile_photo'] : 'uploads/default.png';
                ?>
                    <div class="result-card">
                        <img src="<?php echo $photo; ?>" class="result-img" onerror="this.src='uploads/default.png'">
                        <div class="result-info">
                            <h3><?php echo htmlspecialchars($search_result['first_name'] . " " . $search_result['last_name']); ?></h3>
                            <p><i class="fas fa-id-card"></i> <?php echo htmlspecialchars($search_result['id_number']); ?></p>
                            <p><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($search_result['course'] . " - " . $search_result['course_level']); ?></p>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($search_result['email']); ?></p>
                            <p><i class="fas fa-home"></i> <?php echo htmlspecialchars($search_result['address']); ?></p>
                        </div>
                    </div>
                <?php elseif ($error_msg): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleSearch() {
        const modal = document.getElementById("searchModal");
        modal.style.display = (modal.style.display === "block") ? "none" : "block";
        if(modal.style.display === "block") {
            document.getElementsByName("search_input")[0]?.focus();
        }
    }

    // Keep modal open if a search result exists on page reload
    <?php if (isset($_POST['search_btn'])): ?>
        document.getElementById("searchModal").style.display = "block";
    <?php endif; ?>

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById("searchModal");
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

</body>
</html>