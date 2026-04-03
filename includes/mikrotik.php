<?php
// ============================================================
// KADILI HOTSPOT - MikroTik RouterOS API Service
// Uses: evilfreelancer/routeros-api-php (via Composer)
// ============================================================

require_once __DIR__ . '/config.php';

// Try Composer autoload; fall back to bundled stub
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

class MikroTikService {

    private array  $routerConfig;
    private ?object $client = null;

    public function __construct(array $routerConfig) {
        $this->routerConfig = $routerConfig;
    }

    /**
     * Connect to router via RouterOS API
     */
    public function connect(): array {
        try {
            if (!class_exists('\RouterOS\Client')) {
                return ['success' => false, 'error' => 'RouterOS API library not installed. Run: composer require evilfreelancer/routeros-api-php'];
            }

            $config = [
                'host' => $this->routerConfig['ip_address'],
                'user' => $this->routerConfig['api_user'],
                'pass' => $this->routerConfig['api_password'],
                'port' => (int)($this->routerConfig['api_port'] ?? 8728),
            ];

            $this->client = new \RouterOS\Client($config);

            // Test connection: get identity
            $response = $this->client->query('/system/identity/print')->read();
            $identity  = $response[0]['name'] ?? 'Unknown';

            // Update router identity in DB
            $db = getDB();
            $db->prepare("UPDATE routers SET identity = ?, status = 'online', last_seen = NOW() WHERE id = ?")
               ->execute([$identity, $this->routerConfig['id']]);

            return ['success' => true, 'identity' => $identity];

        } catch (\Throwable $e) {
            $db = getDB();
            $db->prepare("UPDATE routers SET status = 'offline' WHERE id = ?")->execute([$this->routerConfig['id']]);
            return ['success' => false, 'error' => 'Connection failed: ' . $e->getMessage()];
        }
    }

    /**
     * Step 2: Fetch all interfaces for topology mapping
     */
    public function getInterfaces(): array {
        $conn = $this->connect();
        if (!$conn['success']) return $conn;

        try {
            $ifaces   = $this->client->query('/interface/print')->read();
            $ethernet = [];
            $wireless = [];
            $other    = [];

            foreach ($ifaces as $iface) {
                $entry = [
                    'name'       => $iface['name'],
                    'type'       => $iface['type'] ?? 'unknown',
                    'running'    => ($iface['running'] ?? 'false') === 'true',
                    'disabled'   => ($iface['disabled'] ?? 'false') === 'true',
                    'mac'        => $iface['mac-address'] ?? '',
                    'comment'    => $iface['comment'] ?? '',
                ];
                if (in_array($iface['type'] ?? '', ['ether', 'sfp-sfpplus'])) {
                    $ethernet[] = $entry;
                } elseif (in_array($iface['type'] ?? '', ['wlan', 'cap'])) {
                    $wireless[] = $entry;
                } else {
                    $other[] = $entry;
                }
            }

            return [
                'success'  => true,
                'ethernet' => $ethernet,
                'wireless' => $wireless,
                'other'    => $other,
                'all'      => $ifaces,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Failed to fetch interfaces: ' . $e->getMessage()];
        }
    }

    /**
     * Step 3: Full Auto-Deployment
     * Creates bridge, assigns IPs, DHCP, NAT, Hotspot
     */
    public function deployHotspot(array $config): array {
        $conn = $this->connect();
        if (!$conn['success']) return $conn;

        $bridge      = $config['bridge_name']    ?? 'bridge-hotspot';
        $gatewayIP   = $config['gateway_ip']     ?? '10.10.10.1';
        $subnet      = $config['subnet']         ?? '10.10.10.0/24';
        $poolStart   = $config['pool_start']     ?? '10.10.10.10';
        $poolEnd     = $config['pool_end']       ?? '10.10.10.254';
        $dnsName     = $config['dns_name']       ?? 'wifi.kadili.net';
        $wanIface    = $config['wan_interface'];
        $lanIfaces   = $config['lan_interfaces'] ?? [];
        $siteName    = $config['site_name']      ?? APP_NAME;

        $steps   = [];
        $c       = $this->client;

        try {
            // 1. Create Bridge
            $steps[] = 'Creating bridge: ' . $bridge;
            $this->safeAdd('/interface/bridge/add', ['name' => $bridge, 'protocol-mode' => 'none', 'comment' => 'Kadili Hotspot Bridge']);

            // 2. Add LAN interfaces to bridge
            foreach ($lanIfaces as $iface) {
                $steps[] = 'Adding ' . $iface . ' to bridge';
                $this->safeAdd('/interface/bridge/port/add', ['bridge' => $bridge, 'interface' => $iface]);
            }

            // 3. Remove existing IP on bridge (clean)
            $this->removeIpFromInterface($bridge);

            // 4. Assign Gateway IP
            $steps[]  = 'Assigning gateway IP: ' . $gatewayIP;
            $cidrBits = $this->subnetToCidr($subnet);
            $this->safeAdd('/ip/address/add', ['address' => $gatewayIP . '/' . $cidrBits, 'interface' => $bridge, 'comment' => 'Kadili Hotspot Gateway']);

            // 5. Create IP Pool
            $steps[] = 'Creating IP pool';
            $poolName = 'hotspot-pool';
            $this->safeAdd('/ip/pool/add', ['name' => $poolName, 'ranges' => $poolStart . '-' . $poolEnd]);

            // 6. Create DHCP Network
            $steps[] = 'Setting up DHCP network';
            $this->safeAdd('/ip/dhcp-server/network/add', [
                'address'    => $subnet,
                'gateway'    => $gatewayIP,
                'dns-server' => $gatewayIP . ',8.8.8.8',
                'comment'    => 'Kadili Hotspot Network',
            ]);

            // 7. Create DHCP Server
            $steps[]    = 'Creating DHCP server';
            $dhcpServer = 'dhcp-hotspot';
            $this->safeAdd('/ip/dhcp-server/add', [
                'name'           => $dhcpServer,
                'interface'      => $bridge,
                'address-pool'   => $poolName,
                'disabled'       => 'no',
                'lease-time'     => '1h',
            ]);

            // 8. NAT Masquerade
            $steps[] = 'Setting up NAT masquerade';
            $this->safeAdd('/ip/firewall/nat/add', [
                'chain'          => 'srcnat',
                'out-interface'  => $wanIface,
                'action'         => 'masquerade',
                'comment'        => 'Kadili Hotspot NAT',
            ]);

            // 9. Hotspot Server Profile
            $steps[] = 'Creating hotspot server profile';
            $this->safeAdd('/ip/hotspot/profile/add', [
                'name'              => 'kadili-profile',
                'hotspot-address'   => $gatewayIP,
                'dns-name'          => $dnsName,
                'html-directory'    => 'hotspot',
                'login-by'          => 'http-chap,https,http-pap',
                'http-cookie-lifetime' => '3d',
                'use-radius'        => 'no',
            ]);

            // 10. Hotspot Server
            $steps[] = 'Enabling hotspot server';
            $this->safeAdd('/ip/hotspot/add', [
                'name'           => 'kadili-hotspot',
                'interface'      => $bridge,
                'address-pool'   => $poolName,
                'profile'        => 'kadili-profile',
                'disabled'       => 'no',
            ]);

            // 11. Walled Garden (allow free access to captive portal)
            $steps[] = 'Configuring walled garden';
            $siteHost = parse_url(APP_URL, PHP_URL_HOST) ?? 'kadilihotspot.ct.ws';
            $this->safeAdd('/ip/hotspot/walled-garden/add', ['server' => 'kadili-hotspot', 'dst-host' => $siteHost]);
            $this->safeAdd('/ip/hotspot/walled-garden/add', ['server' => 'kadili-hotspot', 'dst-host' => $dnsName]);
            $this->safeAdd('/ip/hotspot/walled-garden/ip/add', ['server' => 'kadili-hotspot', 'action' => 'accept', 'dst-address' => '8.8.8.8']);

            // 12. DNS Name redirect
            $steps[] = 'Adding DNS entry for ' . $dnsName;
            $this->safeAdd('/ip/dns/static/add', ['name' => $dnsName, 'address' => $gatewayIP, 'comment' => 'Kadili Hotspot DNS']);

            // Mark as deployed in DB
            $db = getDB();
            $db->prepare("UPDATE routers SET hotspot_deployed = 1, onboarding_step = 3, status = 'online' WHERE id = ?")
               ->execute([$this->routerConfig['id']]);

            return ['success' => true, 'steps' => $steps, 'message' => 'Hotspot deployed successfully on ' . ($conn['identity'] ?? 'router') . '!'];

        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Deployment failed at step ' . (count($steps)) . ': ' . $e->getMessage(), 'steps' => $steps];
        }
    }

    /**
     * Create a voucher user on the router
     */
    public function createHotspotUser(string $username, string $password, string $profile, ?string $comment = null): array {
        $conn = $this->connect();
        if (!$conn['success']) return $conn;

        try {
            $params = ['name' => $username, 'password' => $password, 'profile' => $profile];
            if ($comment) $params['comment'] = $comment;
            $this->safeAdd('/ip/hotspot/user/add', $params);
            return ['success' => true, 'message' => 'User created: ' . $username];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Remove a hotspot user (expired voucher)
     */
    public function removeHotspotUser(string $username): array {
        $conn = $this->connect();
        if (!$conn['success']) return $conn;

        try {
            $result = $this->client->query('/ip/hotspot/user/print', [['name', $username]])->read();
            if (!empty($result[0]['.id'])) {
                $this->client->query('/ip/hotspot/user/remove', [['.id', $result[0]['.id']]])->read();
                return ['success' => true];
            }
            return ['success' => false, 'error' => 'User not found'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get active hotspot sessions
     */
    public function getActiveSessions(): array {
        $conn = $this->connect();
        if (!$conn['success']) return $conn;

        try {
            $sessions = $this->client->query('/ip/hotspot/active/print')->read();
            return ['success' => true, 'sessions' => $sessions, 'count' => count($sessions)];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'sessions' => []];
        }
    }

    /**
     * Get router resource info (CPU, memory, uptime)
     */
    public function getResourceInfo(): array {
        $conn = $this->connect();
        if (!$conn['success']) return $conn;

        try {
            $res = $this->client->query('/system/resource/print')->read();
            return ['success' => true, 'resource' => $res[0] ?? []];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ─── Helpers ─────────────────────────────────────────────

    private function safeAdd(string $endpoint, array $params): void {
        try {
            $query = new \RouterOS\Query($endpoint);
            foreach ($params as $k => $v) {
                $query->equal($k, $v);
            }
            $this->client->query($query)->read();
        } catch (\Throwable $e) {
            // Silently ignore "already exists" errors
            if (stripos($e->getMessage(), 'already') === false && stripos($e->getMessage(), 'failure') === false) {
                throw $e;
            }
        }
    }

    private function removeIpFromInterface(string $iface): void {
        try {
            $addrs = $this->client->query('/ip/address/print', [['interface', $iface]])->read();
            foreach ($addrs as $addr) {
                if (!empty($addr['.id'])) {
                    $q = (new \RouterOS\Query('/ip/address/remove'))->equal('.id', $addr['.id']);
                    $this->client->query($q)->read();
                }
            }
        } catch (\Throwable $e) { /* ignore */ }
    }

    private function subnetToCidr(string $subnet): int {
        if (strpos($subnet, '/') !== false) {
            [, $bits] = explode('/', $subnet);
            return (int)$bits;
        }
        return 24;
    }

    /**
     * Generate the one-click /tool fetch script for Step 1
     */
    public static function generateConnectionScript(array $router, string $serverIp, string $vpnUser, string $vpnPass): string {
        $vpnType = $router['vpn_type'] ?? 'l2tp';

        if ($vpnType === 'l2tp') {
            return '/interface l2tp-client add name=vpn-kadili connect-to=' . $serverIp . ' user=' . $vpnUser . ' password=' . $vpnPass . ' disabled=no;
/ip service enable api;
/ip service set api port=8728;
:log info "Kadili VPN Connected OK"';
        }

        if ($vpnType === 'sstp') {
            return '/interface sstp-client add name=vpn-kadili connect-to=' . $serverIp . ' user=' . $vpnUser . ' password=' . $vpnPass . ' disabled=no certificate=none verify-server-certificate=no;
/ip service enable api;
/ip service set api port=8728;
:log info "Kadili SSTP Connected OK"';
        }

        // No VPN - just enable API
        return '/ip service enable api;
/ip service set api port=8728;
/ip firewall filter add chain=input protocol=tcp dst-port=8728 action=accept comment="Kadili API";
:log info "Kadili API Enabled"';
    }
}
