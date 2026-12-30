<?php
if (!defined('DB_SERVER')) {
    require_once(__DIR__ . '/../initialize.php');
}

if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
if (!defined('MYSQLI_NUM')) define('MYSQLI_NUM', 2);
if (!defined('MYSQLI_BOTH')) define('MYSQLI_BOTH', 3);

/**
 * Mysqli-compatible result wrapper for Cloudflare D1 query responses.
 */
class D1Result
{
    private $rows = array();
    private $pos = 0;
    public $num_rows = 0;

    public function __construct(array $rows)
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc()
    {
        if ($this->pos >= $this->num_rows) {
            return null;
        }
        $row = $this->rows[$this->pos++];
        return is_array($row) ? $row : null;
    }

    public function fetch_row()
    {
        $assoc = $this->fetch_assoc();
        return $assoc !== null ? array_values($assoc) : null;
    }

    public function fetch_array($mode = MYSQLI_BOTH)
    {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $assoc;
        }
        if ($mode === MYSQLI_NUM) {
            return array_values($assoc);
        }
        $both = array();
        $i = 0;
        foreach ($assoc as $k => $v) {
            $both[$i++] = $v;
            $both[$k] = $v;
        }
        return $both;
    }

    public function fetch_all($mode = MYSQLI_NUM)
    {
        $out = array();
        while (($row = $this->fetch_array($mode)) !== null) {
            $out[] = $row;
        }
        return $out;
    }

    public function free()
    {
        $this->rows = array();
        $this->pos = 0;
        $this->num_rows = 0;
    }

    public function close()
    {
        $this->free();
    }
}

/**
 * Mysqli-compatible Cloudflare D1 HTTP REST API client.
 */
class D1Connection
{
    private $accountId;
    private $databaseId;
    private $apiToken;
    private $endpoint;
    private $ch = null;

    public $error = '';
    public $errno = 0;
    public $insert_id = 0;
    public $affected_rows = 0;
    public $connect_error = '';
    public $connect_errno = 0;

    public function __construct($accountId, $databaseId, $apiToken)
    {
        $this->accountId = trim((string)$accountId);
        $this->databaseId = trim((string)$databaseId);
        $this->apiToken = trim((string)$apiToken);
        $this->endpoint = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";

        if ($this->accountId === '' || $this->databaseId === '' || $this->apiToken === '') {
            $this->connect_error = 'Missing Cloudflare D1 credentials (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).';
            $this->connect_errno = 1;
        }
    }

    public function real_escape_string($str)
    {
        // Note: translateSql() also normalizes MySQL backslash escapes inside literals,
        // so doubling single quotes here is safe for direct SQLite queries.
        return str_replace("'", "''", (string)$str);
    }

    public function escape_string($str)
    {
        return $this->real_escape_string($str);
    }

    public function close()
    {
        if ($this->ch !== null && function_exists('curl_close')) {
            @curl_close($this->ch);
            $this->ch = null;
        }
        return true;
    }

    public function query($sql)
    {
        $this->error = '';
        $this->errno = 0;
        $this->affected_rows = 0;

        if ($this->connect_errno !== 0) {
            $this->error = $this->connect_error;
            $this->errno = $this->connect_errno;
            return false;
        }

        $translated = $this->translateSql($sql);
        $payload = json_encode(array('sql' => $translated));

        $rawResponse = $this->postJson($payload);
        if ($rawResponse === false) {
            return false;
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            $this->error = 'Invalid JSON response from Cloudflare D1 API.';
            $this->errno = 1;
            return false;
        }

        if (empty($decoded['success'])) {
            $messages = array();
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                foreach ($decoded['errors'] as $err) {
                    if (is_array($err) && isset($err['message'])) {
                        $messages[] = $err['message'];
                    }
                }
            }
            $this->error = !empty($messages) ? implode('; ', $messages) : 'Cloudflare D1 query failed.';
            $this->errno = 1;
            return false;
        }

        $firstResult = isset($decoded['result'][0]) && is_array($decoded['result'][0]) ? $decoded['result'][0] : array();
        if (isset($firstResult['success']) && $firstResult['success'] === false) {
            $this->error = isset($firstResult['error']) ? (string)$firstResult['error'] : 'Cloudflare D1 statement failed.';
            $this->errno = 1;
            return false;
        }

        $meta = isset($firstResult['meta']) && is_array($firstResult['meta']) ? $firstResult['meta'] : array();
        $this->affected_rows = isset($meta['changes']) ? (int)$meta['changes'] : 0;

        if (preg_match('/^\s*INSERT\b/i', $translated)) {
            $this->insert_id = isset($meta['last_row_id']) ? (int)$meta['last_row_id'] : 0;
        }

        if (preg_match('/^\s*(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $translated)) {
            $rows = isset($firstResult['results']) && is_array($firstResult['results']) ? $firstResult['results'] : array();
            return new D1Result($rows);
        }

        return true;
    }

    private function postJson($payload)
    {
        $headers = array(
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
        );

        if (function_exists('curl_init')) {
            if ($this->ch === null) {
                $this->ch = curl_init($this->endpoint);
            } else {
                curl_reset($this->ch);
                curl_setopt($this->ch, CURLOPT_URL, $this->endpoint);
            }
            curl_setopt($this->ch, CURLOPT_POST, true);
            curl_setopt($this->ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($this->ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($this->ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($this->ch, CURLOPT_CONNECTTIMEOUT, 10);

            $resp = curl_exec($this->ch);
            if ($resp === false) {
                $this->error = 'Cloudflare D1 HTTP error: ' . curl_error($this->ch);
                $this->errno = 1;
                return false;
            }
            return $resp;
        }

        $ctx = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $payload,
                'timeout' => 30,
                'ignore_errors' => true,
            ),
        ));
        $resp = @file_get_contents($this->endpoint, false, $ctx);
        if ($resp === false) {
            $this->error = 'Cloudflare D1 HTTP request failed.';
            $this->errno = 1;
            return false;
        }
        return $resp;
    }

    /**
     * Translates legacy MySQL SQL syntax used by the app into valid SQLite/D1 SQL.
     */
    public function translateSql($sql)
    {
        $sql = trim((string)$sql);

        // 1. Normalize MySQL backslash escapes inside single-quoted string literals to SQLite '' escaping
        $sql = $this->normalizeStringLiterals($sql);

        // 2. Convert MySQL "INSERT INTO table SET col1=val1, col2=val2" to SQLite VALUES syntax
        $sql = $this->convertInsertSet($sql);

        // 3. Convert MySQL functions to SQLite equivalents (outside string literals)
        $sql = $this->replaceOutsideStrings($sql, function ($segment) {
            $segment = preg_replace('/\border\s+by\s+rand\s*\(\s*\)/i', 'ORDER BY RANDOM()', $segment);
            $segment = preg_replace('/\bnow\s*\(\s*\)/i', "datetime('now')", $segment);
            $segment = preg_replace('/\bcurdate\s*\(\s*\)/i', "date('now')", $segment);
            return $segment;
        });

        // 4. Convert UNIX_TIMESTAMP(expr) -> CAST(strftime('%s', expr) AS INTEGER)
        $sql = $this->replaceFunctionCall($sql, 'unix_timestamp', function ($args) {
            $expr = isset($args[0]) && trim($args[0]) !== '' ? trim($args[0]) : "'now'";
            return "CAST(strftime('%s', {$expr}) AS INTEGER)";
        });

        // 5. Convert CONCAT(a, b, ...) -> (COALESCE(a,'') || COALESCE(b,''))
        $sql = $this->replaceFunctionCall($sql, 'concat', function ($args) {
            $parts = array();
            foreach ($args as $arg) {
                $parts[] = "COALESCE(" . trim($arg) . ", '')";
            }
            return '(' . implode(' || ', $parts) . ')';
        });

        // 6. Evaluate any literal MD5('...') calls in PHP
        $sql = $this->replaceFunctionCall($sql, 'md5', function ($args) {
            if (count($args) === 1) {
                $arg = trim($args[0]);
                if (strlen($arg) >= 2 && $arg[0] === "'" && $arg[strlen($arg) - 1] === "'") {
                    $inner = str_replace("''", "'", substr($arg, 1, -1));
                    return "'" . md5($inner) . "'";
                }
            }
            return 'md5(' . implode(',', $args) . ')';
        });

        return $sql;
    }

    private function normalizeStringLiterals($sql)
    {
        $len = strlen($sql);
        $out = '';
        $i = 0;

        while ($i < $len) {
            $ch = $sql[$i];
            if ($ch === "'") {
                $out .= "'";
                $i++;
                while ($i < $len) {
                    $c = $sql[$i];
                    if ($c === "'" && $i + 1 < $len && $sql[$i + 1] === "'") {
                        $out .= "''";
                        $i += 2;
                        continue;
                    }
                    if ($c === "'") {
                        $out .= "'";
                        $i++;
                        break;
                    }
                    if ($c === '\\' && $i + 1 < $len) {
                        $next = $sql[$i + 1];
                        if ($next === "'") {
                            $out .= "''";
                            $i += 2;
                            continue;
                        }
                        if ($next === '"') {
                            $out .= '"';
                            $i += 2;
                            continue;
                        }
                        if ($next === '\\') {
                            $out .= '\\';
                            $i += 2;
                            continue;
                        }
                        if ($next === 'n') {
                            $out .= "\n";
                            $i += 2;
                            continue;
                        }
                        if ($next === 'r') {
                            $out .= "\r";
                            $i += 2;
                            continue;
                        }
                        if ($next === 't') {
                            $out .= "\t";
                            $i += 2;
                            continue;
                        }
                        if ($next === '0') {
                            $i += 2;
                            continue;
                        }
                    }
                    $out .= $c;
                    $i++;
                }
                continue;
            }
            $out .= $ch;
            $i++;
        }

        return $out;
    }

    private function convertInsertSet($sql)
    {
        if (!preg_match('/^\s*INSERT\s+INTO\s+(`?[A-Za-z0-9_]+`?)\s+SET\s+(.*)$/is', $sql, $matches)) {
            return $sql;
        }

        $table = $matches[1];
        $assignmentsRaw = rtrim(trim($matches[2]), ';');
        $assignments = $this->splitTopLevelCommas($assignmentsRaw);

        $cols = array();
        $vals = array();
        foreach ($assignments as $assign) {
            $eqPos = $this->findTopLevelEquals($assign);
            if ($eqPos === false) {
                return $sql;
            }
            $col = trim(substr($assign, 0, $eqPos));
            $val = trim(substr($assign, $eqPos + 1));
            $cols[] = $col;
            $vals[] = $val;
        }

        if (empty($cols)) {
            return $sql;
        }

        return 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ')';
    }

    private function splitTopLevelCommas($str)
    {
        $parts = array();
        $len = strlen($str);
        $depth = 0;
        $inSingle = false;
        $inBacktick = false;
        $start = 0;

        for ($i = 0; $i < $len; $i++) {
            $c = $str[$i];
            if ($inSingle) {
                if ($c === "'" && $i + 1 < $len && $str[$i + 1] === "'") {
                    $i++;
                } elseif ($c === "'") {
                    $inSingle = false;
                }
                continue;
            }
            if ($inBacktick) {
                if ($c === '`') {
                    $inBacktick = false;
                }
                continue;
            }
            if ($c === "'") {
                $inSingle = true;
            } elseif ($c === '`') {
                $inBacktick = true;
            } elseif ($c === '(') {
                $depth++;
            } elseif ($c === ')') {
                if ($depth > 0) {
                    $depth--;
                }
            } elseif ($c === ',' && $depth === 0) {
                $parts[] = substr($str, $start, $i - $start);
                $start = $i + 1;
            }
        }
        $parts[] = substr($str, $start);
        return $parts;
    }

    private function findTopLevelEquals($str)
    {
        $len = strlen($str);
        $inSingle = false;
        $inBacktick = false;
        $depth = 0;

        for ($i = 0; $i < $len; $i++) {
            $c = $str[$i];
            if ($inSingle) {
                if ($c === "'" && $i + 1 < $len && $str[$i + 1] === "'") {
                    $i++;
                } elseif ($c === "'") {
                    $inSingle = false;
                }
                continue;
            }
            if ($inBacktick) {
                if ($c === '`') {
                    $inBacktick = false;
                }
                continue;
            }
            if ($c === "'") {
                $inSingle = true;
            } elseif ($c === '`') {
                $inBacktick = true;
            } elseif ($c === '(') {
                $depth++;
            } elseif ($c === ')') {
                if ($depth > 0) {
                    $depth--;
                }
            } elseif ($c === '=' && $depth === 0) {
                return $i;
            }
        }
        return false;
    }

    private function replaceOutsideStrings($sql, callable $transform)
    {
        $len = strlen($sql);
        $out = '';
        $buf = '';
        $i = 0;

        while ($i < $len) {
            if ($sql[$i] === "'") {
                if ($buf !== '') {
                    $out .= $transform($buf);
                    $buf = '';
                }
                $start = $i;
                $i++;
                while ($i < $len) {
                    if ($sql[$i] === "'" && $i + 1 < $len && $sql[$i + 1] === "'") {
                        $i += 2;
                        continue;
                    }
                    if ($sql[$i] === "'") {
                        $i++;
                        break;
                    }
                    $i++;
                }
                $out .= substr($sql, $start, $i - $start);
                continue;
            }
            $buf .= $sql[$i];
            $i++;
        }
        if ($buf !== '') {
            $out .= $transform($buf);
        }
        return $out;
    }

    private function replaceFunctionCall($sql, $funcName, callable $replacer)
    {
        $len = strlen($sql);
        $funcLen = strlen($funcName);
        $out = '';
        $i = 0;
        $inSingle = false;
        $inBacktick = false;

        while ($i < $len) {
            $c = $sql[$i];
            if ($inSingle) {
                $out .= $c;
                if ($c === "'" && $i + 1 < $len && $sql[$i + 1] === "'") {
                    $out .= "'";
                    $i += 2;
                    continue;
                }
                if ($c === "'") {
                    $inSingle = false;
                }
                $i++;
                continue;
            }
            if ($inBacktick) {
                $out .= $c;
                if ($c === '`') {
                    $inBacktick = false;
                }
                $i++;
                continue;
            }
            if ($c === "'") {
                $inSingle = true;
                $out .= $c;
                $i++;
                continue;
            }
            if ($c === '`') {
                $inBacktick = true;
                $out .= $c;
                $i++;
                continue;
            }

            $prevIsIdent = ($i > 0) && (ctype_alnum($sql[$i - 1]) || $sql[$i - 1] === '_');
            if (!$prevIsIdent && $i + $funcLen < $len && strcasecmp(substr($sql, $i, $funcLen), $funcName) === 0) {
                $j = $i + $funcLen;
                while ($j < $len && ctype_space($sql[$j])) {
                    $j++;
                }
                if ($j < $len && $sql[$j] === '(') {
                    $depth = 1;
                    $k = $j + 1;
                    $innerSingle = false;
                    $innerBacktick = false;
                    while ($k < $len && $depth > 0) {
                        $kc = $sql[$k];
                        if ($innerSingle) {
                            if ($kc === "'" && $k + 1 < $len && $sql[$k + 1] === "'") {
                                $k += 2;
                                continue;
                            }
                            if ($kc === "'") {
                                $innerSingle = false;
                            }
                        } elseif ($innerBacktick) {
                            if ($kc === '`') {
                                $innerBacktick = false;
                            }
                        } elseif ($kc === "'") {
                            $innerSingle = true;
                        } elseif ($kc === '`') {
                            $innerBacktick = true;
                        } elseif ($kc === '(') {
                            $depth++;
                        } elseif ($kc === ')') {
                            $depth--;
                        }
                        $k++;
                    }
                    if ($depth === 0) {
                        $inner = substr($sql, $j + 1, ($k - 1) - ($j + 1));
                        $args = $this->splitTopLevelCommas($inner);
                        $out .= $replacer($args);
                        $i = $k;
                        continue;
                    }
                }
            }

            $out .= $c;
            $i++;
        }

        return $out;
    }
}

class DBConnection
{
    private $host = DB_SERVER;
    private $username = DB_USERNAME;
    private $password = DB_PASSWORD;
    private $database = DB_NAME;

    public $conn;

    public function __construct()
    {
        if (!isset($this->conn)) {
            if (defined('DB_DRIVER') && DB_DRIVER === 'd1') {
                $this->conn = new D1Connection(CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN);
                if ($this->conn->connect_errno !== 0) {
                    echo 'Cannot connect to Cloudflare D1 database: ' . htmlspecialchars($this->conn->connect_error);
                    exit;
                }
            } else {
                $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
                if (!$this->conn || $this->conn->connect_error) {
                    echo 'Cannot connect to database server';
                    exit;
                }
            }
        }
    }

    public function __destruct()
    {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
?>
