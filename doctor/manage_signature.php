<?php
include_once('../includes/db_config.php');
include_once('../includes/ActivityLog.php');
include_once('includes/header.php');

if (!isset($_SESSION['doctor_id'])) {
    header("Location: ../admin/index.php?error=auth");
    exit();
}
$doctor_id = $_SESSION['doctor_id'];

$error = '';
$success = '';

// Handle signature upload/update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_signature'])) {
        $signature_type = $_POST['signature_type'];
        $signature_text = trim($_POST['signature_text'] ?? '');
        $signature_image = null;
        
        if ($signature_type === 'Image' && isset($_FILES['signature_image']) && $_FILES['signature_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/png', 'image/jpeg', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['signature_image']['type'], $allowed_types)) {
                $error = "শুধুমাত্র PNG, JPEG বা GIF ইমেজ অনুমোদিত।";
            } elseif ($_FILES['signature_image']['size'] > $max_size) {
                $error = "ফাইলের আকার 2MB এর বেশি হতে পারবে না।";
            } else {
                // Create upload directory if not exists
                $upload_dir = '../uploads/signatures/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $ext = pathinfo($_FILES['signature_image']['name'], PATHINFO_EXTENSION);
                $filename = 'sig_' . $doctor_id . '_' . time() . '.' . $ext;
                $upload_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['signature_image']['tmp_name'], $upload_path)) {
                    $signature_image = $filename;
                } else {
                    $error = "ফাইল আপলোড ব্যর্থ হয়েছে।";
                }
            }
        }
        
        if (empty($error)) {
            // Check if signature exists
            $check_stmt = $conn->prepare("SELECT id, signature_image FROM doctor_signatures WHERE doctor_id = ? AND is_default = 1");
            $check_stmt->bind_param("i", $doctor_id);
            $check_stmt->execute();
            $existing = $check_stmt->get_result()->fetch_assoc();
            $check_stmt->close();
            
            if ($existing) {
                // Update existing
                if ($signature_type === 'Image' && $signature_image) {
                    // Delete old image if exists
                    if ($existing['signature_image'] && file_exists('../uploads/signatures/' . $existing['signature_image'])) {
                        unlink('../uploads/signatures/' . $existing['signature_image']);
                    }
                    $stmt = $conn->prepare("UPDATE doctor_signatures SET signature_type = ?, signature_text = ?, signature_image = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("sssi", $signature_type, $signature_text, $signature_image, $existing['id']);
                } else {
                    $stmt = $conn->prepare("UPDATE doctor_signatures SET signature_type = ?, signature_text = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("ssi", $signature_type, $signature_text, $existing['id']);
                }
            } else {
                // Insert new
                $stmt = $conn->prepare("INSERT INTO doctor_signatures (doctor_id, signature_type, signature_text, signature_image, is_default) VALUES (?, ?, ?, ?, 1)");
                $stmt->bind_param("isss", $doctor_id, $signature_type, $signature_text, $signature_image);
            }
            
            if ($stmt->execute()) {
                $success = "স্বাক্ষর সফলভাবে সংরক্ষিত হয়েছে।";
            } else {
                $error = "স্বাক্ষর সংরক্ষণ ব্যর্থ হয়েছে।";
            }
            $stmt->close();
        }
    }
    
    if (isset($_POST['delete_signature'])) {
        $sig_id = (int)$_POST['signature_id'];
        
        // Get signature info
        $get_stmt = $conn->prepare("SELECT signature_image FROM doctor_signatures WHERE id = ? AND doctor_id = ?");
        $get_stmt->bind_param("ii", $sig_id, $doctor_id);
        $get_stmt->execute();
        $sig_data = $get_stmt->get_result()->fetch_assoc();
        $get_stmt->close();
        
        if ($sig_data) {
            // Delete image file if exists
            if ($sig_data['signature_image'] && file_exists('../uploads/signatures/' . $sig_data['signature_image'])) {
                unlink('../uploads/signatures/' . $sig_data['signature_image']);
            }
            
            $del_stmt = $conn->prepare("DELETE FROM doctor_signatures WHERE id = ? AND doctor_id = ?");
            $del_stmt->bind_param("ii", $sig_id, $doctor_id);
            if ($del_stmt->execute()) {
                $success = "স্বাক্ষর মুছে ফেলা হয়েছে।";
            }
            $del_stmt->close();
        }
    }
}

// Fetch current signature
$signature = null;
$sig_stmt = $conn->prepare("SELECT id, signature_text, signature_image, signature_type, is_default FROM doctor_signatures WHERE doctor_id = ? AND is_default = 1 LIMIT 1");
$sig_stmt->bind_param("i", $doctor_id);
$sig_stmt->execute();
$signature = $sig_stmt->get_result()->fetch_assoc();
$sig_stmt->close();

// Fetch doctor info
$doc_stmt = $conn->prepare("SELECT d.*, u.full_name, u.email FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
$doc_stmt->bind_param("i", $doctor_id);
$doc_stmt->execute();
$doctor = $doc_stmt->get_result()->fetch_assoc();
$doc_stmt->close();
?>

<style>
.signature-manager {
    max-width: 700px;
    margin: 0 auto;
}
.signature-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.signature-preview-box {
    border: 2px dashed #3498db;
    border-radius: 8px;
    padding: 30px;
    text-align: center;
    background: #f8f9fa;
    margin-bottom: 20px;
    min-height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.signature-preview-box img {
    max-height: 80px;
    max-width: 100%;
}
.signature-preview-box .text-signature {
    font-family: 'Brush Script MT', 'Segoe Script', cursive;
    font-size: 36px;
    color: #2c3e50;
}
.signature-type-selector {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}
.type-option {
    flex: 1;
    padding: 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    cursor: pointer;
    text-align: center;
    transition: all 0.3s;
}
.type-option:hover {
    border-color: #3498db;
}
.type-option.active {
    border-color: #3498db;
    background: #e8f4fd;
}
.type-option i {
    font-size: 24px;
    display: block;
    margin-bottom: 8px;
    color: #3498db;
}
.signature-input-area {
    margin-top: 20px;
}
.text-input-section, .image-input-section {
    display: none;
}
.text-input-section.active, .image-input-section.active {
    display: block;
}
.file-upload-box {
    border: 2px dashed #ccc;
    border-radius: 8px;
    padding: 40px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}
.file-upload-box:hover {
    border-color: #3498db;
    background: #f8f9fa;
}
.file-upload-box i {
    font-size: 48px;
    color: #ccc;
    margin-bottom: 15px;
}
.file-upload-box input[type="file"] {
    display: none;
}
.btn-save-signature {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
    color: white;
    border: none;
    padding: 15px 40px;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    width: 100%;
    margin-top: 20px;
}
.btn-save-signature:hover {
    background: linear-gradient(135deg, #219a52, #27ae60);
}
.btn-delete-signature {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}
.doctor-info {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    text-align: center;
}
.doctor-info h3 {
    margin: 0 0 5px 0;
}
.doctor-info p {
    margin: 0;
    opacity: 0.9;
}
@media (max-width: 768px) {
    .signature-type-selector {
        flex-direction: column;
        gap: 10px;
    }
    .type-option {
        width: 100%;
    }
    .signature-preview-box .text-signature {
        font-size: 28px;
    }
    .file-upload-box {
        padding: 20px;
    }
}
</style>

    <div class="manage-signature-page">
        <h1><i class="fas fa-signature"></i> স্বাক্ষর ব্যবস্থাপনা</h1>
        
        <div class="signature-manager">
            <div class="doctor-info">
                <h3><?= htmlspecialchars($doctor['full_name']) ?></h3>
                <p><?= htmlspecialchars($doctor['designation'] ?? 'Doctor') ?> | <?= htmlspecialchars($doctor['specialization'] ?? '') ?></p>
            </div>
            
            <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
            
            <div class="signature-card">
                <h3 style="margin-top: 0;"><i class="fas fa-pen-fancy"></i> বর্তমান স্বাক্ষর</h3>
                
                <div class="signature-preview-box">
                    <?php if ($signature): ?>
                        <?php if ($signature['signature_type'] === 'Image' && $signature['signature_image']): ?>
                            <img src="../uploads/signatures/<?= htmlspecialchars($signature['signature_image']) ?>" alt="Signature">
                        <?php else: ?>
                            <span class="text-signature"><?= htmlspecialchars($signature['signature_text'] ?: $doctor['full_name']) ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="color: #999;"><i class="fas fa-info-circle"></i> কোন স্বাক্ষর সেট করা হয়নি</p>
                    <?php endif; ?>
                </div>
                
                <?php if ($signature): ?>
                <form method="POST" style="margin-bottom: 20px; text-align: right;">
                    <input type="hidden" name="signature_id" value="<?= $signature['id'] ?>">
                    <button type="submit" name="delete_signature" class="btn-delete-signature" onclick="return confirm('স্বাক্ষর মুছে ফেলতে চান?')">
                        <i class="fas fa-trash"></i> স্বাক্ষর মুছুন
                    </button>
                </form>
                <?php endif; ?>
                
                <hr style="margin: 25px 0;">
                
                <h4><i class="fas fa-plus-circle"></i> নতুন স্বাক্ষর যোগ/আপডেট করুন</h4>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="signature-type-selector">
                        <div class="type-option active" data-type="Text">
                            <i class="fas fa-font"></i>
                            <span>টেক্সট স্বাক্ষর</span>
                        </div>
                        <div class="type-option" data-type="Image">
                            <i class="fas fa-image"></i>
                            <span>ইমেজ স্বাক্ষর</span>
                        </div>
                    </div>
                    
                    <input type="hidden" name="signature_type" id="signature_type" value="Text">
                    
                    <div class="signature-input-area">
                        <div class="text-input-section active">
                            <div class="form-group">
                                <label>স্বাক্ষর টেক্সট</label>
                                <input type="text" name="signature_text" value="<?= htmlspecialchars($signature['signature_text'] ?? $doctor['full_name']) ?>" placeholder="আপনার নাম বা স্বাক্ষর টেক্সট">
                                <small style="color: #666;">এটি একটি সুন্দর হাতের লেখার ফন্টে দেখানো হবে</small>
                            </div>
                            <div class="signature-preview-box" style="margin-top: 15px;">
                                <span class="text-signature" id="live-text-preview"><?= htmlspecialchars($doctor['full_name']) ?></span>
                            </div>
                        </div>
                        
                        <div class="image-input-section">
                            <label class="file-upload-box" for="signature_image_input">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>স্বাক্ষরের ছবি আপলোড করুন</p>
                                <small>PNG, JPEG বা GIF (সর্বোচ্চ 2MB)</small>
                                <input type="file" name="signature_image" id="signature_image_input" accept="image/*">
                            </label>
                            <div id="image-preview-container" style="margin-top: 15px; display: none;">
                                <img id="image-preview" src="" style="max-height: 100px;">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="save_signature" class="btn-save-signature">
                        <i class="fas fa-save"></i> স্বাক্ষর সংরক্ষণ করুন
                    </button>
                </form>
            </div>
        </div>
        </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeOptions = document.querySelectorAll('.type-option');
    const signatureTypeInput = document.getElementById('signature_type');
    const textSection = document.querySelector('.text-input-section');
    const imageSection = document.querySelector('.image-input-section');
    const textInput = document.querySelector('input[name="signature_text"]');
    const livePreview = document.getElementById('live-text-preview');
    const imageInput = document.getElementById('signature_image_input');
    const imagePreviewContainer = document.getElementById('image-preview-container');
    const imagePreview = document.getElementById('image-preview');
    
    // Type selector
    typeOptions.forEach(option => {
        option.addEventListener('click', function() {
            typeOptions.forEach(o => o.classList.remove('active'));
            this.classList.add('active');
            
            const type = this.dataset.type;
            signatureTypeInput.value = type;
            
            if (type === 'Text') {
                textSection.classList.add('active');
                imageSection.classList.remove('active');
            } else {
                textSection.classList.remove('active');
                imageSection.classList.add('active');
            }
        });
    });
    
    // Live text preview
    textInput.addEventListener('input', function() {
        livePreview.textContent = this.value || 'স্বাক্ষর';
    });
    
    // Image preview
    imageInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreviewContainer.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });
});
</script>

<?php include_once('includes/footer.php'); ?>
