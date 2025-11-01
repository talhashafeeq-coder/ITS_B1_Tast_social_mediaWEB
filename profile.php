<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// Get user profile information
$user_id = isset($_GET['id']) ? $_GET['id'] : $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();

// Update profile if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && $user_id == $_SESSION['user_id']) {
    $full_name = $_POST['full_name'];
    $bio = $_POST['bio'];
    $profile_picture = $profile['profile_picture']; // Keep existing picture by default
    
    // Handle cropped image data URL first (preferred if provided)
    if (!empty($_POST['cropped_image'])) {
        $dataUrl = $_POST['cropped_image'];
        if (preg_match('/^data:image\/(png|jpe?g|gif);base64,/', $dataUrl, $matches)) {
            $imageType = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
            $data = substr($dataUrl, strpos($dataUrl, ',') + 1);
            $data = base64_decode($data);
            if ($data !== false && strlen($data) < 5000000) { // < 5MB
                $upload_dir = 'uploads/profile_pictures/';
                if (!is_dir($upload_dir)) { @mkdir($upload_dir, 0777, true); }
                $new_filename = 'user_' . $user_id . '_' . time() . '.png';
                $upload_path = $upload_dir . $new_filename;
                if (file_put_contents($upload_path, $data) !== false) {
                    if ($profile['profile_picture'] && $profile['profile_picture'] != 'default.png' && file_exists($profile['profile_picture'])) {
                        unlink($profile['profile_picture']);
                    }
                    $profile_picture = $upload_path;
                }
            }
        }
    }
    // Fallback: raw file upload
    elseif (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $upload_dir = 'uploads/profile_pictures/';
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
        $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        $new_filename = 'user_' . $user_id . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        // Validate file type
        if (in_array($_FILES['profile_picture']['type'], $allowed_types)) {
            // Validate file size (max 5MB)
            if ($_FILES['profile_picture']['size'] < 5000000) {
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                    // Delete old profile picture if it exists and is not the default
                    if ($profile['profile_picture'] && $profile['profile_picture'] != 'default.png' && file_exists($profile['profile_picture'])) {
                        unlink($profile['profile_picture']);
                    }
                    $profile_picture = $upload_path;
                }
            }
        }
    }
    
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, bio = ?, profile_picture = ? WHERE id = ?");
    $stmt->bind_param("sssi", $full_name, $bio, $profile_picture, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Profile updated successfully!";
        $_SESSION['message_type'] = "success";
        $_SESSION['full_name'] = $full_name;
        header("Location: profile.php");
        exit();
    }
}

// Get user's posts
$stmt = $conn->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$posts_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Social Media</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.css">
    <style>
        body {
            background-color: #f0f2f5;
        }
        .profile-header {
            background: white;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 20px;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
            margin: 0 auto 20px;
            overflow: hidden;
            object-fit: cover;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profile-picture-container {
            position: relative;
            display: inline-block;
        }
        .camera-icon {
            position: absolute;
            bottom: 0;
            right: 0;
            background: white;
            border-radius: 50%;
            padding: 8px;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .post-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 15px;
            margin-bottom: 15px;
        }
        /* Crop modal sizing */
        #cropModal .modal-dialog { max-width: 360px; }
        #cropModal .crop-box { width: 320px; height: 320px; margin: 0 auto; background: #f8f9fa; }
        @media (max-width: 400px) {
            #cropModal .modal-dialog { max-width: 92vw; }
            #cropModal .crop-box { width: 82vw; height: 82vw; }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php if ($profile['profile_picture'] && $profile['profile_picture'] != 'default.png' && file_exists($profile['profile_picture'])): ?>
                            <img src="<?php echo htmlspecialchars($profile['profile_picture']); ?>" alt="Profile Picture">
                        <?php else: ?>
                            <?php echo strtoupper(substr($profile['full_name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <h3 class="text-center"><?php echo htmlspecialchars($profile['full_name']); ?></h3>
                    <p class="text-center text-muted">@<?php echo htmlspecialchars($profile['username']); ?></p>
                    
                    <?php if ($profile['bio']): ?>
                        <p class="text-center"><?php echo nl2br(htmlspecialchars($profile['bio'])); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($user_id == $_SESSION['user_id']): ?>
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                <i class="bi bi-pencil"></i> Edit Profile
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h5>Posts</h5>
                <?php if ($posts_result->num_rows > 0): ?>
                    <?php while($post = $posts_result->fetch_assoc()): ?>
                        <div class="post-card">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small"><?php echo date('M d, Y', strtotime($post['created_at'])); ?></span>
                                <?php if ($post['user_id'] == $_SESSION['user_id']): ?>
                                    <div>
                                        <a href="actions/edit_post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="actions/delete_post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="post-card text-center py-4">
                        <p class="text-muted">No posts yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Edit Profile Modal -->
    <?php if ($user_id == $_SESSION['user_id']): ?>
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3 text-center">
                            <label class="form-label">Profile Picture</label>
                            <div class="profile-picture-container">
                                <div class="profile-avatar" style="width: 100px; height: 100px; font-size: 40px; margin: 0 auto;">
                                    <?php if ($profile['profile_picture'] && $profile['profile_picture'] != 'default.png' && file_exists($profile['profile_picture'])): ?>
                                        <img src="<?php echo htmlspecialchars($profile['profile_picture']); ?>" alt="Profile Picture">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($profile['full_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <input type="hidden" id="cropped_image" name="cropped_image" value="">
                            <input type="file" class="form-control mt-2 d-none" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif,image/jpg">
                            <button type="button" id="selectFileBtn" class="btn btn-outline-secondary mt-2"><i class="bi bi-upload"></i> Select File</button>
                            <small class="text-muted d-block mt-1">Max size: 5MB. Supported formats: JPG, PNG, GIF</small>
                        </div>
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($profile['full_name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="bio" class="form-label">Bio</label>
                            <textarea class="form-control" id="bio" name="bio" rows="3"><?php echo htmlspecialchars($profile['bio']); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.js"></script>
    <script>
        (function() {
            const fileInput = document.getElementById('profile_picture');
            const selectBtn = document.getElementById('selectFileBtn');
            const croppedInput = document.getElementById('cropped_image');
            const avatarContainer = document.querySelector('#editProfileModal .profile-avatar');
            let cropperInstance = null;

            // Build a lightweight crop modal dynamically
            const cropModalEl = document.createElement('div');
            cropModalEl.className = 'modal fade';
            cropModalEl.id = 'cropModal';
            cropModalEl.tabIndex = -1;
            cropModalEl.innerHTML = `
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Crop Profile Photo</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="crop-box">
                                <img id="cropImage" alt="Crop" style="max-width:100%; max-height:100%; display:block;">
                            </div>
                            <div class="mt-2 small text-muted">Use the mouse to zoom and move the image.</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" id="applyCropBtn" class="btn btn-primary">Crop & Apply</button>
                        </div>
                    </div>
                </div>`;
            document.body.appendChild(cropModalEl);

            const cropModal = new bootstrap.Modal(cropModalEl, { backdrop: 'static', keyboard: true });
            const cropImg = cropModalEl.querySelector('#cropImage');
            const applyCropBtn = cropModalEl.querySelector('#applyCropBtn');

            if (selectBtn) {
                selectBtn.addEventListener('click', function() {
                    fileInput?.click();
                });
            }

            if (fileInput) {
                fileInput.addEventListener('change', function(e) {
                    const file = e.target.files && e.target.files[0];
                    if (!file) return;
                    if (!/^image\//.test(file.type)) return;

                    const reader = new FileReader();
                    reader.onload = function(ev) {
                        cropImg.src = ev.target.result;
                        // Show modal first; initialize Cropper after it's visible to avoid aria-hidden/focus issues
                        cropModal.show();
                    };
                    reader.readAsDataURL(file);
                });
            }

            // Initialize cropper when modal is fully shown
            cropModalEl.addEventListener('shown.bs.modal', function() {
                if (cropperInstance) {
                    cropperInstance.destroy();
                    cropperInstance = null;
                }
                if (!cropImg.getAttribute('src')) return;
                cropperInstance = new Cropper(cropImg, {
                    aspectRatio: 1,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 1,
                    responsive: true,
                    background: false,
                    movable: true,
                    zoomable: true,
                    scalable: false,
                    rotatable: false
                });
            });

            // Clean up on hide
            cropModalEl.addEventListener('hidden.bs.modal', function() {
                if (cropperInstance) {
                    cropperInstance.destroy();
                    cropperInstance = null;
                }
            });

            if (applyCropBtn) {
                applyCropBtn.addEventListener('click', function() {
                    if (!cropperInstance) return;
                    const canvas = cropperInstance.getCroppedCanvas({ width: 400, height: 400, imageSmoothingQuality: 'high' });
                    const dataUrl = canvas.toDataURL('image/png');

                    // Update preview in the avatar area
                    if (avatarContainer) {
                        const img = avatarContainer.querySelector('img');
                        if (img) {
                            img.src = dataUrl;
                        } else {
                            avatarContainer.innerHTML = '<img src="' + dataUrl + '" alt="Profile Picture">';
                        }
                    }

                    // Store in hidden input, clear file path to avoid showing it and double upload
                    if (croppedInput) croppedInput.value = dataUrl;
                    if (fileInput) fileInput.value = '';

                    cropModal.hide();
                });
            }
        })();
    </script>
</body>
</html>

