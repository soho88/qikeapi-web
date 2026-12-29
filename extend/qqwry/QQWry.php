<?php
// +----------------------------------------------------------------------
// | 纯真IP离线库解析（qqwry.dat 标准格式）
// +----------------------------------------------------------------------
namespace qqwry;

/**
 * 纯真IP离线库查询类
 * 支持标准 qqwry.dat：文件头 8 字节（首/末 IP 索引偏移，小端）
 * 索引区每条 7 字节（起始IP 4字节 + 记录偏移 3字节）
 * 记录区：结束IP(4) + 内容(模式/字符串)
 */
class QQWry
{
    private $fp;
    private $filePath;
    private $firstIdx;
    private $lastIdx;
    private $total;

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    private function open(): void
    {
        if (is_resource($this->fp)) {
            return;
        }
        $fp = @fopen($this->filePath, 'rb');
        if ($fp === false) {
            throw new \RuntimeException('无法打开纯真IP库文件: ' . $this->filePath);
        }
        $this->fp = $fp;
        $this->firstIdx = $this->readUInt32(0);
        $this->lastIdx  = $this->readUInt32(4);
        $this->total    = (int)(($this->lastIdx - $this->firstIdx) / 7);
        if ($this->total <= 0) {
            throw new \RuntimeException('纯真IP库文件格式异常');
        }
    }

    private function readUInt32(int $offset): int
    {
        fseek($this->fp, $offset);
        $b = fread($this->fp, 4);
        return unpack('V', $b)[1];
    }

    private function readUInt24(int $offset): int
    {
        fseek($this->fp, $offset);
        $b = fread($this->fp, 3);
        $a = unpack('C3', $b);
        return $a[1] | ($a[2] << 8) | ($a[3] << 16);
    }

    private function readByte(int $offset): int
    {
        fseek($this->fp, $offset);
        return ord(fread($this->fp, 1));
    }

    /**
     * 读取以 \0 结尾的字符串（GBK 编码），并转为 UTF-8
     */
    private function readCString(int $offset): string
    {
        fseek($this->fp, $offset);
        $s = '';
        while (true) {
            $c = fread($this->fp, 1);
            if ($c === '' || $c === "\0") {
                break;
            }
            $s .= $c;
            if (strlen($s) > 100) {
                break;
            }
        }
        return $this->toUtf8($s);
    }

    private function toUtf8(string $s): string
    {
        if ($s === '') {
            return '';
        }
        $u = @iconv('GBK', 'UTF-8//IGNORE', $s);
        return $u === false ? $s : $u;
    }

    /**
     * 解析记录内容（处理 0x01/0x02 重定向模式），offset 指向内容区起点（endIp 之后）
     */
    private function parseRecord(int $offset): array
    {
        $mode = $this->readByte($offset);
        if ($mode === 0x01) {
            // 整体重定向：国家+地区均在偏移处
            return $this->parseRecord($this->readUInt24($offset + 1));
        }
        if ($mode === 0x02) {
            // 国家在偏移处，地区紧随其后
            $country = $this->readArea($this->readUInt24($offset + 1));
            $area = $this->readArea($offset + 4);
            return [$country, $area];
        }
        // mode 为其他：国家字符串从 offset 开始，地区紧随其后
        $country = $this->readCString($offset);
        $pos = $this->cstringEnd($offset);
        $area = $this->readArea($pos);
        return [$country, $area];
    }

    /**
     * 读取字符串结束后的下一位置（跳过 \0）
     */
    private function cstringEnd(int $offset): int
    {
        fseek($this->fp, $offset);
        while (true) {
            $c = fread($this->fp, 1);
            if ($c === '' || $c === "\0") {
                break;
            }
        }
        return ftell($this->fp);
    }

    /**
     * 解析字符串（可能是 0x01/0x02 重定向，支持有限递归防死循环）
     */
    private function readArea(int $offset, int $depth = 0): string
    {
        if ($depth > 3) {
            return '';
        }
        $mode = $this->readByte($offset);
        if ($mode === 0x01 || $mode === 0x02) {
            return $this->readArea($this->readUInt24($offset + 1), $depth + 1);
        }
        return $this->readCString($offset);
    }

    /**
     * 查询 IP 归属地，返回格式化字符串（如：中国 河南省 郑州市 联通）
     */
    public function getLocation(string $ip): string
    {
        $this->open();
        $ipLong = ip2long($ip);
        if ($ipLong === false) {
            return $ip;
        }
        if ($this->isPrivateIp($ip)) {
            return '本机/内网';
        }
        // 二分查找索引区，定位最后一条 startIp <= ipLong 的记录
        $l = 0;
        $r = $this->total - 1;
        $recordOffset = null;
        while ($l <= $r) {
            $mid = (int)(($l + $r) / 2);
            $idxOffset = $this->firstIdx + $mid * 7;
            $startIp = $this->readUInt32($idxOffset);
            if ($ipLong < $startIp) {
                $r = $mid - 1;
            } else {
                $recordOffset = $this->readUInt24($idxOffset + 4);
                $l = $mid + 1;
            }
        }
        if ($recordOffset === null) {
            return $ip;
        }
        // 校验结束 IP 是否覆盖该地址
        $endIp = $this->readUInt32($recordOffset);
        if ($ipLong > $endIp) {
            return $ip;
        }
        [$country, $area] = $this->parseRecord($recordOffset + 4);
        $parts = array_values(array_filter([$country, $area], function ($v) {
            $v = trim((string)$v);
            return $v !== '' && $v !== 'CZ88.NET' && $v !== '纯真网络' && $v !== '未知';
        }));
        $loc = implode(' ', $parts);
        return $loc === '' ? $ip : $loc;
    }

    private function isPrivateIp(string $ip): bool
    {
        return preg_match('#^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|169\.254\.)#', $ip) === 1;
    }

    public function __destruct()
    {
        if (is_resource($this->fp)) {
            fclose($this->fp);
        }
    }
}
