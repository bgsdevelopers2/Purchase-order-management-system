<?php
if(!defined('DB_SERVER')){
    require_once(__DIR__ . "/../initialize.php");
}

class D1Result {
    private $rows;
    private $position = 0;
    public $num_rows = 0;

    public function __construct(array $rows = []) {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc() {
        if ($this->position >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->position++];
    }

    public function fetch_array($mode = MYSQLI_BOTH) {
        $row = $this->fetch_assoc();
        if ($row === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $row;
        }
        $num = array_values($row);
        if ($mode === MYSQLI_NUM) {
            return $num;
        }
        return array_merge($num, $row);
    }

    public function fetch_row() {
        return $this->fetch_array(MYSQLI_NUM);
    }

    public function free() {
        $this->rows = [];
        $this->num_rows = 0;
    }

    public function free_result() {
        $this->free();
    }
}

class D1Client {
    private $accountId;
    private $databaseId;
    private $apiToken;
    public $error = '';
    public $errno = 0;
    public $insert_id = 0;
    public $affected_rows = 0;

    public function __construct($accountId, $databaseId, $apiToken) {
        $this->accountId = $accountId;
        $this->databaseId = $databaseId;
        $this->apiToken = $apiToken;
    }

    public function real_escape_string($str) {
        return str_replace("'", "''", (string)$str);
    }

    public function escape_string($str) {
        return $this->real_escape_string($str);
    }

    public function close() {
        return true;
    }

    public function query($sql) {
        $this->error = '';
        $this->errno = 0;
        $this->insert_id = 0;
        $this->affected_rows = 0;

        $translatedSql = $this->translateSql($sql);

        $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";
        $payload = json_encode(['sql' => $translatedSql]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$this->apiToken}",
                "Content-Type: application/json"
            ],
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $curlErr) {
            $this->error = "Cloudflare D1 request failed: " . $curlErr;
            $this->errno = 1;
            return false;
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data['success'])) {
            $msg = 'Cloudflare D1 query error';
            if (!empty($data['errors'][0]['message'])) {
                $msg = $data['errors'][0]['message'];
            } elseif ($httpCode >= 400) {
                $msg = "HTTP {$httpCode}: {$response}";
            }
            $this->error = $msg;
            $this->errno = $data['errors'][0]['code'] ?? $httpCode;
            return false;
        }

        $firstResult = $data['result'][0] ?? [];
        $meta = $firstResult['meta'] ?? [];
        $this->insert_id = isset($meta['last_row_id']) ? (int)$meta['last_row_id'] : 0;
        $this->affected_rows = isset($meta['changes']) ? (int)$meta['changes'] : 0;

        if (preg_match('/^\s*(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $translatedSql)) {
            $rows = $firstResult['results'] ?? [];
            return new D1Result($rows);
        }

        return true;
    }

    private function translateSql($sql) {
        $sql = trim($sql);

        // Convert MySQL backslash escapes inside single-quoted string literals to SQLite doubled quotes
        $sql = $this->convertBackslashEscapes($sql);

        // Convert MySQL `INSERT INTO table SET col1=val1, col2=val2` to `INSERT INTO table (col1, col2) VALUES (val1, val2)`
        if (preg_match('/^INSERT\s+INTO\s+(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+)$/is', $sql, $matches)) {
            $table = $matches[1];
            $assignments = $this->splitOutsideQuotes($matches[2], ',');
            $cols = [];
            $vals = [];
            foreach ($assignments as $assign) {
                $parts = $this->splitOutsideQuotes($assign, '=', 2);
                if (count($parts) === 2) {
                    $cols[] = trim($parts[0]);
                    $vals[] = trim($parts[1]);
                }
            }
            if (!empty($cols)) {
                $sql = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
            }
        }

        // Convert unix_timestamp(expr) -> CAST(strftime('%s', expr) AS INTEGER)
        $sql = preg_replace('/\bunix_timestamp\s*\(([^)]+)\)/i', "CAST(strftime('%s', $1) AS INTEGER)", $sql);

        // Convert rand() -> random()
        $sql = preg_replace('/\brand\s*\(\s*\)/i', 'random()', $sql);

        // Convert md5('literal') -> computed MD5 hex string
        $sql = preg_replace_callback('/\bmd5\s*\(\s*\'([^\']*)\'\s*\)/i', function ($m) {
            return "'" . md5($m[1]) . "'";
        }, $sql);

        return $sql;
    }

    private function convertBackslashEscapes($sql) {
        $len = strlen($sql);
        $out = '';
        $inSingle = false;
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($inSingle) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $next = $sql[$i + 1];
                    if ($next === "'") {
                        $out .= "''";
                        $i++;
                        continue;
                    } elseif ($next === '"' || $next === '\\') {
                        $out .= $next;
                        $i++;
                        continue;
                    }
                }
                if ($ch === "'") {
                    if ($i + 1 < $len && $sql[$i + 1] === "'") {
                        $out .= "''";
                        $i++;
                        continue;
                    }
                    $inSingle = false;
                }
                $out .= $ch;
            } else {
                if ($ch === "'") {
                    $inSingle = true;
                }
                $out .= $ch;
            }
        }
        return $out;
    }

    private function splitOutsideQuotes($str, $delimiter, $limit = 0) {
        $parts = [];
        $current = '';
        $inSingle = false;
        $inDouble = false;
        $len = strlen($str);

        for ($i = 0; $i < $len; $i++) {
            $ch = $str[$i];
            if ($ch === "'" && !$inDouble) {
                if ($inSingle && $i + 1 < $len && $str[$i + 1] === "'") {
                    $current .= "''";
                    $i++;
                    continue;
                }
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle) {
                $inDouble = !$inDouble;
            } elseif ($ch === $delimiter && !$inSingle && !$inDouble) {
                $parts[] = $current;
                $current = '';
                if ($limit > 0 && count($parts) === $limit - 1) {
                    $parts[] = substr($str, $i + 1);
                    return $parts;
                }
                continue;
            }
            $current .= $ch;
        }
        $parts[] = $current;
        return $parts;
    }
}

class DBConnection {
    private $host = DB_SERVER;
    private $username = DB_USERNAME;
    private $password = DB_PASSWORD;
    private $database = DB_NAME;

    public $conn;

    public function __construct() {
        if (!isset($this->conn)) {
            if (defined('D1_ACCOUNT_ID') && D1_ACCOUNT_ID !== '' &&
                defined('D1_DATABASE_ID') && D1_DATABASE_ID !== '' &&
                defined('D1_API_TOKEN') && D1_API_TOKEN !== '') {
                $this->conn = new D1Client(D1_ACCOUNT_ID, D1_DATABASE_ID, D1_API_TOKEN);
            } else {
                $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
                if (!$this->conn || $this->conn->connect_error) {
                    echo 'Cannot connect to database server';
                    exit;
                }
            }
        }
    }

    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
?>
