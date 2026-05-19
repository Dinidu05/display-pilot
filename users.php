<?php
require_once __DIR__ . '/includes/header.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_csrf'] ?? '')) { $msg = ['type'=>'danger','text'=>'Invalid request']; }
    else {
        $act = $_POST['action'] ?? '';
        if ($act === 'add') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'viewer';
            if (!$name || !$email || !$password) { $msg = ['type'=>'danger','text'=>'All fields required']; }
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $msg = ['type'=>'danger','text'=>'Invalid email']; }
            elseif (db()->row("SELECT id FROM users WHERE email=?",[$email])) { $msg = ['type'=>'danger','text'=>'Email already exists']; }
            else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                db()->insert("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)",[$name,$email,$hash,$role]);
                actLog('user_created','user',null,"Created user: $email");
                $msg = ['type'=>'success','text'=>"User '$name' created!"];
            }
        } elseif ($act === 'toggle_status') {
            $id = (int)$_POST['id'];
            if ($id != $_user['id']) {
                db()->run("UPDATE users SET status=IF(status='active','inactive','active') WHERE id=?",[$id]);
                $msg = ['type'=>'success','text'=>'User status updated'];
            }
        } elseif ($act === 'delete') {
            $id = (int)$_POST['id'];
            if ($id != $_user['id']) {
                db()->run("DELETE FROM users WHERE id=?",[$id]);
                $msg = ['type'=>'success','text'=>'User deleted'];
            } else { $msg = ['type'=>'danger','text'=>'Cannot delete yourself']; }
        } elseif ($act === 'change_password') {
            $id = (int)$_POST['id'];
            $pass = $_POST['password'] ?? '';
            if (strlen($pass) >= 6) {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                db()->run("UPDATE users SET password=? WHERE id=?",[$hash,$id]);
                $msg = ['type'=>'success','text'=>'Password updated'];
            } else { $msg = ['type'=>'danger','text'=>'Password too short (min 6 chars)']; }
        }
    }
}

$users = db()->rows("SELECT * FROM users ORDER BY created_at DESC");
?>

<div class="page-header">
  <div class="page-title"><i class="fas fa-users" style="color:var(--accent)"></i> Users</div>
  <button class="btn btn-primary" onclick="showModal('addUserModal')"><i class="fas fa-user-plus"></i> Add User</button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><i class="fas fa-info-circle"></i> <?= clean($msg['text']) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>All Users <span style="color:var(--text2);font-weight:400">(<?= count($users) ?>)</span></h3>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Created</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:32px;height:32px;background:<?= $u['id']==$_user['id']?'var(--accent)':'var(--bg4)' ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;<?= $u['id']!=$_user['id']?'color:var(--text2)':'' ?>"><?= strtoupper(substr($u['name'],0,1)) ?></div>
            <div>
              <div style="font-weight:600;color:var(--text)"><?= clean($u['name']) ?><?= $u['id']==$_user['id']?' <span style="font-size:10px;color:var(--accent)">(you)</span>':'' ?></div>
            </div>
          </div>
        </td>
        <td style="font-size:12px;color:var(--text2)"><?= clean($u['email']) ?></td>
        <td><span style="text-transform:capitalize;background:rgba(59,130,246,0.1);color:var(--blue);padding:3px 10px;border-radius:12px;font-size:12px;font-weight:600;"><?= $u['role'] ?></span></td>
        <td>
          <form method="post" style="display:inline" <?= $u['id']==$_user['id']?'title="Cannot change own status"':'' ?>>
            <input type="hidden" name="action" value="toggle_status">
            <input type="hidden" name="id" value="<?= $u['id'] ?>">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
            <button type="submit" class="badge badge-<?= $u['status'] ?>" style="border:none;cursor:<?= $u['id']==$_user['id']?'not-allowed':'pointer' ?>;" <?= $u['id']==$_user['id']?'disabled':'' ?>><?= strtoupper($u['status']) ?></button>
          </form>
        </td>
        <td style="font-size:12px;color:var(--text2)"><?= $u['last_login'] ? ago($u['last_login']) : 'Never' ?></td>
        <td style="font-size:12px;color:var(--text2)"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        <td>
          <div class="action-menu">
            <button class="action-menu-btn" onclick="toggleActionMenu(this)"><i class="fas fa-ellipsis-v"></i></button>
            <div class="action-dropdown">
              <a href="#" onclick="openPassModal(<?= $u['id'] ?>, '<?= clean($u['name']) ?>')"><i class="fas fa-key"></i> Change Password</a>
              <?php if ($u['id'] != $_user['id']): ?>
              <form method="post" style="display:contents" onsubmit="return confirm('Delete this user?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
                <button type="submit" class="danger"><i class="fas fa-trash"></i> Delete</button>
              </form>
              <?php endif; ?>
            </div>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add User Modal -->
<div class="overlay" id="addUserModal">
  <div class="modal">
    <div class="modal-hdr">
      <div class="modal-title-old"><i class="fas fa-user-plus"></i> Add New User</div>
      <button class="modal-x" onclick="hideModal('addUserModal')">&times;</button>
    </div>
    <form method="post">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" minlength="6" required></div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role" class="form-control">
            <option value="viewer">Viewer (read only)</option>
            <option value="manager">Manager (manage content)</option>
            <option value="admin">Admin (full access)</option>
          </select>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('addUserModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create User</button>
      </div>
    </form>
  </div>
</div>

<!-- Change Password Modal -->
<div class="overlay" id="passModal">
  <div class="modal">
    <div class="modal-hdr">
      <div class="modal-title-old"><i class="fas fa-key"></i> Change Password for <span id="passUserName"></span></div>
      <button class="modal-x" onclick="hideModal('passModal')">&times;</button>
    </div>
    <form method="post">
      <input type="hidden" name="action" value="change_password">
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <input type="hidden" name="id" id="passUserId">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">New Password (min 6 chars)</label><input type="password" name="password" class="form-control" minlength="6" required></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('passModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
      </div>
    </form>
  </div>
</div>

<script>
function openPassModal(id, name) {
  document.getElementById('passUserId').value = id;
  document.getElementById('passUserName').textContent = name;
  showModal('passModal');
}
</script>

<?php layout_foot(); ?>
