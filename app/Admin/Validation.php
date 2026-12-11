<?php
declare(strict_types=1);
namespace Quint\Admin;

final class Validation
{
    public static function string($value, int $max = 65535): string
    {
        if (!is_string($value) || strlen($value)>$max || !preg_match('//u',$value) || strpos($value,"\0")!==false) {
            throw new \InvalidArgumentException('Invalid text or length.');
        }
        return trim($value);
    }
    public static function key($value): string
    {
        $v=self::string($value,100);
        if (!preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/D',$v)) { throw new \InvalidArgumentException('Use a lowercase identifier.'); }
        return $v;
    }
    public static function integer($value,int $min,int $max): int
    {
        $v=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
        if ($v===false) { throw new \InvalidArgumentException('Invalid number.'); }
        return $v;
    }
    public static function url($value,bool $local=false): string
    {
        $v=self::string($value,2048);
        if ($v==='') { return ''; }
        if ($local && preg_match('#^/(?!/)[a-zA-Z0-9/_.-]*$#D',$v) && !preg_match('#(?:^|/)\\.{1,2}(?:/|$)#D',$v) && strpos($v,'//')===false) { return $v; }
        $p=parse_url($v);
        if (!filter_var($v,FILTER_VALIDATE_URL) || !is_array($p) || ($p['scheme']??'')!=='https' || isset($p['user']) || isset($p['pass']) || !isset($p['host'])) {
            throw new \InvalidArgumentException('Use HTTPS or an allowed local path.');
        }
        return $v;
    }
    public static function email($value): string
    {
        $v=self::string($value,254);
        if ($v!=='' && !filter_var($v,FILTER_VALIDATE_EMAIL)) { throw new \InvalidArgumentException('Invalid email.'); }
        return $v;
    }
    public static function field(array $def,$value)
    {
        $type=$def[1]??'text';
        if ($type==='bool') { return $value==='1'||$value===1 ? 1:0; }
        if ($type==='number') { return self::integer($value,$def[2],$def[3]); }
        if ($type==='select') {
            $v=self::string($value,100);
            if (!array_key_exists($v,$def[2])) { throw new \InvalidArgumentException('Invalid selection.'); }
            return $v;
        }
        if ($type==='url'||$type==='link') { return self::url($value,$type==='link'); }
        if ($type==='email') { return self::email($value); }
        if ($type==='color') {
            $v=self::string($value,7);
            if (!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) { throw new \InvalidArgumentException('Invalid color.'); }
            return $v;
        }
        return self::string($value,$type==='textarea'?60000:($type==='secret'?4096:2048));
    }
}
