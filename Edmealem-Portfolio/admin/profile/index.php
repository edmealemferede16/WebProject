
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// 1. HELPER FUNCTIONS
// =====================================================

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function deleteProfileFile($filename, $directory): void
{
    if (empty($filename)) {
        return;
    }

    $safeFilename = basename($filename);
    $filePath = $directory . $safeFilename;

    if (is_file($filePath)) {
        unlink($filePath);
    }
}

function validateSocialUrl(string $url): bool
{
    if ($url === '') {
        return true;
    }

    if (strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $parts = parse_url($url);

    return (
        is_array($parts) &&
        isset($parts['scheme'], $parts['host']) &&
        strtolower($parts['scheme']) === 'https' &&
        !isset($parts['user']) &&
        !isset($parts['pass'])
    );
}

// =====================================================
// 2. PAGE SETTINGS
// =====================================================

$pageTitle = 'Manage Profile';
$pageDescription = 'Update your personal and professional portfolio information.';
$activePage = 'profile';

// =====================================================
// 3. CSRF TOKEN
// =====================================================

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['profile_csrf'];

// =====================================================
// 4. UPLOAD DIRECTORY
// =====================================================

$uploadDir = __DIR__ . '/../../uploads/profile/';

if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        error_log('Could not create profile upload directory.');
    }
}

// =====================================================
// 5. SOCIAL MEDIA FIELD DEFINITIONS
// =====================================================

$socialFields = [
    'social_github' => 'GitHub',
    'social_linkedin' => 'LinkedIn',
    'social_facebook' => 'Facebook',
    'social_instagram' => 'Instagram',
    'social_x' => 'X (Twitter)',
    'social_youtube' => 'YouTube',
    'social_tiktok' => 'TikTok',
    'social_telegram' => 'Telegram',
    'social_whatsapp' => 'WhatsApp'
];

// =====================================================
// 6. FETCH PROFILE
// =====================================================

$stmt = $pdo->query("
    SELECT *
    FROM profile
    ORDER BY id ASC
    LIMIT 1
");

$profile = $stmt->fetch();

if (!$profile) {
    $profile = [
        'id' => null,
        'full_name' => '',
        'professional_title' => '',
        'about' => '',
        'email' => '',
        'phone' => '',
        'location' => '',
        'profile_image' => '',
        'cv_file' => ''
    ];

    foreach ($socialFields as $field => $label) {
        $profile[$field] = '';
    }
}

// =====================================================
// 7. INITIALIZE FORM VALUES
// =====================================================

$fullName = $profile['full_name'] ?? '';
$professionalTitle = $profile['professional_title'] ?? '';
$about = $profile['about'] ?? '';
$email = $profile['email'] ?? '';
$phone = $profile['phone'] ?? '';
$location = $profile['location'] ?? '';

$profileImage = $profile['profile_image'] ?? '';
$cvFile = $profile['cv_file'] ?? '';

$socialValues = [];

foreach ($socialFields as $field => $label) {
    $socialValues[$field] = $profile[$field] ?? '';
}

$errors = [];
$success = false;

// =====================================================
// 8. HANDLE PROFILE UPDATE
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($csrfToken, $token)) {

        $errors[] = 'Invalid request. Please refresh the page and try again.';

    } else {

        // Collect profile information.

        $fullName = trim($_POST['full_name'] ?? '');
        $professionalTitle = trim($_POST['professional_title'] ?? '');
        $about = trim($_POST['about'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $location = trim($_POST['location'] ?? '');

        // Collect social media URLs.

        foreach ($socialFields as $field => $label) {

            $value = trim($_POST[$field] ?? '');

            $socialValues[$field] = $value;

            if (!validateSocialUrl($value)) {
                $errors[] = $label . ' must be a valid HTTPS URL.';
            }
        }

        // Validate required fields.

        if ($fullName === '') {
            $errors[] = 'Full name is required.';
        }

        if ($professionalTitle === '') {
            $errors[] = 'Professional title is required.';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Track newly uploaded files.

        $newlyUploadedFiles = [];

        // =================================================
        // 9. PROFILE IMAGE UPLOAD
        // =================================================

        if (
            isset($_FILES['profile_image']) &&
            $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['profile_image'];

            if ($file['error'] !== UPLOAD_ERR_OK) {

                $errors[] = 'Profile image upload failed.';

            } elseif ($file['size'] > 5 * 1024 * 1024) {

                $errors[] = 'Profile image must not exceed 5 MB.';

            } elseif (!is_uploaded_file($file['tmp_name'])) {

                $errors[] = 'Invalid profile image upload.';

            } else {

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $imageInfo = @getimagesize($file['tmp_name']);

                if (
                    !isset($allowedTypes[$mime]) ||
                    $imageInfo === false
                ) {

                    $errors[] = 'Only valid JPG, PNG, and WEBP images are allowed.';

                } else {

                    if (!is_dir($uploadDir)) {

                        $errors[] = 'Profile upload directory is unavailable.';

                    } else {

                        $newImage = 'profile_' .
                            bin2hex(random_bytes(12)) .
                            '.' . $allowedTypes[$mime];

                        if (move_uploaded_file(
                            $file['tmp_name'],
                            $uploadDir . $newImage
                        )) {

                            $profileImage = $newImage;
                            $newlyUploadedFiles[] = $newImage;

                        } else {

                            $errors[] = 'Could not save the profile image.';

                        }
                    }
                }
            }
        }

        // =================================================
        // 10. CV FILE UPLOAD
        // =================================================

        if (
            isset($_FILES['cv_file']) &&
            $_FILES['cv_file']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['cv_file'];

            if ($file['error'] !== UPLOAD_ERR_OK) {

                $errors[] = 'CV upload failed.';

            } elseif ($file['size'] > 5 * 1024 * 1024) {

                $errors[] = 'CV file must not exceed 5 MB.';

            } elseif (!is_uploaded_file($file['tmp_name'])) {

                $errors[] = 'Invalid CV upload.';

            } else {

                $extension = strtolower(
                    pathinfo($file['name'], PATHINFO_EXTENSION)
                );

                if ($extension !== 'pdf') {

                    $errors[] = 'Only PDF CV files are allowed.';

                } else {

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    if ($mime !== 'application/pdf') {

                        $errors[] = 'Please upload a valid PDF file.';

                    } else {

                        if (!is_dir($uploadDir)) {

                            $errors[] = 'Profile upload directory is unavailable.';

                        } else {

                            $newCv = 'cv_' .
                                bin2hex(random_bytes(12)) .
                                '.pdf';

                            if (move_uploaded_file(
                                $file['tmp_name'],
                                $uploadDir . $newCv
                            )) {

                                $cvFile = $newCv;
                                $newlyUploadedFiles[] = $newCv;

                            } else {

                                $errors[] = 'Could not save the CV file.';

                            }
                        }
                    }
                }
            }
        }

        // =================================================
        // 11. SAVE PROFILE TO DATABASE
        // =================================================

        if (empty($errors)) {

            try {

                $pdo->beginTransaction();

                if (!empty($profile['id'])) {

                    // Update existing profile.

                    $sql = "
                        UPDATE profile SET
                            full_name = :full_name,
                            professional_title = :professional_title,
                            about = :about,
                            email = :email,
                            phone = :phone,
                            location = :location,
                            profile_image = :profile_image,
                            cv_file = :cv_file
                    ";

                    foreach ($socialFields as $field => $label) {
                        $sql .= ", $field = :$field";
                    }

                    $sql .= " WHERE id = :id";

                    $stmt = $pdo->prepare($sql);

                    $params = [
                        ':full_name' => $fullName,
                        ':professional_title' => $professionalTitle,
                        ':about' => $about,
                        ':email' => $email,
                        ':phone' => $phone,
                        ':location' => $location,
                        ':profile_image' => $profileImage,
                        ':cv_file' => $cvFile,
                        ':id' => $profile['id']
                    ];

                    foreach ($socialFields as $field => $label) {
                        $params[':' . $field] = $socialValues[$field] !== ''
                            ? $socialValues[$field]
                            : null;
                    }

                    $stmt->execute($params);

                } else {

                    // Create the first profile.

                    $columns = [
                        'full_name',
                        'professional_title',
                        'about',
                        'email',
                        'phone',
                        'location',
                        'profile_image',
                        'cv_file'
                    ];

                    $placeholders = [
                        ':full_name',
                        ':professional_title',
                        ':about',
                        ':email',
                        ':phone',
                        ':location',
                        ':profile_image',
                        ':cv_file'
                    ];

                    $params = [
                        ':full_name' => $fullName,
                        ':professional_title' => $professionalTitle,
                        ':about' => $about,
                        ':email' => $email,
                        ':phone' => $phone,
                        ':location' => $location,
                        ':profile_image' => $profileImage,
                        ':cv_file' => $cvFile
                    ];

                    foreach ($socialFields as $field => $label) {

                        $columns[] = $field;
                        $placeholders[] = ':' . $field;

                        $params[':' . $field] = $socialValues[$field] !== ''
                            ? $socialValues[$field]
                            : null;
                    }

                    $sql = "
                        INSERT INTO profile (
                            " . implode(', ', $columns) . "
                        ) VALUES (
                            " . implode(', ', $placeholders) . "
                        )
                    ";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                }

                $pdo->commit();

                // Delete replaced files after successful database update.

                if ($profileImage !== ($profile['profile_image'] ?? '')) {
                    deleteProfileFile(
                        $profile['profile_image'] ?? '',
                        $uploadDir
                    );
                }

                if ($cvFile !== ($profile['cv_file'] ?? '')) {
                    deleteProfileFile(
                        $profile['cv_file'] ?? '',
                        $uploadDir
                    );
                }

                // Rotate CSRF token.

                $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));

                // Redirect after successful update.

                header('Location: index.php?success=updated');
                exit;

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('Profile update error: ' . $e->getMessage());

                $errors[] = 'Unable to save profile. Please try again.';

                // Remove newly uploaded files if saving failed.

                foreach ($newlyUploadedFiles as $filename) {
                    deleteProfileFile($filename, $uploadDir);
                }
            }

        } else {

            // Remove newly uploaded files if validation failed.

            foreach ($newlyUploadedFiles as $filename) {
                deleteProfileFile($filename, $uploadDir);
            }
        }
    }
}

// =====================================================
// 12. SUCCESS MESSAGE
// =====================================================

$success = (
    isset($_GET['success']) &&
    $_GET['success'] === 'updated'
);

// =====================================================
// 13. CURRENT FILE PATHS
// =====================================================

$imageFilename = basename($profileImage);
$cvFilename = basename($cvFile);

$imagePath = '../../uploads/profile/' . $imageFilename;
$cvPath = '../../uploads/profile/' . $cvFilename;

$imageExists = (
    $imageFilename !== '' &&
    is_file($uploadDir . $imageFilename)
);

$cvExists = (
    $cvFilename !== '' &&
    is_file($uploadDir . $cvFilename)
);

// =====================================================
// 14. SHARED ADMIN LAYOUT
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<section class="content-section">

    <div class="page-header">
        <div>
            <h2>Manage Profile</h2>
            <p>
                Update your personal and professional information.
            </p>
        </div>
    </div>

    <div class="profile-container">

        <div class="form-container">

            <h2>Profile Information</h2>

            <?php if ($success): ?>

                <div class="alert alert-success">
                    Profile updated successfully.
                </div>

            <?php endif; ?>

            <?php if (!empty($errors)): ?>

                <div class="alert alert-error">

                    <strong>Please correct the following:</strong>

                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>

                </div>

            <?php endif; ?>

            <form
                method="POST"
                enctype="multipart/form-data"
                action=""
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['profile_csrf']) ?>"
                >

                <div class="profile-grid">

                    <!-- FULL NAME -->

                    <div class="form-group">

                        <label for="full_name">
                            Full Name *
                        </label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            value="<?= e($fullName) ?>"
                            required
                        >

                    </div>

                    <!-- PROFESSIONAL TITLE -->

                    <div class="form-group">

                        <label for="professional_title">
                            Professional Title *
                        </label>

                        <input
                            type="text"
                            id="professional_title"
                            name="professional_title"
                            value="<?= e($professionalTitle) ?>"
                            required
                        >

                    </div>

                    <!-- ABOUT -->

                    <div class="form-group profile-full-width">

                        <label for="about">
                            About Me
                        </label>

                        <textarea
                            id="about"
                            name="about"
                            rows="6"
                        ><?= e($about) ?></textarea>

                    </div>

                    <!-- EMAIL -->

                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= e($email) ?>"
                        >

                    </div>

                    <!-- PHONE -->

                    <div class="form-group">

                        <label for="phone">
                            Phone Number
                        </label>

                        <input
                            type="text"
                            id="phone"
                            name="phone"
                            value="<?= e($phone) ?>"
                        >

                    </div>

                    <!-- LOCATION -->

                    <div class="form-group profile-full-width">

                        <label for="location">
                            Location
                        </label>

                        <input
                            type="text"
                            id="location"
                            name="location"
                            value="<?= e($location) ?>"
                        >

                    </div>

                    <!-- SOCIAL MEDIA -->

                    <div class="form-group profile-full-width">

                        <h3>Social Media Links</h3>

                        <p>
                            Add your social media profile URLs.
                            Leave a field empty if you do not use that platform.
                        </p>

                    </div>

                    <?php foreach ($socialFields as $field => $label): ?>

                        <div class="form-group">

                            <label for="<?= e($field) ?>">
                                <?= e($label) ?> URL
                            </label>

                            <input
                                type="url"
                                id="<?= e($field) ?>"
                                name="<?= e($field) ?>"
                                value="<?= e($socialValues[$field]) ?>"
                                placeholder="https://..."
                                maxlength="255"
                            >

                        </div>

                    <?php endforeach; ?>

                    <!-- PROFILE IMAGE -->

                    <div class="form-group profile-full-width">

                        <label>
                            Current Profile Image
                        </label>

                        <?php if ($imageExists): ?>

                            <img
                                src="<?= e($imagePath) ?>"
                                alt="Current profile image"
                                class="current-image"
                            >

                        <?php else: ?>

                            <p>No profile image uploaded.</p>

                        <?php endif; ?>

                        <label for="profile_image">
                            Upload New Profile Image
                        </label>

                        <input
                            type="file"
                            id="profile_image"
                            name="profile_image"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small>
                            Allowed formats: JPG, PNG, WEBP.
                            Maximum size: 5 MB.
                        </small>

                    </div>

                    <!-- CV FILE -->

                    <div class="form-group profile-full-width">

                        <label>
                            Current CV
                        </label>

                        <?php if ($cvExists): ?>

                            <p>
                                <a
                                    href="<?= e($cvPath) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View Current CV
                                </a>
                            </p>

                        <?php else: ?>

                            <p>No CV uploaded.</p>

                        <?php endif; ?>

                        <label for="cv_file">
                            Upload New CV (PDF)
                        </label>

                        <input
                            type="file"
                            id="cv_file"
                            name="cv_file"
                            accept=".pdf,application/pdf"
                        >

                        <small>
                            PDF files only. Maximum size: 5 MB.
                        </small>

                    </div>

                </div>

                <!-- FORM ACTIONS -->

                <div class="form-actions">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Save Profile Changes
                    </button>

                    <a
                        href="../dashboard.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
