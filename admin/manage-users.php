<?php
require_once '../config/database.php';

if(!isLoggedIn() || !isAdmin()) {
    header("Location: ../pages/login.php");
    exit();
}

$db   = new Database();
$conn = $db->connect();

// Handle role toggle
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_role'])) {
    $uid      = (int)$_POST['user_id'];
    $new_role = $_POST['new_role'] === 'admin' ? 'admin' : 'user';
    // Prevent locking yourself out
    if($uid !== (int)$_SESSION['user_id']) {
        $conn->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$new_role, $uid]);
    }
    header("Location: manage-users.php?msg=updated");
    exit();
}

// Handle delete
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $uid = (int)$_POST['user_id'];
    if($uid !== (int)$_SESSION['user_id']) {
        $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
    }
    header("Location: manage-users.php?msg=deleted");
    exit();
}

// Search/filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$query  = "SELECT u.*, 
           (SELECT COUNT(*) FROM bookings WHERE user_id = u.id AND payment_status = 'completed') as booking_count,
           (SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE user_id = u.id AND payment_status = 'completed') as total_spent
           FROM users u WHERE 1=1";
$params = [];
if(!empty($search)) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $t = "%$search%";
    $params = [$t, $t, $t];
}
$query .= " ORDER BY u.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Eventra Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body { padding-top: 80px; background: var(--dark); }
        .admin-container { max-width: 1300px; margin: 0 auto; padding: 40px 20px 100px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 36px; flex-wrap: wrap; gap: 16px; }
        .page-header h1 { font-size: 36px; }
        .back-btn { padding: 10px 22px; background: transparent; border: 2px solid var(--accent-gold); color: var(--accent-gold); border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 8px; transition: all 0.3s; }
        .back-btn:hover { background: var(--accent-gold); color: var(--dark); }
        .search-bar { background: var(--dark-light); padding: 20px 24px; border-radius: 16px; margin-bottom: 28px; border: 1px solid rgba(193,18,31,0.2); display: flex; gap: 14px; align-items: center; }
        .search-input { flex: 1; padding: 12px 16px; background: rgba(10,10,10,0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: white; font-size: 15px; }
        .search-input:focus { outline: none; border-color: var(--primary); }
        .search-btn { padding: 12px 24px; background: var(--gradient-primary); border: none; border-radius: 10px; color: white; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .search-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(193,18,31,0.4); }
        .alert-success { background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.3); color: #86efac; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .users-table-wrap { background: var(--dark-light); border-radius: 20px; padding: 28px; border: 1px solid rgba(255,255,255,0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px 16px; color: var(--gray); font-size: 13px; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        td { padding: 16px; border-bottom: 1px solid rgba(255,255,255,0.05); color: var(--light); font-size: 14px; vertical-align: middle; }
        tr:hover td { background: rgba(193,18,31,0.04); }
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; font-weight: 700; color: white; font-size: 16px; flex-shrink: 0; }
        .user-cell { display: flex; align-items: center; gap: 12px; }
        .user-info h4 { font-size: 15px; margin-bottom: 2px; }
        .user-info p { color: var(--gray); font-size: 12px; }
        .role-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .role-admin { background: rgba(218,165,32,0.15); color: var(--accent-gold); border: 1px solid rgba(218,165,32,0.4); }
        .role-user  { background: rgba(193,18,31,0.1);  color: #f87171;           border: 1px solid rgba(193,18,31,0.3); }
        .action-btns { display: flex; gap: 8px; }
        .btn-sm { padding: 7px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; transition: all 0.3s; }
        .btn-toggle { background: rgba(218,165,32,0.15); color: var(--accent-gold); border: 1px solid rgba(218,165,32,0.4); }
        .btn-toggle:hover { background: var(--accent-gold); color: var(--dark); }
        .btn-delete { background: rgba(239,68,68,0.1); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
        .btn-delete:hover { background: #ef4444; color: white; }
        .self-badge { font-size: 11px; color: var(--gray); font-style: italic; }
        .results-count { color: var(--gray); font-size: 14px; margin-bottom: 16px; }
        .results-count strong { color: var(--accent-gold); }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="admin-container">
        <div class="page-header">
            <div>
                <h1>Manage <span class="gradient-text">Users</span></h1>
                <p style="color: var(--gray); margin-top: 6px;">View, promote, or remove user accounts</p>
            </div>
            <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Admin Dashboard</a>
        </div>

        <?php if(isset($_GET['msg'])): ?>
        <div class="alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $_GET['msg'] === 'deleted' ? 'User deleted successfully.' : 'User role updated successfully.'; ?>
        </div>
        <?php endif; ?>

        <!-- Search -->
        <form method="GET" class="search-bar">
            <input type="text" name="search" class="search-input"
                   placeholder="Search by name, email or username..."
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn"><i class="fas fa-search"></i> Search</button>
            <?php if($search): ?>
                <a href="manage-users.php" style="color:var(--gray); font-size:14px; text-decoration:none;">✕ Clear</a>
            <?php endif; ?>
        </form>

        <div class="results-count"><strong><?php echo count($users); ?></strong> user<?php echo count($users) !== 1 ? 's' : ''; ?> found</div>

        <div class="users-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Bookings</th>
                        <th>Total Spent</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $u): ?>
                    <?php $is_self = ((int)$u['id'] === (int)$_SESSION['user_id']); ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <div class="user-avatar"><?php echo strtoupper(substr($u['full_name'], 0, 1)); ?></div>
                                <div class="user-info">
                                    <h4><?php echo htmlspecialchars($u['full_name']); ?> <?php if($is_self): ?><span class="self-badge">(you)</span><?php endif; ?></h4>
                                    <p><?php echo htmlspecialchars($u['email']); ?></p>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '—'); ?></td>
                        <td><span class="role-badge role-<?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                        <td><?php echo $u['booking_count']; ?></td>
                        <td>Rs. <?php echo number_format($u['total_spent'], 0); ?></td>
                        <td><?php echo isset($u['created_at']) ? date('M d, Y', strtotime($u['created_at'])) : '—'; ?></td>
                        <td>
                            <?php if(!$is_self): ?>
                            <div class="action-btns">
                                <!-- Toggle role -->
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="toggle_role" value="1">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <input type="hidden" name="new_role" value="<?php echo $u['role'] === 'admin' ? 'user' : 'admin'; ?>">
                                    <button type="submit" class="btn-sm btn-toggle" title="<?php echo $u['role'] === 'admin' ? 'Demote to User' : 'Promote to Admin'; ?>">
                                        <i class="fas fa-<?php echo $u['role'] === 'admin' ? 'user-minus' : 'user-shield'; ?>"></i>
                                        <?php echo $u['role'] === 'admin' ? 'Demote' : 'Promote'; ?>
                                    </button>
                                </form>
                                <!-- Delete -->
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete <?php echo htmlspecialchars(addslashes($u['full_name'])); ?>? This cannot be undone.');">
                                    <input type="hidden" name="delete_user" value="1">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" class="btn-sm btn-delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                            <?php else: ?>
                            <span class="self-badge">Cannot edit yourself</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>