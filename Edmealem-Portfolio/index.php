
<?php
// =====================================================
// 1. DATABASE CONNECTION AND SESSION
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';

// =====================================================
// 2. HELPER FUNCTIONS
// =====================================================

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatPortfolioDate($date): string
{
    if (empty($date)) {
        return '';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date('M Y', $timestamp)
        : '';
}

function portfolioFileUrl($directory, $filename, $fallback): string
{
    if (empty($filename)) {
        return $fallback;
    }

    $filename = basename((string) $filename);

    return $directory . rawurlencode($filename);
}

function portfolioExternalUrl($url): string
{
    $url = trim((string) $url);

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    $scheme = strtolower(
        (string) parse_url($url, PHP_URL_SCHEME)
    );

    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }

    return $url;
}

// =====================================================
// 3. CONTACT FORM CSRF TOKEN
// =====================================================

if (empty($_SESSION['portfolio_csrf'])) {
    $_SESSION['portfolio_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// 4. GET PROFILE INFORMATION
// =====================================================

$profile = $pdo->query("
    SELECT *
    FROM profile
    ORDER BY id ASC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$profile = $profile ?: [];

$fullName = $profile['full_name']
    ?? 'Edmealem Ferede';

$professionalTitle = $profile['professional_title']
    ?? 'IT Professional';

$about = $profile['about']
    ?? 'My name is Edmealem Ferede. I hold a Bachelor of Science degree in Information Technology from Jimma University, completed in July 2024. I have approximately two years of experience working as an IT teacher in primary and middle school. My interests include web development, computer networking, system administration, and technical support. I am passionate about technology and continuously developing my technical and professional skills.';

$profileImage = portfolioFileUrl(
    'uploads/profile/',
    $profile['profile_image'] ?? '',
    'images/profile.jpg'
);

$cvFile = portfolioFileUrl(
    'uploads/profile/',
    $profile['cv_file'] ?? '',
    'cv.pdf'
);

// =====================================================
// 5. SOCIAL MEDIA LINKS
// =====================================================

// Telegram username
$telegramUsername = 'Edmealem16';

$telegramUrl = 'https://t.me/' . rawurlencode($telegramUsername);

// Existing GitHub profile
$githubUrl = portfolioExternalUrl(
    'https://github.com/edmealemferede16'
);

// =====================================================
// 6. GET SKILLS
// =====================================================

$skills = $pdo->query("
    SELECT *
    FROM skills
    ORDER BY category ASC, skill_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$skillsByCategory = [];

foreach ($skills as $skill) {

    $category = !empty($skill['category'])
        ? $skill['category']
        : 'Other Skills';

    $skillsByCategory[$category][] = $skill;
}

// =====================================================
// 7. GET PROJECTS
// =====================================================

$projects = $pdo->query("
    SELECT *
    FROM projects
    ORDER BY created_at DESC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 8. GET EDUCATION
// =====================================================

$educationList = $pdo->query("
    SELECT *
    FROM education
    ORDER BY start_date DESC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 9. GET EXPERIENCE
// =====================================================

$experiences = $pdo->query("
    SELECT *
    FROM experience
    ORDER BY start_date DESC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 10. GET SERVICES
// =====================================================

$services = $pdo->query("
    SELECT *
    FROM services
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 11. CONTACT FORM FEEDBACK
// =====================================================

$contactStatus = $_GET['contact'] ?? '';

if (!in_array($contactStatus, ['success', 'error'], true)) {
    $contactStatus = '';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="<?= e($fullName) ?> - <?= e($professionalTitle) ?>. Explore my education, technical skills, projects, and experience."
    >

    <meta name="author" content="<?= e($fullName) ?>">

    <meta name="theme-color" content="#0b1120">

    <title><?= e($fullName) ?> | Professional Portfolio</title>

    <!-- =================================================
         THEME INITIALIZATION
    ================================================== -->

    <script>
        (function () {

            try {

                const savedTheme = localStorage.getItem('portfolio-theme');

                const theme = savedTheme === 'light'
                    ? 'light'
                    : 'dark';

                document.documentElement.setAttribute(
                    'data-theme',
                    theme
                );

                document.documentElement.style.colorScheme = theme;

            } catch (error) {

                document.documentElement.setAttribute(
                    'data-theme',
                    'dark'
                );

                document.documentElement.style.colorScheme = 'dark';

            }

        })();
    </script>

    <!-- MAIN STYLESHEET -->

    <link rel="stylesheet" href="style.css">

    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    >

</head>

<body>

    <!-- =================================================
         NAVIGATION
    ================================================== -->

    <header>

        <nav class="navbar">

            <h2 class="logo">
                <?= e($fullName) ?>.
            </h2>

            <!-- MOBILE MENU BUTTON -->

            <button
                class="menu-toggle"
                id="menuToggle"
                type="button"
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="navLinks">

                ☰

            </button>

            <!-- NAVIGATION LINKS -->

            <ul class="nav-links" id="navLinks">

                <li><a href="#home">Home</a></li>

                <li><a href="#about">About</a></li>

                <li><a href="#education">Education</a></li>

                <li><a href="#skills">Skills</a></li>

                <li><a href="#services">Services</a></li>

                <li><a href="#projects">Projects</a></li>

                <li><a href="#experience">Experience</a></li>

                <li><a href="#contact">Contact</a></li>

                <li><a href="#social-media">Social Media</a></li>

                <!-- THEME TOGGLE -->

                <li class="theme-menu-item">

                    <button
                        type="button"
                        id="themeToggle"
                        class="theme-toggle"
                        aria-label="Switch to light mode"
                        aria-pressed="false"
                        title="Switch theme">

                        <i
                            class="fas fa-sun"
                            id="themeIcon"
                            aria-hidden="true">
                        </i>

                        <span id="themeText">
                            Light Mode
                        </span>

                    </button>

                </li>

            </ul>

        </nav>

    </header>


    <main>

        <!-- =================================================
             HOME SECTION
        ================================================== -->

        <section id="home" class="hero">

            <div class="hero-content">

                <p class="welcome">
                    WELCOME TO MY PORTFOLIO
                </p>

                <h1>
                    Hello, I'm <span><?= e($fullName) ?></span>
                </h1>

                <h2 class="typing-heading">

                    I'm an

                    <span id="typingText">
                        <?= e($professionalTitle) ?>
                    </span>

                </h2>

                <p>
                    I am an Information Technology graduate passionate
                    about web development, computer networking,
                    and innovative technology solutions.
                </p>

                <div class="hero-buttons">

                    <a href="#projects" class="btn">
                        View My Projects
                    </a>

                    <a
                        href="<?= e($cvFile) ?>"
                        class="btn cv-btn"
                        download>

                        Download CV

                    </a>

                </div>

                <!-- HERO SOCIAL LINKS -->

                <div class="social-links">

                    <?php if ($githubUrl): ?>

                        <a
                            href="<?= e($githubUrl) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Visit my GitHub profile">

                            <i class="fab fa-github"></i>
                            GitHub

                        </a>

                    <?php endif; ?>

                    <a
                        href="<?= e($telegramUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Contact me on Telegram">

                        <i class="fab fa-telegram"></i>
                        Telegram

                    </a>

                    <a href="#contact">
                        Contact Me
                    </a>

                </div>

            </div>

            <div class="hero-image">

                <img
                    src="<?= e($profileImage) ?>"
                    alt="Portrait of <?= e($fullName) ?>"
                    fetchpriority="high">

            </div>

        </section>


        <!-- =================================================
             ABOUT SECTION
        ================================================== -->

        <section id="about" class="section">

            <h2>About Me</h2>

            <p>
                <?= nl2br(e($about)) ?>
            </p>

        </section>


        <!-- =================================================
             EDUCATION SECTION
        ================================================== -->

        <section id="education" class="section">

            <h2>Education</h2>

            <?php if (!empty($educationList)): ?>

                <?php foreach ($educationList as $education): ?>

                    <div class="card">

                        <h3>
                            <?= e($education['qualification']) ?>
                        </h3>

                        <p>
                            <strong>Institution:</strong>
                            <?= e($education['institution']) ?>
                        </p>

                        <?php if (!empty($education['field_of_study'])): ?>

                            <p>
                                <strong>Field of Study:</strong>
                                <?= e($education['field_of_study']) ?>
                            </p>

                        <?php endif; ?>

                        <?php
                        $educationStart = formatPortfolioDate(
                            $education['start_date'] ?? ''
                        );

                        $educationEnd = formatPortfolioDate(
                            $education['end_date'] ?? ''
                        );
                        ?>

                        <?php if ($educationStart || $educationEnd): ?>

                            <p>
                                <strong>Duration:</strong>

                                <?= e($educationStart) ?>

                                <?= $educationStart && $educationEnd ? '-' : '' ?>

                                <?= e($educationEnd) ?>

                            </p>

                        <?php endif; ?>

                        <?php if (!empty($education['description'])): ?>

                            <p>
                                <?= nl2br(e($education['description'])) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="card">

                    <h3>
                        Bachelor of Science in Information Technology
                    </h3>

                    <p>Jimma University</p>
                    <p>Graduation: July 2024</p>
                    <p>CGPA: 3.60</p>
                    <p>Exit Examination Result: 73%</p>
                    <p>Achievement: Department Top Scorer</p>

                </div>

            <?php endif; ?>

        </section>


        <!-- =================================================
             SKILLS SECTION
        ================================================== -->

        <section id="skills" class="section">

            <h2>My Technical Skills</h2>

            <p class="section-description">
                Technologies and technical areas I have studied
                and worked with.
            </p>

            <div class="skills-container">

                <?php if (!empty($skillsByCategory)): ?>

                    <?php foreach ($skillsByCategory as $category => $categorySkills): ?>

                        <div class="card">

                            <h3>
                                <?= e($category) ?>
                            </h3>

                            <div class="skill-tags">

                                <?php foreach ($categorySkills as $skill): ?>

                                    <span>
                                        <?= e($skill['skill_name']) ?>
                                    </span>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="card">

                        <h3>Frontend Development</h3>

                        <div class="skill-tags">
                            <span>HTML5</span>
                            <span>CSS3</span>
                            <span>JavaScript</span>
                        </div>

                    </div>

                    <div class="card">

                        <h3>Backend Development</h3>

                        <div class="skill-tags">
                            <span>PHP</span>
                            <span>MySQL</span>
                        </div>

                    </div>

                    <div class="card">

                        <h3>Computer Networking</h3>

                        <div class="skill-tags">
                            <span>Network Design</span>
                            <span>Installation</span>
                            <span>Configuration</span>
                        </div>

                    </div>

                    <div class="card">

                        <h3>IT Support</h3>

                        <div class="skill-tags">
                            <span>Troubleshooting</span>
                            <span>OS Installation</span>
                            <span>Maintenance</span>
                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- =================================================
             SERVICES SECTION
        ================================================== -->

        <section id="services" class="section">

            <h2>My Professional Services</h2>

            <p class="section-description">
                I provide technology-related services based on
                my education, experience, and technical interests.
            </p>

            <div class="services-container">

                <?php if (!empty($services)): ?>

                    <?php foreach ($services as $service): ?>

                        <div class="service-card">

                            <div class="service-icon">
                                <?= e($service['icon'] ?? '💻') ?>
                            </div>

                            <h3>
                                <?= e($service['title']) ?>
                            </h3>

                            <p>
                                <?= nl2br(e($service['description'])) ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="service-card">

                        <div class="service-icon">💻</div>

                        <h3>Web Development</h3>

                        <p>
                            Developing responsive and user-friendly
                            websites using HTML, CSS, JavaScript,
                            PHP, and MySQL.
                        </p>

                    </div>

                    <div class="service-card">

                        <div class="service-icon">🌐</div>

                        <h3>Computer Networking</h3>

                        <p>
                            Network planning, installation,
                            configuration, and basic network
                            troubleshooting.
                        </p>

                    </div>

                    <div class="service-card">

                        <div class="service-icon">🖥️</div>

                        <h3>IT Technical Support</h3>

                        <p>
                            Computer maintenance, operating system
                            installation, troubleshooting, and
                            technical assistance.
                        </p>

                    </div>

                    <div class="service-card">

                        <div class="service-icon">📚</div>

                        <h3>IT Training and Teaching</h3>

                        <p>
                            Teaching computer fundamentals,
                            digital literacy, and basic
                            information technology concepts.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- =================================================
             PROJECTS SECTION
        ================================================== -->

        <section id="projects" class="section">

            <h2>My Featured Projects</h2>

            <p class="section-description">
                Explore some of my academic and practical projects
                demonstrating my technical knowledge and
                problem-solving abilities.
            </p>

            <div class="projects-container">

                <?php if (!empty($projects)): ?>

                    <?php foreach ($projects as $project): ?>

                        <?php
                        $projectImage = portfolioFileUrl(
                            'uploads/projects/',
                            $project['image'] ?? '',
                            ''
                        );

                        $projectUrl = portfolioExternalUrl(
                            $project['project_url'] ?? ''
                        );

                        $githubProjectUrl = portfolioExternalUrl(
                            $project['github_url'] ?? ''
                        );
                        ?>

                        <article class="project-card">

                            <?php if ($projectImage): ?>

                                <div class="project-image">

                                    <img
                                        src="<?= e($projectImage) ?>"
                                        alt="<?= e($project['title']) ?>"
                                        loading="lazy">

                                </div>

                            <?php endif; ?>

                            <div class="project-content">

                                <span class="project-category">
                                    Project
                                </span>

                                <h3>
                                    <?= e($project['title']) ?>
                                </h3>

                                <p>
                                    <?= nl2br(e($project['description'])) ?>
                                </p>

                                <?php if (!empty($project['technologies'])): ?>

                                    <div class="technology-tags">

                                        <?php
                                        $technologyList = explode(
                                            ',',
                                            $project['technologies']
                                        );
                                        ?>

                                        <?php foreach ($technologyList as $technology): ?>

                                            <?php if (trim($technology) !== ''): ?>

                                                <span>
                                                    <?= e(trim($technology)) ?>
                                                </span>

                                            <?php endif; ?>

                                        <?php endforeach; ?>

                                    </div>

                                <?php endif; ?>

                                <?php if ($projectUrl || $githubProjectUrl): ?>

                                    <div class="project-links">

                                        <?php if ($projectUrl): ?>

                                            <a
                                                href="<?= e($projectUrl) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer">

                                                View Project

                                            </a>

                                        <?php endif; ?>

                                        <?php if ($githubProjectUrl): ?>

                                            <a
                                                href="<?= e($githubProjectUrl) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer">

                                                GitHub

                                            </a>

                                        <?php endif; ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <article class="project-card">

                        <div class="project-image">

                            <img
                                src="images/project1.jpg"
                                alt="Construction Management System"
                                loading="lazy">

                        </div>

                        <div class="project-content">

                            <span class="project-category">
                                Academic Project
                            </span>

                            <h3>Construction Management System</h3>

                            <p>
                                A web-based application developed as
                                part of my academic project to support
                                construction project management
                                and information organization.
                            </p>

                            <div class="technology-tags">
                                <span>PHP</span>
                                <span>MySQL</span>
                                <span>HTML5</span>
                                <span>CSS3</span>
                            </div>

                        </div>

                    </article>

                    <article class="project-card">

                        <div class="project-image">

                            <img
                                src="images/project2.jpg"
                                alt="Computer Network Design"
                                loading="lazy">

                        </div>

                        <div class="project-content">

                            <span class="project-category">
                                Networking Project
                            </span>

                            <h3>Computer Network Design</h3>

                            <p>
                                A practical networking project involving
                                network planning, infrastructure design,
                                and network configuration.
                            </p>

                            <div class="technology-tags">
                                <span>Networking</span>
                                <span>Network Design</span>
                                <span>Configuration</span>
                            </div>

                        </div>

                    </article>

                    <article class="project-card">

                        <div class="project-image">

                            <img
                                src="images/project3.jpg"
                                alt="Personal Portfolio Website"
                                loading="lazy">

                        </div>

                        <div class="project-content">

                            <span class="project-category">
                                Web Development
                            </span>

                            <h3>Personal Portfolio Website</h3>

                            <p>
                                A responsive personal website designed
                                to showcase my professional background,
                                education, technical skills, and projects.
                            </p>

                            <div class="technology-tags">
                                <span>HTML5</span>
                                <span>CSS3</span>
                                <span>JavaScript</span>
                            </div>

                        </div>

                    </article>

                <?php endif; ?>

            </div>

        </section>


        <!-- =================================================
             EXPERIENCE SECTION
        ================================================== -->

        <section id="experience" class="section">

            <h2>Work Experience</h2>

            <?php if (!empty($experiences)): ?>

                <?php foreach ($experiences as $experience): ?>

                    <div class="card">

                        <h3>
                            <?= e($experience['position']) ?>
                        </h3>

                        <p>
                            <?= e($experience['company']) ?>
                        </p>

                        <?php
                        $experienceStart = formatPortfolioDate(
                            $experience['start_date'] ?? ''
                        );

                        $experienceEnd = formatPortfolioDate(
                            $experience['end_date'] ?? ''
                        );
                        ?>

                        <?php if ($experienceStart || $experienceEnd): ?>

                            <p>

                                <strong>Duration:</strong>

                                <?= e($experienceStart) ?>

                                <?= $experienceStart ? '-' : '' ?>

                                <?= $experienceEnd
                                    ? e($experienceEnd)
                                    : ($experienceStart ? 'Present' : '') ?>

                            </p>

                        <?php endif; ?>

                        <?php if (!empty($experience['description'])): ?>

                            <p>
                                <?= nl2br(e($experience['description'])) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="card">

                    <h3>IT Teacher</h3>

                    <p>Primary and Middle School</p>

                    <p>Approximately 2 years of experience</p>

                    <p>
                        Teaching IT concepts and helping students
                        develop basic computer skills and
                        understanding of information technology.
                    </p>

                </div>

            <?php endif; ?>

        </section>


        <!-- =================================================
             CONTACT SECTION
        ================================================== -->

        <section id="contact" class="section">

            <h2>Contact Me</h2>

            <p class="section-description">
                Have a project, opportunity, or question?
                I would be happy to hear from you.
                Send me a message using the form below.
            </p>

            <?php if ($contactStatus === 'success'): ?>

                <p class="success-message" role="status">
                    Your message was sent successfully.
                    Thank you for contacting me!
                </p>

            <?php elseif ($contactStatus === 'error'): ?>

                <p class="error-message" role="alert">
                    Your message could not be sent.
                    Please check your information and try again.
                </p>

            <?php endif; ?>

            <form
                id="contactForm"
                method="POST"
                action="contact.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['portfolio_csrf']) ?>">

                <input
                    type="text"
                    id="name"
                    name="from_name"
                    placeholder="Your Full Name"
                    maxlength="100"
                    autocomplete="name"
                    required>

                <input
                    type="email"
                    id="email"
                    name="from_email"
                    placeholder="Your Email Address"
                    maxlength="254"
                    autocomplete="email"
                    required>

                <textarea
                    id="message"
                    name="message"
                    placeholder="Write your message here..."
                    maxlength="5000"
                    required></textarea>

                <button
                    type="submit"
                    class="btn"
                    id="sendButton">

                    Send Message

                </button>

            </form>

            <p
                id="formMessage"
                role="status"
                aria-live="polite">
            </p>

        </section>


        <!-- =================================================
             SOCIAL MEDIA SECTION
             DIRECTLY ABOVE THE FOOTER
        ================================================== -->

        <section id="social-media" class="social-section">

            <div class="social-container">

                <span class="social-eyebrow">
                    LET'S CONNECT
                </span>

                <h2>Connect With Me</h2>

                <p class="social-intro">
                    Follow my work, explore my projects, and connect
                    with me through my social media platforms.
                </p>

                <div class="social-media-links">

                    <!-- GITHUB -->

                    <a
                        href="<?= e($githubUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="social-card github-card"
                        aria-label="Visit my GitHub profile">

                        <span class="social-icon github-icon">
                            <i class="fab fa-github"></i>
                        </span>

                        <span class="social-name">GitHub</span>

                        <span class="social-card-description">
                            Explore my projects
                        </span>

                    </a>


                    <!-- TELEGRAM -->

                    <a
                        href="<?= e($telegramUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="social-card telegram-card"
                        aria-label="Message Edmealem16 on Telegram">

                        <span class="social-icon telegram-icon">
                            <i class="fab fa-telegram"></i>
                        </span>

                        <span class="social-name">Telegram</span>

                        <span class="social-card-description">
                            Message me on Telegram
                        </span>

                    </a>

                </div>

                <p class="social-bottom-text">
                    Thank you for visiting my portfolio.
                </p>

            </div>

        </section>

    </main>


    <!-- =================================================
         FOOTER
    ================================================== -->

    <footer>

        <p>
            &copy;
            <span id="year"></span>
            <?= e($fullName) ?>. All Rights Reserved.
        </p>

    </footer>


    <!-- =================================================
         JAVASCRIPT
    ================================================== -->

    <script src="script.js"></script>

</body>
</html>
