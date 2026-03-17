<?php
$page_title = 'Courses';
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/header.php';

// Set all courses to free by overriding price in the query
$GLOBALS['force_free_courses'] = true;

// Filters
$search   = sanitize($_GET['q'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$level    = sanitize($_GET['level'] ?? '');
$sort     = in_array($_GET['sort'] ?? '', ['newest','popular','rating']) ? $_GET['sort'] : 'popular';
$page     = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;
$offset   = ($page - 1) * $per_page;

// Build query
$where = ["c.status = 'published'"];
$params = [];
$types  = '';

if ($search) {
    $where[] = "(c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
    $types .= 'ss';
}
if ($category) {
    $where[] = "cat.slug = ?";
    $params[] = $category; $types .= 's';
}
if ($level && in_array($level, ['beginner','intermediate','advanced'])) {
    $where[] = "c.level = ?";
    $params[] = $level; $types .= 's';
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

$order = match($sort) {
    'newest' => 'c.created_at DESC',
    'rating' => 'avg_rating DESC',
    default   => 'student_count DESC'
};

$count_sql = "SELECT COUNT(*) FROM courses c LEFT JOIN categories cat ON c.category_id = cat.id $where_sql";
$stmt = $conn->prepare($count_sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_courses = $stmt->get_result()->fetch_row()[0];
$total_pages = ceil($total_courses / $per_page);

$sql = "SELECT c.*, u.name as instructor_name, cat.name as category_name, cat.slug as category_slug,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count,
    (SELECT AVG(rating) FROM reviews WHERE course_id = c.id) as avg_rating
    FROM courses c
    LEFT JOIN users u ON c.instructor_id = u.id
    LEFT JOIN categories cat ON c.category_id = cat.id
    $where_sql
    ORDER BY $order
    LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Force all courses to be free for display
foreach ($courses as &$course) {
    $course['price'] = 0;
}

// Sidebar categories
$cats = $conn->query("SELECT cat.*, COUNT(c.id) as course_count FROM categories cat LEFT JOIN courses c ON c.category_id = cat.id AND c.status='published' GROUP BY cat.id ORDER BY course_count DESC")->fetch_all(MYSQLI_ASSOC);

// Insert 10 new courses if they don't exist
$check_courses = $conn->query("SELECT COUNT(*) as total FROM courses")->fetch_assoc();
if ($check_courses['total'] < 20) { // Only insert if we have less than 20 courses
    // Get instructors
    $instructors = $conn->query("SELECT id FROM users WHERE role IN ('instructor', 'admin') LIMIT 3")->fetch_all(MYSQLI_ASSOC);
    $instructor_ids = !empty($instructors) ? array_column($instructors, 'id') : [1, 2, 3]; // Fallback IDs
    
    // Get categories
    $categories = $conn->query("SELECT id FROM categories")->fetch_all(MYSQLI_ASSOC);
    $category_ids = !empty($categories) ? array_column($categories, 'id') : [1, 2, 3, 4, 5, 6];
    
    // 10 new courses data
    $new_courses = [
        [
            'title' => 'Complete Web Development Bootcamp 2025',
            'slug' => 'complete-web-development-bootcamp-2025',
            'description' => 'Learn HTML, CSS, JavaScript, React, Node.js, MongoDB and become a full-stack developer. Includes 50+ projects and career guidance.',
            'level' => 'beginner',
            'category_id' => 1,
            'duration_hours' => 65.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Advanced Python Programming with AI',
            'slug' => 'advanced-python-programming-with-ai',
            'description' => 'Master Python programming and dive into Artificial Intelligence. Learn machine learning, neural networks, and build real-world AI applications.',
            'level' => 'advanced',
            'category_id' => 2,
            'duration_hours' => 48.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'UI/UX Design Masterclass',
            'slug' => 'ui-ux-design-masterclass',
            'description' => 'Learn the complete design process from research to prototyping. Master Figma, Adobe XD, and create stunning user interfaces.',
            'level' => 'intermediate',
            'category_id' => 3,
            'duration_hours' => 32.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Digital Marketing Strategy 2025',
            'slug' => 'digital-marketing-strategy-2025',
            'description' => 'Master SEO, Social Media Marketing, Google Ads, and Email Marketing. Learn to create winning marketing strategies.',
            'level' => 'beginner',
            'category_id' => 5,
            'duration_hours' => 28.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Data Science & Machine Learning Bootcamp',
            'slug' => 'data-science-machine-learning-bootcamp',
            'description' => 'Learn Python, Pandas, NumPy, Scikit-learn, TensorFlow. Build real-world ML models and become a data scientist.',
            'level' => 'intermediate',
            'category_id' => 2,
            'duration_hours' => 55.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Professional Photography Masterclass',
            'slug' => 'professional-photography-masterclass',
            'description' => 'Master your camera, composition, lighting, and editing. Learn portrait, landscape, and commercial photography.',
            'level' => 'beginner',
            'category_id' => 6,
            'duration_hours' => 42.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Business Analytics with Excel & SQL',
            'slug' => 'business-analytics-excel-sql',
            'description' => 'Learn data analysis, visualization, and reporting using Excel and SQL. Perfect for aspiring business analysts.',
            'level' => 'beginner',
            'category_id' => 4,
            'duration_hours' => 25.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Mobile App Development with React Native',
            'slug' => 'mobile-app-development-react-native',
            'description' => 'Build iOS and Android apps with React Native. Create stunning mobile applications from scratch.',
            'level' => 'intermediate',
            'category_id' => 1,
            'duration_hours' => 38.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Cybersecurity Fundamentals',
            'slug' => 'cybersecurity-fundamentals',
            'description' => 'Learn network security, ethical hacking, cryptography, and security best practices. Start your cybersecurity career.',
            'level' => 'beginner',
            'category_id' => 1,
            'duration_hours' => 30.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Graphic Design with Adobe Creative Suite',
            'slug' => 'graphic-design-adobe-creative-suite',
            'description' => 'Master Photoshop, Illustrator, InDesign. Create logos, branding materials, and professional designs.',
            'level' => 'beginner',
            'category_id' => 3,
            'duration_hours' => 45.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ]
    ];
    
    // Insert courses
    $insert_stmt = $conn->prepare("INSERT INTO courses (title, slug, description, level, category_id, duration_hours, instructor_id, status, price, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'published', 0, NOW())");
    
    foreach ($new_courses as $course_data) {
        // Check if course already exists
        $check = $conn->prepare("SELECT id FROM courses WHERE slug = ?");
        $check->bind_param("s", $course_data['slug']);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows == 0) {
            $insert_stmt->bind_param(
                "ssssidi",
                $course_data['title'],
                $course_data['slug'],
                $course_data['description'],
                $course_data['level'],
                $course_data['category_id'],
                $course_data['duration_hours'],
                $course_data['instructor_id']
            );
            $insert_stmt->execute();
        }
    }
}

// Refresh courses after potential insert
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Force all courses to be free for display (again after refresh)
foreach ($courses as &$course) {
    $course['price'] = 0;
}
?>

<style>
:root {
    --courses-primary: #4f46e5;
    --courses-success: #10b981;
    --courses-warning: #f59e0b;
    --courses-danger: #ef4444;
    --courses-dark: #1f2937;
    --courses-light: #f9fafb;
    --courses-border: #e5e7eb;
}

/* Free Badge */
.free-badge {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 4px 12px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
    box-shadow: 0 2px 10px rgba(16, 185, 129, 0.3);
}

/* Hero Section with Free Access Banner */
.courses-hero {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 60px 0 40px;
    margin-bottom: 40px;
    border-radius: 0 0 40px 40px;
    color: white;
    position: relative;
    overflow: hidden;
}

.courses-hero::before {
    content: '🎉 FREE ACCESS';
    position: absolute;
    top: 20px;
    right: -30px;
    background: linear-gradient(135deg, #f59e0b, #ef4444);
    color: white;
    padding: 8px 60px;
    font-weight: 700;
    font-size: 0.9rem;
    transform: rotate(45deg);
    box-shadow: 0 2px 20px rgba(0,0,0,0.2);
    letter-spacing: 2px;
}

.free-banner {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    border-radius: 50px;
    padding: 12px 25px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    font-size: 0.95rem;
}

.free-banner i {
    color: #fbbf24;
}

.courses-hero h1 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 15px;
}

.courses-hero p {
    font-size: 1.1rem;
    opacity: 0.9;
    max-width: 600px;
}

/* Search Bar */
.search-container {
    background: white;
    border-radius: 50px;
    padding: 5px;
    display: flex;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    max-width: 500px;
}

.search-input {
    flex: 1;
    border: none;
    padding: 12px 20px;
    font-size: 0.95rem;
    border-radius: 50px;
    outline: none;
}

.search-btn {
    background: var(--courses-primary);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 50px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.search-btn:hover {
    background: #4338ca;
    transform: translateX(-2px);
}

/* Filter Header */
.filter-header {
    background: white;
    border-radius: 20px;
    padding: 20px 25px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
    border: 1px solid var(--courses-border);
}

.results-info h2 {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 5px;
    color: var(--courses-dark);
}

.results-info p {
    color: #6b7280;
    margin: 0;
    font-size: 0.9rem;
}

.sort-select {
    padding: 10px 35px 10px 15px;
    border: 1px solid var(--courses-border);
    border-radius: 12px;
    font-size: 0.9rem;
    background: white;
    cursor: pointer;
    outline: none;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
}

.sort-select:focus {
    border-color: var(--courses-primary);
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

/* Sidebar Filters */
.filters-sidebar {
    position: sticky;
    top: 90px;
}

.filter-card {
    background: white;
    border-radius: 20px;
    border: 1px solid var(--courses-border);
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
}

.filter-header-card {
    padding: 18px 20px;
    background: #f8fafc;
    border-bottom: 1px solid var(--courses-border);
}

.filter-header-card h5 {
    margin: 0;
    font-weight: 600;
    color: var(--courses-dark);
    display: flex;
    align-items: center;
    gap: 8px;
}

.filter-header-card h5 i {
    color: var(--courses-primary);
}

.filter-body {
    padding: 20px;
}

.filter-section {
    margin-bottom: 25px;
}

.filter-section:last-child {
    margin-bottom: 0;
}

.filter-title {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6b7280;
    margin-bottom: 12px;
}

.filter-links {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.filter-link {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 12px;
    border-radius: 10px;
    font-size: 0.9rem;
    color: #4b5563;
    text-decoration: none;
    transition: all 0.2s ease;
}

.filter-link:hover {
    background: #f3f4f6;
    color: var(--courses-primary);
}

.filter-link.active {
    background: rgba(79, 70, 229, 0.1);
    color: var(--courses-primary);
    font-weight: 500;
}

.filter-count {
    background: #f3f4f6;
    padding: 2px 8px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 600;
    color: #6b7280;
}

.filter-link.active .filter-count {
    background: var(--courses-primary);
    color: white;
}

/* Course Grid */
.courses-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.course-card-modern {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--courses-border);
    transition: all 0.3s ease;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
}

.course-card-modern:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(79, 70, 229, 0.1);
    border-color: var(--courses-primary);
}

.course-thumb-modern {
    position: relative;
    height: 180px;
    overflow: hidden;
}

.course-thumb-modern img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.course-card-modern:hover .course-thumb-modern img {
    transform: scale(1.1);
}

.course-thumb-placeholder-modern {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #667eea 20%, #764ba2 80%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 3rem;
}

.course-badge-modern {
    position: absolute;
    top: 15px;
    left: 15px;
    padding: 5px 12px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(5px);
    color: var(--courses-dark);
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.course-badge-modern.beginner { background: rgba(16, 185, 129, 0.9); color: white; }
.course-badge-modern.intermediate { background: rgba(245, 158, 11, 0.9); color: white; }
.course-badge-modern.advanced { background: rgba(239, 68, 68, 0.9); color: white; }

.course-content-modern {
    padding: 20px;
}

.course-category-modern {
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--courses-primary);
    margin-bottom: 8px;
}

.course-title-modern {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 8px;
    line-height: 1.4;
    color: var(--courses-dark);
    text-decoration: none;
    display: block;
}

.course-title-modern:hover {
    color: var(--courses-primary);
}

.course-instructor-modern {
    font-size: 0.85rem;
    color: #6b7280;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.course-instructor-modern i {
    font-size: 0.7rem;
    color: #9ca3af;
}

.course-meta-modern {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 0.85rem;
    color: #6b7280;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--courses-border);
    margin-bottom: 15px;
}

.course-meta-modern span {
    display: flex;
    align-items: center;
    gap: 5px;
}

.course-rating-modern {
    color: #f59e0b;
    font-weight: 600;
}

.course-footer-modern {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.course-price-modern {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--courses-dark);
}

.course-price-modern.free {
    color: var(--courses-success);
}

.btn-view-modern {
    padding: 8px 16px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-view-modern {
    background: var(--courses-primary);
    color: white;
}

.btn-view-modern:hover {
    background: #4338ca;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
}

/* New Course Badge */
.new-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: linear-gradient(135deg, #f59e0b, #ef4444);
    color: white;
    padding: 4px 10px;
    border-radius: 50px;
    font-size: 0.6rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    z-index: 2;
    box-shadow: 0 2px 10px rgba(239, 68, 68, 0.3);
}

/* Empty State */
.empty-state-modern {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 30px;
    border: 2px dashed var(--courses-border);
}

.empty-state-modern .emoji {
    font-size: 4rem;
    margin-bottom: 20px;
    filter: grayscale(1);
}

.empty-state-modern h3 {
    font-size: 1.5rem;
    margin-bottom: 10px;
    color: var(--courses-dark);
}

.empty-state-modern p {
    color: #6b7280;
    margin-bottom: 25px;
}

/* Pagination */
.pagination-modern {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 40px;
}

.page-link-modern {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    border: 1px solid var(--courses-border);
    color: #4b5563;
    text-decoration: none;
    transition: all 0.3s ease;
    font-weight: 500;
}

.page-link-modern:hover {
    background: var(--courses-primary);
    color: white;
    border-color: var(--courses-primary);
    transform: translateY(-2px);
}

.page-link-modern.active {
    background: var(--courses-primary);
    color: white;
    border-color: var(--courses-primary);
}

/* Responsive */
@media (max-width: 1024px) {
    .courses-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .courses-hero h1 {
        font-size: 2rem;
    }
    
    .filter-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .container[style*="grid-template-columns: 240px 1fr"] {
        grid-template-columns: 1fr !important;
    }
    
    .filters-sidebar {
        position: static;
        margin-bottom: 25px;
    }
    
    .courses-grid {
        grid-template-columns: 1fr;
    }
    
    .courses-hero::before {
        font-size: 0.7rem;
        padding: 6px 40px;
        right: -40px;
    }
}
</style>

<!-- Hero Section with Free Access Banner -->
<div class="courses-hero">
    <div class="container">
        <h1>Explore Our Courses</h1>
        <p>Discover thousands of courses taught by expert instructors</p>
        <div class="free-banner">
            <i class="fas fa-gift"></i>
            <span><strong>🎉 LIMITED TIME OFFER:</strong> All courses are <strong>COMPLETELY FREE</strong> for all accounts!</span>
        </div>
        <div class="search-container" style="margin-top: 25px;">
            <input type="text" id="course-search" class="search-input" value="<?= htmlspecialchars($search) ?>" placeholder="What do you want to learn today?">
            <button id="search-btn" class="search-btn"><i class="fas fa-search"></i> Search</button>
        </div>
    </div>
</div>

<div class="container" style="padding-bottom:64px">
    <!-- Filter Header -->
    <div class="filter-header">
        <div class="results-info">
            <h2>
                <?php if ($search): ?>"<?= htmlspecialchars($search) ?>"
                <?php elseif ($category): ?><?= htmlspecialchars(ucwords(str_replace('-', ' ', $category))) ?>
                <?php else: ?>All Courses<?php endif; ?>
            </h2>
            <p><i class="fas fa-book-open" style="margin-right: 5px;"></i><?= number_format($total_courses) ?> course<?= $total_courses !== 1 ? 's' : '' ?> available <span style="margin-left: 10px;" class="free-badge">ALL FREE</span></p>
        </div>
        <div>
            <select onchange="updateFilter('sort', this.value)" class="sort-select">
                <option value="popular" <?= $sort==='popular'?'selected':'' ?>>Most Popular</option>
                <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest First</option>
                <option value="rating" <?= $sort==='rating'?'selected':'' ?>>Highest Rated</option>
            </select>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:240px 1fr;gap:32px">
        <!-- Sidebar Filters -->
        <div class="filters-sidebar">
            <div class="filter-card">
                <div class="filter-header-card">
                    <h5><i class="fas fa-sliders-h"></i> Filter Courses</h5>
                </div>
                <div class="filter-body">
                    <!-- Categories -->
                    <div class="filter-section">
                        <div class="filter-title">Categories</div>
                        <div class="filter-links">
                            <a href="courses.php" class="filter-link <?= !$category ? 'active' : '' ?>">
                                <span>All Categories</span>
                                <span class="filter-count"><?= array_sum(array_column($cats, 'course_count')) ?></span>
                            </a>
                            <?php foreach ($cats as $cat): ?>
                            <a href="?category=<?= urlencode($cat['slug']) ?>&sort=<?= $sort ?><?= $search ? '&q='.urlencode($search) : '' ?><?= $level ? '&level='.$level : '' ?>" class="filter-link <?= $category === $cat['slug'] ? 'active' : '' ?>">
                                <span><i class="fas fa-<?= $cat['icon'] ?? 'book' ?>" style="width: 18px;"></i> <?= htmlspecialchars($cat['name']) ?></span>
                                <span class="filter-count"><?= $cat['course_count'] ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Level -->
                    <div class="filter-section">
                        <div class="filter-title">Difficulty Level</div>
                        <div class="filter-links">
                            <?php 
                            $levels = [
                                '' => 'All Levels',
                                'beginner' => 'Beginner',
                                'intermediate' => 'Intermediate',
                                'advanced' => 'Advanced'
                            ];
                            foreach ($levels as $lvl_key => $lvl_name): 
                            ?>
                            <a href="?<?= http_build_query(array_filter([
                                'category' => $category,
                                'sort' => $sort,
                                'level' => $lvl_key,
                                'q' => $search
                            ])) ?>" class="filter-link <?= $level === $lvl_key ? 'active' : '' ?>">
                                <span><?= $lvl_name ?></span>
                                <?php if ($lvl_key): ?>
                                <span class="filter-count">
                                    <?php
                                    $count = $conn->query("SELECT COUNT(*) FROM courses WHERE status='published' AND level='$lvl_key'")->fetch_row()[0];
                                    echo $count;
                                    ?>
                                </span>
                                <?php endif; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Course Grid -->
        <div>
            <?php if (empty($courses)): ?>
            <div class="empty-state-modern">
                <div class="emoji">🔍</div>
                <h3>No courses found</h3>
                <p>Try adjusting your filters or search term to find what you're looking for.</p>
                <a href="courses.php" class="btn-view-modern" style="display: inline-block; padding: 12px 30px;">Browse All Courses</a>
            </div>
            <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($courses as $course): 
                    // Check if course is new (created in last 30 days)
                    $is_new = (strtotime($course['created_at']) > strtotime('-30 days'));
                ?>
                <div class="course-card-modern">
                    <a href="course.php?id=<?= $course['id'] ?>" style="text-decoration: none;">
                        <div class="course-thumb-modern">
                            <?php if ($course['thumbnail']): ?>
                            <img src="uploads/thumbnails/<?= htmlspecialchars($course['thumbnail']) ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                            <?php else: ?>
                            <div class="course-thumb-placeholder-modern">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <?php endif; ?>
                            <span class="course-badge-modern <?= $course['level'] ?>"><?= ucfirst($course['level']) ?></span>
                            <?php if ($is_new): ?>
                            <span class="new-badge">NEW</span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="course-content-modern">
                        <div class="course-category-modern">
                            <i class="fas fa-<?= $course['category_slug'] === 'web-development' ? 'code' : ($course['category_slug'] === 'data-science' ? 'chart-bar' : 'book') ?>" style="margin-right: 4px;"></i>
                            <?= htmlspecialchars($course['category_name'] ?? 'General') ?>
                        </div>
                        <a href="course.php?id=<?= $course['id'] ?>" style="text-decoration: none;">
                            <div class="course-title-modern"><?= htmlspecialchars($course['title']) ?></div>
                        </a>
                        <div class="course-instructor-modern">
                            <i class="fas fa-user-tie"></i> <?= htmlspecialchars($course['instructor_name']) ?>
                        </div>
                        <div class="course-meta-modern">
                            <?php if ($course['avg_rating']): ?>
                            <span class="course-rating-modern">
                                <i class="fas fa-star" style="color: #f59e0b;"></i> <?= number_format($course['avg_rating'],1) ?>
                            </span>
                            <?php endif; ?>
                            <span>
                                <i class="fas fa-users"></i> <?= number_format($course['student_count']) ?>
                            </span>
                            <?php if ($course['duration_hours']): ?>
                            <span>
                                <i class="fas fa-clock"></i> <?= $course['duration_hours'] ?>h
                            </span>
                            <?php endif; ?>
                        </div>
                        <div class="course-footer-modern">
                            <span class="course-price-modern free">
                                <i class="fas fa-gift" style="margin-right: 5px;"></i> FREE
                            </span>
                            <a href="course.php?id=<?= $course['id'] ?>" class="btn-view-modern">
                                View Course <i class="fas fa-arrow-right" style="margin-left: 5px; font-size: 0.7rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination-modern">
                <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page-1])) ?>" class="page-link-modern">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <?php endif; ?>
                
                <?php for ($i = max(1,$page-2); $i <= min($total_pages,$page+2); $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>" class="page-link-modern <?= $i===$page ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page+1])) ?>" class="page-link-modern">
                    <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function updateFilter(key, val) {
    const url = new URL(window.location);
    url.searchParams.set(key, val);
    url.searchParams.delete('page');
    window.location = url;
}

// Search button functionality
document.getElementById('search-btn').addEventListener('click', function() {
    const searchValue = document.getElementById('course-search').value;
    const url = new URL(window.location);
    if (searchValue) {
        url.searchParams.set('q', searchValue);
    } else {
        url.searchParams.delete('q');
    }
    url.searchParams.delete('page');
    window.location = url;
});

// Enter key in search input
document.getElementById('course-search').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('search-btn').click();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>