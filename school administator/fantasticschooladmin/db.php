<?php

	/*
		Cloudflare D1 Database Driver for Fantastic School Admin
		Supports Cloudflare D1 HTTP REST API (SQLite) as well as mysqli/mysql fallback.
	*/

	// Respect Render / reverse-proxy HTTPS header so redirect() uses https://
	if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
		$_SERVER['HTTPS'] = 'on';
	}

	// Load .env if present (for local development or non-injected env vars)
	(function() {
		$envPaths = array(
			__DIR__ . '/.env',
			dirname(__DIR__) . '/.env',
			dirname(dirname(__DIR__)) . '/.env'
		);
		foreach ($envPaths as $envPath) {
			if (is_file($envPath) && is_readable($envPath)) {
				$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
				if ($lines !== false) {
					foreach ($lines as $line) {
						$line = trim($line);
						if ($line === '' || $line[0] === '#') continue;
						$pos = strpos($line, '=');
						if ($pos === false) continue;
						$key = trim(substr($line, 0, $pos));
						$val = trim(substr($line, $pos + 1));
						if (strlen($val) >= 2 && (($val[0] === '"' && $val[strlen($val)-1] === '"') || ($val[0] === "'" && $val[strlen($val)-1] === "'"))) {
							$val = substr($val, 1, -1);
						}
						if ($key !== '' && getenv($key) === false) {
							putenv("$key=$val");
							$_ENV[$key] = $val;
							$_SERVER[$key] = $val;
						}
					}
				}
				break;
			}
		}
	})();

	if (!defined('DATABASE')) {
		if (getenv('CF_DATABASE_ID') || getenv('CF_API_TOKEN')) {
			define('DATABASE', 'd1');
		} elseif (function_exists('mysqli_connect')) {
			define('DATABASE', 'mysqli');
		} else {
			define('DATABASE', 'mysql');
		}
	}

	define('mysql_charset', 'utf8');

	class D1Link {
		public $accountId;
		public $databaseId;
		public $apiToken;
		public $lastInsertId = 0;
		public $affectedRows = 0;
		public $lastErrno = 0;
		public $lastError = '';
		public $ch = null;

		public function __construct($accountId, $databaseId, $apiToken) {
			$this->accountId = $accountId;
			$this->databaseId = $databaseId;
			$this->apiToken = $apiToken;
		}
	}

	class D1Result implements IteratorAggregate {
		public $rows = array();
		public $columns = array();
		public $cursor = 0;
		public $numRows = 0;

		public function __construct($rows = array()) {
			$this->rows = is_array($rows) ? array_values($rows) : array();
			$this->numRows = count($this->rows);
			if ($this->numRows > 0 && is_array($this->rows[0])) {
				$this->columns = array_keys($this->rows[0]);
			}
		}

		#[\ReturnTypeWillChange]
		public function getIterator() {
			return new ArrayIterator($this->rows);
		}
	}

	function d1_translate_sql($sql) {
		$trimmed = trim($sql);

		// Handle SHOW TABLES [LIKE 'pattern']
		if (preg_match('/^SHOW\s+TABLES(?:\s+LIKE\s+\'([^\']*)\')?\s*;?$/i', $trimmed, $m)) {
			$like = isset($m[1]) ? " AND name LIKE '" . str_replace("'", "''", $m[1]) . "'" : '';
			return "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name NOT LIKE '_cf_%'{$like} ORDER BY name";
		}

		// Handle SHOW COLUMNS FROM `table` [LIKE 'col'] -> handled specially in d1_execute_show_columns
		// Convert lcase( / ucase( -> LOWER( / UPPER(
		$sql = preg_replace('/\blcase\s*\(/i', 'LOWER(', $sql);
		$sql = preg_replace('/\bucase\s*\(/i', 'UPPER(', $sql);

		// Convert date_format(expr, fmt) -> strftime(fmt, expr)
		$sql = d1_rewrite_date_format($sql);

		// Convert MySQL IF(cond, t, f) -> SQLite IIF(cond, t, f) (not IFNULL or IF NOT EXISTS)
		$sql = preg_replace('/\bIF\s*\(/i', 'IIF(', $sql);

		// Convert CHAR_LENGTH( -> LENGTH(
		$sql = preg_replace('/\bCHAR_LENGTH\s*\(/i', 'LENGTH(', $sql);

		// Convert LENGTH(...) || LENGTH(...) logical OR in AppGini autofill/view queries
		$sql = preg_replace('/\)\s*\|\|\s*(LENGTH\s*\()/i', ') OR $1', $sql);

		// Convert UNIX_TIMESTAMP(), NOW(), CURDATE()
		$sql = preg_replace('/\bUNIX_TIMESTAMP\s*\(\s*\)/i', "CAST(strftime('%s', 'now') AS INTEGER)", $sql);
		$sql = preg_replace('/\bNOW\s*\(\s*\)/i', "datetime('now')", $sql);
		$sql = preg_replace('/\bCURDATE\s*\(\s*\)/i', "date('now')", $sql);

		// Convert MySQL backslash-escaped single quotes \' to SQLite ''
		$sql = str_replace("\\'", "''", $sql);

		// Convert INSERT [IGNORE] INTO table SET col1=val1, col2=val2 -> INSERT [OR IGNORE] INTO table (col1, col2) VALUES (val1, val2)
		$sql = d1_rewrite_insert_set($sql);
		$sql = preg_replace('/\bINSERT\s+IGNORE\s+INTO\b/i', 'INSERT OR IGNORE INTO', $sql);

		// Strip MySQL table options if any DDL is executed
		$sql = preg_replace('/\s+ENGINE\s*=\s*\w+/i', '', $sql);
		$sql = preg_replace('/\s+(?:DEFAULT\s+)?CHARSET\s*=?\s*\w+/i', '', $sql);
		$sql = preg_replace('/\bint(?:\(\d+\))?\s+unsigned\s+NOT\s+NULL\s+auto_increment/i', 'INTEGER', $sql);
		$sql = preg_replace('/\bbigint(?:\(\d+\))?\s+unsigned\s+NOT\s+NULL\s+auto_increment/i', 'INTEGER', $sql);

		return $sql;
	}

	function d1_rewrite_insert_set($sql) {
		if (!preg_match('/^\s*INSERT\s+(IGNORE\s+)?INTO\s+(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+?)\s*;?\s*$/is', $sql, $m)) {
			return $sql;
		}
		$ignore = !empty($m[1]) ? 'OR IGNORE ' : '';
		$table = $m[2];
		$assignments = $m[3];

		$pairs = array();
		$len = strlen($assignments);
		$start = 0;
		$depth = 0;
		$inSingle = false;
		$inDouble = false;

		for ($i = 0; $i < $len; $i++) {
			$ch = $assignments[$i];
			$prev = ($i > 0) ? $assignments[$i - 1] : '';
			if ($ch === "'" && !$inDouble) {
				if ($inSingle && $i + 1 < $len && $assignments[$i + 1] === "'") {
					$i++; // skip SQLite escaped quote ''
					continue;
				}
				if ($prev !== '\\') $inSingle = !$inSingle;
			} elseif ($ch === '"' && !$inSingle && $prev !== '\\') {
				$inDouble = !$inDouble;
			} elseif (!$inSingle && !$inDouble) {
				if ($ch === '(') $depth++;
				elseif ($ch === ')') $depth--;
				elseif ($ch === ',' && $depth === 0) {
					$pairs[] = substr($assignments, $start, $i - $start);
					$start = $i + 1;
				}
			}
		}
		$pairs[] = substr($assignments, $start);

		$cols = array();
		$vals = array();
		foreach ($pairs as $pair) {
			$eqPos = strpos($pair, '=');
			if ($eqPos === false) return $sql;
			$cols[] = trim(substr($pair, 0, $eqPos));
			$vals[] = trim(substr($pair, $eqPos + 1));
		}

		return "INSERT {$ignore}INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
	}

	function d1_rewrite_date_format($sql) {
		$offset = 0;
		while (preg_match('/\bdate_format\s*\(/i', $sql, $match, PREG_OFFSET_CAPTURE, $offset)) {
			$funcStart = $match[0][1];
			$argsStart = $funcStart + strlen($match[0][0]);
			$len = strlen($sql);
			$depth = 1;
			$inSingle = false;
			$inDouble = false;
			$commaPos = -1;
			$endPos = -1;

			for ($i = $argsStart; $i < $len; $i++) {
				$ch = $sql[$i];
				$prev = ($i > 0) ? $sql[$i - 1] : '';
				if ($ch === "'" && !$inDouble && $prev !== '\\') {
					$inSingle = !$inSingle;
				} elseif ($ch === '"' && !$inSingle && $prev !== '\\') {
					$inDouble = !$inDouble;
				} elseif (!$inSingle && !$inDouble) {
					if ($ch === '(') {
						$depth++;
					} elseif ($ch === ')') {
						$depth--;
						if ($depth === 0) {
							$endPos = $i;
							break;
						}
					} elseif ($ch === ',' && $depth === 1 && $commaPos === -1) {
						$commaPos = $i;
					}
				}
			}

			if ($endPos !== -1 && $commaPos !== -1) {
				$arg1 = trim(substr($sql, $argsStart, $commaPos - $argsStart));
				$arg2 = trim(substr($sql, $commaPos + 1, $endPos - $commaPos - 1));
				// Map MySQL %i (minutes) -> %M, %s -> %S if needed
				$arg2 = str_replace(array('%i', '%s'), array('%M', '%S'), $arg2);
				$replacement = "strftime($arg2, $arg1)";
				$sql = substr($sql, 0, $funcStart) . $replacement . substr($sql, $endPos + 1);
				$offset = $funcStart + strlen($replacement);
			} else {
				$offset = $argsStart;
			}
		}
		return $sql;
	}

	function d1_http_query($link, $sql) {
		static $selectCache = array();

		if (!$link instanceof D1Link) {
			return false;
		}
		if (!function_exists('curl_init')) {
			$link->lastErrno = 500;
			$link->lastError = 'PHP cURL extension is required for Cloudflare D1.';
			return false;
		}

		$isRead = (bool)preg_match('/^\s*(SELECT|PRAGMA)\b/i', $sql);
		if ($isRead) {
			if (isset($selectCache[$sql])) {
				$link->lastErrno = 0;
				$link->lastError = '';
				return new D1Result($selectCache[$sql]);
			}
		} else {
			$selectCache = array();
		}

		$url = "https://api.cloudflare.com/client/v4/accounts/{$link->accountId}/d1/database/{$link->databaseId}/query";
		$payload = json_encode(array('sql' => $sql));

		if ($link->ch === null) {
			$link->ch = curl_init();
		}
		$ch = $link->ch;
		$opts = array(
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $payload,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTPHEADER => array(
				'Authorization: Bearer ' . $link->apiToken,
				'Content-Type: application/json'
			)
		);
		if (defined('CURL_HTTP_VERSION_2_0')) {
			$opts[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_2_0;
		}
		curl_setopt_array($ch, $opts);

		$response = curl_exec($ch);
		if ($response === false) {
			$link->lastErrno = curl_errno($ch) ?: 1;
			$link->lastError = 'D1 cURL error: ' . curl_error($ch);
			return false;
		}

		$data = json_decode($response, true);
		if (!is_array($data) || empty($data['success'])) {
			$errMsg = 'Cloudflare D1 query failed';
			$errCode = 1;
			if (!empty($data['errors'][0]['message'])) {
				$errMsg = $data['errors'][0]['message'];
			}
			if (!empty($data['errors'][0]['code'])) {
				$errCode = (int)$data['errors'][0]['code'];
			}
			$link->lastErrno = $errCode;
			$link->lastError = $errMsg;
			return false;
		}

		$link->lastErrno = 0;
		$link->lastError = '';

		$firstResult = isset($data['result'][0]) ? $data['result'][0] : array();
		$meta = isset($firstResult['meta']) ? $firstResult['meta'] : array();
		if (isset($meta['last_row_id'])) {
			$link->lastInsertId = (int)$meta['last_row_id'];
		}
		if (isset($meta['changes'])) {
			$link->affectedRows = (int)$meta['changes'];
		}

		$rows = isset($firstResult['results']) && is_array($firstResult['results']) ? $firstResult['results'] : array();
		if ($isRead) {
			$selectCache[$sql] = $rows;
		}
		return new D1Result($rows);
	}

	function db_link($link = NULL) {
		static $db_link;
		if ($link !== NULL) $db_link = $link;
		return $db_link;
	}

	function db_close($link = NULL) {
		if (!$link) $link = db_link();
		db_link(false);
		switch (DATABASE) {
			case 'd1':
				if ($link instanceof D1Link && $link->ch !== null) {
					curl_close($link->ch);
					$link->ch = null;
				}
				return true;
			case 'mysql':
				return mysql_close($link);
			case 'mysqli':
				return mysqli_close($link);
		}
	}

	function db_select_db($dbname, $link = NULL) {
		if (!$link) $link = db_link();
		switch (DATABASE) {
			case 'd1':
				return ($link instanceof D1Link);
			case 'mysql':
				return mysql_select_db($dbname, $link);
			case 'mysqli':
				return mysqli_select_db($link, $dbname);
		}
	}

	function db_fetch_array($res) {
		switch (DATABASE) {
			case 'd1':
				if (!($res instanceof D1Result) || $res->cursor >= $res->numRows) return false;
				$assoc = $res->rows[$res->cursor++];
				$both = $assoc;
				$i = 0;
				foreach ($assoc as $v) {
					$both[$i++] = $v;
				}
				return $both;
			case 'mysql':
				return @mysql_fetch_array($res);
			case 'mysqli':
				return @mysqli_fetch_array($res, MYSQLI_BOTH);
		}
	}

	function db_fetch_assoc($res) {
		switch (DATABASE) {
			case 'd1':
				if (!($res instanceof D1Result) || $res->cursor >= $res->numRows) return false;
				return $res->rows[$res->cursor++];
			case 'mysql':
				return @mysql_fetch_assoc($res);
			case 'mysqli':
				return @mysqli_fetch_assoc($res);
		}
	}

	function db_fetch_row($res) {
		switch (DATABASE) {
			case 'd1':
				if (!($res instanceof D1Result) || $res->cursor >= $res->numRows) return false;
				return array_values($res->rows[$res->cursor++]);
			case 'mysql':
				return @mysql_fetch_row($res);
			case 'mysqli':
				return @mysqli_fetch_row($res);
		}
	}

	function db_num_fields($res) {
		switch (DATABASE) {
			case 'd1':
				if (!($res instanceof D1Result)) return 0;
				return count($res->columns);
			case 'mysql':
				return @mysql_num_fields($res);
			case 'mysqli':
				return @mysqli_num_fields($res);
		}
	}

	function db_num_rows($res) {
		switch (DATABASE) {
			case 'd1':
				if (!($res instanceof D1Result)) return 0;
				return $res->numRows;
			case 'mysql':
				return @mysql_num_rows($res);
			case 'mysqli':
				return @mysqli_num_rows($res);
		}
	}

	function db_affected_rows($link = NULL) {
		if (!$link) $link = db_link();
		switch (DATABASE) {
			case 'd1':
				return ($link instanceof D1Link) ? $link->affectedRows : 0;
			case 'mysql':
				return mysql_affected_rows($link);
			case 'mysqli':
				return mysqli_affected_rows($link);
		}
	}

	function db_query($query, $link = NULL) {
		if (!$link) $link = db_link();
		switch (DATABASE) {
			case 'd1':
				if (!($link instanceof D1Link)) return false;
				$trimmed = trim($query);
				// Special handling for SHOW COLUMNS FROM `table` [LIKE 'col']
				if (preg_match('/^SHOW\s+COLUMNS\s+FROM\s+`?([a-zA-Z0-9_]+)`?(?:\s+LIKE\s+\'([^\']*)\')?\s*;?$/i', $trimmed, $m)) {
					$table = $m[1];
					$like = isset($m[2]) ? $m[2] : null;
					$pragmaRes = d1_http_query($link, "PRAGMA table_info(`{$table}`)");
					if ($pragmaRes === false) return false;
					$out = array();
					foreach ($pragmaRes->rows as $col) {
						$colName = isset($col['name']) ? $col['name'] : '';
						if ($like !== null) {
							$regex = '/^' . str_replace(array('%', '_'), array('.*', '.'), preg_quote($like, '/')) . '$/i';
							if (!preg_match($regex, $colName)) continue;
						}
						$out[] = array(
							'Field' => $colName,
							'Type' => isset($col['type']) ? $col['type'] : 'TEXT',
							'Null' => !empty($col['notnull']) ? 'NO' : 'YES',
							'Key' => !empty($col['pk']) ? 'PRI' : '',
							'Default' => isset($col['dflt_value']) ? $col['dflt_value'] : null,
							'Extra' => ''
						);
					}
					return new D1Result($out);
				}

				$translated = d1_translate_sql($query);
				return d1_http_query($link, $translated);
			case 'mysql':
				return @mysql_query($query, $link);
			case 'mysqli':
				return @mysqli_query($link, $query);
		}
	}

	function db_insert_id($link = NULL) {
		if (!$link) $link = db_link();
		switch (DATABASE) {
			case 'd1':
				return ($link instanceof D1Link) ? $link->lastInsertId : 0;
			case 'mysql':
				return mysql_insert_id($link);
			case 'mysqli':
				return mysqli_insert_id($link);
		}
	}

	function db_field_name($res, $field_offset) {
		switch (DATABASE) {
			case 'd1':
				if (!($res instanceof D1Result) || !isset($res->columns[$field_offset])) return false;
				return $res->columns[$field_offset];
			case 'mysql':
				return @mysql_field_name($res, $field_offset);
			case 'mysqli':
				$fo = @mysqli_fetch_field_direct($res, $field_offset);
				if ($fo === false) return false;
				return $fo->name;
		}
	}

	function db_field_type($res, $field_offset) {
		switch (DATABASE) {
			case 'd1':
				if (!($res instanceof D1Result) || !isset($res->columns[$field_offset])) return false;
				return 'string';
			case 'mysql':
				return @mysql_field_type($res, $field_offset);
			case 'mysqli':
				$fo = @mysqli_fetch_field_direct($res, $field_offset);
				if ($fo === false) return false;
				return $fo->type;
		}
	}

	function db_escape($str = NULL, $link = NULL) {
		if (!$link) $link = db_link();
		switch (DATABASE) {
			case 'd1':
				if ($str === NULL) return '';
				$str = (string)$str;
				$str = str_replace("\0", '', $str);
				return str_replace("'", "''", $str);
			case 'mysql':
				if (function_exists('mysql_real_escape_string')) return mysql_real_escape_string($str, $link);
				return mysql_escape_string($str);
			case 'mysqli':
				return mysqli_real_escape_string($link, $str);
		}
	}

	function db_connect($host = NULL, $username = NULL, $passwd = NULL, $dbname = NULL, $port = NULL, $socket = NULL) {
		switch (DATABASE) {
			case 'd1':
				$accountId = getenv('CF_ACCOUNT_ID');
				$databaseId = getenv('CF_DATABASE_ID');
				$apiToken = getenv('CF_API_TOKEN');
				if (!$accountId || !$databaseId || !$apiToken) {
					return false;
				}
				$link = new D1Link($accountId, $databaseId, $apiToken);
				db_link($link);
				return $link;
			case 'mysql':
				if ($host === NULL) $host = ini_get("mysql.default_host");
				if ($username === NULL) $username = ini_get("mysql.default_user");
				if ($passwd === NULL) $passwd = ini_get("mysql.default_password");
				$link = mysql_connect($host, $username, $passwd);
				if (!$link) return false;
				db_link($link);
				@mysql_query("SET NAMES '" . mysql_charset . "'");
				if ($dbname) { if (!mysql_select_db($dbname, $link)) return false; }
				return $link;
			case 'mysqli':
				if ($host === NULL) $host = ini_get("mysqli.default_host");
				if ($username === NULL) $username = ini_get("mysqli.default_user");
				if ($passwd === NULL) $passwd = ini_get("mysqli.default_pw");
				if ($dbname === NULL) $dbname = "";
				if ($port === NULL) $port = ini_get("mysqli.default_port");
				if ($socket === NULL) $socket = ini_get("mysqli.default_socket");
				$link = mysqli_connect($host, $username, $passwd, $dbname, $port, $socket);
				if (!$link) return false;
				db_link($link);
				mysqli_set_charset($link, mysql_charset);
				return $link;
		}
	}

	function db_errno($link = NULL, $mysqli_connect = false) {
		if (!$link) $link = db_link();
		switch (DATABASE) {
			case 'd1':
				return ($link instanceof D1Link) ? $link->lastErrno : 1;
			case 'mysql':
				return mysql_errno($link);
			case 'mysqli':
				if ($mysqli_connect) return mysqli_connect_errno();
				return mysqli_errno($link);
		}
	}

	function db_error($link = NULL, $mysqli_connect = false) {
		if (!$link) $link = db_link();
		switch (DATABASE) {
			case 'd1':
				if ($link instanceof D1Link) return $link->lastError;
				return 'Cloudflare D1 credentials (CF_ACCOUNT_ID, CF_DATABASE_ID, CF_API_TOKEN) are missing.';
			case 'mysql':
				return mysql_error($link);
			case 'mysqli':
				if ($mysqli_connect) return mysqli_connect_error();
				return mysqli_error($link);
		}
	}
