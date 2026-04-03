<?php
require_once '../../includes/config.php';
require_once '../../includes/mikrotik.php';
requireLogin();

$pageTitle = 'Router Onboarding Wizard';
$db        = getDB();
$userId    = $_SESSION['user_id'];

// Validate router ownership
$routerId = (int)($_GET['id'] ?? 0);
if (!$routerId) { redirect('routers.php'); }

$stmt = $db->prepare("SELECT * FROM routers WHERE id = ? AND user_id = ?");
$stmt->execute([$routerId, $userId]);
$router = $stmt->fetch();
if (!$router && $_SESSION['role'] !== 'admin') { redirect('routers.php'); }
if (!$router) {
    $stmt = $db->prepare("SELECT * FROM routers WHERE id = ?");
    $stmt->execute([$routerId]);
    $router = $stmt->fetch();
}
if (!$router) { redirect('routers.php'); }

$step    = max(1, min(3, (int)($router['onboarding_step'] ?? 0) + 1));
$message = '';
$error   = '';

// ─── Handle POST actions ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Step 1: Save connection details
    if ($action === 'save_connection') {
        $vpnType    = $_POST['vpn_type']     ?? 'none';
        $ipAddress  = trim($_POST['ip_address'] ?? '');
        $apiPort    = (int)($_POST['api_port']   ?? 8728);
        $apiUser    = trim($_POST['api_user']    ?? 'admin');
        $apiPass    = trim($_POST['api_password'] ?? '');
        $vpnUser    = trim($_POST['vpn_user']    ?? '');
        $vpnPass    = trim($_POST['vpn_password'] ?? '');

        if (empty($ipAddress)) {
            $error = 'Router IP address is required.';
        } else {
            $db->prepare("UPDATE routers SET ip_address=?,api_port=?,api_user=?,api_password=?,vpn_type=?,vpn_user=?,vpn_password=?,onboarding_step=1 WHERE id=?")
               ->execute([$ipAddress, $apiPort, $apiUser, $apiPass, $vpnType, $vpnUser, $vpnPass, $routerId]);
            $router = array_merge($router, compact('ipAddress','apiPort','apiUser','vpnType','vpnUser','vpnPass'));
            $router['ip_address']   = $ipAddress;
            $router['api_port']     = $apiPort;
            $router['api_user']     = $apiUser;
            $router['api_password'] = $apiPass;
            $router['vpn_type']     = $vpnType;
            $step    = 2;
            $message = 'Connection settings saved. Now select your network interfaces below.';
        }
    }

    // Step 2: Save interface selection
    elseif ($action === 'save_interfaces') {
        $wanIface  = trim($_POST['wan_interface'] ?? '');
        $lanIfaces = $_POST['lan_interfaces'] ?? [];

        if (empty($wanIface) || empty($lanIfaces)) {
            $error = 'Please select a WAN interface and at least one LAN interface.';
            $step  = 2;
        } else {
            $db->prepare("UPDATE routers SET wan_interface=?,lan_interfaces=?,onboarding_step=2 WHERE id=?")
               ->execute([$wanIface, json_encode($lanIfaces), $routerId]);
            $router['wan_interface']  = $wanIface;
            $router['lan_interfaces'] = json_encode($lanIfaces);
            $step    = 3;
            $message = 'Interfaces selected. Review deployment settings and click "Deploy Hotspot".';
        }
    }

    // Step 3: Deploy
    elseif ($action === 'deploy') {
        $bridgeName  = trim($_POST['bridge_name']  ?? 'bridge-hotspot');
        $gatewayIP   = trim($_POST['gateway_ip']   ?? '10.10.10.1');
        $subnet      = trim($_POST['subnet']       ?? '10.10.10.0/24');
        $poolStart   = trim($_POST['pool_start']   ?? '10.10.10.10');
        $poolEnd     = trim($_POST['pool_end']      ?? '10.10.10.254');
        $dnsName     = trim($_POST['dns_name']     ?? 'wifi.kadili.net');

        $db->prepare("UPDATE routers SET bridge_name=?,gateway_ip=?,subnet=?,dns_name=? WHERE id=?")->execute([$bridgeName,$gatewayIP,$subnet,$dnsName,$routerId]);

        // Refresh router record
        $stmt = $db->prepare("SELECT * FROM routers WHERE id = ?");
        $stmt->execute([$routerId]);
        $router = $stmt->fetch();

        $mik = new MikroTikService($router);
        $lanIfaces = json_decode($router['lan_interfaces'] ?? '[]', true);

        $result = $mik->deployHotspot([
            'bridge_name'    => $bridgeName,
            'gateway_ip'     => $gatewayIP,
            'subnet'         => $subnet,
            'pool_start'     => $poolStart,
            'pool_end'       => $poolEnd,
            'dns_name'       => $dnsName,
            'wan_interface'  => $router['wan_interface'],
            'lan_interfaces' => $lanIfaces,
            'site_name'      => APP_NAME,
        ]);

        if ($result['success']) {
            $message = '🎉 ' . $result['message'];
            $step    = 4; // Done
        } else {
            $error = $result['error'];
            $step  = 3;
        }
    }
}

// Test connection (AJAX-triggered)
$interfaces = [];
if ($step >= 2 && !empty($router['ip_address'])) {
    $mik    = new MikroTikService($router);
    $ifaces = $mik->getInterfaces();
    if ($ifaces['success']) {
        $interfaces = $ifaces;
    }
}

require_once '../includes/header.php';
?>

<style>
.wizard-steps { display:flex; gap:0; margin-bottom:32px; }
.w-step { flex:1; display:flex; align-items:center; gap:0; }
.w-dot { width:36px;height:36px;border-radius:50%;background:#e5e9f2;color:var(--muted);font-weight:700;font-size:14px;display:flex;align-items:center;justify-content:center;flex-shrink:0;position:relative;z-index:1;border:2px solid #e5e9f2;transition:all .2s; }
.w-dot.done  { background:var(--success);color:#fff;border-color:var(--success); }
.w-dot.active{ background:var(--primary);color:#fff;border-color:var(--primary); }
.w-label { font-size:12px;font-weight:600;color:var(--muted);margin-left:10px;white-space:nowrap; }
.w-label.active { color:var(--primary); }
.w-line { flex:1;height:2px;background:#e5e9f2;margin:0 8px; }
.w-line.done { background:var(--success); }
.iface-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;margin-top:10px; }
.iface-card { border:2px solid var(--border);border-radius:10px;padding:12px;cursor:pointer;transition:all .15s;position:relative; }
.iface-card:hover { border-color:var(--primary);background:#f0f5ff; }
.iface-card.selected { border-color:var(--primary);background:#e8f0fe; }
.iface-card input { position:absolute;opacity:0;pointer-events:none; }
.iface-name { font-weight:700;font-size:13px;margin-bottom:3px; }
.iface-type { font-size:11px;color:var(--muted); }
.iface-status { width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:4px; }
.code-block { background:var(--sidebar-bg);color:#7dd3fc;font-family:'JetBrains Mono',monospace;font-size:12.5px;padding:18px;border-radius:10px;overflow-x:auto;line-height:1.7;position:relative; }
.code-block .copy-btn { position:absolute;top:10px;right:10px;background:rgba(255,255,255,.1);border:none;color:#fff;padding:4px 12px;border-radius:6px;cursor:pointer;font-size:11px;font-family:inherit; }
</style>

<!-- Wizard Steps -->
<div class="wizard-steps">
    <div class="w-step">
        <div class="w-dot <?= $step > 1 ? 'done' : ($step == 1 ? 'active' : '') ?>">
            <?= $step > 1 ? '<i class="fa fa-check"></i>' : '1' ?>
        </div>
        <span class="w-label <?= $step==1?'active':'' ?>">Secure Remote Access</span>
        <div class="w-line <?= $step > 1 ? 'done' : '' ?>"></div>
    </div>
    <div class="w-step">
        <div class="w-dot <?= $step > 2 ? 'done' : ($step == 2 ? 'active' : '') ?>">
            <?= $step > 2 ? '<i class="fa fa-check"></i>' : '2' ?>
        </div>
        <span class="w-label <?= $step==2?'active':'' ?>">Topology Mapping</span>
        <div class="w-line <?= $step > 2 ? 'done' : '' ?>"></div>
    </div>
    <div class="w-step">
        <div class="w-dot <?= $step >= 3 ? ($step==3?'active':'done') : '' ?>">
            <?= $step > 3 ? '<i class="fa fa-check"></i>' : '3' ?>
        </div>
        <span class="w-label <?= $step==3?'active':'' ?>">Auto-Deployment</span>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $message ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> <?= sanitize($error) ?></div>
<?php endif; ?>

<?php if ($step === 4): ?>
<!-- ─── Step 4: Success ─── -->
<div class="card">
    <div class="card-body" style="text-align:center;padding:48px">
        <div style="font-size:64px;margin-bottom:16px">🎉</div>
        <h2 style="font-size:24px;font-weight:800;margin-bottom:8px">Hotspot Deployed Successfully!</h2>
        <p style="color:var(--muted);margin-bottom:24px">Your MikroTik hotspot is now live and ready to sell vouchers.</p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
            <a href="router_detail.php?id=<?= $routerId ?>" class="btn btn-primary"><i class="fa fa-cog"></i> Manage Router</a>
            <a href="vouchers.php?router_id=<?= $routerId ?>" class="btn btn-success"><i class="fa fa-ticket-alt"></i> Generate Vouchers</a>
            <a href="index.php" class="btn btn-outline"><i class="fa fa-home"></i> Dashboard</a>
        </div>
    </div>
</div>

<?php elseif ($step === 1): ?>
<!-- ─── Step 1: Secure Remote Access ─── -->
<div class="card">
    <div class="card-header"><span class="card-title"><i class="fa fa-lock" style="color:var(--primary);margin-right:6px"></i> Step 1: Configure Remote Access</span></div>
    <div class="card-body">

        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <div>Enter your router's IP address and API credentials. If the router is behind NAT, choose a VPN tunnel type. Then paste the generated script into your MikroTik terminal.</div>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="save_connection">

            <div class="form-row cols-2">
                <div class="form-group">
                    <label>Router IP Address *</label>
                    <input type="text" name="ip_address" class="form-control" placeholder="192.168.1.1" value="<?= sanitize($router['ip_address'] ?? '') ?>" required>
                    <small style="color:var(--muted);font-size:11px">Public IP or VPN tunnel IP</small>
                </div>
                <div class="form-group">
                    <label>API Port</label>
                    <input type="number" name="api_port" class="form-control" value="<?= $router['api_port'] ?? 8728 ?>">
                </div>
            </div>

            <div class="form-row cols-2">
                <div class="form-group">
                    <label>RouterOS Username</label>
                    <input type="text" name="api_user" class="form-control" value="<?= sanitize($router['api_user'] ?? 'admin') ?>">
                </div>
                <div class="form-group">
                    <label>RouterOS Password</label>
                    <input type="password" name="api_password" class="form-control" value="<?= sanitize($router['api_password'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>VPN Connection Type</label>
                <select name="vpn_type" class="form-control" id="vpnTypeSelect" onchange="updateVpnFields()">
                    <option value="none"  <?= ($router['vpn_type']??'none')==='none'  ?'selected':'' ?>>No VPN (Direct Connection)</option>
                    <option value="l2tp"  <?= ($router['vpn_type']??'')==='l2tp'  ?'selected':'' ?>>L2TP/IPSec Tunnel</option>
                    <option value="sstp"  <?= ($router['vpn_type']??'')==='sstp'  ?'selected':'' ?>>SSTP Tunnel</option>
                </select>
            </div>

            <div id="vpnFields" style="display:none">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label>VPN Username</label>
                        <input type="text" name="vpn_user" class="form-control" value="<?= sanitize($router['vpn_user'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>VPN Password</label>
                        <input type="password" name="vpn_password" class="form-control" value="<?= sanitize($router['vpn_password'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary"><i class="fa fa-arrow-right"></i> Save & Continue to Step 2</button>
        </form>

        <!-- One-click script -->
        <div style="margin-top:28px">
            <h3 style="font-size:14px;font-weight:700;margin-bottom:8px"><i class="fa fa-terminal" style="color:var(--primary)"></i> One-Click Connection Script</h3>
            <p style="font-size:12.5px;color:var(--muted);margin-bottom:10px">Open your MikroTik terminal (Winbox > New Terminal) and paste this script:</p>
            <div class="code-block" id="scriptBlock">
<?= htmlspecialchars(MikroTikService::generateConnectionScript(
    $router,
    parse_url(APP_URL, PHP_URL_HOST) ?? 'kadilihotspot.ct.ws',
    'kadili_' . $userId,
    substr(md5($userId . SECRET_KEY), 0, 12)
)) ?>
                <button class="copy-btn" onclick="copyScript()"><i class="fa fa-copy"></i> Copy</button>
            </div>
        </div>
    </div>
</div>

<?php elseif ($step === 2): ?>
<!-- ─── Step 2: Topology Mapping ─── -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa fa-project-diagram" style="color:var(--primary);margin-right:6px"></i> Step 2: Topology Mapping</span>
        <button class="btn btn-outline btn-sm" onclick="refreshInterfaces()"><i class="fa fa-sync"></i> Refresh</button>
    </div>
    <div class="card-body">

        <?php if (empty($interfaces['ethernet'])): ?>
        <div class="alert alert-warning">
            <i class="fa fa-exclamation-triangle"></i>
            <div>Cannot connect to router at <strong><?= sanitize($router['ip_address']) ?>:<?= $router['api_port'] ?></strong>. Please verify the connection details in Step 1, or ensure the router is online and API is enabled.</div>
        </div>
        <a href="?id=<?= $routerId ?>" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back to Step 1</a>
        <?php else: ?>

        <form method="POST" id="ifaceForm">
            <input type="hidden" name="action" value="save_interfaces">

            <div class="form-group">
                <label>Select WAN Interface (Internet/DHCP Client) *</label>
                <p style="font-size:12px;color:var(--muted);margin-bottom:8px">Choose the port that connects to your ISP/modem.</p>
                <div class="iface-grid" id="wanGrid">
                    <?php foreach (array_merge($interfaces['ethernet'], $interfaces['wireless']) as $iface): ?>
                    <label class="iface-card" onclick="selectWan(this)">
                        <input type="radio" name="wan_interface" value="<?= sanitize($iface['name']) ?>" <?= ($router['wan_interface'] ?? '')===$iface['name']?'checked':'' ?>>
                        <span class="iface-status" style="background:<?= $iface['running']?'var(--success)':'var(--muted)' ?>"></span>
                        <div class="iface-name"><?= sanitize($iface['name']) ?></div>
                        <div class="iface-type"><?= sanitize($iface['type']) ?></div>
                        <div style="font-size:10px;color:var(--muted);margin-top:2px"><?= $iface['running']?'Running':'Down' ?></div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group" style="margin-top:18px">
                <label>Select LAN Interfaces (Ports for Hotspot Bridge) *</label>
                <p style="font-size:12px;color:var(--muted);margin-bottom:8px">Choose all ports you want to include in the hotspot network (can select multiple).</p>
                <div class="iface-grid" id="lanGrid">
                    <?php
                    $savedLan = json_decode($router['lan_interfaces'] ?? '[]', true) ?: [];
                    foreach (array_merge($interfaces['ethernet'], $interfaces['wireless']) as $iface): ?>
                    <label class="iface-card" onclick="toggleLan(this)">
                        <input type="checkbox" name="lan_interfaces[]" value="<?= sanitize($iface['name']) ?>" <?= in_array($iface['name'],$savedLan)?'checked':'' ?>>
                        <span class="iface-status" style="background:<?= $iface['running']?'var(--success)':'var(--muted)' ?>"></span>
                        <div class="iface-name"><?= sanitize($iface['name']) ?></div>
                        <div class="iface-type"><?= sanitize($iface['type']) ?></div>
                        <div style="font-size:10px;color:var(--muted);margin-top:2px"><?= $iface['running']?'Running':'Down' ?></div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px">
                <a href="?id=<?= $routerId ?>" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
                <button type="submit" class="btn btn-primary"><i class="fa fa-arrow-right"></i> Save & Continue to Step 3</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($step === 3): ?>
<!-- ─── Step 3: Auto-Deployment ─── -->
<div class="card">
    <div class="card-header"><span class="card-title"><i class="fa fa-rocket" style="color:var(--primary);margin-right:6px"></i> Step 3: Auto-Deployment</span></div>
    <div class="card-body">

        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <div>Review the network configuration below. Click <strong>Deploy Hotspot</strong> to automatically configure bridge, DHCP, NAT, and hotspot server on your router.</div>
        </div>

        <form method="POST" id="deployForm">
            <input type="hidden" name="action" value="deploy">

            <div class="form-row cols-2">
                <div class="form-group">
                    <label>Bridge Name</label>
                    <input type="text" name="bridge_name" class="form-control" value="<?= sanitize($router['bridge_name'] ?? 'bridge-hotspot') ?>">
                </div>
                <div class="form-group">
                    <label>DNS Name (Captive Portal)</label>
                    <input type="text" name="dns_name" class="form-control" value="<?= sanitize($router['dns_name'] ?? 'wifi.kadili.net') ?>">
                </div>
            </div>

            <div class="form-row cols-2">
                <div class="form-group">
                    <label>Gateway IP Address</label>
                    <input type="text" name="gateway_ip" class="form-control" value="<?= sanitize($router['gateway_ip'] ?? '10.10.10.1') ?>">
                </div>
                <div class="form-group">
                    <label>Subnet (CIDR)</label>
                    <input type="text" name="subnet" class="form-control" value="<?= sanitize($router['subnet'] ?? '10.10.10.0/24') ?>">
                </div>
            </div>

            <div class="form-row cols-2">
                <div class="form-group">
                    <label>DHCP Pool Start</label>
                    <input type="text" name="pool_start" class="form-control" value="10.10.10.10">
                </div>
                <div class="form-group">
                    <label>DHCP Pool End</label>
                    <input type="text" name="pool_end" class="form-control" value="10.10.10.254">
                </div>
            </div>

            <!-- Summary -->
            <div style="background:var(--bg);border-radius:10px;padding:16px;margin:16px 0;font-size:13px">
                <div style="font-weight:700;margin-bottom:10px">Deployment Summary</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                    <div><span style="color:var(--muted)">WAN Interface:</span> <strong><?= sanitize($router['wan_interface'] ?? '—') ?></strong></div>
                    <div><span style="color:var(--muted)">LAN Interfaces:</span> <strong><?= implode(', ', json_decode($router['lan_interfaces'] ?? '[]', true) ?: []) ?: '—' ?></strong></div>
                    <div><span style="color:var(--muted)">Router IP:</span> <strong><?= sanitize($router['ip_address']) ?></strong></div>
                    <div><span style="color:var(--muted)">Router Model:</span> <strong><?= sanitize($router['identity'] ?? 'Unknown') ?></strong></div>
                </div>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="?id=<?= $routerId ?>&step=2" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
                <button type="submit" class="btn btn-primary" id="deployBtn" onclick="startDeploy()">
                    <i class="fa fa-rocket"></i> Deploy Hotspot Now
                </button>
            </div>
        </form>

        <div id="deployProgress" style="display:none;margin-top:16px">
            <div class="alert alert-info">
                <i class="fa fa-spinner fa-spin"></i>
                <div>Deploying hotspot configuration... This may take 30–60 seconds. Please do not close this page.</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function updateVpnFields() {
    const v = document.getElementById('vpnTypeSelect').value;
    document.getElementById('vpnFields').style.display = v !== 'none' ? 'block' : 'none';
}
updateVpnFields();

function selectWan(el) {
    document.querySelectorAll('#wanGrid .iface-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    el.querySelector('input').checked = true;
}
function toggleLan(el) {
    el.classList.toggle('selected', el.querySelector('input').checked);
}
// Init selected states
document.querySelectorAll('#wanGrid input:checked').forEach(i => i.closest('.iface-card')?.classList.add('selected'));
document.querySelectorAll('#lanGrid input:checked').forEach(i => i.closest('.iface-card')?.classList.add('selected'));

function copyScript() {
    const code = document.getElementById('scriptBlock').innerText.replace('Copy','').trim();
    navigator.clipboard.writeText(code).then(() => {
        const btn = document.querySelector('.copy-btn');
        btn.innerHTML = '<i class="fa fa-check"></i> Copied!';
        setTimeout(() => { btn.innerHTML = '<i class="fa fa-copy"></i> Copy'; }, 2000);
    });
}
function startDeploy() {
    document.getElementById('deployProgress').style.display = 'block';
    document.getElementById('deployBtn').disabled = true;
    document.getElementById('deployBtn').innerHTML = '<i class="fa fa-spinner fa-spin"></i> Deploying...';
}
function refreshInterfaces() { window.location.reload(); }
</script>

<?php require_once '../includes/footer.php'; ?>
