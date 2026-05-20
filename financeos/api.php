<?php
// ================================================
//  api.php  —  BACKEND (all AJAX actions here)
//  Called by JavaScript fetch() from every page
// ================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

startSession();
$action = $_REQUEST['action'] ?? '';

// ---- PUBLIC ROUTES (no login needed) ----
if ($action === 'send_otp') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['success'=>false,'message'=>'Invalid email.']);
    jsonOut(sendOTP($email));
}
if ($action === 'verify_otp') {
    jsonOut(verifyOTP(trim($_POST['email']??''), trim($_POST['code']??'')));
}
if ($action === 'logout') {
    logoutUser();
    jsonOut(['success'=>true]);
}

// ---- ALL ROUTES BELOW REQUIRE LOGIN ----
if (!isLoggedIn()) jsonOut(['success'=>false,'message'=>'Not logged in.'], 401);

$uid = (int)$_SESSION['user_id'];
$db  = getDB();

// Helper: safe int from POST
function pid(string $k): int  { return (int)($_POST[$k] ?? 0); }
function pstr(string $k): string { return trim($_POST[$k] ?? ''); }
function pfloat(string $k): float { return (float)($_POST[$k] ?? 0); }

switch ($action) {

// ==============================================
//  TRANSACTIONS
// ==============================================
case 'get_transactions': {
    $type   = $_GET['type']   ?? '';
    $search = $_GET['search'] ?? '';
    $month  = $_GET['month']  ?? '';
    $sql    = "SELECT * FROM transactions WHERE user_id=?";
    $p = [$uid]; $t = 'i';
    if ($type && in_array($type,['income','expense'])) { $sql.=" AND type=?"; $p[]=$type; $t.='s'; }
    if ($search) { $like="%$search%"; $sql.=" AND (description LIKE ? OR category LIKE ?)"; $p[]=$like;$p[]=$like;$t.='ss'; }
    if ($month) { $sql.=" AND DATE_FORMAT(transaction_date,'%Y-%m')=?"; $p[]=$month;$t.='s'; }
    $sql .= " ORDER BY transaction_date DESC, id DESC";
    $st = $db->prepare($sql); $st->bind_param($t,...$p); $st->execute();
    jsonOut(['success'=>true,'data'=>$st->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

case 'add_transaction': {
    $type=$p=pstr('type'); $cat=pstr('category'); $desc=pstr('description');
    $amt=pfloat('amount'); $date=pstr('transaction_date'); $tags=pstr('tags');
    if (!$type||!$cat||!$desc||$amt<=0) jsonOut(['success'=>false,'message'=>'All fields required.']);
    $st=$db->prepare("INSERT INTO transactions(user_id,type,category,description,amount,transaction_date,tags)VALUES(?,?,?,?,?,?,?)");
    $st->bind_param('isssdss',$uid,$type,$cat,$desc,$amt,$date,$tags);
    $st->execute();
    jsonOut(['success'=>true,'message'=>'Added.','id'=>$db->insert_id]);
}

case 'update_transaction': {
    $id=pid('id'); $type=pstr('type'); $cat=pstr('category'); $desc=pstr('description');
    $amt=pfloat('amount'); $date=pstr('transaction_date'); $tags=pstr('tags');
    $st=$db->prepare("UPDATE transactions SET type=?,category=?,description=?,amount=?,transaction_date=?,tags=? WHERE id=? AND user_id=?");
    $st->bind_param('sssdssii',$type,$cat,$desc,$amt,$date,$tags,$id,$uid);
    $st->execute();
    jsonOut(['success'=>true,'message'=>'Updated.']);
}

case 'delete_transaction': {
    $id=pid('id');
    $st=$db->prepare("DELETE FROM transactions WHERE id=? AND user_id=?");
    $st->bind_param('ii',$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Deleted.']);
}

// ==============================================
//  BUDGETS
// ==============================================
case 'get_budgets': {
    $month=$_GET['month'] ?? date('Y-m');
    $st=$db->prepare(
        "SELECT b.*, COALESCE((
            SELECT SUM(amount) FROM transactions
            WHERE user_id=b.user_id AND category=b.category
            AND type='expense' AND DATE_FORMAT(transaction_date,'%Y-%m')=b.month_year
         ),0) AS spent
         FROM budgets b WHERE b.user_id=? AND b.month_year=?"
    );
    $st->bind_param('is',$uid,$month); $st->execute();
    jsonOut(['success'=>true,'data'=>$st->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

case 'add_budget': {
    $cat=pstr('category'); $limit=pfloat('monthly_limit'); $month=pstr('month_year');
    $st=$db->prepare("INSERT INTO budgets(user_id,category,monthly_limit,month_year)VALUES(?,?,?,?)");
    $st->bind_param('isds',$uid,$cat,$limit,$month); $st->execute();
    jsonOut(['success'=>true,'message'=>'Budget saved.']);
}

case 'update_budget': {
    $id=pid('id'); $cat=pstr('category'); $limit=pfloat('monthly_limit');
    $st=$db->prepare("UPDATE budgets SET category=?,monthly_limit=? WHERE id=? AND user_id=?");
    $st->bind_param('sdii',$cat,$limit,$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Budget updated.']);
}

case 'delete_budget': {
    $id=pid('id');
    $st=$db->prepare("DELETE FROM budgets WHERE id=? AND user_id=?");
    $st->bind_param('ii',$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Deleted.']);
}

// ==============================================
//  GOALS
// ==============================================
case 'get_goals': {
    $st=$db->prepare("SELECT * FROM goals WHERE user_id=? ORDER BY id DESC");
    $st->bind_param('i',$uid); $st->execute();
    jsonOut(['success'=>true,'data'=>$st->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

case 'add_goal': {
    $name=pstr('name'); $target=pfloat('target_amount');
    $saved=pfloat('saved_amount'); $color=pstr('color')?:'#7c6fff';
    $st=$db->prepare("INSERT INTO goals(user_id,name,target_amount,saved_amount,color)VALUES(?,?,?,?,?)");
    $st->bind_param('isdds',$uid,$name,$target,$saved,$color); $st->execute();
    jsonOut(['success'=>true,'message'=>'Goal created.']);
}

case 'update_goal': {
    $id=pid('id'); $name=pstr('name');
    $target=pfloat('target_amount'); $saved=pfloat('saved_amount');
    $st=$db->prepare("UPDATE goals SET name=?,target_amount=?,saved_amount=? WHERE id=? AND user_id=?");
    $st->bind_param('sddii',$name,$target,$saved,$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Goal updated.']);
}

case 'delete_goal': {
    $id=pid('id');
    $st=$db->prepare("DELETE FROM goals WHERE id=? AND user_id=?");
    $st->bind_param('ii',$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Deleted.']);
}

// ==============================================
//  SUBSCRIPTIONS
// ==============================================
case 'get_subscriptions': {
    $st=$db->prepare("SELECT * FROM subscriptions WHERE user_id=? ORDER BY next_billing ASC");
    $st->bind_param('i',$uid); $st->execute();
    jsonOut(['success'=>true,'data'=>$st->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

case 'add_subscription': {
    $name=pstr('name'); $amt=pfloat('amount'); $cycle=pstr('cycle');
    $cat=pstr('category'); $next=pstr('next_billing');
    $st=$db->prepare("INSERT INTO subscriptions(user_id,name,amount,cycle,category,next_billing)VALUES(?,?,?,?,?,?)");
    $st->bind_param('isdsss',$uid,$name,$amt,$cycle,$cat,$next); $st->execute();
    jsonOut(['success'=>true,'message'=>'Subscription added.']);
}

case 'delete_subscription': {
    $id=pid('id');
    $st=$db->prepare("DELETE FROM subscriptions WHERE id=? AND user_id=?");
    $st->bind_param('ii',$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Removed.']);
}

// ==============================================
//  BILLS
// ==============================================
case 'get_bills': {
    // Auto-mark overdue
    $db->query("UPDATE bills SET status='overdue' WHERE due_date<CURDATE() AND status IN('due','upcoming') AND user_id=$uid");
    $st=$db->prepare("SELECT * FROM bills WHERE user_id=? ORDER BY FIELD(status,'overdue','due','upcoming','paid'), due_date ASC");
    $st->bind_param('i',$uid); $st->execute();
    jsonOut(['success'=>true,'data'=>$st->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

case 'add_bill': {
    $name=pstr('name'); $icon=pstr('icon')?:'📄';
    $amt=pfloat('amount'); $due=pstr('due_date'); $status=pstr('status')?:'upcoming';
    $st=$db->prepare("INSERT INTO bills(user_id,name,icon,amount,due_date,status)VALUES(?,?,?,?,?,?)");
    $st->bind_param('issdss',$uid,$name,$icon,$amt,$due,$status); $st->execute();
    jsonOut(['success'=>true,'message'=>'Bill added.']);
}

case 'mark_bill_paid': {
    $id=pid('id');
    $next=date('Y-m-d',strtotime('+30 days'));
    $st=$db->prepare("UPDATE bills SET status='upcoming',due_date=? WHERE id=? AND user_id=?");
    $st->bind_param('sii',$next,$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Marked paid.']);
}

case 'delete_bill': {
    $id=pid('id');
    $st=$db->prepare("DELETE FROM bills WHERE id=? AND user_id=?");
    $st->bind_param('ii',$id,$uid); $st->execute();
    jsonOut(['success'=>true,'message'=>'Deleted.']);
}

// ==============================================
//  SUMMARY (dashboard + reports)
// ==============================================
case 'get_summary': {
    $month=$_GET['month'] ?? date('Y-m');
    $q=function($sql) use($db){ return $db->query($sql)->fetch_assoc(); };

    $income  = $q("SELECT COALESCE(SUM(amount),0) v FROM transactions WHERE user_id=$uid AND type='income'  AND DATE_FORMAT(transaction_date,'%Y-%m')='$month'")['v'];
    $expense = $q("SELECT COALESCE(SUM(amount),0) v FROM transactions WHERE user_id=$uid AND type='expense' AND DATE_FORMAT(transaction_date,'%Y-%m')='$month'")['v'];
    $count   = $q("SELECT COUNT(*) v FROM transactions WHERE user_id=$uid AND DATE_FORMAT(transaction_date,'%Y-%m')='$month'")['v'];

    $cats = $db->query(
        "SELECT category, SUM(amount) AS total FROM transactions
         WHERE user_id=$uid AND type='expense' AND DATE_FORMAT(transaction_date,'%Y-%m')='$month'
         GROUP BY category ORDER BY total DESC"
    )->fetch_all(MYSQLI_ASSOC);

    $trend=[];
    for($i=5;$i>=0;$i--){
        $m=date('Y-m',strtotime("-{$i} months"));
        $lbl=date('M',strtotime("-{$i} months"));
        $v=$q("SELECT COALESCE(SUM(amount),0) v FROM transactions WHERE user_id=$uid AND type='expense' AND DATE_FORMAT(transaction_date,'%Y-%m')='$m'")['v'];
        $trend[]=['month'=>$lbl,'amount'=>(float)$v];
    }

    jsonOut(['success'=>true,'income'=>(float)$income,'expense'=>(float)$expense,
             'balance'=>(float)$income-(float)$expense,'count'=>(int)$count,
             'categories'=>$cats,'trend'=>$trend]);
}

// ==============================================
//  PROFILE
// ==============================================
case 'get_profile': {
    $st=$db->prepare("SELECT id,name,email,avatar,currency,monthly_income FROM users WHERE id=?");
    $st->bind_param('i',$uid); $st->execute();
    jsonOut(['success'=>true,'data'=>$st->get_result()->fetch_assoc()]);
}

case 'update_profile': {
    $name=pstr('name'); $currency=pstr('currency'); $income=pfloat('monthly_income');
    $st=$db->prepare("UPDATE users SET name=?,currency=?,monthly_income=? WHERE id=?");
    $st->bind_param('ssdi',$name,$currency,$income,$uid); $st->execute();
    $_SESSION['user_name']=$name;
    jsonOut(['success'=>true,'message'=>'Profile updated.']);
}

case 'upload_avatar': {
    if (empty($_FILES['avatar'])) jsonOut(['success'=>false,'message'=>'No file.']);
    $f=$_FILES['avatar'];
    $allowed=['image/jpeg','image/png','image/gif','image/webp'];
    if (!in_array($f['type'],$allowed)) jsonOut(['success'=>false,'message'=>'Only JPG/PNG/GIF/WEBP.']);
    if ($f['size']>5*1024*1024)        jsonOut(['success'=>false,'message'=>'Max 5 MB.']);

    if (!is_dir(UPLOADS_DIR)) mkdir(UPLOADS_DIR,0755,true);

    // Delete old avatar
    $old=$db->query("SELECT avatar FROM users WHERE id=$uid")->fetch_assoc();
    if ($old['avatar'] && file_exists(UPLOADS_DIR.$old['avatar'])) unlink(UPLOADS_DIR.$old['avatar']);

    $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
    $fn='avatar_'.$uid.'_'.time().'.'.$ext;
    if (move_uploaded_file($f['tmp_name'], UPLOADS_DIR.$fn)) {
        $st=$db->prepare("UPDATE users SET avatar=? WHERE id=?");
        $st->bind_param('si',$fn,$uid); $st->execute();
        $_SESSION['user_avatar']=$fn;
        jsonOut(['success'=>true,'avatar_url'=>UPLOADS_URL.$fn]);
    }
    jsonOut(['success'=>false,'message'=>'Upload failed.']);
}

case 'remove_avatar': {
    $old=$db->query("SELECT avatar FROM users WHERE id=$uid")->fetch_assoc();
    if ($old['avatar'] && file_exists(UPLOADS_DIR.$old['avatar'])) unlink(UPLOADS_DIR.$old['avatar']);
    $db->query("UPDATE users SET avatar=NULL WHERE id=$uid");
    $_SESSION['user_avatar']=null;
    jsonOut(['success'=>true]);
}

default:
    jsonOut(['success'=>false,'message'=>'Unknown action: '.$action], 400);
}
