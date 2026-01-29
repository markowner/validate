<?php

namespace Vat;

class Validate {

    private static $errorHandler = null;

    public static function setErrorHandler($handler) {
        self::$errorHandler = $handler;
    }

    private static function handleError($message, $field = null, $throwException = true, $callback = null) {
        if ($callback && is_callable($callback)) {
            $result = call_user_func($callback, $message, $field);
            if ($result !== null) {
                return $result;
            }
        }
        
        if (self::$errorHandler) {
            if (is_callable(self::$errorHandler)) {
                $result = call_user_func(self::$errorHandler, $message, $field);
                if ($result !== null) {
                    return $result;
                }
            } elseif (is_string(self::$errorHandler) && class_exists(self::$errorHandler)) {
                if ($throwException) {
                    throw new self::$errorHandler($message);
                }
                return [
                    'success' => false,
                    'message' => $message,
                    'field' => $field
                ];
            }
        }
        
        if ($throwException) {
            throw new \InvalidArgumentException($message);
        }
        
        return [
            'success' => false,
            'message' => $message,
            'field' => $field
        ];
    }

    /**
     * 验证数据
     *
     * @param array $data 待验证的数据数组
     * @param array $rule 验证规则数组
     * @param bool|callable $throwExceptionOrCallback 是否抛出异常，或错误回调函数
     * @return array|mixed 验证通过返回数据，验证失败根据参数返回结果或抛出异常
     * @throws \InvalidArgumentException
     *
     * @example
     * // 默认方式（抛出异常）
     * $result = Validate::check($data, $rule);
     *
     * // 不抛出异常
     * $result = Validate::check($data, $rule, false);
     *
     * // 使用回调函数
     * $result = Validate::check($data, $rule, function($message, $field) {
     *     return ['success' => false, 'message' => $message];
     * });
     */

    /**
     * 验证规则示例
     *
     * // 必填验证
     * ['name']  // 必填，默认错误消息
     * ['email' => '邮箱不能为空']  // 必填，自定义错误消息
     *
     * // 范围验证
     * ['name' => [
     *     'range' => [
     *         'min' => '2',
     *         'max' => '5',
     *         'mode' => 'UTF8',
     *         'message' => '请输入2到5个文本'
     *     ]
     * ]]
     *
     * // 数字验证
     * ['age' => [
     *     'number' => [
     *         'message' => '请输入数字'
     *     ]
     * ]]
     *
     * // 身份证验证
     * ['idcard' => '请输入正确的身份证号']
     *
     * // 手机号验证
     * ['mobile' => '请输入正确的手机号']
     *
     * // 电话号验证
     * ['phone' => '请输入正确的电话号']
     *
     * // 邮箱验证
     * ['email' => '请输入正确的邮箱']
     *
     * // URL验证
     * ['url' => '请输入正确的地址']
     *
     * // 月份验证
     * ['month' => '请输入正确的月份']
     *
     * // 日期验证
     * ['date' => '请输入正确的日期']
     *
     * // 时间验证
     * ['datetime' => '请输入正确的时间']
     *
     * // 密码验证
     * ['password' => [
     *     'password' => [
     *         'message' => '请输入正确的密码',
     *         'min' => 6,
     *         'max' => 20,
     *         'letter' => 0,              // 0: 不必须, 1: 小写, 2: 大写, 3: 大小写, 4: 同时包含
     *         'numeric' => true,          // 必须包含数字
     *         'symbol' => true            // 必须包含特殊字符
     *     ]
     * ]]
     *
     * // 密码确认验证
     * ['password_confirm' => [
     *     'same' => [
     *         'message' => '请输入确认密码',
     *         'field' => 'password'
     *     ]
     * ]]
     *
     * @param array $data 待验证的数据数组
     * @param array $rule 验证规则数组
     * @param bool|callable $throwExceptionOrCallback 是否抛出异常，或错误回调函数
     * @return array|mixed 验证通过返回数据，验证失败根据参数返回结果或抛出异常
     * @throws \InvalidArgumentException
     */
    public static function check($data, $rule, $throwExceptionOrCallback = true){
        $throwException = true;
        $callback = null;
        
        if (is_callable($throwExceptionOrCallback)) {
            $callback = $throwExceptionOrCallback;
        } elseif (is_bool($throwExceptionOrCallback)) {
            $throwException = $throwExceptionOrCallback;
        }
        
        foreach ($rule as $k => $v){
            if(is_int($k)){
                $rs = self::checkRequired($data[$v]);
                if(!$rs) {
                    return self::handleError($v ?? '参数错误', $v, $throwException, $callback);
                }
            }else{
                if(is_string($v)){
                    $rs = self::checkRequired($data[$k]);
                    if(!$rs) {
                        return self::handleError($v, $k, $throwException, $callback);
                    }
                }elseif(is_array($v)){
                    foreach ($v as $k1 => $v1){
                        $parts = explode('_', strtolower($k1));
                        $type = implode('', array_map('ucfirst', $parts));
                        $methodName = 'check' . $type;
                        if(is_string($v1)){
                            $rs = self::$methodName($data[$k]);
                            if(!$rs){
                                return self::handleError($v1, $k, $throwException, $callback);
                            }
                        }elseif(is_array($v1)){
                            if(isset($v1['func']) && is_callable($v1['func'])){
                                $rs = $v1['func']($data[$k], $v1, $k);
                            }else{
                                if($type == 'Same'){
                                    $rs = self::checkSame($data[$k],$v1, $data);
                                }else{
                                    $rs = self::$methodName($data[$k],$v1);
                                }
                            }
                   
                            if(!$rs){
                                return self::handleError($v1['message'], $k, $throwException, $callback);
                            }
                        }
                    }
                }
            }
        }
        return $data;
    }

    /**
     * 查询key是否存在（不区分大小写）
     *
     * @param string $key 要查询的键名
     * @param array $array 数组
     * @return bool|int|string 如果存在返回键名，否则返回false
     */
    public static function array_key_upper_exists($key, $array){
        foreach ($array as $k => $v){
            if(strtoupper($k) == strtoupper($key)){
                return $k;
            }
        }
        return false;
    }

    /**
     * 检测字符串长度范围
     *
     * @param string $value 待验证的值
     * @param array $rule 规则配置，包含 min/max/mode
     * @return bool
     */
    public static function checkRange($value, $rule){
        $return = false;
        $charset = isset($rule['mode']) ? $rule['mode'] : 'UTF8';
        $valLen = mb_strlen($value, $charset);
        if (isset($rule['min']) && isset($rule['max'])) {
            $return = $valLen >= $rule['min'] && $valLen <= $rule['max'];
        } elseif (isset($rule['min'])) {
            $return = $valLen >= $rule['min'];
        } elseif (isset($rule['max'])) {
            $return = $valLen <= $rule['max'];
        }
        return $return;
    }


    /**
     * 检测必填字段
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkRequired($value, $rule=[]){
        return !is_null($value) && $value !== '' && (!is_array($value) || !empty($value));
    }

    /**
     * 检测必填【严格模式】
     * @param mixed $value
     * @param mixed $rule
     * @return bool
     */
    static function checkRequiredStrict($value, $rule=[]){
        return !is_null($value) && $value !== '' && !empty($value);
    }

    /**
     * 检测是否为数字
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkNumber($value, $rule=[]){
        return is_numeric($value);
    }

    /**
     * 检测身份证号
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkIdcard($value, $rule=[]){
        return Util::validateIDCard($value);
    }

    /**
     * 检测手机号
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkMobile($value, $rule=[]){
        return Util::isMobile($value);
    }

    /**
     * 检测电话号
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkPhone($value, $rule=[]){
        return Util::isPhone($value);
    }

    /**
     * 检测邮箱格式
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkEmail($value, $rule=[]){
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * 检测URL格式
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkUrl($value, $rule=[]){
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * 检测年-月日期格式（YYYY-MM）
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkMonth($value, $rule=[]){
        $patten = "/^\d{4}[\-](0?[1-9]|1[012])$/";
        return preg_match($patten, $value) === 1;
    }

    /**
     * 检测日期格式（YYYY-MM-DD）
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkDate($value, $rule=[]){
        $patten = "/^\d{4}[\-](0?[1-9]|1[012])[\-](0?[1-9]|[12][0-9]|3[01])$/";
        return preg_match($patten, $value) === 1;
    }

    /**
     * 检测时间格式（YYYY-MM-DD HH:MM:SS）
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置（未使用）
     * @return bool
     */
    public static function checkDatetime($value, $rule=[]){
        $patten = "/^\d{4}[\-](0?[1-9]|1[012])[\-](0?[1-9]|[12][0-9]|3[01])(\s+(0?[0-9]|1[0-9]|2[0-3])\:(0?[0-9]|[1-5][0-9])\:(0?[0-9]|[1-5][0-9]))+$/";
        return preg_match($patten, $value) === 1;
    }

    /**
     * 检测密码强度
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置，包含 min/max/letter/numeric/symbol
     * @return bool
     */
    public static function checkPassword($value, $rule = []) {
        $defaultRule = [
            'min' => 6,
            'max' => 20,
            'letter' => 3,
            'numeric' => true,
            'symbol' => false
        ];
        
        $rule = array_merge($defaultRule, $rule);
        
        $len = mb_strlen($value, 'UTF8');
        if ($len < $rule['min'] || $len > $rule['max']) {
            return false;
        }
        
        if ($rule['letter'] == 1 && !preg_match('/[a-z]/', $value)) {
            return false;
        }
        if ($rule['letter'] == 2 && !preg_match('/[A-Z]/', $value)) {
            return false;
        }
        if ($rule['letter'] == 3 && !preg_match('/[a-zA-Z]/', $value)) {
            return false;
        }
        if ($rule['letter'] == 4 && (!preg_match('/[a-z]/', $value) || !preg_match('/[A-Z]/', $value))) {
            return false;
        }
        
        if ($rule['numeric'] && !preg_match('/[0-9]/', $value)) {
            return false;
        }
        
        if ($rule['symbol'] && !preg_match('/[!@#$%^&*()\-_=+{};:,<.>]/', $value)) {
            return false;
        }
        
        return true;
    }

    /**
     * 检测密码确认
     *
     * @param mixed $value 待验证的值
     * @param array $rule 规则配置，包含 field 字段名
     * @param array $data 完整的数据数组
     * @return bool
     */
    public static function checkSame($value, $rule = [], $data = []) {
        $field = isset($rule['field']) ? ($rule['field'] ?: 'password') : 'password';
        return $value === $data[$field];
    }
}