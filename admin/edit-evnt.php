<?php
// Allow more files and larger uploads for media
@ini_set('max_file_uploads', '50');
@ini_set('upload_max_filesize', '50M');
@ini_set('post_max_size', '200M');

require_once '../config/database.php';

if(!isLoggedIn() || !isAdmin()) {
    header("Location: ../pages/login.php");
    exit();
}

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($event_id <= 0) { header("Location: manage-events.php"); exit(); }

$db   = new Database();
$conn = $db->connect();

$stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$event) { header("Location: manage-events.php"); exit(); }

$success = '';
$errors  = [];

// Delete single media item
if(isset($_GET['delete_media'])) {
    $mid  = (int)$_GET['delete_media'];
    $mrow = $conn->prepare("SELECT file_path FROM event_media WHERE id = ? AND event_id = ?");
    $mrow->execute([$mid, $event_id]);
    $mfile = $mrow->fetch();
    if($mfile) {
        $full = '../' . $mfile['file_path'];
        if(file_exists($full)) @unlink($full);
        $conn->prepare("DELETE FROM event_media WHERE id = ?")->execute([$mid]);
    }
    header("Location: edit-evnt.php?id=$event_id&msg=media_deleted");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title         = sanitize($_POST['title']);
    $description   = sanitize($_POST['description']);
    $category      = sanitize($_POST['category']);
    $venue         = sanitize($_POST['venue']);
    $address       = sanitize($_POST['address']);
    $city          = sanitize($_POST['city']);
    $date          = $_POST['date'];
    $time          = $_POST['time'];
    $price         = floatval($_POST['price']);
    $total_tickets = intval($_POST['total_tickets']);
    $status        = sanitize($_POST['status']);
    $featured      = isset($_POST['featured']) ? 1 : 0;

    if(empty($title))       $errors[] = "Title is required";
    if(empty($description)) $errors[] = "Description is required";
    if($price < 0)          $errors[] = "Price must be valid";

    $image_path = $event['image'];
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $fn = 'event_' . uniqid('', true) . '.' . $ext;
            if(move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $fn)) {
                if($event['image'] && file_exists('../' . $event['image'])) @unlink('../' . $event['image']);
                $image_path = 'uploads/' . $fn;
            }
        }
    }

    // Additional media files
    if(isset($_FILES['media_files']) && !empty($_FILES['media_files']['name'][0])) {
        $cnt_stmt = $conn->prepare("SELECT COUNT(*) FROM event_media WHERE event_id = ?");
        $cnt_stmt->execute([$event_id]);
        $cur = (int)$cnt_stmt->fetchColumn();
        $allowed = ['jpg','jpeg','png','gif','webp','mp4','mov','avi','webm'];

        for($i = 0; $i < count($_FILES['media_files']['name']); $i++) {
            if($_FILES['media_files']['error'][$i] !== 0) continue;
            if($cur >= 20) { $errors[] = "Max 20 media items allowed."; break; }
            $ext = strtolower(pathinfo($_FILES['media_files']['name'][$i], PATHINFO_EXTENSION));
            if(!in_array($ext, $allowed)) continue;
            $type = in_array($ext,['mp4','mov','avi','webm']) ? 'video' : ($ext==='gif' ? 'gif' : 'image');
            $fn   = 'event_media_' . uniqid('', true) . '_' . $i . '.' . $ext;
            if(move_uploaded_file($_FILES['media_files']['tmp_name'][$i], '../uploads/' . $fn)) {
                $conn->prepare("INSERT INTO event_media (event_id,file_path,media_type,sort_order) VALUES(?,?,?,?)")
                     ->execute([$event_id, 'uploads/'.$fn, $type, $cur+$i]);
                $cur++;
            }
        }
    }

    if(empty($errors)) {
        $upd = $conn->prepare("UPDATE events SET title=?,description=?,category=?,image=?,venue=?,address=?,city=?,date=?,time=?,price=?,total_tickets=?,featured=?,status=? WHERE id=?");
        if($upd->execute([$title,$description,$category,$image_path,$venue,$address,$city,$date,$time,$price,$total_tickets,$featured,$status,$event_id])) {
            $success = "Event updated successfully!";
            $stmt->execute([$event_id]);
            $event = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $errors[] = "Failed to update event";
        }
    }
}

$media_stmt = $conn->prepare("SELECT * FROM event_media WHERE event_id = ? ORDER BY sort_order, id");
$media_stmt->execute([$event_id]);
$existing_media = $media_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Eventra Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body{padding-top:80px;background:var(--dark)}
        .admin-container{max-width:1000px;margin:0 auto;padding:40px 20px 100px}
        .page-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:40px;flex-wrap:wrap;gap:16px}
        .page-header h1{font-size:42px}
        .back-btn{padding:10px 22px;background:transparent;border:2px solid var(--accent-gold);color:var(--accent-gold);border-radius:10px;text-decoration:none;font-weight:600;font-size:14px;display:flex;align-items:center;gap:8px;transition:all .3s}
        .back-btn:hover{background:var(--accent-gold);color:var(--dark)}
        .form-card{background:var(--dark-light);border-radius:24px;padding:40px;border:1px solid rgba(193,18,31,.2);margin-bottom:28px}
        .form-card h2{font-size:20px;margin-bottom:24px;display:flex;align-items:center;gap:10px}
        .form-card h2 i{color:var(--accent-gold)}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px}
        .form-group{margin-bottom:24px}
        .form-group label{display:block;margin-bottom:8px;color:var(--light);font-weight:500;font-size:14px}
        .form-group label i{color:var(--accent-gold);margin-right:8px}
        .form-control{width:100%;padding:14px 16px;background:rgba(10,10,10,.5);border:1px solid rgba(255,255,255,.1);border-radius:12px;color:var(--white);font-size:15px;transition:all .3s;font-family:inherit;box-sizing:border-box}
        .form-control:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(193,18,31,.15)}
        textarea.form-control{min-height:150px;resize:vertical}
        .checkbox-group{display:flex;align-items:center;gap:12px}
        .checkbox-group input[type=checkbox]{width:20px;height:20px;accent-color:var(--primary)}
        .alert{padding:14px 18px;border-radius:12px;margin-bottom:24px;display:flex;align-items:center;gap:12px}
        .alert-danger{background:rgba(220,38,38,.1);border:1px solid rgba(220,38,38,.3);color:#fca5a5}
        .alert-success{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.3);color:#86efac}
        .submit-btn{width:100%;padding:18px;background:var(--gradient-primary);border:none;border-radius:12px;color:#fff;font-weight:700;font-size:18px;cursor:pointer;transition:all .3s;display:flex;align-items:center;justify-content:center;gap:12px}
        .submit-btn:hover{transform:translateY(-4px);box-shadow:0 12px 30px rgba(193,18,31,.5)}
        @media(max-width:768px){.form-grid{grid-template-columns:1fr}.form-card{padding:24px}}
        /* cover */
        .cover-wrap{position:relative;display:inline-block;margin-bottom:16px}
        .current-cover{width:100%;max-width:420px;height:220px;object-fit:cover;border-radius:16px;border:2px solid rgba(193,18,31,.3);display:block}
        .cover-label{position:absolute;top:10px;left:10px;background:rgba(0,0,0,.75);color:var(--accent-gold);font-size:12px;font-weight:700;padding:4px 10px;border-radius:20px}
        /* upload area */
        .media-upload-area{border:2px dashed rgba(255,255,255,.15);border-radius:16px;padding:36px;text-align:center;cursor:pointer;transition:all .3s;background:rgba(10,10,10,.3)}
        .media-upload-area:hover{border-color:var(--primary);background:rgba(193,18,31,.07)}
        .media-upload-area i{font-size:44px;color:var(--gray);margin-bottom:12px;display:block}
        .media-upload-area p{color:var(--gray);font-size:14px;margin:4px 0}
        .media-upload-area strong{color:var(--accent-gold)}
        /* new previews */
        .new-previews{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px;margin-top:18px}
        .preview-thumb{position:relative;border-radius:12px;overflow:hidden;border:2px solid rgba(255,255,255,.1);background:#111;aspect-ratio:4/3}
        .preview-thumb img,.preview-thumb video{width:100%;height:100%;object-fit:cover;display:block}
        .type-badge{position:absolute;top:6px;left:6px;font-size:10px;font-weight:700;padding:3px 8px;border-radius:10px;text-transform:uppercase}
        .badge-image{background:rgba(34,197,94,.8);color:#fff}
        .badge-video{background:rgba(99,102,241,.9);color:#fff}
        .badge-gif{background:rgba(249,115,22,.9);color:#fff}
        .remove-preview{position:absolute;top:6px;right:6px;width:22px;height:22px;background:rgba(239,68,68,.9);border:none;border-radius:50%;color:#fff;cursor:pointer;font-size:12px;display:flex;align-items:center;justify-content:center}
        /* existing media grid */
        .media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px}
        .media-item{position:relative;border-radius:14px;overflow:hidden;border:2px solid rgba(255,255,255,.08);background:#111;aspect-ratio:4/3}
        .media-item img,.media-item video{width:100%;height:100%;object-fit:cover;display:block}
        .media-badge{position:absolute;top:8px;left:8px;font-size:10px;font-weight:700;padding:3px 9px;border-radius:10px;text-transform:uppercase}
        .delete-media{position:absolute;top:8px;right:8px;width:28px;height:28px;background:rgba(239,68,68,.92);border:none;border-radius:50%;color:#fff;cursor:pointer;font-size:13px;display:flex;align-items:center;justify-content:center;transition:all .2s;text-decoration:none}
        .delete-media:hover{background:#dc2626;transform:scale(1.1)}
        .media-count{color:var(--gray);font-size:13px;margin-bottom:14px}
        .media-count strong{color:var(--accent-gold)}
        .empty-media{text-align:center;padding:40px;color:var(--gray)}
        .empty-media i{font-size:40px;opacity:.3;display:block;margin-bottom:10px}
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    <div class="admin-container">
        <div class="page-header">
            <div>
                <h1>Edit <span class="gradient-text">Event</span></h1>
                <p style="color:var(--gray);margin-top:6px">Update event details and media</p>
            </div>
            <a href="manage-events.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <?php if(!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <div><?php foreach($errors as $er) echo "<div>$er</div>"; ?></div>
        </div>
        <?php endif; ?>

        <?php if($success || isset($_GET['msg'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo $success ?: ($_GET['msg']==='media_deleted' ? 'Media item deleted.' : 'Done!'); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">

            <!-- Basic details -->
            <div class="form-card">
                <h2><i class="fas fa-info-circle"></i> Event Details</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Event Title</label>
                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($event['title']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Category</label>
                        <select name="category" class="form-control" required>
                            <?php foreach(['Music','Sports','Comedy','Workshop','Conference','Arts','Food & Drink','Festival'] as $cat): $sel=$event['category']===$cat?'selected':''; ?>
                            <option value="<?php echo $cat; ?>" <?php echo $sel; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea name="description" class="form-control" required><?php echo htmlspecialchars($event['description']); ?></textarea>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Venue</label>
                        <input type="text" name="venue" class="form-control" value="<?php echo htmlspecialchars($event['venue']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($event['address']); ?>" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> City</label>
                        <select name="city" class="form-control" required>
                            <option value="">-- Select City --</option>
                            <?php foreach(['Kathmandu','Pokhara','Lalitpur','Bhaktapur','Chitwan','Lumbini','Biratnagar','Birgunj','Dharan','Butwal','Hetauda','Janakpur','Nepalgunj','Dhangadhi','Ilam'] as $nc): $sel=$event['city']===$nc?'selected':''; ?>
                            <option value="<?php echo $nc; ?>" <?php echo $sel; ?>><?php echo $nc; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Date</label>
                        <input type="date" name="date" class="form-control" value="<?php echo $event['date']; ?>" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Time</label>
                        <input type="time" name="time" class="form-control" value="<?php echo $event['time']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-rupee-sign"></i> Price (Rs.)</label>
                        <input type="number" name="price" class="form-control" step="1" min="0" value="<?php echo $event['price']; ?>" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-ticket-alt"></i> Total Tickets</label>
                        <input type="number" name="total_tickets" class="form-control" min="1" value="<?php echo $event['total_tickets']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-signal"></i> Status</label>
                        <select name="status" class="form-control" required>
                            <?php foreach(['upcoming','ongoing','completed','cancelled'] as $s): $sel=$event['status']===$s?'selected':''; ?>
                            <option value="<?php echo $s; ?>" <?php echo $sel; ?>><?php echo ucfirst($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="featured" name="featured" value="1" <?php echo $event['featured']?'checked':''; ?>>
                        <label for="featured">Mark as featured event (shows on homepage carousel)</label>
                    </div>
                </div>
            </div>

            <!-- Cover image -->
            <div class="form-card">
                <h2><i class="fas fa-image"></i> Cover Image</h2>
                <div class="cover-wrap">
                    <img src="../<?php echo htmlspecialchars($event['image']); ?>" alt="Cover" class="current-cover"
                         onerror="this.src='https://via.placeholder.com/420x220/1C1C1C/C1121F?text=Cover'" id="coverPreview">
                    <span class="cover-label">Current Cover</span>
                </div>
                <div class="form-group" style="margin-top:16px">
                    <label><i class="fas fa-upload"></i> Replace Cover Image</label>
                    <input type="file" name="image" accept="image/*" class="form-control" onchange="previewCover(event)">
                    <p style="color:var(--gray);font-size:13px;margin-top:6px">Leave empty to keep current cover</p>
                </div>
            </div>

            <!-- Additional media -->
            <div class="form-card">
                <h2><i class="fas fa-photo-video"></i> Additional Media <span style="font-size:14px;color:var(--gray);font-weight:400">(Photos · Videos · GIFs — max 20)</span></h2>
                <div class="media-upload-area" onclick="document.getElementById('mediaInput').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p><strong>Click to upload</strong> or drag &amp; drop</p>
                    <p>JPG &nbsp;·&nbsp; PNG &nbsp;·&nbsp; GIF &nbsp;·&nbsp; WEBP &nbsp;·&nbsp; MP4 &nbsp;·&nbsp; MOV &nbsp;·&nbsp; WEBM</p>
                    <p style="font-size:12px;margin-top:8px">Multiple files allowed — they appear in the right-to-left slideshow on the event page</p>
                </div>
                <input type="file" id="mediaInput" name="media_files[]"
                       accept="image/*,video/mp4,video/quicktime,video/avi,video/webm,.gif"
                       multiple style="display:none" onchange="previewNewMedia(event)">
                <div class="new-previews" id="newPreviews"></div>
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </form>

        <!-- Existing media (outside form so delete links work) -->
        <div class="form-card" style="margin-top:28px">
            <h2><i class="fas fa-images"></i> Current Slideshow Media</h2>
            <p class="media-count"><strong><?php echo count($existing_media); ?></strong> item<?php echo count($existing_media)!==1?'s':''; ?> &nbsp;·&nbsp; Cover image is always slide 1</p>
            <?php if(count($existing_media) > 0): ?>
            <div class="media-grid">
                <?php foreach($existing_media as $m): ?>
                <div class="media-item">
                    <?php if($m['media_type']==='video'): ?>
                        <video src="../<?php echo htmlspecialchars($m['file_path']); ?>" muted playsinline preload="metadata"></video>
                        <span class="media-badge badge-video">video</span>
                    <?php elseif($m['media_type']==='gif'): ?>
                        <img src="../<?php echo htmlspecialchars($m['file_path']); ?>" alt="GIF" loading="lazy">
                        <span class="media-badge badge-gif">gif</span>
                    <?php else: ?>
                        <img src="../<?php echo htmlspecialchars($m['file_path']); ?>" alt="Photo" loading="lazy">
                        <span class="media-badge badge-image">photo</span>
                    <?php endif; ?>
                    <a href="edit-evnt.php?id=<?php echo $event_id; ?>&delete_media=<?php echo $m['id']; ?>"
                       class="delete-media" onclick="return confirm('Delete this media item?')" title="Delete">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-media"><i class="fas fa-photo-video"></i>No additional media yet. Upload some above!</div>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script>
        function previewCover(e){
            const f=e.target.files[0];
            if(f) document.getElementById('coverPreview').src=URL.createObjectURL(f);
        }
        function previewNewMedia(e){
            const files=Array.from(e.target.files);
            const c=document.getElementById('newPreviews');
            c.innerHTML='';
            files.forEach((file,i)=>{
                const isVid=file.type.startsWith('video/');
                const isGif=file.name.toLowerCase().endsWith('.gif');
                const type=isVid?'video':(isGif?'gif':'image');
                const url=URL.createObjectURL(file);
                const div=document.createElement('div');
                div.className='preview-thumb';
                const bClass=type==='video'?'badge-video':(type==='gif'?'badge-gif':'badge-image');
                div.innerHTML=`${isVid?`<video src="${url}" muted playsinline></video>`:`<img src="${url}" alt="">`}
                    <span class="type-badge ${bClass}">${type}</span>
                    <button type="button" class="remove-preview" onclick="this.closest('.preview-thumb').style.opacity='.3';this.closest('.preview-thumb').style.pointerEvents='none'">
                        <i class="fas fa-times"></i></button>`;
                c.appendChild(div);
            });
        }
        const ua=document.querySelector('.media-upload-area');
        ua.addEventListener('dragover',e=>{e.preventDefault();ua.style.borderColor='var(--primary)'});
        ua.addEventListener('dragleave',()=>ua.style.borderColor='');
        ua.addEventListener('drop',e=>{
            e.preventDefault();ua.style.borderColor='';
            const inp=document.getElementById('mediaInput');
            const dt=new DataTransfer();
            Array.from(e.dataTransfer.files).forEach(f=>dt.items.add(f));
            inp.files=dt.files;
            inp.dispatchEvent(new Event('change'));
        });
    </script>
</body>
</html>