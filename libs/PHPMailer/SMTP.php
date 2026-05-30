<?php

/**
 * PHPMailer RFC821 SMTP email transport class.
 *
 * @see       https://github.com/PHPMailer/PHPMailer/
 * @author    Marcus Bointon (Synchro/coolbru) <phpmailer@synchromedia.co.uk>
 * @license   https://www.gnu.org/licenses/old-licenses/lgpl-2.1.html LGPL v2.1
 */

namespace PHPMailer\PHPMailer;

/**
 * PHPMailer RFC821 SMTP email transport class.
 * Implements RFC 821 SMTP commands and provides some utility methods for
 * sending mail to an SMTP server.
 */
class SMTP
{
    const VERSION        = '6.9.1';
    const LE             = "\r\n";
    const DEFAULT_PORT   = 25;
    const MAX_LINE_LENGTH = 998;
    const MAX_REPLY_LENGTH = 512;

    public $do_debug  = 0;
    public $Debugoutput = 'echo';
    public $do_verp   = false;
    public $Timeout   = 300;
    public $Timelimit = 300;
    protected $smtp_transaction_id_patterns = [
        'exim'     => '/[\d]{3} OK id=(.*)/',
        'sendmail' => '/[\d]{3} 2.0.0 (.*) Message/',
        'postfix'  => '/[\d]{3} 2.0.0 Ok: queued as (.*)/',
    ];
    protected $last_smtp_transaction_id;
    protected $smtp_conn;
    protected $error     = ['error' => '', 'detail' => '', 'smtp_code' => '', 'smtp_code_ex' => ''];
    protected $helo_rply = null;
    protected $server_caps = null;
    protected $last_reply = '';

    protected function edebug($str, $level = 0)
    {
        if ($level > $this->do_debug) {
            return;
        }
        if (is_callable($this->Debugoutput) && !in_array($this->Debugoutput, ['error_log', 'html', 'echo'])) {
            call_user_func($this->Debugoutput, $str, $level);
            return;
        }
        switch ($this->Debugoutput) {
            case 'error_log':
                error_log($str);
                break;
            case 'html':
                echo gmdate('Y-m-d H:i:s'), ' ', htmlentities($str, ENT_QUOTES, 'UTF-8'), "<br>\n";
                break;
            case 'echo':
            default:
                $str = preg_replace('/(\r\n|\r|\n)/m', "\n", $str);
                echo gmdate('Y-m-d H:i:s'), "\t", trim($str), "\n";
        }
    }

    public function connect($host, $port = null, $timeout = 30, $options = [])
    {
        static $streamok;
        if (is_null($streamok)) {
            $streamok = function_exists('stream_socket_client');
        }
        // PHP 8: count(null) is fatal — normalise to array
        if (!is_array($options)) {
            $options = [];
        }
        $this->setError('');
        if ($this->connected()) {
            $this->setError('Already connected to a server');
            return false;
        }
        if (empty($port)) {
            $port = static::DEFAULT_PORT;
        }
        $this->edebug("Connection: opening to $host:$port, timeout=$timeout, options=" . (!empty($options) ? var_export($options, true) : 'array()'), self::DEBUG_CONNECTION);
        if ($streamok) {
            // stream_context_create() requires ['wrappername' => ['option' => value]]
            // $options here is already the inner ssl array (e.g. ['verify_peer' => false])
            // so we must re-wrap it before passing to stream_context_create().
            $ctx_options = (!empty($options) && isset($options['ssl'])) ? $options : ['ssl' => $options ?: []];
            $socket_context = stream_context_create($ctx_options);
            set_error_handler([$this, 'errorHandler']);
            $this->smtp_conn = stream_socket_client($host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $socket_context);
            restore_error_handler();
        } else {
            $this->edebug('Connection: stream_socket_client not available, falling back to fsockopen', self::DEBUG_CONNECTION);
            set_error_handler([$this, 'errorHandler']);
            $this->smtp_conn = fsockopen($host, $port, $errno, $errstr, $timeout);
            restore_error_handler();
        }
        if (!is_resource($this->smtp_conn)) {
            $this->setError('Failed to connect to server', '', (string) $errno, $errstr);
            $this->edebug('SMTP ERROR: ' . $this->error['error'] . ": $errstr ($errno)", self::DEBUG_CLIENT);
            return false;
        }
        $this->edebug('Connection: opened', self::DEBUG_CONNECTION);
        stream_set_timeout($this->smtp_conn, $timeout, 0);
        $announce = $this->get_lines();
        $this->edebug('SERVER -> CLIENT: ' . $announce, self::DEBUG_SERVER);
        return true;
    }

    public function startTLS()
    {
        if (!$this->sendCommand('STARTTLS', 'STARTTLS', 220)) {
            return false;
        }
        $crypto_method = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto_method |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
            $crypto_method |= STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT;
        }
        set_error_handler([$this, 'errorHandler']);
        $crypto_ok = stream_socket_enable_crypto($this->smtp_conn, true, $crypto_method);
        restore_error_handler();
        return (bool) $crypto_ok;
    }

    public function authenticate($username, $password, $authtype = null, $OAuth = null)
    {
        if (!$this->server_caps) {
            $this->setError('Authentication is not allowed before HELO/EHLO');
            return false;
        }
        if (array_key_exists('EHLO', $this->server_caps)) {
            if (!array_key_exists('AUTH', $this->server_caps)) {
                $this->setError('Authentication is not allowed at this stage');
                return false;
            }
            $this->server_caps['AUTH'];
        }
        if (null === $authtype) {
            foreach (['CRAM-MD5', 'LOGIN', 'PLAIN', 'XOAUTH2'] as $method) {
                if (in_array($method, $this->server_caps['AUTH'])) {
                    $authtype = $method;
                    break;
                }
            }
            if (empty($authtype)) {
                $this->setError('No supported authentication methods found');
                return false;
            }
            $this->edebug('Auth method selected: ' . $authtype, self::DEBUG_LOWLEVEL);
        }
        if (!in_array($authtype, ['LOGIN', 'PLAIN', 'NTLM', 'CRAM-MD5', 'XOAUTH2'])) {
            $this->setError("Unknown authentication mechanism: $authtype");
            return false;
        }
        switch ($authtype) {
            case 'PLAIN':
                if (!$this->sendCommand('AUTH', 'AUTH PLAIN ' . base64_encode("\0" . $username . "\0" . $password), 235)) {
                    return false;
                }
                break;
            case 'LOGIN':
                if (!$this->sendCommand('AUTH', 'AUTH LOGIN', 334)) {
                    return false;
                }
                if (!$this->sendCommand('Username', base64_encode($username), 334)) {
                    return false;
                }
                if (!$this->sendCommand('Password', base64_encode($password), 235)) {
                    return false;
                }
                break;
            case 'CRAM-MD5':
                if (!$this->sendCommand('AUTH CRAM-MD5', 'AUTH CRAM-MD5', 334)) {
                    return false;
                }
                $challenge = base64_decode(substr($this->last_reply, 4));
                $response  = $username . ' ' . $this->hmac($challenge, $password);
                if (!$this->sendCommand('Username', base64_encode($response), 235)) {
                    return false;
                }
                break;
            case 'XOAUTH2':
                if (null !== $OAuth) {
                    $oauth = $OAuth->getOauth64();
                } else {
                    $oauth = base64_encode('user=' . $username . "\001auth=Bearer " . $password . "\001\001");
                }
                if (!$this->sendCommand('AUTH', 'AUTH XOAUTH2 ' . $oauth, 235)) {
                    return false;
                }
                break;
        }
        return true;
    }

    protected function hmac($data, $key)
    {
        if (function_exists('hash_hmac')) {
            return hash_hmac('md5', $data, $key);
        }
        $bytelen = 64;
        if (strlen($key) > $bytelen) {
            $key = pack('H*', md5($key));
        }
        $key    = str_pad($key, $bytelen, chr(0x00));
        $ipad   = str_pad('', $bytelen, chr(0x36));
        $opad   = str_pad('', $bytelen, chr(0x5c));
        $k_ipad = $key ^ $ipad;
        $k_opad = $key ^ $opad;
        return md5($k_opad . pack('H*', md5($k_ipad . $data)));
    }

    public function connected()
    {
        if (is_resource($this->smtp_conn)) {
            $sock_status = stream_get_meta_data($this->smtp_conn);
            if ($sock_status['eof']) {
                $this->edebug('SMTP NOTICE: EOF caught while checking if connected', self::DEBUG_CLIENT);
                $this->close();
                return false;
            }
            return true;
        }
        return false;
    }

    public function close()
    {
        $this->setError('');
        $this->server_caps = null;
        $this->helo_rply   = null;
        if (is_resource($this->smtp_conn)) {
            fclose($this->smtp_conn);
            $this->smtp_conn = null;
            $this->edebug('Connection: closed', self::DEBUG_CONNECTION);
        }
    }

    public function data($msg_data)
    {
        if (!$this->sendCommand('DATA', 'DATA', 354)) {
            return false;
        }
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $msg_data));
        $field = substr($lines[0], 0, strpos($lines[0], ':'));
        $in_headers = false;
        if (!empty($field) && strpos($field, ' ') === false) {
            $in_headers = true;
        }
        foreach ($lines as $line) {
            $lines_out = [];
            if ($in_headers && $line === '') {
                $in_headers = false;
            }
            while (isset($line[static::MAX_LINE_LENGTH])) {
                $pos = strrpos(substr($line, 0, static::MAX_LINE_LENGTH), ' ');
                if (!$pos) {
                    $pos = static::MAX_LINE_LENGTH - 1;
                    $lines_out[] = substr($line, 0, $pos);
                    $line = substr($line, $pos);
                } else {
                    $lines_out[] = substr($line, 0, $pos);
                    $line = substr($line, $pos + 1);
                }
                if ($in_headers) {
                    $line = "\t" . $line;
                }
            }
            $lines_out[] = $line;
            foreach ($lines_out as $line_out) {
                if (!empty($line_out) && '.' === $line_out[0]) {
                    $line_out = '.' . $line_out;
                }
                $this->client_send($line_out . static::LE, 'DATA');
            }
        }
        return $this->sendCommand('DATA END', '.', 250);
    }

    public function hello($host = '')
    {
        return (bool) ($this->sendHello('EHLO', $host) || $this->sendHello('HELO', $host));
    }

    protected function sendHello($hello, $host)
    {
        $noerror = $this->sendCommand($hello, $hello . ' ' . $host, 250);
        $this->helo_rply = $this->last_reply;
        if ($noerror) {
            $this->parseHelloFields($hello);
        } else {
            $this->server_caps = null;
        }
        return $noerror;
    }

    protected function parseHelloFields($type)
    {
        $this->server_caps = [];
        $lines = explode("\n", $this->helo_rply);
        foreach ($lines as $n => $s) {
            $s = trim(substr($s, 4));
            if (!$s) {
                continue;
            }
            $fields = explode(' ', $s);
            if ($fields) {
                if (!$n) {
                    $name = $type;
                    $fields = $fields[0];
                } else {
                    $name = array_shift($fields);
                    switch ($name) {
                        case 'SIZE':
                            $fields = ($fields ? $fields[0] : 0);
                            break;
                        case 'AUTH':
                            if (!is_array($fields)) {
                                $fields = [];
                            }
                            break;
                        default:
                            $fields = true;
                    }
                }
                $this->server_caps[$name] = $fields;
            }
        }
    }

    public function mail($from)
    {
        $useVerp = ($this->do_verp ? ' XVERP' : '');
        return $this->sendCommand('MAIL FROM', 'MAIL FROM:<' . $from . '>' . $useVerp, 250);
    }

    public function quit($close_on_error = true)
    {
        $noerror = $this->sendCommand('QUIT', 'QUIT', 221);
        $err = $this->error;
        if ($noerror || $close_on_error) {
            $this->close();
            $this->error = $err;
        }
        return $noerror;
    }

    public function recipient($address, $dsn = '')
    {
        if (empty($dsn)) {
            $rcpt = 'RCPT TO:<' . $address . '>';
        } else {
            $dsn_params = ' NOTIFY=';
            $notify = explode(',', $dsn);
            foreach ($notify as $param) {
                if (!in_array($param, ['NEVER', 'SUCCESS', 'FAILURE', 'DELAY'])) {
                    $this->setError('Illegal value ' . $param . ' in NOTIFY, removing from list');
                    $notify = array_diff($notify, [$param]);
                }
            }
            if (in_array('NEVER', $notify)) {
                $dsn_params .= 'NEVER';
            } else {
                $dsn_params .= implode(',', $notify);
            }
            $rcpt = 'RCPT TO:<' . $address . '>' . $dsn_params;
        }
        return $this->sendCommand('RCPT TO', $rcpt, [250, 251]);
    }

    public function reset()
    {
        return $this->sendCommand('RSET', 'RSET', 250);
    }

    public function sendCommand($command, $commandstring, $expect)
    {
        if (!$this->connected()) {
            $this->setError("Called $command without being connected");
            return false;
        }
        if (is_array($commandstring)) {
            foreach ($commandstring as $commandline) {
                $this->client_send($commandline . static::LE, $command);
            }
        } else {
            $this->client_send($commandstring . static::LE, $command);
        }
        $this->last_reply = $this->get_lines();
        $matches = [];
        if (preg_match('/^(\d{3})[ -](?:(\d\.\d+\.\d+) )?/', $this->last_reply, $matches)) {
            $code    = $matches[1];
            $code_ex = (count($matches) > 2 ? $matches[2] : null);
            if (!in_array($code, (array) $expect)) {
                $this->setError("$command command failed", '', $code, $code_ex, $this->last_reply);
                $this->edebug('SMTP ERROR: ' . $this->error['error'] . ': ' . $this->last_reply, self::DEBUG_CLIENT);
                return false;
            }
            if (null !== $code_ex) {
                $this->setLastTransactionID($code_ex);
            }
            $this->edebug('SERVER -> CLIENT: ' . $this->last_reply, self::DEBUG_SERVER);
            return true;
        }
        $this->setError("$command command failed", '', '', '', $this->last_reply);
        $this->edebug('SMTP ERROR: ' . $this->error['error'] . ': ' . $this->last_reply, self::DEBUG_CLIENT);
        return false;
    }

    public function xclient($name, $value)
    {
        return $this->sendCommand('XCLIENT', 'XCLIENT ' . $name . '=' . $value, [220, 250]);
    }

    public function client_send($data, $command = '')
    {
        $this->edebug('CLIENT -> SERVER: ' . $data, self::DEBUG_CLIENT);
        set_error_handler([$this, 'errorHandler']);
        $result = fwrite($this->smtp_conn, $data);
        restore_error_handler();
        return $result;
    }

    public function getError()
    {
        return $this->error;
    }

    public function getServerExt($name)
    {
        if (!$this->server_caps) {
            $this->setError('No HELO/EHLO was sent');
            return null;
        }
        if (!array_key_exists($name, $this->server_caps)) {
            if ('HELO' === $name) {
                return $this->server_caps;
            }
            return null;
        }
        return $this->server_caps[$name];
    }

    public function getLastReply()
    {
        return $this->last_reply;
    }

    protected function get_lines()
    {
        if (!is_resource($this->smtp_conn)) {
            return '';
        }
        $data    = '';
        $endtime = 0;
        stream_set_timeout($this->smtp_conn, $this->Timeout);
        if ($this->Timelimit > 0) {
            $endtime = time() + $this->Timelimit;
        }
        $selR = [$this->smtp_conn];
        $selW = null;
        while (is_resource($this->smtp_conn) && !feof($this->smtp_conn)) {
            set_error_handler([$this, 'errorHandler']);
            $n = stream_select($selR, $selW, $selW, $this->Timelimit);
            restore_error_handler();
            if ($n === false) {
                $message = $this->getError()['detail'];
                $this->edebug('SMTP -> get_lines(): select failed (' . $message . ')', self::DEBUG_LOWLEVEL);
                break;
            }
            if ($n === 0) {
                $this->edebug('SMTP -> get_lines(): select timed-out in (' . $this->Timelimit . ' sec)', self::DEBUG_LOWLEVEL);
                break;
            }
            set_error_handler([$this, 'errorHandler']);
            $str = fgets($this->smtp_conn, static::MAX_REPLY_LENGTH);
            restore_error_handler();
            $this->edebug('SMTP INBOUND: "' . trim($str) . '"', self::DEBUG_LOWLEVEL);
            $data .= $str;
            if (!isset($str[3]) || (isset($str[3]) && $str[3] === '-')) {
                $this->edebug('SMTP -> get_lines(): $str[3] is \'-\' flag, getting more lines...', self::DEBUG_LOWLEVEL);
                continue;
            }
            if (preg_match('/^[0-9]{3}[ ]/m', $str)) {
                break;
            }
            $info = stream_get_meta_data($this->smtp_conn);
            if ($info['timed_out']) {
                $this->edebug('SMTP -> get_lines(): stream timed-out', self::DEBUG_LOWLEVEL);
                break;
            }
            if ($endtime && time() > $endtime) {
                $this->edebug('SMTP -> get_lines(): timelimit reached (' . $this->Timelimit . ' sec)', self::DEBUG_LOWLEVEL);
                break;
            }
        }
        return $data;
    }

    public function setVerp($enabled = false)
    {
        $this->do_verp = $enabled;
    }

    public function getVerp()
    {
        return $this->do_verp;
    }

    protected function setError($message, $detail = '', $smtp_code = '', $smtp_code_ex = '', $raw = '')
    {
        $this->error = [
            'error'       => $message,
            'detail'      => $detail,
            'smtp_code'   => $smtp_code,
            'smtp_code_ex' => $smtp_code_ex,
            'raw'         => $raw,
        ];
    }

    public function setDebugOutput($method = 'echo')
    {
        $this->Debugoutput = $method;
    }

    public function getDebugOutput()
    {
        return $this->Debugoutput;
    }

    public function setDebugLevel($level = 0)
    {
        $this->do_debug = $level;
    }

    public function getDebugLevel()
    {
        return $this->do_debug;
    }

    public function setTimeout($timeout = 0)
    {
        $this->Timeout = $timeout;
    }

    public function getTimeout()
    {
        return $this->Timeout;
    }

    protected function errorHandler($errno, $errmsg, $errfile = '', $errline = 0)
    {
        $notice = 'Connection failed.';
        $this->setError($notice, $errmsg, (string) $errno);
    }

    public function getLastTransactionID()
    {
        return $this->last_smtp_transaction_id;
    }

    public function setLastTransactionID($id)
    {
        $this->last_smtp_transaction_id = $id;
    }

    const DEBUG_OFF        = 0;
    const DEBUG_CLIENT     = 1;
    const DEBUG_SERVER     = 2;
    const DEBUG_CONNECTION = 3;
    const DEBUG_LOWLEVEL   = 4;
}
