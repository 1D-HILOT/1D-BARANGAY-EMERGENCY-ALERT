<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
session_name(SESSION_NAME);
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
session_start();

$barangays=['Balansay','Fatima','Payompon','Poblacion 1','Poblacion 2','Poblacion 3','Poblacion 4','Poblacion 5','Poblacion 6','Poblacion 7','Poblacion 8','San Luis','Talabaan','Tangkalan','Tayamaan'];
$services=[
 'medical'=>['Medical / Ambulance','Municipal Health Office','0956-478-1967','🚑',['Cardiac emergency','Difficulty breathing','Vehicular accident / injury','Stroke symptoms','Maternity / childbirth','Other medical condition']],
 'fire'=>['Fire Rescue','BFP Mamburao','0945-726-4206','🚒',['Residential fire','Commercial building fire','Grass / forest fire','Electrical fire','Vehicle fire','Other fire incident']],
 'police'=>['Police Assistance','Mamburao Municipal Police Station','0927-557-9620','👮',['Theft / robbery','Assault / violence','Suspicious activity','Domestic disturbance','Traffic incident','Other police assistance']],
 'disaster'=>['Flood & Disaster','Mamburao MDRRMO','0977-337-9723','🌊',['Flood / rising water','Evacuation assistance','Landslide','Fallen tree / structural damage','Strong winds / storm damage','Other disaster']]
];
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function go(string $p='dashboard'):never{header('Location: index.php?page='.rawurlencode($p));exit;}
function current_user():?array{return $_SESSION['user']??null;}
function require_user():void{if(!current_user())go('login');}
function require_staff():void{require_user();if(!in_array(current_user()['role'],['admin','responder'],true)){http_response_code(403);exit('Access denied');}}
function token():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_token():void{if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Session expired. Reload and try again.');}}
function notice(string $s,string $type='ok'):void{$_SESSION['notice']=[$s,$type];}
function notices():void{if(isset($_SESSION['notice'])){[$s,$t]=$_SESSION['notice'];unset($_SESSION['notice']);echo '<div class="alert '.($t==='error'?'error':'').'">'.h($s).'</div>';}}
function start_page(string $title):void{
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#c62828"><title>'.h($title).' · ACTIONAGAD</title><link rel="stylesheet" href="assets/app.css"></head><body>';
 if(current_user())echo '<header class="topbar"><div class="shell topbar-inner"><a class="brand" href="index.php"><span class="brand-mark">✚</span>ACTIONAGAD</a><nav class="navlinks"><a href="index.php">Home</a><a href="index.php?page=hotlines">Hotlines</a><a href="index.php?page=reports">My Reports</a><a href="index.php?page=profile">Profile</a>'.(in_array(current_user()['role'],['admin','responder'],true)?'<a href="index.php?page=admin">Response Desk</a>':'').'</nav><span class="user-chip">Hi, '.h(current_user()['full_name']).'</span></div></header>';
}
function end_page():void{echo '</main><footer class="footer">ACTIONAGAD · Emergency reporting for all residents of Mamburao, Occidental Mindoro.<br>For life-threatening emergencies, call the appropriate local hotline directly.</footer></body></html>';}
function auth_start(string $title):void{echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).' · ACTIONAGAD</title><link rel="stylesheet" href="assets/app.css"></head><body><div class="auth-wrap"><section class="auth-card"><div class="auth-brand"><div class="brand-mark">✚</div><h1>ACTIONAGAD</h1><p>Emergency Alert & Response · Mamburao</p></div>';notices();}
function auth_end():void{echo '<p class="auth-foot small">For residents throughout the Municipality of Mamburao.</p></section></div></body></html>';}

$page=$_GET['page']??(current_user()?'dashboard':'login');
$public=['login','register','forgot','reset'];
if(!in_array($page,$public,true))require_user();

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_token();$action=$_POST['action']??'';
 try{
  if($action==='register'){
   $name=trim($_POST['full_name']??'');$email=strtolower(trim($_POST['email']??''));$mobile=preg_replace('/\s+/','',trim($_POST['mobile']??''));$b=trim($_POST['barangay']??'');$pw=$_POST['password']??'';
   if($name===''||$mobile===''||!in_array($b,$barangays,true)||strlen($pw)<8||$pw!==($_POST['confirm_password']??''))throw new RuntimeException('Complete the form. Passwords must match and be at least 8 characters.');
   if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid email address.');
   $q=db()->prepare('INSERT INTO users(full_name,email,mobile,barangay,password_hash) VALUES(?,?,?,?,?)');$q->execute([$name,$email?:null,$mobile,$b,password_hash($pw,PASSWORD_DEFAULT)]);
   session_regenerate_id(true);$_SESSION['user']=['id'=>(int)db()->lastInsertId(),'full_name'=>$name,'email'=>$email,'mobile'=>$mobile,'barangay'=>$b,'role'=>'resident'];notice('Account created. Welcome to ACTIONAGAD.');go('dashboard');
  }
  if($action==='login'){
   $id=trim($_POST['identity']??'');$q=db()->prepare('SELECT * FROM users WHERE email=? OR mobile=? LIMIT 1');$q->execute([$id,$id]);$u=$q->fetch();
   if(!$u||!$u['is_active']||!password_verify($_POST['password']??'',$u['password_hash']))throw new RuntimeException('Incorrect login details or inactive account.');
   session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$u['id'],'full_name'=>$u['full_name'],'email'=>$u['email'],'mobile'=>$u['mobile'],'barangay'=>$u['barangay'],'role'=>$u['role']];go('dashboard');
  }
  if($action==='logout'){$_SESSION=[];session_regenerate_id(true);go('login');}
  if($action==='report'){
   require_user();$type=$_POST['type']??'';$severity=trim($_POST['severity']??'');$incident=trim($_POST['incident']??'');$loc=trim($_POST['location_text']??'');
   if(!isset($services[$type])||$severity===''||$incident===''||$loc==='')throw new RuntimeException('Select the emergency details and provide a location.');
   $lat=$_POST['latitude']??'';$lng=$_POST['longitude']??'';$lat=($lat!==''&&is_numeric($lat)&&abs((float)$lat)<=90)?(float)$lat:null;$lng=($lng!==''&&is_numeric($lng)&&abs((float)$lng)<=180)?(float)$lng:null;
   $n=max(1,min(999,(int)($_POST['people']??1)));
   $q=db()->prepare('INSERT INTO emergency_reports(user_id,emergency_type,severity,incident_type,description,people_affected,location_text,latitude,longitude) VALUES(?,?,?,?,?,?,?,?,?)');
   $q->execute([current_user()['id'],$type,$severity,$incident,trim($_POST['description']??''),$n,$loc,$lat,$lng]);notice('Report submitted. Reference #'.db()->lastInsertId().'. Please call the hotline if immediate assistance is required.');go('reports');
  }
  if($action==='profile'){
   require_user();$name=trim($_POST['full_name']??'');$email=strtolower(trim($_POST['email']??''));$mobile=trim($_POST['mobile']??'');$b=$_POST['barangay']??'';
   if($name===''||$mobile===''||!in_array($b,$barangays,true)||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))throw new RuntimeException('Check the profile information.');
   db()->prepare('UPDATE users SET full_name=?,email=?,mobile=?,barangay=?,emergency_contact_name=?,emergency_contact_mobile=? WHERE id=?')->execute([$name,$email?:null,$mobile,$b,trim($_POST['contact_name']??'')?:null,trim($_POST['contact_mobile']??'')?:null,current_user()['id']]);
   $_SESSION['user']=array_merge(current_user(),['full_name'=>$name,'email'=>$email,'mobile'=>$mobile,'barangay'=>$b]);notice('Profile updated.');go('profile');
  }
  if($action==='status'){
   require_staff();$status=$_POST['status']??'';if(!in_array($status,['acknowledged','dispatched','resolved','cancelled'],true))throw new RuntimeException('Invalid report status.');
   db()->prepare('UPDATE emergency_reports SET status=?,responder_notes=? WHERE id=?')->execute([$status,trim($_POST['notes']??''),(int)$_POST['report_id']]);notice('Report status updated.');go('admin');
  }
  if($action==='forgot'){
   $identity=trim($_POST['identity']??'');$q=db()->prepare('SELECT id,email FROM users WHERE email=? OR mobile=? LIMIT 1');$q->execute([$identity,$identity]);$u=$q->fetch();
   if($u&&!empty($u['email'])){$raw=bin2hex(random_bytes(32));$hash=hash('sha256',$raw);$expires=date('Y-m-d H:i:s',time()+3600);db()->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,?)')->execute([$u['id'],$hash,$expires]);$base=APP_URL?:(((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http').'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/');$url=$base.'index.php?page=reset&token='.$raw;@mail($u['email'],'ACTIONAGAD password reset',"Reset your password within one hour:\n\n".$url,'From: '.MAIL_FROM);}
   notice('If an account with a registered email exists, reset instructions have been sent.');go('login');
  }
  if($action==='reset'){
   $pw=$_POST['password']??'';if(strlen($pw)<8||$pw!==($_POST['confirm_password']??''))throw new RuntimeException('Passwords must match and be at least 8 characters.');
   $q=db()->prepare('SELECT id,user_id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1');$q->execute([hash('sha256',$_POST['token']??'')]);$r=$q->fetch();if(!$r)throw new RuntimeException('Reset link is invalid or expired.');
   db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pw,PASSWORD_DEFAULT),$r['user_id']]);db()->prepare('UPDATE password_resets SET used_at=NOW() WHERE id=?')->execute([$r['id']]);notice('Password updated. Sign in with your new password.');go('login');
  }
 }catch(RuntimeException $x){notice($x->getMessage(),'error');go($page);}catch(PDOException $x){error_log($x->getMessage());notice($x->getCode()==='23000'?'Email or mobile number is already registered.':'Database error. Check config.php and import database/schema.sql.','error');go($page);}catch(Throwable $x){error_log($x->getMessage());notice('Unexpected error. Please try again.','error');go($page);}
}

if(in_array($page,$public,true)&&current_user()&&$page!=='reset')go('dashboard');
if($page==='login'){auth_start('Sign in');echo '<h2>Welcome back</h2><p class="muted">Sign in to request assistance and check your reports.</p><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="login"><div class="field"><label>Email or mobile number</label><input name="identity" required autocomplete="username"></div><div class="field"><label>Password</label><input type="password" name="password" required autocomplete="current-password"></div><button class="btn">Sign in</button></form><p class="auth-foot"><a href="index.php?page=forgot">Forgot password?</a> · <a href="index.php?page=register">Create account</a></p>';auth_end();exit;}
if($page==='register'){auth_start('Register');echo '<h2>Create resident account</h2><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="register"><div class="field"><label>Full name</label><input name="full_name" required maxlength="120"></div><div class="two"><div class="field"><label>Email (optional)</label><input type="email" name="email"></div><div class="field"><label>Mobile number</label><input name="mobile" required></div></div><div class="field"><label>Barangay</label><select name="barangay" required><option value="">Choose barangay</option>';foreach($barangays as $b)echo '<option>'.h($b).'</option>';echo '</select></div><div class="two"><div class="field"><label>Password (8+ characters)</label><input type="password" name="password" minlength="8" required></div><div class="field"><label>Confirm password</label><input type="password" name="confirm_password" minlength="8" required></div></div><button class="btn">Create account</button></form><p class="auth-foot">Already registered? <a href="index.php?page=login">Sign in</a></p>';auth_end();exit;}
if($page==='forgot'){auth_start('Password recovery');echo '<h2>Forgot password?</h2><p class="muted">Enter your registered email or mobile. Reset links are sent to registered email addresses.</p><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="forgot"><div class="field"><label>Email or mobile</label><input name="identity" required></div><button class="btn">Send reset instructions</button></form><p class="auth-foot"><a href="index.php?page=login">Back to sign in</a></p>';auth_end();exit;}
if($page==='reset'){auth_start('Reset password');echo '<h2>Choose a new password</h2><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="reset"><input type="hidden" name="token" value="'.h($_GET['token']??'').'"><div class="field"><label>New password</label><input type="password" name="password" minlength="8" required></div><div class="field"><label>Confirm password</label><input type="password" name="confirm_password" minlength="8" required></div><button class="btn">Update password</button></form>';auth_end();exit;}

start_page(ucfirst($page));echo '<main class="shell">';notices();
if($page==='dashboard'){
 $q=db()->prepare("SELECT COUNT(*) total,SUM(status IN ('submitted','acknowledged','dispatched')) active FROM emergency_reports WHERE user_id=?");$q->execute([current_user()['id']]);$s=$q->fetch();
 echo '<section class="hero"><div><h1>Emergency help, when it matters.</h1><p>Report an incident anywhere in Mamburao and share your current location.</p></div><span class="pill">📍 '.h(current_user()['barangay']).', Mamburao</span></section><div class="section-head"><div><h2>What kind of help do you need?</h2><p>Choose the service for your emergency.</p></div><a class="btn outline" href="index.php?page=hotlines">View hotlines</a></div><div class="grid">';
 foreach($services as $k=>$v)echo '<a class="card emergency-card" href="index.php?page=report&type='.$k.'"><div class="emergency-icon">'.$v[3].'</div><h3>'.h($v[0]).'</h3><p>'.h($v[1]).'</p></a>';
 echo '</div><div class="row"><section class="card"><h2>Your activity</h2><p class="muted">Reports submitted: '.(int)$s['total'].' · Active: '.(int)$s['active'].'</p><a class="btn" href="index.php?page=reports">View my reports</a></section><section class="card"><h2>Immediate assistance</h2><p class="muted">Call the appropriate local emergency service.</p><a class="btn danger" href="tel:09773379723">Call MDRRMO</a></section></div>';
}elseif($page==='report'){
 $type=$_GET['type']??'';if(!isset($services[$type]))go('dashboard');$v=$services[$type];$severity=['medical'=>['Critical','Moderate','Minor'],'fire'=>['Major fire','Small fire / smoke','Electrical fire'],'police'=>['Immediate danger','Incident in progress','Non-urgent assistance'],'disaster'=>['Chest-high water','Knee-high / rising water','Landslide / obstruction']];
 echo '<section class="card form-card"><h1>'.$v[3].' '.h($v[0]).'</h1><p class="muted">Give accurate details to help the appropriate local team respond.</p><div class="notice"><strong>'.h($v[1]).'</strong><br><a href="tel:'.h(preg_replace('/[^0-9+]/','',$v[2])).'">'.h($v[2]).' · Tap to call</a></div><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="report"><input type="hidden" name="type" value="'.h($type).'"><div class="field"><label>Urgency / severity</label><select name="severity" required><option value="">Select urgency</option>';foreach($severity[$type] as $x)echo '<option>'.h($x).'</option>';echo '</select></div><div class="field"><label>Incident type</label><select name="incident" required><option value="">Choose incident</option>';foreach($v[4] as $x)echo '<option>'.h($x).'</option>';echo '</select></div><div class="field"><label>Incident location</label><div class="location-box"><div class="location-actions"><button type="button" class="secondary" id="locate">◎ Use my current location</button><span id="locstatus" class="small muted">Location not detected yet.</span></div><input id="location" name="location_text" placeholder="Street, sitio, landmark, barangay" required style="margin-top:12px"><input type="hidden" id="lat" name="latitude"><input type="hidden" id="lng" name="longitude"><p class="location-status">Location is captured once when you press the button. It is not continuously tracked. You can type or edit the location manually.</p></div></div><div class="field"><label>Number of people affected</label><input type="number" name="people" min="1" max="999" value="1" required></div><div class="field"><label>Additional details</label><textarea name="description" placeholder="What happened? Include landmarks or urgent needs."></textarea></div><button class="btn danger">Submit emergency report</button> <a class="btn secondary" href="index.php">Cancel</a></form></section>';
 echo '<script>document.getElementById("locate").addEventListener("click",function(){let b=this,s=document.getElementById("locstatus");if(!navigator.geolocation){s.textContent="Geolocation is not supported. Enter location manually.";return}b.disabled=true;s.textContent="Getting location…";navigator.geolocation.getCurrentPosition(p=>{let lat=p.coords.latitude.toFixed(7),lng=p.coords.longitude.toFixed(7);document.getElementById("lat").value=lat;document.getElementById("lng").value=lng;let loc=document.getElementById("location");if(!loc.value.trim())loc.value="GPS: "+lat+", "+lng+", Mamburao, Occidental Mindoro";s.textContent="Location captured: "+lat+", "+lng;b.disabled=false},e=>{s.textContent=e.code===1?"Permission denied. Enter location manually.":"Unable to get GPS. Enter location manually.";b.disabled=false},{enableHighAccuracy:true,timeout:12000,maximumAge:0})});</script>';
}elseif($page==='reports'){
 $q=db()->prepare('SELECT * FROM emergency_reports WHERE user_id=? ORDER BY created_at DESC');$q->execute([current_user()['id']]);$rows=$q->fetchAll();echo '<div class="section-head"><div><h2>My emergency reports</h2><p>Latest report status and details.</p></div><a class="btn" href="index.php">New report</a></div><section class="card table-wrap"><table class="table"><thead><tr><th>Reference</th><th>Emergency</th><th>Location</th><th>Date</th><th>Status</th></tr></thead><tbody>';
 foreach($rows as $r)echo '<tr><td>#'.(int)$r['id'].'</td><td>'.h($services[$r['emergency_type']][0]).'<br><span class="small muted">'.h($r['incident_type']).'</span></td><td>'.h($r['location_text']).($r['latitude']!==null?'<br><a target="_blank" rel="noopener" href="https://www.google.com/maps?q='.h($r['latitude']).','.h($r['longitude']).'">View GPS pin</a>':'').'</td><td>'.h(date('M j, Y g:i A',strtotime($r['created_at']))).'</td><td><span class="status '.h($r['status']).'">'.h(ucfirst($r['status'])).'</span></td></tr>';
 if(!$rows)echo '<tr><td colspan="5" class="muted">No reports submitted yet.</td></tr>';echo '</tbody></table></section>';
}elseif($page==='hotlines'){
 echo '<div class="section-head"><div><h2>Mamburao emergency hotlines</h2><p>Tap the number to call the corresponding local office.</p></div></div><div class="grid">';
 foreach($services as $v)echo '<section class="card"><div class="emergency-icon">'.$v[3].'</div><h3>'.h($v[0]).'</h3><p class="muted">'.h($v[1]).'</p><p><strong>'.h($v[2]).'</strong></p><a class="btn call" href="tel:'.h(preg_replace('/[^0-9+]/','',$v[2])).'">☎ Call now</a></section>';
 echo '</div><p class="notice" style="margin-top:18px">Verify these numbers with the Municipality and agencies before public launch; contacts may change.</p>';
}elseif($page==='profile'){
 $q=db()->prepare('SELECT * FROM users WHERE id=?');$q->execute([current_user()['id']]);$u=$q->fetch();
 echo '<section class="card form-card"><h1>My profile</h1><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="profile"><div class="field"><label>Full name</label><input name="full_name" value="'.h($u['full_name']).'" required></div><div class="two"><div class="field"><label>Email</label><input type="email" name="email" value="'.h($u['email']).'"></div><div class="field"><label>Mobile</label><input name="mobile" value="'.h($u['mobile']).'" required></div></div><div class="field"><label>Barangay</label><select name="barangay">';foreach($barangays as $b)echo '<option '.($b===$u['barangay']?'selected':'').'>'.h($b).'</option>';echo '</select></div><h3>Emergency contact (optional)</h3><div class="two"><div class="field"><label>Contact name</label><input name="contact_name" value="'.h($u['emergency_contact_name']).'"></div><div class="field"><label>Contact mobile</label><input name="contact_mobile" value="'.h($u['emergency_contact_mobile']).'"></div></div><button class="btn">Save profile</button></form><hr style="margin:24px 0"><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="logout"><button class="btn secondary">Sign out</button></form></section>';
}elseif($page==='admin'){
 require_staff();$rows=db()->query('SELECT r.*,u.full_name,u.mobile,u.barangay FROM emergency_reports r JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC LIMIT 200')->fetchAll();
 echo '<div class="section-head"><div><h2>Emergency response desk</h2><p>Staff view · latest 200 reports</p></div></div><section class="card table-wrap"><table class="table"><thead><tr><th>Resident</th><th>Emergency</th><th>Location / details</th><th>Submitted</th><th>Status action</th></tr></thead><tbody>';
 foreach($rows as $r){echo '<tr><td>#'.(int)$r['id'].' · '.h($r['full_name']).'<br><span class="small">'.h($r['mobile']).' · '.h($r['barangay']).'</span></td><td>'.h($services[$r['emergency_type']][0]).'<br>'.h($r['severity']).'<br>'.h($r['incident_type']).'</td><td>'.h($r['location_text']).($r['latitude']!==null?'<br><a target="_blank" rel="noopener" href="https://www.google.com/maps?q='.h($r['latitude']).','.h($r['longitude']).'">Open GPS map</a>':'').'<br><span class="small">'.h($r['description']).'</span></td><td>'.h($r['created_at']).'</td><td><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="status"><input type="hidden" name="report_id" value="'.(int)$r['id'].'"><select name="status"><option value="acknowledged">Acknowledged</option><option value="dispatched">Dispatched</option><option value="resolved">Resolved</option><option value="cancelled">Cancelled</option></select><input name="notes" placeholder="Responder note" style="width:100%;margin:6px 0;padding:8px;border:1px solid #ddd;border-radius:8px"><button class="call">Update</button></form></td></tr>';}
 if(!$rows)echo '<tr><td colspan="5">No reports yet.</td></tr>';echo '</tbody></table></section>';
}else{echo '<section class="card"><h1>Page not found</h1><a href="index.php">Return home</a></section>';}
end_page();
