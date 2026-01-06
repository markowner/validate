<?php

namespace Vat;

class Util{

    /**
     * 验证手机号是否正确
     *
     * @param string $mobile 手机号
     * @return bool
     */
    public static function isMobile($mobile)
    {
        if(empty($mobile)){
            return false;
        }
        $search = '/^1[3|4|5|6|7|8|9][0-9]\d{8}$/';
        return preg_match($search, $mobile) === 1;
    }

    /**
     * 检测座机号码
     *
     * @param string $phone 电话号
     * @return bool
     */
    public static function isPhone($phone) {
        if(empty($phone)){
            return false;
        }
        $search = '/^(\d{3,4}|\d{3,4}-|\s)?\d{6,8}$/';
        return preg_match($search, $phone) === 1;
    }

    /**
     * 验证身份证是否有效
     *
     * @param string $IDCard 身份证号
     * @return bool
     */
    static function validateIDCard($IDCard) {
        if(empty($IDCard)){
            return false;
        }
        if (strlen($IDCard) == 18) {
            return self::check18IDCard($IDCard);
        }

        if ((strlen($IDCard) == 15)) {
            $IDCard = self::convertIDCard15to18($IDCard);
            return self::check18IDCard($IDCard);
        }

        return false;
    }

    /**
     * 计算身份证的最后一位验证码，根据国家标准GB 11643-1999
     *
     * @param string $IDCardBody 身份证前17位
     * @return string|false
     */
    static function calcIDCardCode($IDCardBody) {
        if (strlen($IDCardBody) != 17) {
            return false;
        }

        $factor = array(7, 9, 10, 5, 8, 4, 2, 1, 6, 3, 7, 9, 10, 5, 8, 4, 2);
        $code = array('1', '0', 'X', '9', '8', '7', '6', '5', '4', '3', '2');
        $checksum = 0;

        for ($i = 0, $iMax = strlen($IDCardBody); $i < $iMax; $i++) {
            $checksum += substr($IDCardBody, $i, 1) * $factor[$i];
        }

        return $code[$checksum % 11];
    }

    /**
     * 将15位身份证升级到18位
     *
     * @param string $IDCard 15位身份证号
     * @return string|false
     */
    static function convertIDCard15to18($IDCard) {
        if (strlen($IDCard) != 15) {
            return false;
        } else {
            if (in_array(substr($IDCard, 12, 3), array('996', '997', '998', '999'))) {
                $IDCard = substr($IDCard, 0, 6) . '18' . substr($IDCard, 6, 9);
            } else {
                $IDCard = substr($IDCard, 0, 6) . '19' . substr($IDCard, 6, 9);
            }
        }
        $IDCard = $IDCard . self::calcIDCardCode($IDCard);
        return $IDCard;
    }

    /**
     * 18位身份证校验码有效性检查
     *
     * @param string $IDCard 18位身份证号
     * @return bool
     */
    static function check18IDCard($IDCard) {
        if (strlen($IDCard) != 18) {
            return false;
        }

        $IDCardBody = substr($IDCard, 0, 17);
        $IDCardCode = strtoupper(substr($IDCard, 17, 1));

        return self::calcIDCardCode($IDCardBody) == $IDCardCode;
    }

    /**
     * 格式化两位小数
     *
     * @param float $money 金额
     * @param int $length 保留小数位数，默认2位
     * @return string
     */
    public static function format($money, $length = 2)
    {
        $nextLength = $length + 1;
        return sprintf("%.{$length}f", substr(sprintf("%.{$nextLength}f", $money), 0, -$length));
    }

    /**
     * 检测密码强度
     * 密码格式：同时且只能包含大写字母、小写字母、数字，并且检测字符长度
     *
     * @param string $password 密码
     * @return bool
     */
    public static function checkPassword($password){
        if(empty($password)){
            return false;
        }
        $reg = "/(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])[A-Za-z0-9]{8,20}/";
        return preg_match($reg, $password) === 1;
    }

    /**
     * 检测用户名是否合法
     *
     * @param string $username 用户名
     * @return bool
     */
    public static function isValidUsername($username) {
        if(empty($username)){
            return false;
        }
        $pattern = '/^[a-zA-Z0-9_]{5,20}$/';
        return preg_match($pattern, $username) === 1;
    }
}